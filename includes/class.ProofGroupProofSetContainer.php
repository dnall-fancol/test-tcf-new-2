<?php
require_once('../includes/class.Users.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

class ProofGroupProofSetContainer
{
    public static $proofs = array();
    public static $addedProofSetIds = array();
    public static $addedDesignMasterIds = array();
    protected static $usersClass = null;

    public static function add_ps($ps)
    {
        $key = "{$ps['proof_type']}_{$ps['id']}";

        if (isset(self::$proofs[$key])) {
            return;
        }

        if (!self::$usersClass) {
            self::$usersClass = new Users();
        }

        $ps['assigned_to_user'] = self::$usersClass->fetchById($ps['assigned_to'], true);

        // using the ps id as the key helps to stop duplicates that come up from impositions, which
        // have multiple subsets
        // it will randomly use a subsets estimated date
        // this should be replaced with a method that chooses one based on a condition, like the first due date
        self::$proofs[$key] = $ps;

        if ($ps['proof_type'] === 'ps') {
            self::$addedProofSetIds[] = (int)$ps['id'];
        } else if ($ps['proof_type'] === 'Design Master') {
            self::$addedDesignMasterIds[] = (int)$ps['id'];
        }
    }

    public static function get_table_display()
    {
        $table_display_body = "";

        foreach (self::$proofs as $ps) {
            $file_name = str_replace(array('.pdf', '_'), array('', ' '), $ps['file_name']);

            $assigned_to_class = ($ps['assigned_to']) ? "psassignedtouserid_{$ps['assigned_to']}" : '';
            $assigned_to_user_str = ($ps['assigned_to_user']) ?
                $ps['assigned_to_user']->getFirstInitialLastName() : "Unassigned";

            if ($ps['proof_type'] !== 'ps') {
                if (!$ps['is_downloaded']) {
                    $assigned_to_user_str = "<a class='ready_to_dl_container'
                                                 href='../ProofReviewCenter/DesignMasterReviewList.php#dmid_{$ps['id']}'
                                                 target='_blank'
                                                 title='Download Now'>
                                                  {$assigned_to_user_str}
                                              </a>";
                }
            } else {
                if (empty($ps['date_checked_out']) || $ps['date_checked_out'] === '0000-00-00 00:00:00') {
                    $assigned_to_user_str = "<a class='ready_to_dl_container'
                                                 href='../ProofReviewCenter/selectProofSet.php#{$ps['id']}'
                                                 target='_blank'
                                                 title='Download Proofset Now'>
                                                  {$assigned_to_user_str}
                                              </a>";
                }
            }

            if ($ps['called_for'] === 'subset') {
                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('files_print', $ps['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
            } else if ($ps['called_for'] === 'board') {
                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('files_print', $ps['project_id'], $ps['subset_id'], null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
            } else {
                $schedDate = null;
            }

            if ($schedDate) {
                $printer_due_back_time = strtotime($schedDate);
                $ps['printer_due_back'] = date("m/d/y", $printer_due_back_time);
            } else {
                $printer_due_back_time = null;
                $ps['printer_due_back'] = '';
            }

            if (empty($ps['due_back'])) {
                if ($ps['proof_type'] === 'ps' && !empty($ps['imposition_id']) && is_numeric($ps['imposition_id'])) {
                    if ($ps['version'] == 1) {
                        if ($ps['called_for'] === 'subset') {
                            $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('impo_r1_pub', $ps['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                        } else if ($ps['called_for'] === 'board') {
                            $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('impo_r1_pub', $ps['project_id'], $ps['subset_id'], null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                        } else {
                            $schedDate = null;
                        }

                        if ($schedDate)
                            $ps['due_back'] = date("m/d/y", strtotime($schedDate));
                    } else {
                        if ($printer_due_back_time)
                            $ps['due_back'] = date("m/d/y", strtotime("-1 day", $printer_due_back_time));
                        else
                            $ps['due_back'] = '';
                    }
                } else {
                    if ($ps['proof_type'] !== 'ps') {
                        if ($ps['proof_type'] === 'Design Master') {
                            if ($ps['called_for'] === 'subset') {
                                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('dm_up', $ps['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                            } else if ($ps['called_for'] === 'board') {
                                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('dm_up', $ps['project_id'], $ps['subset_id'], null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                            } else {
                                $schedDate = null;
                            }

                            if ($schedDate) {
                                $ps['due_back'] = date("m/d/y", strtotime($schedDate));
                            }
                        }
                    } else {
                        if ($ps['version'] == 1 || $ps['version'] == 2) {
                            if ($ps['called_for'] === 'subset') {
                                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset("r{$ps['version']}_ret", $ps['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                            } else if ($ps['called_for'] === 'board') {
                                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard("r{$ps['version']}_ret", $ps['project_id'], $ps['subset_id'], null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                            } else {
                                $schedDate = null;
                            }

                            if ($schedDate) {
                                $ps['due_back'] = date("m/d/y", strtotime($schedDate));
                            }
                        } else {
                            if ($ps['called_for'] === 'subset') {
                                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset("impo_r1_pub", $ps['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                            } else if ($ps['called_for'] === 'board') {
                                $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard("impo_r1_pub", $ps['project_id'], $ps['subset_id'], null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
                            } else {
                                $schedDate = null;
                            }

                            if ($schedDate) {
                                $ps['due_back'] = date("m/d/y", strtotime("-1 day", strtotime($schedDate)));
                            }
                        }
                    }
                }
            }

            if ($ps['due_back'] === '12/31/69') {
                $ps['due_back'] = 'No sched';
            }

            if ($ps['printer_due_back'] === '12/31/69') {
                $ps['printer_due_back'] = 'No sched';
            }

            if ($ps['proof_type'] !== 'ps') {
                $file_link = "DocumentReview.php?document_id={$ps['id']}";
                $post_fix = " <span class='dm_sched_postfix'>{$ps['proof_type']}</span>";
            } else {
                $file_link = "proofReviewCenter.php?id={$ps['id']}";
                $post_fix = '';
            }

            $table_display_body .= "
                <tr class='ps_container_row {$assigned_to_class}'>
                    <td class='file_name_wrap'>
                        <a href='../ProofReviewCenter/{$file_link}' target='_blank'>{$file_name}</a>
                        {$post_fix}
                    </td>
                    <td>{$ps['version']}</td>
                    <td class='ps_assigned_to_wrap'>{$assigned_to_user_str}</td>
                    <td>{$ps['due_back']}</td>
                    <td>{$ps['printer_due_back']}</td>
                </tr>
            ";
        }

        return "
                    <div id='ps_container_wrap'>
                        <div id='ps_cotainer_filter_wrap'></div>
                        <table id='ps_container_table'>
                            <thead>
                                <tr>
                                    <th>Proof</th>
                                    <th>R</th>
                                    <th>Assigned</th>
                                    <th>Due</th>
                                    <th>Print</th>
                                </tr>
                            </thead>
                            <tbody>" . $table_display_body . "</tbody>
                        </table>
                    </div>
        ";
    }

    public static function set_due_back_date($project_id, $subset_id, $called_for, $round, $due_back_date)
    {
        foreach (self::$proofs as $ps_k => $ps) {
            if ($ps['project_id'] == $project_id
                && $ps['subset_id'] == $subset_id
                && $ps['called_for'] == $called_for
                && $ps['version'] == $round) {
                self::$proofs[$ps_k]['due_back'] = $due_back_date;
                return;
            }
        }
    }
}
