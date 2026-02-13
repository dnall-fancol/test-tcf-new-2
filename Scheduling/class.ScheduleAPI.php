<?php

set_time_limit(0);
ini_set("memory_limit", "2G");
ini_set("max_execution_time", "0");

require_once('../includes/config.inc.php');
require_once('../includes/class.MilestoneResolutionFunctions.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

// A collection of functions for interacting with schedules
class ScheduleAPI
{
    public static function reset_actual_dates_for_group($project_id, $subset_id = null,
                                                        $called_for = null, $specific_milestone_function = null)
    {
        $projectMilestonesClass = new ProjectMilestones();
        $proofGroupMilestonesClass = new Proofgroupmilestones();
        $milestonesClass = new Milestones();

        if ($specific_milestone_function) {
            $milestone = $milestonesClass->fetchByResolutionMethod($specific_milestone_function);
            $milestone_id = $milestone->id;
        } else {
            $milestone_id = null;
        }

        $excludeMilestoneSystemNames = array(
            'dm_up',
            'prepro_meet',
        );

        $project_milestones = $projectMilestonesClass->fetchByProjectId(
            $project_id,
            'milestones.sequence_no',
            $milestone_id,
            $excludeMilestoneSystemNames
        );

        foreach ($project_milestones as $project_milestone) {
            $proof_group_milestones = $proofGroupMilestonesClass->fetchByProjectMilestoneId($project_milestone['id']);

            foreach ($proof_group_milestones as $proof_group_milestone) {
                $matches = false;

                if ($called_for === 'board') {
                    if ($proof_group_milestone->board_number == $subset_id) {
                        $matches = true;
                    }
                } else if ($proof_group_milestone->subset_id == $subset_id) {
                    $matches = true;
                }

                if ($matches) {
                    $proof_group_milestone->remove_complete();
                }
            }
        }
    }

    public static function run_milestones($project_id, $subset_id = null, $called_for = null, $focusBoard = false)
    {
        if ($called_for === 'board') {
            $q_subs = "SELECT su.id
                       FROM projects pr
                       INNER JOIN components co ON pr.id = co.project_id
                       INNER JOIN subsets su ON co.id = su.component_id
                       INNER JOIN cards ca ON su.id = ca.subset_id
                       INNER JOIN card_panels cp ON ca.id = cp.card_id
                       WHERE
                           pr.id={$project_id}
                           AND cp.board={$subset_id}
                           AND ca.active = 1
                       GROUP BY su.id";

            $res_subs_in_board = mysql_query($q_subs);

            while ($subset = mysql_fetch_assoc($res_subs_in_board)) {
                $vals = array(
                    'projectID' => $project_id,
                    'subsetID' => $subset['id'],
                );

                if ($focusBoard) {
                    MilestoneResolutionFunctions::getProjectScheduleStatus($vals, $subset_id, true);
                } else {
                    MilestoneResolutionFunctions::getProjectScheduleStatus($vals, null, true);
                }
            }
        } else {
            $vals = array(
                'projectID' => $project_id,
                'subsetID' => $subset_id
            );

            MilestoneResolutionFunctions::getProjectScheduleStatus($vals, null, true);

            if (isset(MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['subset'][$subset_id])) {
                $milestone_response_cache_json = json_encode(MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['subset'][$subset_id]);

                $scheduleVarCacheCols = array(
                    'schedule_getSubsetVariablesStatus' => 'null',
                    'schedule_getSubjectListStatus' => 'null',
                    'schedule_getFilesToPrinter' => 'null',
                    'schedule_imagesSent' => 'null',
                    //'schedule_frameAssigned' => 'null',
                    'schedule_getReturnedStatusR2' => 'null',
                    'schedule_getProofStatusR2' => 'null',
                    'schedule_getReturnedStatusR1' => 'null',
                    'schedule_getProofStatusR1' => 'null',
                    'schedule_getLicensorStatus' => 'null',
                    'schedule_getImposedStatusR1' => 'null',
                );

                foreach ($scheduleVarCacheCols as $scheduleVarCacheColK => $scheduleVarCacheColV) {
                    if (isset(MilestoneResolutionFunctions::$subset_status_cache["{$project_id}_{$subset_id}"][$scheduleVarCacheColK])) {
                        $scheduleVarCacheCols[$scheduleVarCacheColK] = "'" . MilestoneResolutionFunctions::$subset_status_cache["{$project_id}_{$subset_id}"][$scheduleVarCacheColK] . "'";
                    }
                }

                //schedule_frameAssigned={$scheduleVarCacheCols['schedule_frameAssigned']},

                mysql_query("UPDATE
                        subset_status
                     SET
                        milestone_response_cache='{$milestone_response_cache_json}',
                        schedule_getSubsetVariablesStatus={$scheduleVarCacheCols['schedule_getSubsetVariablesStatus']},
                        schedule_getSubjectListStatus={$scheduleVarCacheCols['schedule_getSubjectListStatus']},
                        schedule_getFilesToPrinter={$scheduleVarCacheCols['schedule_getFilesToPrinter']},
                        schedule_imagesSent={$scheduleVarCacheCols['schedule_imagesSent']},
                        schedule_getReturnedStatusR2={$scheduleVarCacheCols['schedule_getReturnedStatusR2']},
                        schedule_getProofStatusR2={$scheduleVarCacheCols['schedule_getProofStatusR2']},
                        schedule_getReturnedStatusR1={$scheduleVarCacheCols['schedule_getReturnedStatusR1']},
                        schedule_getProofStatusR1={$scheduleVarCacheCols['schedule_getProofStatusR1']},
                        schedule_getLicensorStatus={$scheduleVarCacheCols['schedule_getLicensorStatus']},
                        schedule_getImposedStatusR1={$scheduleVarCacheCols['schedule_getImposedStatusR1']}
                     WHERE
                        subset_id={$subset_id}");
            }
        }
    }

    public static function run_all_milestones()
    {
        $projectsClass = new Projects();
        $usersClass = new Users();
        $milestoneResolutionClass = new MilestoneResolutionFunctions();

        $projects = $projectsClass->fetchActiveWithSchedule();
        $User_to_imitate = $usersClass->fetchById(12);
        $projects_list = array();

        while ($project = mysql_fetch_assoc($projects)) {
            $projects_list[] = $projectsClass->fetchById($project['id']);
        }

        $milestoneResolutionClass->getUserMilestoneStatus(null, null, $User_to_imitate, $projects_list, null);
    }

    /**
     * @param $subset_id
     * @param bool $run_milestones
     * @param bool $use_milestone_name_index
     * @param string $date_format
     * @param null $project_id
     * @param string $order_by
     * @param bool $summarize_board_by_subset_group
     * @return array
     */
    public static function get_schedule_dates_subset($subset_id, $run_milestones = true, $use_milestone_name_index = false,
                                                     $date_format = "m/d/y", $project_id = null,
                                                     $order_by = "ISNULL(pgm.estimated_date), pgm.estimated_date",
                                                     $summarize_board_by_subset_group = false)
    {
        return ScheduleQuickDateFuncs::getScheduleFormattedTableDates($subset_id, $run_milestones,
            $use_milestone_name_index, $date_format, $project_id);
    }

    public static function remove_lock($group_type, $group_ident, $project_milestone_id)
    {
        if ($group_type === 'board') {
            $group_ = 'board_number';
        } else {
            $group_ = 'subset_id';
        }

        mysql_query("UPDATE proofgroup_milestones
                     SET
                         estimated_date_override_user_id = NULL,
                         estimated_date_override_dt = NULL
                     WHERE
                         project_milestone_id = {$project_milestone_id}
                         AND {$group_} = {$group_ident}");
    }

    public static function remove_proof_group_milestone_complete($pgm_id)
    {
        $pgmClass = new Proofgroupmilestones();
        $pgm = $pgmClass->fetchById($pgm_id);
        $pgm->remove_complete(true);
        $pgm = $pgm->toArray();
        $pgm['estimated_date_formatted'] = date("m/d/Y", strtotime($pgm['estimated_date']));
        echo json_encode($pgm);
    }

    public static function set_proof_group_milestone_complete($pgm_id, $user_id, $unset = false)
    {
        $pgmClass = new Proofgroupmilestones();
        $usersClass = new Users();
        $user = $usersClass->fetchById($user_id);
        $pgm = $pgmClass->fetchById($pgm_id);
        if ($unset === true) {
            $pgm->remove_complete(true);
        } else {
            $pgm->set_complete_manually($user);
        }
        $pgm = $pgm->toArray();
        if ($unset === false) {
            $pgm['actual_date_formatted'] = date("m/d/Y", strtotime($pgm['actual_date']));
        }
        echo json_encode($pgm);
        try {
            $projectMilestonesClass = new ProjectMilestones();
            $project_milestone = $projectMilestonesClass->fetchById($pgm['project_milestone_id']);
            if ($pgm['subset_id']) {
                self::run_milestones($project_milestone->project_id, $pgm['subset_id'], 'subset');
                require_once('../api/dashCrons.php');
                DashCronAPI::create_refresh_queue_entry_by_subset($pgm['subset_id'], false, 210);
            } else {
                self::run_milestones($project_milestone->project_id, $pgm['board_number'], 'board');
            }
        } catch (Exception $e) {
            error_log($e);
        }
    }

    public static function set_files_to_printer_save_previous_estimate($project_id, $setting)
    {
        $projectsClass = new Projects();
        $project = $projectsClass->fetchById($project_id);
        $project->schedule_save_previous_estimated_date = $setting;
        $project->save();
        return $project;
    }
}

if (isset($_REQUEST) && isset($_REQUEST['api_req'])) {
    if (isset($_REQUEST['remove_lock'])) {
        ScheduleAPI::remove_lock($_REQUEST['group_type'], $_REQUEST['group_ident'], $_REQUEST['project_milestone_id']);
    } else if (isset($_REQUEST['get_schedule_dates_subset'])) {
        $subset_m = ScheduleAPI::get_schedule_dates_subset($_REQUEST['get_schedule_dates_subset'], false);
        echo json_encode($subset_m);
    } else if (isset($_REQUEST['get_schedule_dates_group_arr'])) {
        if ($_REQUEST['group_type_str'] === 'board') {
            $sched = ScheduleAPI::get_schedule_dates_subset($_REQUEST['group_ident'], false, true, "m/d/y",
                $_REQUEST['project_id'], "ISNULL(pgm.estimated_date), pgm.estimated_date", true);
        } else {
            $sched = ScheduleAPI::get_schedule_dates_subset($_REQUEST['group_ident'], false, true, "m/d/y",
                null, "ISNULL(pgm.estimated_date), pgm.estimated_date", true);
        }
        echo json_encode($sched);
        exit();
    } else if (isset($_REQUEST['reset_actual_dates_for_group'])) {
        $project_id = $_REQUEST['project_id'];
        $subset_id = (isset($_REQUEST['subset_id'])) ? $_REQUEST['subset_id'] : null;
        $called_for = (isset($_REQUEST['called_for'])) ? $_REQUEST['called_for'] : null;
        $specific_milestone_function = (isset($_REQUEST['specific_milestone_function'])) ?
            $_REQUEST['specific_milestone_function'] : null;

        ScheduleAPI::reset_actual_dates_for_group($project_id, $subset_id, $called_for);
    } else if (isset($_REQUEST['run_milestones'])) {
        $project_id = $_REQUEST['project_id'];
        $subset_id = (isset($_REQUEST['subset_id'])) ? $_REQUEST['subset_id'] : null;
        $called_for = (isset($_REQUEST['called_for'])) ? $_REQUEST['called_for'] : null;

        ScheduleAPI::run_milestones($project_id, $subset_id, $called_for);
    } else if (isset($_REQUEST['reset_actual_dates_for_group_from_sl'])) {
        $project_id = $_REQUEST['project_id'];
        $subsets_array = json_decode($_REQUEST['subsets'], true);

        // reset the milestones
        foreach ($subsets_array as $subset_id => $v) {
            $q_boards = "SELECT cp.board
                         FROM subsets su
                         INNER JOIN cards ca ON su.id = ca.subset_id
                         INNER JOIN card_panels cp ON ca.id = cp.card_id
                         WHERE
                             su.id={$subset_id}
                             AND cp.board != 0
                             AND ca.active = 1
                         GROUP BY cp.board";

            $res_boards_in_sub = mysql_query($q_boards);

            if (mysql_num_rows($res_boards_in_sub)) {
                while ($board = mysql_fetch_assoc($res_boards_in_sub)) {
                    ScheduleAPI::reset_actual_dates_for_group($project_id, $board['board'], 'board');
                }
            } else {
                ScheduleAPI::reset_actual_dates_for_group($project_id, $subset_id, 'subset');
            }
        }

        foreach ($subsets_array as $subset_id => $v) {
            //ScheduleAPI::run_milestones($project_id, $subset_id, 'subset');
            DashCronAPI::create_refresh_queue_entry_by_subset($subset_id, false, 41);
        }
    } else if (isset($_REQUEST['remove_complete'])) {
        ScheduleAPI::remove_proof_group_milestone_complete($_REQUEST['remove_complete']);
    } else if (isset($_REQUEST['set_complete'])) {
        ScheduleAPI::set_proof_group_milestone_complete($_REQUEST['set_complete'], $_REQUEST['user_id']);
    } else if (isset($_REQUEST['unset_complete'])) {
        ScheduleAPI::set_proof_group_milestone_complete($_REQUEST['unset_complete'], $_REQUEST['user_id'], true);
    } else if (isset($_REQUEST['tester'])) {
        define('TEST', true);
        ScheduleAPI::run_milestones(103, 1703, 'subset');
    } else if (isset($_REQUEST['set_files_to_printer_save_previous_estimate'])) {
        ScheduleAPI::set_files_to_printer_save_previous_estimate($_REQUEST['project_id'], $_REQUEST['setting']);
    } else if (isset($_REQUEST['set_subset_starred'])) {
        $subsetsT = new Subsets();
        if ($subset = $subsetsT->fetchById($_REQUEST['set_subset_starred'])) {
            if ($_REQUEST['set_subset_starred_to'] == 0) {
                $subset->schedule_star = 0;
                $subset->schedule_star_by = 0;
                $subset->schedule_star_dt = new Zend_Db_Expr('NULL');
            } else {
                $subset->schedule_star = 1;
                $subset->schedule_star_by = $_REQUEST['set_subset_starred_by'];
                $subset->schedule_star_dt = new Zend_Db_Expr('NOW()');
            }
            $subset->save();
        }
    } else if (isset($_REQUEST['set_board_starred'])) {
        $boardsT = new ProjectBoards();
        $board = $boardsT->fetchByProjectIdAndBoard($_REQUEST['project_id'], $_REQUEST['board_num'], true);
        if ($board) {
            if ($_REQUEST['set_subset_starred_to'] == 0) {
                $board->unsetStar();
            } else {
                $board->setStar($_REQUEST['set_subset_starred_by']);
            }

            $board->save();
        }
    }
}
