<?php
set_time_limit(0);
ini_set("memory_limit", "2G");
ini_set("max_execution_time", "0");

require_once('class.ProjectMilestones.php');
require_once('class.Users.php');
require_once('class.Roles.php');
require_once('class.SubjectLists.php');
require_once('class.MilestoneUserInfo.php');
require_once('class.ProofGroupMilestoneNotes.php');
require_once('class.ProofGroupProofSetContainer.php');
require_once('class.ProjectBoards.php');
require_once('class.DesignTask.php');
require_once(PATH_APPLICATION_BASE . 'Dashboard\\class.IndividualSubset.php');
require_once(PATH_APPLICATION_BASE . 'Dashboard\\class.IndividualBoard.php');
require_once(PATH_APPLICATION_BASE . 'Scheduling\\class.MilestoneResponse.php');
require_once(PATH_APPLICATION_BASE . 'Scheduling\\ScheduleQuickDateFuncs.php');
require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.DesignMaster.php');

class MilestoneResolutionFunctions
{
    public static $basic_card_types_cache = array();
    public static $subset_panels_by_subset_id_cache = array();
    public static $subsets_cache = array();
    public static $subset_panels_cache = array();
    public static $proof_group_milestone_cache = array();
    public static $group_cps_cache = array();
    public static $shipped_to_cache = array();
    public static $project_milestones_cache = array();
    public static $getSubsetR1ReturnedStatus_cache = array();
    public static $getSubsetR1PostedStatus_cache = array();
    public static $getR2PostedStatus_cache = array();
    public static $getR2ReturnedStatus_cache = array();
    public static $getImposedR1PostedStatus_cache = array();
    public static $milestone_response_cache = array();
    public static $subset_status_cache = array();
    public static $board_status_cache = array();
    public static $subset_board_status_cache = array();
    public static $subset_board_numbers_map = array();
    public static $dash_status_fetched_projects = array();
    public static $dashboard_subset_status_cache = array();
    public static $dashboard_board_status_cache = array();

    public static $imposed_presatisfied_str = "Front - 100% | Back - 100% - Imposition posted satisfies milestone:100";

    public static $subsetsClass = null;
    public static $projectsClass = null;
    public static $proofGroupMilestoneNotesClass = null;
    public static $subsetPanelsClass = null;
    public static $proofGroupMilestonesClass = null;
    public static $projectMilestonesClass = null;
    public static $filesToPrinterMilestoneId = null;
    public static $proofGroupDetailsForFilesToPrinter = array();
    public static $is_set_milestone_cache = array();
    public static $resolution_milestone_cache = array();
    public static $proj_milestone_id_cache = array();
    public static $examined_groups_ps_container = array();
    public static $allVariableTypes = null;

    public static $auto_satisfied_subsets = array();

    public static $R1_returned_all_approved_status_cache = array();
    public static $projects_cache = array();
    public static $subsets_in_boards = array();

    public static $proof_milestone_round_map = array(
        'calculateR1ProofPostedMilestone' => 1,
        'calculateR1ProofReturnedMilestone' => 1,
        'calculateR2ProofPostedMilestone' => 2,
        'calculateR2ProofReturnedMilestone' => 2
    );

    public static function reset_level_cache_vars()
    {
        self::$group_cps_cache = array();
        self::$subset_panels_by_subset_id_cache = array();
        self::$subsets_cache = array();
        self::$dashboard_subset_status_cache = array();
        self::$dashboard_board_status_cache = array();
        self::$R1_returned_all_approved_status_cache = array();
        self::$getSubsetR1ReturnedStatus_cache = array();
        self::$getSubsetR1PostedStatus_cache = array();
        self::$getR2PostedStatus_cache = array();
        self::$getImposedR1PostedStatus_cache = array();
        self::$subset_panels_cache = array();
        self::$proof_group_milestone_cache = array();
        self::$shipped_to_cache = array();
        self::$project_milestones_cache = array();
        self::$getR2ReturnedStatus_cache = array();
        //self::$milestone_response_cache = array();
        self::$subset_status_cache = array();
        self::$board_status_cache = array();
        self::$subset_board_status_cache = array();
        self::$proofGroupDetailsForFilesToPrinter = array();
        self::$is_set_milestone_cache = array();
        self::$resolution_milestone_cache = array();
        self::$proj_milestone_id_cache = array();
        self::$examined_groups_ps_container = array();
        self::$auto_satisfied_subsets = array();
        self::$projects_cache = array();
        self::$subsets_in_boards = array();

        CardPanelSide::$cps_cache = array();
        CardPanelSide::$_getAllCardPanelSidesGroupCache = array();
    }

    public static function gSubsetsClass()
    {
        if (!self::$subsetsClass) {
            self::$subsetsClass = new Subsets();
        }

        return self::$subsetsClass;
    }

    public static function gProjectsClass()
    {
        if (!self::$projectsClass) {
            self::$projectsClass = new Projects();
        }

        return self::$projectsClass;
    }

    public static function gSubsetPanelsClass()
    {
        if (!self::$subsetPanelsClass) {
            self::$subsetPanelsClass = new SubsetPanels();
        }

        return self::$subsetPanelsClass;
    }

    public static function gSubsetIsDnc($subset)
    {
        return $subset->all_dnc();
    }

    public static function gProofGroupMilestoneClass()
    {
        if (!self::$proofGroupMilestonesClass) {
            self::$proofGroupMilestonesClass = new Proofgroupmilestones();
        }

        return self::$proofGroupMilestonesClass;
    }

    public static function gDashboardSubsetStatus($subset_id)
    {
        if (!isset(self::$dashboard_subset_status_cache[$subset_id])) {
            $res_img = mysql_query("SELECT ss.*
                                    FROM subset_status ss
                                    WHERE
                                        ss.subset_id={$subset_id}");

            self::$dashboard_subset_status_cache[$subset_id] = mysql_fetch_assoc($res_img);
        }

        return self::$dashboard_subset_status_cache[$subset_id];
    }

    public static function gDashboardBoardStatus($project_id, $board)
    {
        $unq = "{$project_id}_{$board}";

        if (!isset(self::$dashboard_board_status_cache[$unq])) {
            $res_img = mysql_query("SELECT ss.*
                                    FROM board_status ss
                                    WHERE
                                        ss.project_id={$project_id}
                                        AND ss.board={$board}");

            self::$dashboard_board_status_cache[$unq] = mysql_fetch_assoc($res_img);
        }

        return self::$dashboard_board_status_cache[$unq];
    }

    public static function gProjectMilestoneByProjectAndMilestone($project_id, $milestone_id)
    {
        if (!self::$projectMilestonesClass)
            self::$projectMilestonesClass = new ProjectMilestones();

        $unq_str = "projectmilestone_{$project_id}_{$milestone_id}";

        if (isset(self::$project_milestones_cache[$unq_str]))
            return self::$project_milestones_cache[$unq_str];

        self::$project_milestones_cache[$unq_str] = self::$projectMilestonesClass->fetchByProjectAndMilestoneId($project_id, $milestone_id);
        return self::$project_milestones_cache[$unq_str];
    }

    public static function gProofGroupMilestoneBySubsetAndProjectMilestone($project_milestone_id, $subset_id, $type = 'subset')
    {
        $unq_str = "{$type}_{$project_milestone_id}_{$subset_id}";

        if (isset(self::$proof_group_milestone_cache[$unq_str])) {
            return self::$proof_group_milestone_cache[$unq_str];
        }

        $proofGroupMIlestoneClass = self::gProofGroupMilestoneClass();

        if ($type === 'subset') {
            $proofgroup_details = $proofGroupMIlestoneClass->fetchByMilestoneAndSubset($project_milestone_id, $subset_id);
        } else if ($type === 'subset_board') {
            $split = explode("_", $subset_id);

            if (count($split) === 2) {
                $subset_id = $split[0];
                $boardNumber = $split[1];

                $proofgroup_details = $proofGroupMIlestoneClass->fetchByMilestoneSubsetAndBoard($project_milestone_id, $subset_id, $boardNumber);
            }
        } else {
            $proofgroup_details = $proofGroupMIlestoneClass->fetchByMilestoneAndBoard($project_milestone_id, $subset_id);
        }

        self::$proof_group_milestone_cache[$unq_str] = $proofgroup_details;
        return $proofgroup_details;
    }

    /**
     * @param int $id
     * @return Subset
     */
    public static function gSubsetById($id)
    {
        if (isset(self::$subsets_cache[$id]))
            return self::$subsets_cache[$id];

        self::gSubsetsClass();

        $subset = self::$subsetsClass->fetchById($id);

        self::$subsets_cache[$id] = $subset;
        return $subset;
    }

    public static function gProject($id)
    {
        if (isset(self::$projects_cache[$id]))
            return self::$projects_cache[$id];

        self::gProjectsClass();

        $project = self::$projectsClass->fetchById($id);

        self::$projects_cache[$id] = $project;
        return $project;
    }

    public static function gSubsetPanelById($id)
    {
        if (isset(self::$subset_panels_cache[$id]))
            return self::$subset_panels_cache[$id];

        self::gSubsetPanelsClass();

        $subset_panel = self::$subsetPanelsClass->fetchById($id);

        self::$subset_panels_cache[$id] = $subset_panel;
        return $subset_panel;
    }

    public static function gGroupPanels($type, $unq_id, $panel_code, $side)
    {
        $unq_group_str = "{$type}_{$unq_id}_{$panel_code}_{$side}";

        if (isset(self::$group_cps_cache[$unq_group_str])) {
            $group_card_panels = self::$group_cps_cache[$unq_group_str];
        } else {
            $group_card_panels = CardPanelSide::get_all_card_panel_sides_group(
                $type, $unq_id, $panel_code, $side, null, true
            );

            self::$group_cps_cache[$unq_group_str] = $group_card_panels;
        }

        return $group_card_panels;
    }

    public static function gSubsetPanelsBySubsetId($subset_id)
    {
        if (isset(self::$subset_panels_by_subset_id_cache[$subset_id])) {
            return self::$subset_panels_by_subset_id_cache[$subset_id];
        }

        if (!self::$subsetPanelsClass) {
            self::$subsetPanelsClass = new SubsetPanels();
        }

        $subsetPanels = self::$subsetPanelsClass->fetchPanelsBySubsetId($subset_id);

        self::$subset_panels_by_subset_id_cache[$subset_id] = $subsetPanels;
        return $subsetPanels;
    }

    public static function gBasicCardType($id)
    {
        if (isset(self::$basic_card_types_cache[$id]))
            return self::$basic_card_types_cache[$id];

        $card_type_result = mysql_query("SELECT * FROM basic_card_types WHERE id={$id}");
        $card_type_data = mysql_fetch_assoc($card_type_result);

        self::$basic_card_types_cache[$id] = $card_type_data;
        return $card_type_data;
    }

    public static function set_auto_satisfied($subset)
    {
        self::$auto_satisfied_subsets[$subset->id] = true;
    }

    public static function check_auto_satisfied($subset)
    {
        if (!($subset instanceof Subset)) {
            $subset = self::gSubsetById($subset);
        }

        if (isset(self::$auto_satisfied_subsets[$subset->id])) {
            return true;
        }

        $is_auto_satisfied = false;

        if (self::gSubsetIsDnc($subset)) {
            $is_auto_satisfied = true;
        }

        if ($is_auto_satisfied) {
            self::set_auto_satisfied($subset);
            return true;
        }

        return false;
    }

    public static function get_message_link($proof_group_milestone)
    {
        if (!self::$proofGroupMilestoneNotesClass) {
            self::$proofGroupMilestoneNotesClass = new ProofGroupMilestoneNotes();
        }

        if (self::$proofGroupMilestoneNotesClass->proofgroupMilestoneHasNote($proof_group_milestone['id'])) {
            return " <img src='../images/comment.png' id='openpgmessages_{$proof_group_milestone['id']}' class='open_message message_opened'/>";
        }

        return '';
    }

    public static function get_star_link($proof_group_milestone)
    {
        $proof_group_milestone->setStarredFromSubset();
        if ($proof_group_milestone['star']) {
            $starredFromSub = ($proof_group_milestone->starredFromSubset) ? 'pg_starred_sub' : '';
            return " <img src='../Messaging/images/on_star.png' id='starpgid_{$proof_group_milestone['id']}' class='pg_star pg_starred {$starredFromSub}'/>";
        }

        return " <img src='../Messaging/images/off_star.gif' id='starpgid_{$proof_group_milestone['id']}' class='pg_star'/>";
    }

    public static function g_proj_sched_title($pgm, $usersClass, $default = '')
    {
        if (!empty($pgm["actual_date"]) && !empty($pgm['manual_set_by'])) {
            $user_satisfied_manually = $usersClass->fetchById($pgm['manual_set_by']);
            $date_manually_set = date("m-d-y", strtotime($pgm['actual_date_set_dt']));
            $user_sat = ($user_satisfied_manually) ? $user_satisfied_manually->getFirstInitialLastName() : 'System';
            return "Milestone satisfied manually by {$user_sat} on {$date_manually_set}";
        }

        return $default;
    }

    public static function get_estimated_date_previous_label($estimated_date_previous)
    {
        if (empty($estimated_date_previous)) {
            return '';
        }

        $prev_format = date("m/d/Y", strtotime($estimated_date_previous));

        return "
            <img src='../images/previous_back.png' title='This estimated date was previous set to: {$prev_format}' class='estimated_date_previous_img'/>
        ";
    }

    public static function getSubsetBoardNumbers($subsetId)
    {
        if (isset(self::$subset_board_numbers_map[$subsetId])) {
            return self::$subset_board_numbers_map[$subsetId];
        }

        $boardNumbers = Subset::getBoardNumbersForSubsetId($subsetId);
        self::$subset_board_numbers_map[$subsetId] = $boardNumbers;
        return $boardNumbers;
    }

    public static function getSubsetBoardNumbersWithSchedule($subsetId)
    {
        $boardNumbers = array();

        $res = mysql_query(
            "SELECT distinct cp.board
            FROM cards ca 
            INNER JOIN card_panels cp ON ca.id = cp.card_id 
                                             AND cp.board <> 0
            INNER JOIN proofgroup_milestones pgm ON ca.subset_id = pgm.subset_id 
                                                        AND cp.board = pgm.board_number
                                                        AND pgm.applicable
                                                        AND pgm.estimated_date IS NOT NULL
            WHERE
                ca.subset_id = {$subsetId}
                AND ca.active = 1
            ORDER BY cp.board");

        while ($row = mysql_fetch_assoc($res)) {
            $boardNumbers[] = $row['board'];
        }

        return $boardNumbers;
    }

    public static function getProjectScheduleStatus($vals = array(), $forceSpecificBoard = null, $runNoCache = false)
    {
        if (empty($vals["projectID"])) {
            return "<font color=\"#FF0000\"><b>Critical Error: Project ID is not supplied</b></font>";
        }

        $project_id = $vals["projectID"];
        $subset_id_limit = null;
        $subsetsClass = self::gSubsetsClass();
        $projectMilestonesClass = new ProjectMilestones();
        $milestonesClass = new Milestones();
        $componentsClass = new Components();
        $cardsClass = new Cards();
        $UsersTable = new Users();
        $boardsT = new ProjectBoards();

        if (isset($vals['subsetID']) && !empty($vals['subsetID'])) {
            $subset_id_limit = $vals['subsetID'];
            $subset_id_limit_object = $subsetsClass->fetchById($subset_id_limit);
        }

        $user_id_req = 0;

        if (isset($_SESSION['Login']['UserID'])) {
            $user_id_req = $_SESSION["Login"]["UserID"];
        }

        $response = "";
        $milestone_array = array();
        $row_no = 1;
        $projectMilestones = $projectMilestonesClass->fetchByProjectId($project_id);

        if (count($projectMilestones) === 0) {
            return "<font color=\"#FF0000\"><b>Milestones are not defined for selected project<br>Please define milestones for project first</b></font>";
        }

        if (!isset(self::$dash_status_fetched_projects[$project_id])) {
            self::get_dashboard_status($project_id, $runNoCache);
        }

        foreach ($projectMilestones as $projectMilestone) {
            $milestone_details = $milestonesClass->fetchById($projectMilestone["milestone_id"]);
            $milestone_array[$milestone_details["id"]] = $milestone_details["name"];
        }

        $response .= "<table class=\"tableWithFloatingHeader\" id=\"anyid\">";
        $response .= "<thead><tr><th class='subset_board_heading'>Subset/Board</th>";

        foreach ($milestone_array as $milestone_name) {
            $extra_th_classes = '';
            $extra_th_classes .= strtolower(str_replace(' ', '', $milestone_name));

            if (trim($milestone_name) === 'Design Master Upload') {
                $response .= "<th class='' align=\"center\" title='Final Approval (design schedule)'>Final Approval</th>";
                $response .= "<th class='' align=\"center\" title='Design Packets Complete (design schedule)'>Design Packets Complete</th>";
                $response .= "<th class='' align=\"center\" title='Designs Dropped For Mastering (design schedule)'>Designs Dropped</th>";
            }

            $response .= "<th class='milestone_heading {$extra_th_classes}' align=\"center\">" . $milestone_name . "</th>";
        }

        $response .= "<th class='completion_td'></th>";
        $response .= "</tr></thead><tbody>";

        if ($subset_id_limit && $subset_id_limit_object) {
            $components = array();
            $components[] = $componentsClass->fetchById($subset_id_limit_object->component_id);
        } else {
            $components = $componentsClass->fetchByProject($project_id, "name");
        }

        $allBoardNumbers = array();

        /**
         * @var Subset[] $subsets
         */

        foreach ($components as $component) {
            if ($subset_id_limit && $subset_id_limit_object) {
                $subsets = array();
                $subsets[] = $subset_id_limit_object;
            } else {
                $subsets = $subsetsClass->fetchByComponent($component->id, "name", true);
            }

            if (count($subsets) > 0) {
                foreach ($subsets as $subset) {
                    if (!$subset_id_limit && $subset->all_dnc()) {
                        continue; // all DNC subsets should not display in schedule
                    }

                    $boardNumbers = null;

                    if ($subset->proof_by_board) {
                        $boardNumbers = self::getSubsetBoardNumbers($subset->id);
                    }

                    $cards = $cardsClass->fetchBySubset($subset->id, TRUE, TRUE);
                    $row_classes = 'subset_row ';

                    if ($subset->isMasterMulti()) {
                        $row_classes .= 'is_master_multi_subset_row ';
                    }

                    $response .= "<tr id=\"row_" . $row_no . "\" class='{$row_classes}'>";

                    if ($subset->schedule_star) {
                        $subStarLoc = '../Messaging/images/on_star.png';
                        $subStarOnClass = 'sub_star_on';
                    } else {
                        $subStarLoc = '../Messaging/images/off_star.gif';
                        $subStarOnClass = '';
                    }

                    $response .= "<td><img src='{$subStarLoc}' class='sub_star {$subStarOnClass}' id='substarid_{$subset->id}'/><a target=\"_blank\" href=\"" . URL_APPLICATION_BASE . "Dashboard/DashSubsetDetails.php?subsetId=" . $subset->id . "\">" . $subset->name . " (" . count($cards) . ")</a></td>";
                    foreach ($milestone_array as $milestone_id => $milestone_name) {
                        $result = "";
                        $temp_date = "";
                        $milestone_details = $milestonesClass->fetchById($milestone_id);
                        $project_milestone_details = self::gProjectMilestoneByProjectAndMilestone($project_id, $milestone_id);
                        $proofgroup_details = self::gProofGroupMilestoneBySubsetAndProjectMilestone($project_milestone_details["id"], $subset->id);

                        if ($milestone_details['system_name'] === 'dm_up') {
                            foreach (array('design_final_approval_due_at', 'engineering_meeting_due_at', 'design_dropped_for_mastering_due_at') as $designTaskName) {
                                $designTask = new DesignTask($subset, $designTaskName);
                                $response .= "<td align=\"center\">{$designTask->get_display_date_HTML()}</td>";
                            }
                        }

                        if ($proofgroup_details && $proofgroup_details->isManuallySet()) {
                            $tdManualSetClass = 'pgm_manually_set';
                        } else {
                            $tdManualSetClass = '';
                        }

                        if (self::check_auto_satisfied($subset)) {
                            $response .= "<td id='pgmtrack_{$proofgroup_details['id']}' align=\"center\" title=\"" . self::g_proj_sched_title($proofgroup_details, $UsersTable, 'Milestone not applicable') . "\" class='milestone_td {$tdManualSetClass}'>00/00/00</td>";
                        } else if ($proofgroup_details["applicable"]) {
                            if (empty($milestone_details["resolution_method"])) {
                                $result = "Resolution method is not defined";
                                $date_line = "00/00/00 !";
                            } else {
                                if (!empty($proofgroup_details["actual_date"])) {
                                    self::set_satisfy_condition_for_actually_set($milestone_details, 'subset', $project_id, $subset->id);
                                    $exploded_date = explode("-", $proofgroup_details["actual_date"]);
                                    $date_line = "<font class=\"achieved\">" . $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2) . "</font>";
                                    $exploded_expected_date = explode("-", $proofgroup_details["estimated_date"]);
                                    $actual_timestamp = strtotime($proofgroup_details["actual_date"]);
                                    $expected_timestamp = strtotime($proofgroup_details["estimated_date"]);
                                    $days = round((($expected_timestamp - $actual_timestamp) / 60 / 60 / 24));

                                    if (count($exploded_expected_date) === 3) {
                                        $temp_date = $exploded_expected_date[1] . "/" . $exploded_expected_date[2] . "/" . substr($exploded_expected_date[0], 2, 2);
                                    }

                                    $result = "Target Date - " . $temp_date . " | " . $days . " Days | Front - 100% | Back - 100%";
                                } else {
                                    if ($milestone_details["resolution_method"] === 'calculateFilesToPrinterMilestone') {
                                        $result = self::calculateFilesToPrinterMilestone($project_id, $subset->id, 'subset', false, $proofgroup_details);
                                    } else {
                                        $result = self::$milestone_details["resolution_method"]($project_id, $subset->id, 'subset');
                                    }

                                    if (self::is_result_complete($result)) {
                                        self::set_pgm_complete($proofgroup_details, $result);
                                        self::set_satisfy_condition_for_actually_set($milestone_details, 'subset', $project_id, $subset->id);
                                    }

                                    $exploded_result = explode(":", trim($result));
                                    $today = strtotime(date("Y-m-d"));
                                    $expected_date = strtotime($proofgroup_details["estimated_date"]);
                                    $class = "default_text";

                                    if ($today > $expected_date) {
                                        $class = "past_due";
                                    }

                                    $threshold = $milestone_details["threshold"];

                                    if (substr($milestone_details['system_name'], 0, 2) === 'r2') {
                                        $threshold = 100;
                                    }

                                    if (isset($exploded_result[1]) && $exploded_result[1] >= $threshold) {
                                        $proofgroup_details['actual_date'] = date("Y-m-d");
                                        $proofgroup_details['actual_date_set_at'] = date("Y-m-d H:i:s");
                                        $proofgroup_details['updated_by'] = $user_id_req;
                                        $proofgroup_details->save();
                                        $date_line = "<font class=\"achieved\" >" . date("m/d/y") . "</font>";
                                        $temp_date = date("m/d/y");
                                        $class = "achieved";
                                    } else {
                                        $temp_date = "";
                                        $exploded_date = explode("-", $proofgroup_details["estimated_date"]);

                                        if (count($exploded_date) === 3) {
                                            $temp_date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                                        }

                                        $date_line = "<font class=\"" . $class . "\">" . $temp_date . "</font>" . self::get_message_link($proofgroup_details) . self::get_estimated_date_previous_label($proofgroup_details['estimated_date_previous']);
                                    }

                                    $result = "Target Date - " . $temp_date . " | " . $exploded_result[0];
                                }
                            }

                            $response .= "<td id='pgmtrack_{$proofgroup_details['id']}' align=\"center\" title=\"" . self::g_proj_sched_title($proofgroup_details, $UsersTable, $result) . "\" class='milestone_td {$tdManualSetClass}'>" . $date_line . "</td>";
                        } else {
                            $response .= "<td id='pgmtrack_{$proofgroup_details['id']}' align=\"center\" title=\"" . self::g_proj_sched_title($proofgroup_details, $UsersTable, 'Milestone not applicable') . "\" class='milestone_td {$tdManualSetClass}'>00/00/00</td>";
                        }
                    }

                    $response .= "<td class='completion_td'>0</td>";
                    $response .= "</tr>";
                    $row_no++;

                    if ($boardNumbers && count($boardNumbers)) {
                        foreach ($boardNumbers as $boardNumForSub) {
                            if ($forceSpecificBoard && $forceSpecificBoard != $boardNumForSub) {
                                continue; // only refresh the board that was requested
                            }

                            if (!in_array($boardNumForSub, $allBoardNumbers, true)) {
                                $allBoardNumbers[] = $boardNumForSub;
                            }

                            $subsetBoardConcatId = "{$subset->id}_{$boardNumForSub}";
                            $projectBoard = $boardsT->fetchByProjectIdAndBoard($project_id, $boardNumForSub);

                            $select = $cardsClass->getAdapter()->select()
                                ->from('cards', array('no_of_cards' => 'count(*)'))
                                ->join('card_panels', 'cards.id=card_panels.card_id', array())
                                ->join('subsets', 'subsets.id=cards.subset_id', array())
                                ->join('components', 'components.id=subsets.component_id', array())
                                ->join('projects', 'projects.id=components.project_id', array())
                                ->where('projects.id = ?', $project_id)
                                ->where('subsets.id = ?', $subset->id)
                                ->where('card_panels.board = ?', $boardNumForSub);

                            $results = $cardsClass->getAdapter()->fetchAll($select);
                            $board_name = "{$subset->name} - Board {$boardNumForSub}";
                            $board_name_query = "SELECT alias FROM board_status WHERE project_id=" . $project_id . " AND board=" . $boardNumForSub;
                            $alias_resultset = mysql_query($board_name_query);

                            if (mysql_num_rows($alias_resultset) > 0) {
                                $alias_data_set = mysql_fetch_array($alias_resultset);

                                if ($alias_data_set["alias"] != "") {
                                    $board_name = "{$board_name} - " . ucwords($alias_data_set["alias"]);
                                }
                            }

                            $boardResponse = "<tr id=\"row_" . $row_no . "\" class='subset_board_row'>";

                            if ($projectBoard && $projectBoard->schedule_star) {
                                $subStarLoc = '../Messaging/images/on_star.png';
                                $subStarOnClass = 'sub_star_on';
                            } else {
                                $subStarLoc = '../Messaging/images/off_star.gif';
                                $subStarOnClass = '';
                            }

                            $boardStarImg = "<img src='{$subStarLoc}' class='subset_board_star {$subStarOnClass}' id='subsetboardstarid_{$project_id}_{$boardNumForSub}'/>";
                            $boardResponse .= "<td>{$boardStarImg}<a target=\"_blank\" href=\"" . URL_APPLICATION_BASE . "Dashboard/DashSubsetDetails.php?boardId=" . $boardNumForSub . "&projectId=" . $project_id . "&showByBoard=1\">" . $board_name . " (" . $results[0]["no_of_cards"] . ")</a></td>";
                            $hasAtLeastOneDateEstimated = false;

                            foreach ($milestone_array as $milestone_id => $milestone_name) {
                                $result = "";
                                $temp_date = "";
                                $milestone_details = $milestonesClass->fetchById($milestone_id);
                                $project_milestone_details = self::gProjectMilestoneByProjectAndMilestone($project_id, $milestone_id);
                                $proofgroup_details = self::gProofGroupMilestoneBySubsetAndProjectMilestone($project_milestone_details["id"], $subsetBoardConcatId, 'subset_board');

                                if ($milestone_details['system_name'] === 'dm_up') {
                                    $boardResponse .= "<td align=\"center\"></td>"; // design schedule final approval. not required for boards.
                                    $boardResponse .= "<td align=\"center\"></td>"; // design schedule engineering meeting. not required for boards.
                                    $boardResponse .= "<td align=\"center\"></td>"; // design schedule designs dropped. not required for boards.
                                }

                                if ($proofgroup_details && $proofgroup_details->isManuallySet()) {
                                    $tdManualSetClass = 'pgm_manually_set';
                                } else {
                                    $tdManualSetClass = '';
                                }

                                if ($proofgroup_details && $proofgroup_details["applicable"]) {
                                    if (empty($milestone_details["resolution_method"])) {
                                        $result = "Resolution method is not defined";
                                        $date_line = "00/00/00 !";
                                    } else {
                                        if (!empty($proofgroup_details["estimated_date"])) {
                                            $hasAtLeastOneDateEstimated = true;
                                        }

                                        if (!empty($proofgroup_details["actual_date"])) {
                                            self::set_satisfy_condition_for_actually_set($milestone_details, 'subset_board', $project_id, $subsetBoardConcatId);
                                            $exploded_date = explode("-", $proofgroup_details["actual_date"]);
                                            $date_line = "<font class=\"achieved\">" . $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2) . "</font>";
                                            $exploded_expected_date = explode("-", $proofgroup_details["estimated_date"]);
                                            $actual_timestamp = strtotime($proofgroup_details["actual_date"]);
                                            $expected_timestamp = strtotime($proofgroup_details["estimated_date"]);
                                            $days = round((($expected_timestamp - $actual_timestamp) / 60 / 60 / 24));

                                            if (count($exploded_expected_date) === 3) {
                                                $temp_date = $exploded_expected_date[1] . "/" . $exploded_expected_date[2] . "/" . substr($exploded_expected_date[0], 2, 2);
                                            }

                                            $result = "Target Date - " . $temp_date . " | " . $days . " Days | Front - 100% | Back - 100%";
                                        } else {
                                            if ($milestone_details["resolution_method"] === 'calculateFilesToPrinterMilestone') {
                                                $result = MilestoneResolutionFunctions::calculateFilesToPrinterMilestone($project_id, $subsetBoardConcatId, 'subset_board', false, $proofgroup_details);
                                            } else {
                                                $result = MilestoneResolutionFunctions::$milestone_details["resolution_method"]($project_id, $subsetBoardConcatId, 'subset_board');
                                            }

                                            if (self::is_result_complete($result)) {
                                                self::set_pgm_complete($proofgroup_details, $result);
                                                self::set_satisfy_condition_for_actually_set($milestone_details, 'subset_board', $project_id, $subsetBoardConcatId);
                                            }

                                            $exploded_result = explode(":", trim($result));
                                            $today = strtotime(date("Y-m-d"));
                                            $expected_date = strtotime($proofgroup_details["estimated_date"]);
                                            $class = "default_text";

                                            if ($today > $expected_date) {
                                                $class = "past_due";
                                            }

                                            $threshold = $milestone_details["threshold"];

                                            if (substr($milestone_details['system_name'], 0, 2) === 'r2') {
                                                $threshold = 100;
                                            }

                                            if (isset($exploded_result[1]) && $exploded_result[1] >= $threshold) {
                                                $data_array = array(
                                                    "actual_date" => date("Y-m-d"),
                                                    "actual_date_set_at" => date("Y-m-d H:i:s"),
                                                    "updated_by" => $user_id_req
                                                );

                                                $proofgroup_details->setFromArray($data_array);
                                                $proofgroup_details->save();
                                                $date_line = "<font class=\"achieved\" >" . date("m/d/y") . "</font>";
                                                $temp_date = date("m/d/y");
                                            } else {
                                                $temp_date = "";
                                                $exploded_date = explode("-", $proofgroup_details["estimated_date"]);

                                                if (count($exploded_date) === 3) {
                                                    $temp_date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                                                }

                                                $date_line = "<font class=\"" . $class . "\">" . $temp_date . "</font>" . self::get_message_link($proofgroup_details) . self::get_estimated_date_previous_label($proofgroup_details['estimated_date_previous']);
                                            }

                                            $result = "Target Date - " . $temp_date . " | " . $exploded_result[0];
                                        }
                                    }

                                    $boardResponse .= "<td id='pgmtrack_{$proofgroup_details['id']}' align=\"center\" title=\"" . self::g_proj_sched_title($proofgroup_details, $UsersTable, $result) . "\" class='milestone_td {$tdManualSetClass}'>" . $date_line . "</td>";
                                } else if (!$proofgroup_details) {
                                    $boardResponse .= "<td id='' align=\"center\" title=\"\" class='milestone_td {$tdManualSetClass}'></td>";
                                } else if (!$proofgroup_details['applicable']) {
                                    $boardResponse .= "<td id='pgmtrack_{$proofgroup_details['id']}' align=\"center\" title=\"" . self::g_proj_sched_title($proofgroup_details, $UsersTable, 'Milestone not applicable') . "\" class='milestone_td {$tdManualSetClass}'>00/00/00</td>";
                                }
                            }

                            $boardResponse .= "<td class='completion_td'>0</td>";
                            $boardResponse .= "</tr>";

                            if ($hasAtLeastOneDateEstimated) {
                                $response .= $boardResponse;
                                $row_no++;
                            }
                        }
                    }
                }
            }
        }


        if (count($allBoardNumbers)) {
            $boardsT = new ProjectBoards();

            foreach ($allBoardNumbers as $board_no) {
                if ($forceSpecificBoard && $forceSpecificBoard != $board_no) {
                    continue; // only refresh the board that was requested
                }

                // only check the old school version of scheduling boards by themselves if they've already previously been scheduled
                // otherwise they should schedule the subset or the subset-board combo
                $boardSchedAlreadyExistsRes = mysql_query("SELECT pgm.id 
                                        FROM project_milestones pm
                                        INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                        WHERE pm.project_id = {$project_id} 
                                          AND pgm.board_number = {$board_no} 
                                          AND pgm.subset_id IS NULL
                                          AND pgm.applicable
                                          AND pgm.estimated_date IS NOT NULL
                                        LIMIT 1");

                if (!mysql_num_rows($boardSchedAlreadyExistsRes)) {
                    continue;
                }

                $projectBoard = $boardsT->fetchByProjectIdAndBoard($project_id, $board_no);

                $select = $cardsClass->getAdapter()->select()
                    ->from('cards', array('no_of_cards' => 'count(*)'))
                    ->join('card_panels', 'cards.id=card_panels.card_id', array())
                    ->join('subsets', 'subsets.id=cards.subset_id', array())
                    ->join('components', 'components.id=subsets.component_id', array())
                    ->join('projects', 'projects.id=components.project_id', array())
                    ->where('projects.id = ?', $project_id)
                    ->where('card_panels.board = ?', $board_no);

                $results = $cardsClass->getAdapter()->fetchAll($select);
                $board_name = "Board " . $board_no;
                $board_name_query = "SELECT alias FROM board_status WHERE project_id=" . $project_id . " AND board=" . $board_no;
                $alias_resultset = mysql_query($board_name_query);

                if (mysql_num_rows($alias_resultset) > 0) {
                    $alias_data_set = mysql_fetch_array($alias_resultset);
                    if ($alias_data_set["alias"] != "") {
                        $board_name = ucwords($alias_data_set["alias"]) . " - Board " . $board_no;
                    }
                }

                $oldBoardResponse = "<tr id=\"row_" . $row_no . "\" class='board_row'>";

                if ($projectBoard && $projectBoard->schedule_star) {
                    $subStarLoc = '../Messaging/images/on_star.png';
                    $subStarOnClass = 'sub_star_on';
                } else {
                    $subStarLoc = '../Messaging/images/off_star.gif';
                    $subStarOnClass = '';
                }

                $boardStarImg = "<img src='{$subStarLoc}' class='board_star {$subStarOnClass}' id='boardstarid_{$project_id}_{$board_no}'/>";
                $oldBoardResponse .= "<td>{$boardStarImg}<a target=\"_blank\" href=\"" . URL_APPLICATION_BASE . "Dashboard/DashSubsetDetails.php?boardId=" . $board_no . "&projectId=" . $project_id . "&showByBoard=1\">" . $board_name . " (" . $results[0]["no_of_cards"] . ")</a></td>";
                $oldBoardHasAtLeastOneDateEstimated = false;

                foreach ($milestone_array as $milestone_id => $milestone_name) {
                    $result = "";
                    $temp_date = "";
                    $milestone_details = $milestonesClass->fetchById($milestone_id);
                    $project_milestone_details = self::gProjectMilestoneByProjectAndMilestone($project_id, $milestone_id);
                    $proofgroup_details = self::gProofGroupMilestoneBySubsetAndProjectMilestone($project_milestone_details["id"], $board_no, 'board');

                    if ($milestone_details['system_name'] === 'dm_up') {
                        $oldBoardResponse .= "<td align=\"center\"></td>"; // design schedule final approval. not required for boards.
                        $oldBoardResponse .= "<td align=\"center\"></td>"; // design schedule engineering meeting. not required for boards.
                        $oldBoardResponse .= "<td align=\"center\"></td>"; // design schedule designs dropped. not required for boards.
                    }

                    if ($proofgroup_details && $proofgroup_details->isManuallySet()) {
                        $tdManualSetClass = 'pgm_manually_set';
                    } else {
                        $tdManualSetClass = '';
                    }

                    if ($proofgroup_details["applicable"]) {
                        if (empty($milestone_details["resolution_method"])) {
                            $result = "Resolution method is not defined";
                            $date_line = "00/00/00 !";
                        } else {
                            if (!empty($proofgroup_details["estimated_date"])) {
                                $oldBoardHasAtLeastOneDateEstimated = true;
                            }

                            if (!empty($proofgroup_details["actual_date"])) {
                                self::set_satisfy_condition_for_actually_set($milestone_details, 'board', $project_id, $board_no);
                                $temp_date = "";
                                $exploded_date = explode("-", $proofgroup_details["actual_date"]);
                                $date_line = "<font class=\"achieved\">" . $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2) . "</font>";
                                $exploded_expected_date = explode("-", $proofgroup_details["estimated_date"]);
                                $actual_timestamp = strtotime($proofgroup_details["actual_date"]);
                                $expected_timestamp = strtotime($proofgroup_details["estimated_date"]);
                                $days = round((($expected_timestamp - $actual_timestamp) / 60 / 60 / 24));

                                if (count($exploded_expected_date) === 3) {
                                    $temp_date = $exploded_expected_date[1] . "/" . $exploded_expected_date[2] . "/" . substr($exploded_expected_date[0], 2, 2);
                                }

                                $result = "Target Date - " . $temp_date . " | " . $days . " Days | Front - 100% | Back - 100%";
                            } else {
                                if ($milestone_details["resolution_method"] === 'calculateFilesToPrinterMilestone') {
                                    $result = MilestoneResolutionFunctions::calculateFilesToPrinterMilestone($project_id, $board_no, 'board', false, $proofgroup_details);
                                } else {
                                    $result = MilestoneResolutionFunctions::$milestone_details["resolution_method"]($project_id, $board_no, 'board');
                                }

                                if (self::is_result_complete($result)) {
                                    self::set_pgm_complete($proofgroup_details, $result);
                                    self::set_satisfy_condition_for_actually_set($milestone_details, 'board', $project_id, $board_no);
                                }

                                $exploded_result = explode(":", trim($result));
                                $today = strtotime(date("Y-m-d"));
                                $expected_date = strtotime($proofgroup_details["estimated_date"]);
                                $class = "default_text";
                                if ($today > $expected_date) {
                                    $class = "past_due";
                                }

                                $threshold = $milestone_details["threshold"];
                                if (substr($milestone_details['system_name'], 0, 2) === 'r2') {
                                    $threshold = 100;
                                }

                                if (isset($exploded_result[1]) && $exploded_result[1] >= $threshold) {
                                    $data_array = array(
                                        "actual_date" => date("Y-m-d"),
                                        "actual_date_set_at" => date("Y-m-d H:i:s"),
                                        "updated_by" => $user_id_req
                                    );
                                    $proofgroup_details->setFromArray($data_array);
                                    $proofgroup_details->save();
                                    $date_line = "<font class=\"achieved\" >" . date("m/d/y") . "</font>";
                                    $temp_date = date("m/d/y");
                                } else {
                                    $temp_date = "";
                                    $exploded_date = explode("-", $proofgroup_details["estimated_date"]);
                                    if (count($exploded_date) === 3) {
                                        $temp_date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                                    }
                                    $date_line = "<font class=\"" . $class . "\">" . $temp_date . "</font>" . self::get_message_link($proofgroup_details) . self::get_estimated_date_previous_label($proofgroup_details['estimated_date_previous']);
                                }
                                $result = "Target Date - " . $temp_date . " | " . $exploded_result[0];
                            }
                        }
                        $oldBoardResponse .= "<td id='pgmtrack_{$proofgroup_details['id']}' align=\"center\" title=\"" . self::g_proj_sched_title($proofgroup_details, $UsersTable, $result) . "\" class='milestone_td {$tdManualSetClass}'>" . $date_line . "</td>";
                    } else {
                        $oldBoardResponse .= "<td id='pgmtrack_{$proofgroup_details['id']}' align=\"center\" title=\"" . self::g_proj_sched_title($proofgroup_details, $UsersTable, 'Milestone not applicable') . "\" class='milestone_td {$tdManualSetClass}'>00/00/00</td>";
                    }
                }

                $oldBoardResponse .= "<td class='completion_td'>0</td>";
                $oldBoardResponse .= "</tr>";

                if ($oldBoardHasAtLeastOneDateEstimated) {
                    $response .= $oldBoardResponse;
                    $row_no++;
                }
            }
        }

        $response .= "</tbody></table>";
        $response .= "<fieldset><legend>Date Color Definition</legend>";
        $response .= "<b><font color=\"#008000\">Green</font> - Milestone Achieved";
        $response .= "&nbsp;&nbsp;&nbsp;&nbsp;<font color=\"#FF0000\">Red</font> - Milestone Overdue";
        $response .= "&nbsp;&nbsp;&nbsp;&nbsp;<font color=\"#000000\">Black</font> - Milestone Due Later";
        $response .= "</b></fieldset>";
        $response .= "<script type=\"text/javascript\">";
        $response .= "document.getElementById('rows').value = " . ($row_no - 1);
        $response .= "</script>";
        return $response;
    }

    public static function check_if_pre_satisfied($project_id, $subset_id, $called_for = "")
    {
        if (self::calculateFilesToPrinterMilestone($project_id, $subset_id, $called_for, true)) {
            return "Front - 100% | Back - 100% - Files to printer satisfies milestone:100";
        }

        return false;
    }

    public static function calculatePreproductionMeetingMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            return $pre_satisfied;
        }

        $unq_str = "{$called_for}_{$project_id}_{$subset_id}";

        // if R1 published is set, we don't need to check this
        if (!isset(self::$getSubsetR1PostedStatus_cache[$unq_str])) {
            self::calculateR1ProofPostedMilestone($project_id, $subset_id, $called_for);
        }

        if (self::is_result_complete(self::$getSubsetR1PostedStatus_cache[$unq_str])) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__,
                    'R1 posted satisfies Preproduction Meeting');

            return "Front - 100% | Back - 100% - R1 posted 100% satisfies Preproduction Meeting:100";
        }

        $pgMilestone = self::get_proofgroup_milestone('Preproduction Meeting', $project_id, $subset_id, $called_for);

        if ($pgMilestone && !empty($pgMilestone->actual_date)) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__);

            return "Front - 100% | Back - 100%:100";
        }

        self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
            new MilestoneResponse($project_id, $subset_id, $called_for, 0, 1, null, __FUNCTION__);

        return "Front - 0% | Back - 0%:0";
    }

    public static function calculateSubjectListMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$project_id}_{$subset_id}";
        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            return $pre_satisfied;
        }

        $subsetsClass = self::gSubsetsClass();

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str]['schedule_getSubjectListStatus'])) {
                $result = self::$subset_status_cache[$unq_str]['schedule_getSubjectListStatus'];
            } else {
                $result = $subsetsClass->getSubsetSubjectListStatus($project_id, $subset_id);
                self::$subset_status_cache[$unq_str]['schedule_getSubjectListStatus'] = $result;
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str]['schedule_getSubjectListStatus'])) {
                $result = self::$subset_board_status_cache[$unq_str]['schedule_getSubjectListStatus'];
            } else {
                $subBoardConcat = self::parseSubsetBoardId($subset_id);
                $result = $subsetsClass->getSubsetSubjectListStatus($project_id, $subBoardConcat['subset_id'], $subBoardConcat['board']);
                self::$subset_board_status_cache[$unq_str]['schedule_getSubjectListStatus'] = $result;
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str]['schedule_getSubjectListStatus'])) {
                $result = self::$board_status_cache[$unq_str]['schedule_getSubjectListStatus'];
            } else {
                $result = $subsetsClass->getBoardSubjectListStatus($project_id, $subset_id);
                self::$board_status_cache[$unq_str]['schedule_getSubjectListStatus'] = $result;
            }
        }

        return $result;
    }

    public static function calculateImageSentMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$project_id}_{$subset_id}";
        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            return $pre_satisfied;
        }

        if (self::checkIfR1AllApproved($project_id, $subset_id, $called_for)) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__,
                    'All approved satisfies image sent milestone.');

            return "Front - Front Not Required | Back - Back Not Required:100";
        }

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str]['schedule_imagesSent'])) {
                $result = self::$subset_status_cache[$unq_str]['schedule_imagesSent'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->imagesSentSubset($project_id, $subset_id);
                self::$subset_status_cache[$unq_str]['schedule_imagesSent'] = $result;
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str]['schedule_imagesSent'])) {
                $result = self::$subset_board_status_cache[$unq_str]['schedule_imagesSent'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $subBoardInfo = self::parseSubsetBoardId($subset_id);
                $result = $subsetsClass->imagesSentSubset($project_id, $subBoardInfo['subset_id'], $subBoardInfo['board']);
                self::$subset_board_status_cache[$unq_str]['schedule_imagesSent'] = $result;
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str]['schedule_imagesSent'])) {
                $result = self::$board_status_cache[$unq_str]['schedule_imagesSent'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->imagesSentBoard($project_id, $subset_id);
                self::$board_status_cache[$unq_str]['schedule_imagesSent'] = $result;
            }
        }

        return $result;
    }

    public static function calculateFrameAssignedMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$project_id}_{$subset_id}";
        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            return $pre_satisfied;
        }

        if (self::checkIfR1AllApproved($project_id, $subset_id, $called_for)) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__,
                    'R1 all approved satisfies frame assignment milestone.');

            return "Front - Front Not Required | Back - Back Not Required:100";
        }

        $displayNote = null;
        $numRequired = 0;
        $numAssigned = 0;
        $result = '';

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str]['schedule_frameAssigned'])) {
                $result = self::$subset_status_cache[$unq_str]['schedule_frameAssigned'];
            } else {
                self::checkFrameAssignedSubset($project_id, $subset_id, $displayNote, $numRequired, $numAssigned, $result);

                self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                    new MilestoneResponse($project_id, $subset_id, $called_for, $numAssigned, $numRequired, null, __FUNCTION__,
                        $displayNote);

                self::$subset_status_cache[$unq_str]['schedule_frameAssigned'] = $result;
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str]['schedule_frameAssigned'])) {
                $result = self::$subset_board_status_cache[$unq_str]['schedule_frameAssigned'];
            } else {
                $subBoardInfo = self::parseSubsetBoardId($subset_id);
                self::checkFrameAssignedSubset($project_id, $subBoardInfo['subset_id'], $displayNote, $numRequired, $numAssigned, $result);
                self::$subset_board_status_cache[$unq_str]['schedule_frameAssigned'] = $result;
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str]['schedule_frameAssigned'])) {
                $result = self::$board_status_cache[$unq_str]['schedule_frameAssigned'];
            } else {
                self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                    new MilestoneResponse($project_id, $subset_id, $called_for, 0, 1, null, __FUNCTION__,
                        'Frames assigned milestone did not exist when boards were scheduled.');

                $result = "Front - Frame assigned milestone no boards | Back - Frame assigned milestone no boards:0";
                self::$board_status_cache[$unq_str]['schedule_frameAssigned'] = $result;
            }
        }

        return $result;
    }

    protected static function checkFrameAssignedSubset($project_id, $subset_id,
                                                       &$displayNote, &$numRequired, &$numAssigned, &$result)
    {
        $ss = MilestoneResolutionFunctions::gDashboardSubsetStatus($subset_id);
        $subsetsT = MilestoneResolutionFunctions::gSubsetsClass();
        $subset = MilestoneResolutionFunctions::gSubsetById($subset_id);

        $slMilestoneComplete = MilestoneResolutionFunctions::is_result_complete(
            $subsetsT->getSubsetSubjectListStatus($project_id, $subset_id)
        );

        if ($slMilestoneComplete
            && $ss
            && $ss['dash_total_cards']
            && $subset->getNumExpected()
            && $ss['dash_total_cards'] >= $subset->getNumExpected()) {
            $numRequiredFront = 0;
            $numRequiredBack = 0;
            $numAssignedFront = 0;
            $numAssignedBack = 0;
            $subsetPanelsWithImagesRes = mysql_query("select sup.num_images_front, 
                                                                        sup.num_images_back, 
                                                                        sup.default_frame_front_vertical, 
                                                                        sup.default_frame_front_horizontal, 
                                                                        sup.default_frame_back_vertical, 
                                                                        sup.default_frame_back_horizontal
                                    from subset_panels sup 
                                    where 
                                        sup.subset_id = {$subset_id} 
                                        and (sup.num_images_front > 0 or sup.num_images_back > 0)");

            while ($rowSubsetPanelsWithImages = mysql_fetch_assoc($subsetPanelsWithImagesRes)) {
                if ($rowSubsetPanelsWithImages['num_images_front'] > 0) {
                    $numRequired++;
                    $numRequiredFront++;

                    if (!empty($rowSubsetPanelsWithImages['default_frame_front_vertical'])
                        || !empty($rowSubsetPanelsWithImages['default_frame_front_horizontal'])) {
                        $numAssigned++;
                        $numAssignedFront++;
                    }
                }

                if ($rowSubsetPanelsWithImages['num_images_back'] > 0) {
                    $numRequired++;
                    $numRequiredBack++;

                    if (!empty($rowSubsetPanelsWithImages['default_frame_back_vertical'])
                        || !empty($rowSubsetPanelsWithImages['default_frame_back_horizontal'])) {
                        $numAssigned++;
                        $numAssignedBack++;
                    }
                }
            }

            $front_percentage = 0;
            $back_percentage = 0;

            if ($numRequiredFront) {
                $front_percentage = ($numAssignedFront / $numRequiredFront) * 100;
            }

            if ($numRequiredBack) {
                $back_percentage = ($numAssignedBack / $numRequiredBack) * 100;
            }

            if ($numRequiredFront && $numRequiredBack) {
                $result = "Front - " . round($front_percentage) . "% | Back - " . round($back_percentage) . "%:" . round(($front_percentage + $back_percentage) / 2);
            } else if ($numRequiredFront && !$numRequiredBack) {
                $result = "Front - " . round($front_percentage) . "% | Back - Frames Not Required:" . round($front_percentage);
            } else if (!$numRequiredFront && $numRequiredBack) {
                $result = "Front - Frames Not Required | Back - " . round($back_percentage) . "%:" . round($back_percentage);
            } else {
                $result = "Front - No Frames Expected | Back - No Frames Expected:100";
            }
        } else {
            $numRequired = 1;
            $displayNote = 'Waiting for SL milestone completion and card totals.';
            $result = "Front - Waiting for SL | Back - Waiting for SL:0";
        }
    }

    public static function is_set_milestone($resolution_method_str, $project_id, $ident, $called_for)
    {
        $unq_str = "{$resolution_method_str}_{$called_for}_{$project_id}_{$ident}";

        if (isset(self::$is_set_milestone_cache[$unq_str])) {
            return self::$is_set_milestone_cache[$unq_str];
        }

        if (isset(self::$resolution_milestone_cache[$resolution_method_str])) {
            $milestone_row = self::$resolution_milestone_cache[$resolution_method_str];
        } else {
            $res_milestone = mysql_query("SELECT id FROM milestones WHERE `resolution_method`='{$resolution_method_str}'");
            $milestone_row = mysql_fetch_assoc($res_milestone);
            self::$resolution_milestone_cache[$resolution_method_str] = $milestone_row;
        }

        $gProjMilestoneIdUnq = "{$project_id}_{$milestone_row['id']}";

        if (isset(self::$proj_milestone_id_cache[$gProjMilestoneIdUnq])) {
            $project_milestone_row = self::$proj_milestone_id_cache[$gProjMilestoneIdUnq];
        } else {
            $res_project_milestone = mysql_query("SELECT id FROM project_milestones WHERE project_id={$project_id} AND milestone_id={$milestone_row['id']}");
            $project_milestone_row = mysql_fetch_assoc($res_project_milestone);
            self::$proj_milestone_id_cache[$gProjMilestoneIdUnq] = $project_milestone_row;
        }

        if ($project_milestone_row) {
            $proof_group_milestone = self::gProofGroupMilestoneBySubsetAndProjectMilestone($project_milestone_row['id'], $ident, $called_for);
            self::$is_set_milestone_cache[$unq_str] = (empty($proof_group_milestone['actual_date'])) ? false : true;
        } else {
            self::$is_set_milestone_cache[$unq_str] = false;
        }

        return self::$is_set_milestone_cache[$unq_str];
    }

    public static function gProofGroupDetailsForFilesToPrinter($project_id, $subset_id, $called_for = "")
    {
        if ($called_for === 'subset') {
            $unq_str = "subset_{$subset_id}";
        } else if ($called_for === 'subset_board') {
            $unq_str = "subset_board_{$project_id}_{$subset_id}";
        } else {
            $unq_str = "board_{$project_id}_{$subset_id}";
        }

        if (isset(self::$proofGroupDetailsForFilesToPrinter[$unq_str])) {
            return self::$proofGroupDetailsForFilesToPrinter[$unq_str];
        }

        if (self::$filesToPrinterMilestoneId) {
            $milestone_row = self::$filesToPrinterMilestoneId;
        } else {
            $res_milestone = mysql_query("SELECT id FROM milestones WHERE `name`='Files to Printer'");
            $milestone_row = mysql_fetch_assoc($res_milestone);
            self::$filesToPrinterMilestoneId = $milestone_row;
        }

        $res_project_milestone = mysql_query("SELECT id FROM project_milestones WHERE project_id={$project_id} AND milestone_id={$milestone_row['id']}");
        $project_milestone_row = mysql_fetch_assoc($res_project_milestone);

        self::$proofGroupDetailsForFilesToPrinter[$unq_str] = self::gProofGroupMilestoneBySubsetAndProjectMilestone($project_milestone_row['id'], $subset_id, $called_for);
        return self::$proofGroupDetailsForFilesToPrinter[$unq_str];
    }

    public static function calculateFilesToPrinterMilestone($project_id = NULL, $subset_id = NULL, $called_for = "",
                                                            $check_if_satisfied = false, $proof_group_details = null)
    {
        $subsetsClass = self::gSubsetsClass();
        $unq_str_ = "{$project_id}_{$subset_id}";

        if (!$proof_group_details) {
            $proof_group_details = self::gProofGroupDetailsForFilesToPrinter($project_id, $subset_id, $called_for);
        }

        if ($called_for === "subset") {
            $unq_str = "subset_{$subset_id}";

            if (!empty($proof_group_details['actual_date'])) {
                self::$shipped_to_cache[$unq_str] = "Front - 100% | Back - 100%:100";
            }

            if (isset(self::$shipped_to_cache[$unq_str])) {
                if ($check_if_satisfied) {
                    if (self::is_result_complete(self::$shipped_to_cache[$unq_str])) {
                        return true;
                    }

                    return false;
                }

                return self::$shipped_to_cache[$unq_str];
            }

            if (!empty(self::$subset_status_cache[$unq_str_]['schedule_getFilesToPrinter'])) {
                $result = self::$subset_status_cache[$unq_str_]['schedule_getFilesToPrinter'];
            } else {
                $result = $subsetsClass->getSubsetFilesToPrinter($subset_id, $project_id);
                self::$subset_status_cache[$unq_str_]['schedule_getFilesToPrinter'] = $result;
            }

            self::$shipped_to_cache[$unq_str] = $result;
        } else if ($called_for === "subset_board") {
            $unq_str = "subset_board_{$subset_id}";

            if (!empty($proof_group_details['actual_date'])) {
                self::$shipped_to_cache[$unq_str] = "Front - 100% | Back - 100%:100";
            }

            if (isset(self::$shipped_to_cache[$unq_str])) {
                if ($check_if_satisfied) {
                    if (self::is_result_complete(self::$shipped_to_cache[$unq_str])) {
                        return true;
                    }

                    return false;
                }

                return self::$shipped_to_cache[$unq_str];
            }

            if (!empty(self::$subset_board_status_cache[$unq_str_]['schedule_getFilesToPrinter'])) {
                $result = self::$subset_board_status_cache[$unq_str_]['schedule_getFilesToPrinter'];
            } else {
                $subBoardConcat = self::parseSubsetBoardId($subset_id);
                $result = $subsetsClass->getSubsetFilesToPrinter($subBoardConcat['subset_id'], $project_id, $subBoardConcat['board']);
                self::$subset_board_status_cache[$unq_str_]['schedule_getFilesToPrinter'] = $result;
            }

            self::$shipped_to_cache[$unq_str] = $result;
        } else {
            $unq_str = "board_{$project_id}_{$subset_id}";

            if (!empty($proof_group_details['actual_date'])) {
                self::$shipped_to_cache[$unq_str] = "Front - 100% | Back - 100%:100";
            }

            if (isset(self::$shipped_to_cache[$unq_str])) {
                if ($check_if_satisfied) {
                    if (self::is_result_complete(self::$shipped_to_cache[$unq_str])) {
                        return true;
                    }

                    return false;
                }

                return self::$shipped_to_cache[$unq_str];
            }

            if (!empty(self::$board_status_cache[$unq_str_]['schedule_getFilesToPrinter'])) {
                $result = self::$board_status_cache[$unq_str_]['schedule_getFilesToPrinter'];
            } else {
                $result = $subsetsClass->getBoardFilesToPrinter($project_id, $subset_id);
                self::$board_status_cache[$unq_str_]['schedule_getFilesToPrinter'] = $result;
            }

            self::$shipped_to_cache[$unq_str] = $result;
        }

        if ($check_if_satisfied) {
            if (self::is_result_complete($result)) {
                return true;
            }

            return false;
        }

        return $result;
    }

    public static function get_subsets_in_board($project_id, $board)
    {
        $unq_str = $project_id . '_' . $board;

        if (isset(self::$subsets_in_boards[$unq_str])) {
            return self::$subsets_in_boards[$unq_str];
        }

        $subsets = array();

        $q = "SELECT DISTINCT su.id
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN cards ca ON su.id = ca.subset_id
        INNER JOIN card_panels cp ON ca.id = cp.card_id
        WHERE
            pr.id = {$project_id}
            AND cp.board = {$board}
            AND ca.active = 1";

        $res = mysql_query($q);

        /*if (mysql_error()) {
            echo "{$project_id}_{$board}";
            echo mysql_error();
        }*/

        while ($row = mysql_fetch_assoc($res)) {
            $subsets[] = $row['id'];
        }

        self::$subsets_in_boards[$unq_str] = array_unique($subsets);
        return self::$subsets_in_boards[$unq_str];
    }

    public static function parseSubsetBoardId($subsetBoardId)
    {
        $split = explode('_', $subsetBoardId);

        if (count($split) !== 2) {
            throw new Exception("Unable to parse subset/board combination.");
        }

        return array(
            'subset_id' => $split[0],
            'board' => $split[1],
        );
    }

    public static function calculateDesignMasterSubmitMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            return $pre_satisfied;
        }

        $unq_str = "{$called_for}_{$project_id}_{$subset_id}";

        // if R1 published is set, we don't need to check this
        if (!isset(self::$getSubsetR1PostedStatus_cache[$unq_str])) {
            self::calculateR1ProofPostedMilestone($project_id, $subset_id, $called_for);
        }

        if (self::is_result_complete(self::$getSubsetR1PostedStatus_cache[$unq_str])) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__,
                    'R1 posted satisfies DM Submit');

            return "Front - 100% | Back - 100% - R1 posted 100% satisfies DM Submit:100";
        }

        if ($called_for === 'subset' || $called_for == '') {
            $res = mysql_query("SELECT d.id
                                FROM documents d
                                INNER JOIN document_types dt ON d.document_type_id = dt.id
                                INNER JOIN document_pages dp ON d.id = dp.document_id
                                INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
                                WHERE
                                    dpc.category_id={$subset_id}
                                    AND d.published
                                    AND dt.name='Design Master'
                                LIMIT 1");

            if (mysql_num_rows($res) > 0) {
                self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                    new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__);

                return "Front - 100% | Back - 100%:100";
            }
        } else {
            $boardNo = $subset_id;

            if ($called_for === 'subset_board') {
                $parsedBoard = self::parseSubsetBoardId($boardNo);
                $boardNo = $parsedBoard['board'];
            }

            $subsets_in_board = self::get_subsets_in_board($project_id, $boardNo);

            if (count($subsets_in_board) > 0) {
                $total_percent_complete = 0;

                foreach ($subsets_in_board as $subset_in_board) {
                    $array = explode(':', self::calculateDesignMasterSubmitMilestone($project_id, $subset_in_board, 'subset'));
                    $total_percent_complete += (int)array_pop($array);
                }

                $percentComplete = $total_percent_complete / count($subsets_in_board);

                $supplied = ($percentComplete === 100) ? 1 : 0;

                self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                    new MilestoneResponse($project_id, $subset_id, $called_for, $supplied, 1, null, __FUNCTION__);

                return "Front - {$percentComplete}% | Back - {$percentComplete}%:{$percentComplete}";
            }
        }

        self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
            new MilestoneResponse($project_id, $subset_id, $called_for, 0, 1, null, __FUNCTION__);

        return "Front - 0% | Back - 0%:0";
    }

    public static function get_dashboard_status($project_id, $runNoCache = false)
    {
        $res = mysql_query("SELECT ss.*
                            FROM components co
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN subset_status ss ON su.id = ss.subset_id
                            WHERE
                                co.project_id={$project_id}");

        while ($ss_row = mysql_fetch_assoc($res)) {
            if ($runNoCache) {
                $ss_row['schedule_getSubsetVariablesStatus'] = null;
                $ss_row['schedule_getSubjectListStatus'] = null;
                $ss_row['schedule_getFilesToPrinter'] = null;
                $ss_row['schedule_imagesSent'] = null;
                //$ss_row['schedule_frameAssigned'] = null;
                $ss_row['schedule_getReturnedStatusR2'] = null;
                $ss_row['schedule_getProofStatusR2'] = null;
                $ss_row['schedule_getReturnedStatusR1'] = null;
                $ss_row['schedule_getProofStatusR1'] = null;
                $ss_row['schedule_getLicensorStatus'] = null;
                $ss_row['schedule_getImposedStatusR1'] = null;
            }

            self::$subset_status_cache["{$project_id}_{$ss_row['subset_id']}"] = $ss_row;

            if ($ss_row['milestone_response_cache']) {
                $mrc_decode = json_decode($ss_row['milestone_response_cache'], true);
                if ($mrc_decode && is_array($mrc_decode)) {
                    self::$milestone_response_cache[$project_id]['subset'][$ss_row['subset_id']] = $mrc_decode;
                }
            }
        }

        self::$dash_status_fetched_projects[$project_id] = true;
    }

    public static function calculateTextStatusMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$project_id}_{$subset_id}";

        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            return $pre_satisfied;
        }

        if (self::checkIfR1AllApproved($project_id, $subset_id, $called_for)) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__,
                    'All approved satisfies text status milestone.');

            return "Front - Front Not Required | Back - Back Not Required:100";
        }

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str]['schedule_getSubsetVariablesStatus'])) {
                $result = self::$subset_status_cache[$unq_str]['schedule_getSubsetVariablesStatus'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->getSubsetVariablesStatus($project_id, $subset_id);
                self::$subset_status_cache[$unq_str]['schedule_getSubsetVariablesStatus'] = $result;
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str]['schedule_getSubsetVariablesStatus'])) {
                $result = self::$subset_board_status_cache[$unq_str]['schedule_getSubsetVariablesStatus'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $subBoardConcat = self::parseSubsetBoardId($subset_id);
                $result = $subsetsClass->getSubsetVariablesStatus($project_id, $subBoardConcat['subset_id'], $subBoardConcat['board']);
                self::$subset_board_status_cache[$unq_str]['schedule_getSubsetVariablesStatus'] = $result;
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str]['schedule_getBoardVariablesStatus'])) {
                $result = self::$board_status_cache[$unq_str]['schedule_getBoardVariablesStatus'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->getBoardVariablesStatus($project_id, $subset_id);
                self::$board_status_cache[$unq_str]['schedule_getBoardVariablesStatus'] = $result;
            }
        }

        return $result;
    }

    public static function get_proofgroup_milestone($milestone_name, $project_id, $subset_id, $called_for)
    {
        if ($called_for === 'subset') {
            $where = " AND pgm.subset_id={$subset_id} ";
        } else if ($called_for === 'subset_board') {
            $subBoardSplit = self::parseSubsetBoardId($subset_id);
            $where = " AND pgm.subset_id={$subBoardSplit['subset_id']} AND pgm.board_number={$subBoardSplit['board']} ";
        } else {
            $where = " AND pgm.board_number={$subset_id} ";
        }

        $res_db = mysql_query("
                                SELECT pgm.*
                                FROM milestones m
                                INNER JOIN project_milestones pm ON m.id = pm.milestone_id
                                INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                WHERE
                                    m.name='{$milestone_name}'
                                    AND pm.project_id={$project_id}
                                    {$where}
                              ");

        return mysql_fetch_assoc($res_db);
    }

    public static function get_proofs_for_UI_container_display($project_id = NULL, $subset_id = null, $called_for = "")
    {
        $group_str = "{$project_id}_{$subset_id}_{$called_for}";

        if (isset(self::$examined_groups_ps_container[$group_str])) {
            return;
        }

        $where = " AND ps.robot_round_letter='' ";
        $order = "ps.version, ps.file_name";

        if (strtolower($called_for) === 'board') {
            $res = mysql_query("SELECT
                                    ps.*,
                                    psp.card_panel_side,
                                    pst.name AS proof_set_type
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                                     AND s.proof_by_board=1
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                          AND cp.board={$subset_id}
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN
                                    proof_set_pages psp ON psp.card_panel_id = cp.id
                                                        AND psp.is_blank=0
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.date_checked_in='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    p.id={$project_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND (pst.name='board' OR pst.name='imposed' OR pst.name='scatter')
                                    {$where}
                                GROUP BY ps.id
                                ORDER BY {$order}");
        } else {
            $res = mysql_query("SELECT
                                    ps.*,
                                    psp.card_panel_side,
                                    pst.name AS proof_set_type
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                                     AND s.proof_by_board=0
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                                              AND psp.is_blank=0
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                         AND ps.licensor_num=0
                                                         AND ps.date_published!='0000-00-00 00:00:00'
                                                         AND ps.date_checked_in='0000-00-00 00:00:00'
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    s.id={$subset_id}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND (pst.name='subset' OR pst.name='imposed' OR pst.name='scatter')
                                    {$where}
                                GROUP BY ps.id
                                ORDER BY {$order}");
        }

        while ($row = mysql_fetch_assoc($res)) {
            $row['project_id'] = $project_id;
            $row['subset_id'] = $subset_id;
            $row['called_for'] = $called_for;
            $row['due_back'] = '';
            $row['proof_type'] = 'ps';

            ProofGroupProofSetContainer::add_ps($row);
        }

        if ($called_for === 'subset') {
            self::get_design_masters_for_UI_container_display($project_id, $subset_id, $called_for);
        }

        self::$examined_groups_ps_container[$group_str] = true;
    }

    public static function get_design_masters_for_UI_container_display($project_id, $subset_id, $called_for)
    {
        $dms = DesignMaster::get_out_for_proof_for_subset($subset_id);

        foreach ($dms as $dm) {
            $row = (array)$dm;
            $row['subset_id'] = $subset_id;
            $row['called_for'] = $called_for;
            $row['due_back'] = '';
            $row['file_name'] = $row['name'];
            $row['proof_type'] = 'Design Master';

            ProofGroupProofSetContainer::add_ps($row);
        }
    }

    public static function get_proofs_for_UI_container_display_for_user_assigned($userId)
    {
        if (count(ProofGroupProofSetContainer::$addedProofSetIds)) {
            $ignoreExistingPSIdsSql = " AND ps.id NOT IN (" . implode(",", ProofGroupProofSetContainer::$addedProofSetIds) . ") ";
        } else {
            $ignoreExistingPSIdsSql = " ";
        }

        $res = mysql_query("SELECT
                                    ps.id,
                                    ps.assigned_to,
                                    ps.file_name,
                                    ps.date_checked_out,
                                    ps.imposition_id,
                                    ps.version,
                                    psp.card_panel_side,
                                    pst.name AS proof_set_type,
                                    pr.id as project_id,
                                    ca.subset_id as subset_id,
                                    cp.board
                                FROM
                                    projects pr
                                        INNER JOIN proof_set_pages psp ON pr.code = psp.project_code AND psp.is_blank = 0
                                        INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                                AND ps.date_published != '0000-00-00 00:00:00'
                                                                AND ps.date_checked_in = '0000-00-00 00:00:00'
                                                                AND ps.assigned_to = {$userId}
                                                                {$ignoreExistingPSIdsSql}
                                        INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                        INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
                                         INNER JOIN cards ca ON cp.card_id = ca.id AND ca.active = 1 AND ca.do_not_compose = ''
                                WHERE
                                  pr.active = 1
                                  AND pr.shipped_product = 0
                                GROUP BY ps.id
                                ORDER BY ps.id");

        while ($row = mysql_fetch_assoc($res)) {
            $row['called_for'] = null;

            if ($row['proof_set_type'] === 'subset') {
                $row['called_for'] = 'subset';
            } else if ($row['proof_set_type'] === 'board') {
                $row['called_for'] = 'board';
                $row['subset_id'] = $row['board'];
            } else if ($row['proof_set_type'] === 'licensor') {
                $row['called_for'] = 'licensor';
            }

            $row['due_back'] = '';
            $row['proof_type'] = 'ps';

            ProofGroupProofSetContainer::add_ps($row);
        }

        self::get_design_masters_for_UI_container_display_for_user_assigned($userId);
    }

    public static function get_design_masters_for_UI_container_display_for_user_assigned($userId)
    {
        $dms = DesignMaster::get_out_for_proof_for_user_assigned($userId, 1, ProofGroupProofSetContainer::$addedDesignMasterIds);

        foreach ($dms as $dm) {
            $subsetsInDM = $dm->get_subsets_in_doc();
            $firstSubsetId = null;

            if (count($subsetsInDM) && isset($subsetsInDM[0])) {
                $firstSubsetId = $subsetsInDM[0]['id'];
            }

            $row = (array)$dm;
            $row['subset_id'] = $firstSubsetId;
            $row['called_for'] = 'subset';
            $row['due_back'] = '';
            $row['file_name'] = $row['name'];
            $row['proof_type'] = 'Design Master';

            ProofGroupProofSetContainer::add_ps($row);
        }
    }

    public static function calculateR1ProofPostedMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$called_for}_{$project_id}_{$subset_id}";
        $unq_str_ = "{$project_id}_{$subset_id}";
        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            self::$getSubsetR1PostedStatus_cache[$unq_str] = $pre_satisfied;
            return $pre_satisfied;
        }

        // if R1 returned is set and 100%, we don't need to check this
        if (!isset(self::$getSubsetR1ReturnedStatus_cache[$unq_str])) {
            self::calculateR1ProofReturnedMilestone($project_id, $subset_id, $called_for);
        }

        if (self::is_result_complete(self::$getSubsetR1ReturnedStatus_cache[$unq_str])) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__,
                    'R1 returned satisfies R1 posted');

            self::$getSubsetR1PostedStatus_cache[$unq_str] = "Front - 100% | Back - 100% - R1 Returned 100% satisfies R1 posted:100";
            return self::$getSubsetR1PostedStatus_cache[$unq_str];
        }

        if (self::is_imposed_r1_posted_satisfied($project_id, $subset_id, $called_for)) {
            self::$getSubsetR1PostedStatus_cache[$unq_str] = self::$imposed_presatisfied_str;
            return self::$imposed_presatisfied_str;
        }

        $subsetsClass = self::gSubsetsClass();

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str_]['schedule_getProofStatusR1'])) {
                self::$getSubsetR1PostedStatus_cache[$unq_str] = self::$subset_status_cache[$unq_str_]['schedule_getProofStatusR1'];
            } else {
                self::$getSubsetR1PostedStatus_cache[$unq_str] = $subsetsClass->getSubsetProofStatus($subset_id, '1', $project_id, __FUNCTION__);
                self::$subset_status_cache[$unq_str_]['schedule_getProofStatusR1'] = self::$getSubsetR1PostedStatus_cache[$unq_str];
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str_]['schedule_getProofStatusR1'])) {
                self::$getSubsetR1PostedStatus_cache[$unq_str] = self::$subset_board_status_cache[$unq_str_]['schedule_getProofStatusR1'];
            } else {
                $subBoardConcat = self::parseSubsetBoardId($subset_id);
                self::$getSubsetR1PostedStatus_cache[$unq_str] = $subsetsClass->getSubsetProofStatus($subBoardConcat['subset_id'], '1', $project_id, __FUNCTION__, $subBoardConcat['board']);
                self::$subset_board_status_cache[$unq_str_]['schedule_getProofStatusR1'] = self::$getSubsetR1PostedStatus_cache[$unq_str];
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str_]['schedule_getProofStatusR1'])) {
                self::$getSubsetR1PostedStatus_cache[$unq_str] = self::$board_status_cache[$unq_str_]['schedule_getProofStatusR1'];
            } else {
                self::$getSubsetR1PostedStatus_cache[$unq_str] = $subsetsClass->getBoardProofStatus($subset_id, '1', $project_id, __FUNCTION__);
                self::$board_status_cache[$unq_str_]['schedule_getProofStatusR1'] = self::$getSubsetR1PostedStatus_cache[$unq_str];
            }
        }

        return self::$getSubsetR1PostedStatus_cache[$unq_str];
    }

    public static function check_if_default_values_result($str)
    {
        if (
            strpos($str, '100%') !== false ||
            stripos($str, 'Not Required') !== false ||
            stripos($str, 'satisfies') !== false ||
            stripos($str, 'No Images Expected') !== false
        ) {
            return true;
        }
        return false;
    }

    public static function parseResultStr($ms_status_str)
    {
        $percents = array('front' => 0, 'back' => 0, 'total' => 0);
        $ms_status_split = explode("|", $ms_status_str);

        if (!isset($ms_status_split[1])) {
            return $percents;
        }

        $side_status_str_ = $ms_status_split[0];
        if (self::check_if_default_values_result($side_status_str_)) {
            $percents['front'] = 100;
        } else {
            if (preg_match("/[0-9]+%/", $side_status_str_, $matches)) {
                $percents['front'] = $matches[0];
            }
        }

        $side_status_str_ = $ms_status_split[1];
        if (self::check_if_default_values_result($side_status_str_)) {
            $percents['back'] = 100;
        } else {
            if (preg_match("/[0-9]+%/", $side_status_str_, $matches)) {
                $percents['back'] = $matches[0];
            }
        }

        $side_status_str_split = explode(':', $side_status_str_);
        $side_status_str_ = $side_status_str_split[0];

        $start_pos = strpos($side_status_str_, '-');

        if ($start_pos === false) {
            $start_pos = 0;
        }

        $percents['total'] = (int)trim(substr($side_status_str_, $start_pos + 1));
        return $percents;
    }

    public static function calculateR2ProofPostedMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$called_for}_{$project_id}_{$subset_id}";
        $unq_str_ = "{$project_id}_{$subset_id}";

        if (self::is_set_milestone('calculateR2ProofPostedMilestone', $project_id, $subset_id, $called_for)) {
            self::$getR2PostedStatus_cache[$unq_str] = "Front - 100% | Back - 100% - Milestone set by user:100";
        }

        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            self::$getR2PostedStatus_cache[$unq_str] = $pre_satisfied;
            return $pre_satisfied;
        }

        if (isset(self::$getR2PostedStatus_cache[$unq_str])) {
            return self::$getR2PostedStatus_cache[$unq_str];
        }

        if (self::is_imposed_r1_posted_satisfied($project_id, $subset_id, $called_for)) {
            self::$getR2PostedStatus_cache[$unq_str] = self::$imposed_presatisfied_str;
            return self::$getR2PostedStatus_cache[$unq_str];
        }

        // if R2 returned is set and 100%, we don't need to check this
        if (!isset(self::$getR2ReturnedStatus_cache[$unq_str])) {
            self::calculateR2ProofReturnedMilestone($project_id, $subset_id, $called_for);
        }

        if (self::is_result_complete(self::$getR2ReturnedStatus_cache[$unq_str])) {
            self::$milestone_response_cache[$project_id][$called_for][$subset_id][__FUNCTION__] =
                new MilestoneResponse($project_id, $subset_id, $called_for, 1, 1, null, __FUNCTION__,
                    'R2 returned satisfies R2 posted');

            self::$getR2PostedStatus_cache[$unq_str] = "Front - 100% | Back - 100% - R2 returned satisfies R2 posted:100";
            return self::$getR2PostedStatus_cache[$unq_str];
        }

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str_]['schedule_getProofStatusR2'])) {
                self::$getR2PostedStatus_cache[$unq_str] = self::$subset_status_cache[$unq_str_]['schedule_getProofStatusR2'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                self::$getR2PostedStatus_cache[$unq_str] = $subsetsClass->getSubsetProofStatus($subset_id, '2', $project_id, __FUNCTION__);
                self::$subset_status_cache[$unq_str_]['schedule_getProofStatusR2'] = self::$getR2PostedStatus_cache[$unq_str];
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str_]['schedule_getProofStatusR2'])) {
                self::$getR2PostedStatus_cache[$unq_str] = self::$subset_board_status_cache[$unq_str_]['schedule_getProofStatusR2'];
            } else {
                $subBoardConcat = self::parseSubsetBoardId($subset_id);
                $subsetsClass = self::gSubsetsClass();
                self::$getR2PostedStatus_cache[$unq_str] = $subsetsClass->getSubsetProofStatus($subBoardConcat['subset_id'], '2', $project_id, __FUNCTION__, $subBoardConcat['board']);
                self::$subset_board_status_cache[$unq_str_]['schedule_getProofStatusR2'] = self::$getR2PostedStatus_cache[$unq_str];
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str_]['schedule_getProofStatusR2'])) {
                self::$getR2PostedStatus_cache[$unq_str] = self::$board_status_cache[$unq_str_]['schedule_getProofStatusR2'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                self::$getR2PostedStatus_cache[$unq_str] = $subsetsClass->getBoardProofStatus($subset_id, '2', $project_id, __FUNCTION__);
                self::$board_status_cache[$unq_str_]['schedule_getProofStatusR2'] = self::$getR2PostedStatus_cache[$unq_str];
            }
        }

        return self::$getR2PostedStatus_cache[$unq_str];
    }

    public static function calculateR2ProofReturnedMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$called_for}_{$project_id}_{$subset_id}";
        $unq_str_ = "{$project_id}_{$subset_id}";

        if (self::is_set_milestone('calculateR2ProofReturnedMilestone', $project_id, $subset_id, $called_for)) {
            self::$getR2ReturnedStatus_cache[$unq_str] = "Front - 100% | Back - 100% - Milestone set by user:100";
        }

        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            self::$getR2ReturnedStatus_cache[$unq_str] = $pre_satisfied;
            return $pre_satisfied;
        }

        if (isset(self::$getR2ReturnedStatus_cache[$unq_str])) {
            return self::$getR2ReturnedStatus_cache[$unq_str];
        }

        if (self::is_imposed_r1_posted_satisfied($project_id, $subset_id, $called_for)) {
            self::$getR2ReturnedStatus_cache[$unq_str] = self::$imposed_presatisfied_str;
            return self::$imposed_presatisfied_str;
        }

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str_]['schedule_getReturnedStatusR2'])) {
                self::$getR2ReturnedStatus_cache[$unq_str] = self::$subset_status_cache[$unq_str_]['schedule_getReturnedStatusR2'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                self::$getR2ReturnedStatus_cache[$unq_str] = $subsetsClass->getSubsetReturnedStatus($subset_id, '2', $project_id, __FUNCTION__);
                self::$subset_status_cache[$unq_str_]['schedule_getReturnedStatusR2'] = self::$getR2ReturnedStatus_cache[$unq_str];
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str_]['schedule_getReturnedStatusR2'])) {
                self::$getR2ReturnedStatus_cache[$unq_str] = self::$subset_board_status_cache[$unq_str_]['schedule_getReturnedStatusR2'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $subBoardConcat = self::parseSubsetBoardId($subset_id);
                self::$getR2ReturnedStatus_cache[$unq_str] = $subsetsClass->getSubsetReturnedStatus($subBoardConcat['subset_id'], '2', $project_id, __FUNCTION__, $subBoardConcat['board']);
                self::$subset_board_status_cache[$unq_str_]['schedule_getReturnedStatusR2'] = self::$getR2ReturnedStatus_cache[$unq_str];
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str_]['schedule_getReturnedStatusR2'])) {
                self::$getR2ReturnedStatus_cache[$unq_str] = self::$board_status_cache[$unq_str_]['schedule_getReturnedStatusR2'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                self::$getR2ReturnedStatus_cache[$unq_str] = $subsetsClass->getBoardReturnedStatus($project_id, $subset_id, '2', __FUNCTION__);
                self::$board_status_cache[$unq_str_]['schedule_getReturnedStatusR2'] = self::$getR2ReturnedStatus_cache[$unq_str];
            }
        }

        return self::$getR2ReturnedStatus_cache[$unq_str];
    }

    public static function checkIfR1AllApproved($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        self::calculateR1ProofReturnedMilestone($project_id, $subset_id, $called_for);

        if ($called_for === 'subset') {
            $unq_str = "subset_{$subset_id}";
        } else if ($called_for === 'subset_board') {
            $unq_str = "subset_board_{$subset_id}";
        } else {
            $unq_str = "board_{$project_id}_{$subset_id}";
        }

        if (isset(self::$R1_returned_all_approved_status_cache[$unq_str])
            && self::$R1_returned_all_approved_status_cache[$unq_str]) {
            return true;
        }

        return false;
    }

    public static function calculateR1ProofReturnedMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$called_for}_{$project_id}_{$subset_id}";
        $unq_str_ = "{$project_id}_{$subset_id}";

        if (self::is_set_milestone('calculateR1ProofReturnedMilestone', $project_id, $subset_id, $called_for)) {
            self::$getSubsetR1ReturnedStatus_cache[$unq_str] = "Front - 100% | Back - 100% - Milestone set by user:100";
        }

        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            self::$getSubsetR1ReturnedStatus_cache[$unq_str] = $pre_satisfied;
            return $pre_satisfied;
        }

        if (isset(self::$getSubsetR1ReturnedStatus_cache[$unq_str])) {
            return self::$getSubsetR1ReturnedStatus_cache[$unq_str];
        }

        // if R2 posted is set and 100%, we don't need to check this
        if (!isset(self::$getR2PostedStatus_cache[$unq_str])) {
            self::calculateR2ProofPostedMilestone($project_id, $subset_id, $called_for);
        }

        if (self::is_result_complete(self::$getR2PostedStatus_cache[$unq_str])) {
            self::$getSubsetR1ReturnedStatus_cache[$unq_str] = "Front - 100% | Back - 100% - R2 Posted satisfies R1 returned:100";
            return self::$getSubsetR1ReturnedStatus_cache[$unq_str];
        }

        if (self::is_imposed_r1_posted_satisfied($project_id, $subset_id, $called_for)) {
            self::$getSubsetR1ReturnedStatus_cache[$unq_str] = self::$imposed_presatisfied_str;
            return self::$getSubsetR1ReturnedStatus_cache[$unq_str];
        }

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str_]['schedule_getReturnedStatusR1'])) {
                self::$getSubsetR1ReturnedStatus_cache[$unq_str] = self::$subset_status_cache[$unq_str_]['schedule_getReturnedStatusR1'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                self::$getSubsetR1ReturnedStatus_cache[$unq_str] = $subsetsClass->getSubsetReturnedStatus($subset_id, '1', $project_id, __FUNCTION__);
                self::$subset_status_cache[$unq_str_]['schedule_getReturnedStatusR1'] = self::$getSubsetR1ReturnedStatus_cache[$unq_str];
            }
        } else if ($called_for === "subset_board") {
            if (!empty(self::$subset_board_status_cache[$unq_str_]['schedule_getReturnedStatusR1'])) {
                self::$getSubsetR1ReturnedStatus_cache[$unq_str] = self::$subset_board_status_cache[$unq_str_]['schedule_getReturnedStatusR1'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $subBoardConcat = self::parseSubsetBoardId($subset_id);
                self::$getSubsetR1ReturnedStatus_cache[$unq_str] = $subsetsClass->getSubsetReturnedStatus($subBoardConcat['subset_id'], '1', $project_id, __FUNCTION__, $subBoardConcat['board']);
                self::$subset_board_status_cache[$unq_str_]['schedule_getReturnedStatusR1'] = self::$getSubsetR1ReturnedStatus_cache[$unq_str];
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str_]['schedule_getReturnedStatusR1'])) {
                self::$getSubsetR1ReturnedStatus_cache[$unq_str] = self::$board_status_cache[$unq_str_]['schedule_getReturnedStatusR1'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                self::$getSubsetR1ReturnedStatus_cache[$unq_str] = $subsetsClass->getBoardReturnedStatus($project_id, $subset_id, '1', __FUNCTION__);
                self::$board_status_cache[$unq_str_]['schedule_getReturnedStatusR1'] = self::$getSubsetR1ReturnedStatus_cache[$unq_str];
            }
        }

        return self::$getSubsetR1ReturnedStatus_cache[$unq_str];
    }

    public static function calculateLicensorProofsMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str_ = "{$project_id}_{$subset_id}";

        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);
        if ($pre_satisfied) {
            return $pre_satisfied;
        }

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str_]['schedule_getLicensorStatus'])) {
                $result = self::$subset_status_cache[$unq_str_]['schedule_getLicensorStatus'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->getSubsetLicensorStatus($subset_id, $project_id);
                self::$subset_status_cache[$unq_str_]['schedule_getLicensorStatus'] = $result;
            }
        } else {
            $boardNo = $subset_id;

            if ($called_for === 'subset_board') {
                $parsedBoard = self::parseSubsetBoardId($boardNo);
                $boardNo = $parsedBoard['board'];
            }

            $subsets_in_board = MilestoneResolutionFunctions::get_subsets_in_board($project_id, $boardNo);
            $numSubsets = count($subsets_in_board);

            if ($numSubsets > 0) {
                $front_total = 0;
                $back_total = 0;
                $total_total = 0;
                $subsetsClass = self::gSubsetsClass();

                foreach ($subsets_in_board as $subset_in_board) {
                    $result = $subsetsClass->getSubsetLicensorStatus($subset_in_board, $project_id);
                    $percents = MilestoneResolutionFunctions::parseResultStr($result);
                    $front_total += $percents['front'];
                    $back_total += $percents['back'];
                    $total_total += $percents['total'];
                }

                $front_percent = $front_total / $numSubsets;
                $back_percent = $back_total / $numSubsets;
                $total_percent = $total_total / $numSubsets;

                MilestoneResolutionFunctions::$milestone_response_cache[$project_id]['board'][$subset_id]['calculateLicensorProofsMilestone'] =
                    new MilestoneResponse($project_id, $subset_id, 'board',
                        $total_percent, 100, null, 'calculateLicensorProofsMilestone');

                return "Front - {$front_percent}% | Back - {$back_percent}%:{$total_percent}";
            }

            return "Error: Subsets are Not Defined:0";
        }

        return $result;
    }

    public static function is_result_complete($result)
    {
        $res_arr = explode(':', $result);
        return (array_pop($res_arr) == 100) ? true : false;
    }

    public static function is_imposed_r1_posted_satisfied($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $result = self::calculateImposedProofPostedMilestone($project_id, $subset_id, $called_for);
        return self::is_result_complete($result);
    }

    public static function calculateImposedProofPostedMilestone($project_id = NULL, $subset_id = NULL, $called_for = "")
    {
        $unq_str = "{$called_for}_{$project_id}_{$subset_id}";
        $unq_str_ = "{$project_id}_{$subset_id}";

        if (isset(self::$getImposedR1PostedStatus_cache[$unq_str])) {
            return self::$getImposedR1PostedStatus_cache[$unq_str];
        }

        $pre_satisfied = self::check_if_pre_satisfied($project_id, $subset_id, $called_for);

        if ($pre_satisfied) {
            self::$getImposedR1PostedStatus_cache[$unq_str] = $pre_satisfied;
            return $pre_satisfied;
        }

        if ($called_for === "subset") {
            if (!empty(self::$subset_status_cache[$unq_str_]['schedule_getImposedStatusR1'])) {
                $result = self::$subset_status_cache[$unq_str_]['schedule_getImposedStatusR1'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->getSubsetR1ImposedStatus($subset_id, $project_id, 1);
                self::$subset_status_cache[$unq_str_]['schedule_getImposedStatusR1'] = $result;
            }
        } else if ($called_for === 'subset_board') {
            if (!empty(self::$subset_board_status_cache[$unq_str_]['schedule_getImposedStatusR1'])) {
                $result = self::$subset_board_status_cache[$unq_str_]['schedule_getImposedStatusR1'];
            } else {
                $subBoardCatId = self::parseSubsetBoardId($subset_id);
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->getSubsetR1ImposedStatus($subBoardCatId['subset_id'], $project_id, 1, $subBoardCatId['board']);
                self::$subset_board_status_cache[$unq_str_]['schedule_getImposedStatusR1'] = $result;
            }
        } else {
            if (!empty(self::$board_status_cache[$unq_str_]['schedule_getImposedStatusR1'])) {
                $result = self::$board_status_cache[$unq_str_]['schedule_getImposedStatusR1'];
            } else {
                $subsetsClass = self::gSubsetsClass();
                $result = $subsetsClass->getBoardR1ImposedStatus($subset_id, $project_id, 1);
                self::$board_status_cache[$unq_str_]['schedule_getImposedStatusR1'] = $result;
            }
        }

        self::$getImposedR1PostedStatus_cache[$unq_str] = $result;
        return $result;
    }

    public function fetchResponsibleUsers()
    {
        $milestonesClass = new Milestones();

        $select = $milestonesClass->getAdapter()->select()->distinct()
            ->from('milestones', array())
            ->join('roles', 'roles.id=milestones.role_id', array())
            ->join('user_roles', 'user_roles.role_id=roles.id', array())
            ->join('users', 'users.id=user_roles.user_id', array('first_name', 'last_name', 'id'))
            ->where('users.active')
            ->order('users.first_name');

        return $milestonesClass->getAdapter()->fetchAll($select);
    }

    public function is_past_due($expected_date, $actual_date)
    {
        if (empty($actual_date)
            && strtotime(date("Y-m-d")) > strtotime($expected_date)) {
            return true;
        }

        return false;
    }

    public function get_status_class($expected_date, $actual_date)
    {
        $class = "default_text";

        if (!empty($actual_date)) {
            $class = "achieved";
        } else if ($this->is_past_due($expected_date, $actual_date)) {
            $class = "past_due";
        }

        return $class;
    }

    /**
     * @param ProofGroupMilestone $proof_group_milestone
     * @param $result_text
     */
    public static function set_pgm_complete($proof_group_milestone, $result_text)
    {
        $proof_group_milestone->set_complete($result_text);
    }

    public static function g_last_resolution_res()
    {
        $last = end(self::$milestone_response_cache);
        reset(self::$milestone_response_cache);
        return $last;
    }

    public static function g_resolution_res($resolution_method, $project_id, $subset_id, $called_for)
    {
        try {
            if (isset(self::$milestone_response_cache[$project_id][$called_for][$subset_id][$resolution_method])) {
                return self::$milestone_response_cache[$project_id][$called_for][$subset_id][$resolution_method];
            }

            return null;
        } catch (Exception $e) {
            return null;
        }
    }

    public static function g_resolution_res_from_arr($resolution_method, $project_id, $subset_id, $called_for, $response)
    {
        if ($response
            && is_array($response)
            && !empty($response[$resolution_method])
            && is_array($response[$resolution_method])
            && $response[$resolution_method]['project_id'] === $project_id
            && $response[$resolution_method]['subset_id'] === $subset_id
            && $response[$resolution_method]['called_for'] === $called_for) {
            return $response[$resolution_method];
        }

        return null;
    }

    protected function getAdditionalTaskColumnInfo($milestone, $subsetId)
    {
        $res = '';

        if ($milestone instanceof Milestone && $subsetId && $milestone->system_name == 'dm_up') {
            $resCheckedDropped = mysql_query("SELECT su.design_dropped_for_mastering_satisfied_at FROM subsets su WHERE su.id={$subsetId} AND su.design_dropped_for_mastering_satisfied_at != '0000-00-00 00:00:00'");

            if (mysql_num_rows($resCheckedDropped) > 0) {
                $rowCheckedDropped = mysql_fetch_assoc($resCheckedDropped);

                if ($rowCheckedDropped) {
                    $droppedDateFormat = date('n/j/Y', strtotime($rowCheckedDropped['design_dropped_for_mastering_satisfied_at']));
                    $res .= "<img title='Dropped on {$droppedDateFormat}' src='../images/down-black-arrow.png' />";
                }
            }
        }

        return $res;
    }

    protected function getAdditionalEstimatedDateColumnInfo($milestone, $proofgroupMilestoneDetails)
    {
        $res = '';

        if ($milestone['system_name']
            && !$proofgroupMilestoneDetails['actual_date']
            && $proofgroupMilestoneDetails['applicable']
            && $proofgroupMilestoneDetails['subset_id']) {
            $pgmId = null;

            if (isset($proofgroupMilestoneDetails['pgm_id']) && $proofgroupMilestoneDetails['pgm_id']) {
                $pgmId = $proofgroupMilestoneDetails['pgm_id'];
            } else if (isset($proofgroupMilestoneDetails['id']) && $proofgroupMilestoneDetails['id']) {
                $pgmId = $proofgroupMilestoneDetails['id'];
            }

            $res .= "<a target='_blank' onclick='editUserMilestoneClickHandler(this, {$pgmId}); return false;'
                        class='edit-user-milestone-estimated-handler pgm-handler-search-id-{$pgmId}'
                        href='editUserMilestone.php?subset_id={$proofgroupMilestoneDetails['subset_id']}&board_number={$proofgroupMilestoneDetails['board_number']}&milestone_system_name={$milestone['system_name']}&show_as_popup=1'><img src='../images/revision.png' 
                        title='Edit User Task Estimated Date' 
                        class='edit-uesr-milestone-estimated-date-icon'/></a>";
        }

        return $res;
    }

    private static function writeLog($fp, $msg)
    {
        if ($fp) {
            $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
            fwrite($fp, $line);
        }
    }

    public function getUserMilestoneStatus($user_id = null, $from_project = null, $User = null, $from_projects = null,
                                           $managers_with_project_role = null, $surpress_achieved_rows = false, $milestones_to_include = null, $show_filters = true)
    {
        $logProfile = null;
        $onlyIncludeScheduled = true;
        $response = "";
        $sr_no = 1;
        $is_allowed_to_set = FALSE;
        $project = null;
        $userRolesClass = new UserRoles();
        $rolesClass = new Roles();
        $milestonesClass = new Milestones();
        $projectsClass = new Projects();
        $subsetsClass = self::gSubsetsClass();
        $UsersTable = new Users();
        $cardsClass = new Cards();

        if (!$User) {
            $User = $UsersTable->fetchById($_SESSION['Login']['UserID'], true);
        }

        if ($User->username === 'krio') {
            $unqLog = uniqid("", true);

            if (is_array($user_id) && count($user_id) && isset($user_id[0])) {
                $unqLog = $user_id[0] . '_' . $unqLog;
            }

            $logProfile = fopen(PATH_APPLICATION_BASE . "logs\\schedule\\usermilestonestatus\\{$unqLog}.log", 'w');
        }

        if ($logProfile) {
            self::writeLog($logProfile, "Start user milestone status.");
        }

        $isProductionAssistant = $User->hasRole('Production Assistant');

        if ($User->has_perm('Set Milestone', 'update') || $User->has_perm('Set Milestone', 'create')) {
            $is_allowed_to_set = TRUE;
        }

        $users_to_review = array();

        if ($user_id) {
            if (!is_array($user_id)) {
                $user_id = (array)$user_id;
            }

            foreach ($user_id as $u_id) {
                $users_to_review[$u_id] = $UsersTable->fetchById($u_id, true);
            }
        } else if ($from_project) {
            $project = $projectsClass->fetchById($from_project);
            $managers = $project->fetchManagers($UsersTable, $managers_with_project_role);

            foreach ($managers as $manager) {
                $users_to_review[$manager->id] = $manager;
            }
        } else if ($from_projects) {
            $user_milestones_ = array();

            foreach ($from_projects as $from_project_) {
                $managers = $from_project_->fetchManagers($UsersTable, $managers_with_project_role);
                $implemented_milstones_for_project = array();

                foreach ($managers as $manager) {
                    $users_to_review[$manager->id] = $manager;

                    $role_ = $rolesClass->fetchByName($manager->user_role_context);
                    $milestonesDetails = $milestonesClass->fetchByRoleId($role_->id, true);

                    foreach ($milestonesDetails as $milestone) {
                        if (isset($implemented_milstones_for_project[$milestone->id])) {
                            continue;
                        }

                        if (empty($milestones_to_include) || in_array($milestone->id, $milestones_to_include)) {
                            $user_milestones_[$from_project_->id][$manager->id][$milestone->id] = $milestone;
                        }

                        $implemented_milstones_for_project[$milestone->id] = true;
                    }
                }
            }
        }

        if ($logProfile) {
            self::writeLog($logProfile, "End milestone setup.");
        }

        if (!count($users_to_review)) {
            return "<br><br><center><font color=\"#FF0000\"><b>No users assigned to this project</b></font></center>";
        }

        $response .= "<div class='sched-wrap' data-itemnameplural='prepress tasks'>";
        $response .= "<div class='sched-wrap-head'>
							<h1>Prepress Tasks</h1>
							<img class='export_schedule_to_excel' data-tableident='anyid' title='Export to excel' src='../images/blue-down-arrow.png'/>";

        if ($show_filters) {
            $response .= "<table style='display: none;'><tr class='sched-wrap-head-filters-wrap' id='prepress_tasks_filters'>";

            $response .= "<th><select class='project_filter prepress' data-targetid='anyid'></select></th><th></th>";

            $response .= "<th></th>
							<th><select class='milestone_filter prepress' data-targetid='anyid'></select></th>
							<th></th>
							<th class='priority_column'></th>
							<!--<th></th>-->
							<th></th>";

            if ($is_allowed_to_set || $isProductionAssistant) {
                $response .= "<th></th>";
            }

            $response .= "</tr></table>";
        }

        $response .= "</div>";

        $response .= "<div class='sched-wrap-body'>";
        $response .= "<div><div id=\"hide_show_row\" style=\"display:none;\" class=\"showHideDiv\"></div></div>";
        $response .= "<table class=\"sortable\" id=\"anyid\">";
        $response .= "<thead><tr>";

        $response .= "<th>Project</th><th>User</th>";

        $response .= "<th>Subset</th>";
        $response .= "<th align=\"center\">Task</th>";
        $response .= "<th align=\"center\" class='date_column'>Date</th>";
        $response .= "<th align=\"center\" class='priority_column'>Priority</th>";
        $response .= "<th align=\"center\" class='percent_column'>%</th>";
        $response .= "<th align=\"center\" class='supplied_complete_column' title='Supplied / Required'>S/R</th>";

        if ($is_allowed_to_set || $isProductionAssistant) {
            $response .= "<th class='set_milestone_column'>Set</th>";
        }

        $response .= "</tr></thead><tbody>";

        if ($logProfile) {
            self::writeLog($logProfile, "End table header setup.");
        }

        foreach ($users_to_review as $user_to_review) {
            if ($project) {
                $userProjects = array($project);
            } else if ($from_projects) {
                $userProjects = $from_projects;
            } else {
                $userProjects = $projectsClass->getUserProjects($user_to_review->id, true, null, true);
            }

            if ($logProfile) {
                self::writeLog($logProfile, "End get user projects.");
            }

            $userProjectMilestoneMap = array();

            if (!$from_projects) {
                $user_milestones = array();

                if ($from_project) {
                    $role_ = $rolesClass->fetchByName($user_to_review->user_role_context);
                    $milestonesDetails = $milestonesClass->fetchByRoleId($role_->id, true);

                    foreach ($milestonesDetails as $milestone) {
                        if (!array_key_exists($milestone->id, $user_milestones)) {
                            if (empty($milestones_to_include) || in_array($milestone->id, $milestones_to_include)) {
                                $user_milestones[$milestone->id] = $milestone;
                            }
                        }
                    }
                } else {
                    $userRoles = $userRolesClass->getUserRolesByUserId($user_to_review->id);

                    foreach ($userProjects as $userProject) {
                        $userProjectMilestoneMap[$userProject['id']] = array();

                        foreach ($userProject as $userProjectProp => $userProjectPropVal) {
                            if ($userProjectPropVal === $user_to_review->id &&
                                array_key_exists($userProjectProp, Projects::$userRoleProjectPropMap)) {
                                foreach ($userRoles as $userRole) {
                                    if (Projects::$userRoleProjectPropMap[$userProjectProp] === $userRole->getRole()->role_name) {
                                        $milestonesDetails = $milestonesClass->fetchByRoleId($userRole->role_id, true);

                                        foreach ($milestonesDetails as $milestone) {
                                            if (empty($milestones_to_include) || in_array($milestone->id, $milestones_to_include)) {
                                                if (!array_key_exists($milestone->id, $user_milestones)) {
                                                    $user_milestones[$milestone->id] = $milestone;
                                                }

                                                $userProjectMilestoneMap[$userProject['id']][$milestone->id] = $milestone;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($logProfile) {
                self::writeLog($logProfile, "End from projects.");
            }

            foreach ($userProjects as $project_info_arr) {
                if ($from_projects) {
                    if (!isset($user_milestones_[$project_info_arr->id])
                        || !isset($user_milestones_[$project_info_arr->id][$user_to_review->id])) {
                        continue;
                    }

                    $user_milestones = array();
                    foreach ($user_milestones_[$project_info_arr->id][$user_to_review->id] as $milestone) {
                        $user_milestones[$milestone->id] = $milestone;
                    }
                }

                $project_id = $project_info_arr['id'];

                if (!isset(self::$dash_status_fetched_projects[$project_id])) {
                    self::get_dashboard_status($project_id);
                }

                if ($from_projects) {
                    $projectDetails = $project_info_arr;
                } else {
                    $projectDetails = $projectsClass->fetchById($project_id);
                }

                $selSubsets = $subsetsClass->select()
                    ->setIntegrityCheck(false)
                    ->from(array('co' => 'components'), array())
                    ->join(array('su' => 'subsets'), 'co.id = su.component_id')
                    ->where('co.project_id = ?', $project_id)
                    ->where("su.name not like 'zzz%'")
                    ->order(array('co.name', 'su.name'));

                if ($onlyIncludeScheduled) {
                    $selSubsets->join(array('pgm' => 'proofgroup_milestones'), 'su.id = pgm.subset_id', array())
                        ->where('pgm.applicable')
                        ->where('pgm.estimated_date is not null')
                        ->group('su.id');
                }

                /**
                 * @var Subset[] $subsets
                 */
                $subsets = $subsetsClass->fetchAll($selSubsets);

                foreach ($subsets as $subset) {
                    if (!empty(self::$subset_status_cache["{$project_id}_{$subset->id}"])) {
                        $subsetStatusCache = self::$subset_status_cache["{$project_id}_{$subset->id}"];
                        $all_dnc_res = (int)$subsetStatusCache['all_dnc'];
                    } else {
                        $all_dnc_res = $subset->all_dnc();
                    }

                    if ($all_dnc_res === DNCStatus::AllDNC) {
                        continue;
                    }

                    self::get_proofs_for_UI_container_display($project_id, $subset->id, 'subset');

                    if ($logProfile) {
                        self::writeLog($logProfile, "End get proofs ui container.");
                    }

                    $boardNumbers = null;

                    if ($subset->proof_by_board) {
                        $boardNumbers = self::getSubsetBoardNumbersWithSchedule($subset->id);
                    }

                    $dnc_type_str = Subset::get_dnc_status_string($all_dnc_res);

                    if ($logProfile) {
                        self::writeLog($logProfile, "Start user milestones.");
                    }

                    foreach ($user_milestones as $milestone_id => $milestone_) {
                        if (count($userProjectMilestoneMap) &&
                            (!isset($userProjectMilestoneMap[$project_id][$milestone_id]))) {
                            continue;
                        }

                        if ($milestones_to_include
                            && count($milestones_to_include)
                            && !in_array($milestone_id, $milestones_to_include)) {
                            continue;
                        }

                        if ($milestone_ instanceof Milestone) {
                            $milestoneDetails = $milestone_;
                        } else {
                            $milestoneDetails = $milestonesClass->fetchById($milestone_id);
                        }

                        $sequence_class = "sequence_no_{$milestoneDetails['sequence_no']}";
                        $group_class = "group_subset_{$subset->id} group_row";
                        $new_row_ = "<tr id=\"row_" . $sr_no . "\" class='{$dnc_type_str} {$sequence_class} {$group_class} milestoneid_{$milestone_id}'>";
                        $row_is_achieved = false;
                        $new_row_ .= "<td class='project_code_td' title=\"" . $projectDetails["name"] . "\">" . $projectDetails["code"] . "</td><td title=\"" . $user_to_review->getFirstInitialLastName() . "\">" . $user_to_review->getFirstInitialLastName() . "</td>";
                        $new_row_ .= "<td class='subset_nm_link_wrap'><a target=\"_blank\" href=\"" . URL_APPLICATION_BASE . "Dashboard/DashSubsetDetails.php?subsetId=" . $subset->id . "\">" . $subset->name . "</a></td>";
                        $projecMilestoneDetails = self::gProjectMilestoneByProjectAndMilestone($project_id, $milestone_id);

                        if ($projecMilestoneDetails) {
                            $proofgroupDetails = self::gProofGroupMilestoneBySubsetAndProjectMilestone($projecMilestoneDetails["id"], $subset->id);

                            if ($proofgroupDetails) {
                                if ($proofgroupDetails['disputed']) {
                                    $disputed_class = ' disputed';
                                    $disputed_to_name = $proofgroupDetails->get_disputed_to_full_name();
                                } else {
                                    $disputed_class = '';
                                    $disputed_to_name = '';
                                }

                                $new_row_ .= "<td class='milestoneinfoholder{$disputed_class}' id='milestoneinfoholder_{$user_to_review->id}_{$projecMilestoneDetails['id']}_{$proofgroupDetails['id']}'>" . self::get_star_link($proofgroupDetails) . "<span class='milestone_name_txt'>" . $milestone_->name . "</span>{$this->getAdditionalTaskColumnInfo($milestoneDetails, $subset->id)}<span class='milestoneinfoholder_hidden'><span class='dispute_assigned_to_name_str'>{$disputed_to_name} to follow up</span></span></td>";

                                if (self::check_auto_satisfied($subset)) {
                                    $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Milestone not applicable\">00/00/00</td>";
                                    $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                    $new_row_ .= "<td class='percent_column_wrap'></td>";
                                    $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                } else if ($proofgroupDetails["applicable"]) {
                                    if (empty($milestoneDetails["resolution_method"])) {
                                        $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"resolution method is not defined\">00/00/00</td>";
                                        $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                        $new_row_ .= "<td class='percent_column_wrap'></td>";
                                        $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                    } else {
                                        $dt_disp = '';

                                        if (empty($proofgroupDetails["actual_date"])) {
                                            if ($milestoneDetails["resolution_method"] === 'calculateFilesToPrinterMilestone') {
                                                $result = MilestoneResolutionFunctions::calculateFilesToPrinterMilestone($project_id, $subset->id, 'subset', false, $proofgroupDetails);

                                                if ($logProfile) {
                                                    self::writeLog($logProfile, "End calculateFilesToPrinterMilestone resolution method run.");
                                                }
                                            } else {
                                                $result = MilestoneResolutionFunctions::$milestoneDetails["resolution_method"]($project_id, $subset->id, 'subset');

                                                if ($logProfile) {
                                                    self::writeLog($logProfile, "End {$milestoneDetails["resolution_method"]} resolution method run.");
                                                }
                                            }

                                            $last_resolution_response = (array)self::g_resolution_res($milestoneDetails["resolution_method"], $project_id, $subset->id, 'subset');
                                            if ($last_resolution_response) {
                                                $last_resolution_percent_response = $last_resolution_response['percent_complete'];
                                                $last_resolution_supplied_complete = "<span class='num_supplied'>{$last_resolution_response['num_supplied']}</span>/<span class='num_required'>{$last_resolution_response['num_required']}</span>";
                                            } else {
                                                $last_resolution_percent_response = '';
                                                $last_resolution_supplied_complete = '';
                                            }

                                            if (self::is_result_complete($result)) {
                                                self::set_pgm_complete($proofgroupDetails, $result);
                                                self::set_satisfy_condition_for_actually_set($milestoneDetails, 'subset', $project_id, $subset->id);
                                            }

                                            if ($logProfile) {
                                                self::writeLog($logProfile, "End check comp.");
                                            }

                                            $exploded_result = explode(":", trim($result));

                                            $threshold = $milestoneDetails["threshold"];
                                            if (substr($milestoneDetails['system_name'], 0, 2) === 'r2') {
                                                $threshold = 100;
                                            }

                                            if (isset($exploded_result[1]) && $exploded_result[1] >= $threshold) {
                                                $dt_disp = date("m/d/y");
                                                $date_line = "<font class=\"achieved\" >" . $dt_disp . "</font>";
                                                $row_is_achieved = true;
                                                $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"" . $exploded_result[0] . "\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($milestoneDetails, $proofgroupDetails) . "</td>";
                                                $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                                $new_row_ .= "<td class='percent_column_wrap'>{$last_resolution_percent_response}</td>";
                                                $new_row_ .= "<td class='supplied_complete_wrap'>{$last_resolution_supplied_complete}</td>";
                                                if ($is_allowed_to_set || ($isProductionAssistant && $milestone_->name === 'Preproduction Meeting')) {
                                                    if (empty($proofgroupDetails["actual_date"])) {
                                                        //$response .= "<td align=\"center\"><img src=\"../images/delete.png\" title=\"Mark as Achieved\" onclick=\"setMilestone(".$proofgroupDetails["id"].", ".$sr_no.")\"></td>";
                                                        $new_row_ .= "<td align=\"center\" class='set_milestone_column'><input type=\"checkbox\" name=\"set_" . $sr_no . "\" onchange=\"if(this.checked){setMilestone(" . $proofgroupDetails["id"] . ", " . $sr_no . ")}\"></td>";
                                                    }
                                                } elseif ($isProductionAssistant) {
                                                    $new_row_ .= '<td></td>';
                                                }
                                            } else {
                                                $temp_date = "00/00/00";
                                                $exploded_date = explode("-", $proofgroupDetails["estimated_date"]);

                                                if (count($exploded_date) === 3) {
                                                    $temp_date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                                                }

                                                $class = $this->get_status_class($proofgroupDetails["estimated_date"], $proofgroupDetails["actual_date"]);

                                                if ($temp_date === "00/00/00") {
                                                    $class = "";
                                                }

                                                $date_line = "<font class=\"" . $class . "\">" . $temp_date . "</font>" . self::get_message_link($proofgroupDetails) . self::get_estimated_date_previous_label($proofgroupDetails['estimated_date_previous']);
                                                $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"" . $exploded_result[0] . "\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($milestoneDetails, $proofgroupDetails) . "</td>";
                                                $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                                $new_row_ .= "<td class='percent_column_wrap'>" . $last_resolution_percent_response . "</td>";
                                                $new_row_ .= "<td class='supplied_complete_wrap'>{$last_resolution_supplied_complete}</td>";
                                                if ($is_allowed_to_set || ($isProductionAssistant && $milestone_->name === 'Preproduction Meeting')) {
                                                    if (empty($proofgroupDetails["actual_date"])) {
                                                        //$response .= "<td align=\"center\"><img src=\"../images/delete.png\" title=\"Mark as Achieved\" onclick=\"setMilestone(".$proofgroupDetails["id"].", ".$sr_no.")\"></td>";
                                                        $new_row_ .= "<td align=\"center\" class='set_milestone_column'><input type=\"checkbox\" name=\"set_" . $sr_no . "\" onchange=\"if(this.checked){setMilestone(" . $proofgroupDetails["id"] . ", " . $sr_no . ")}\"></td>";

                                                    }
                                                } elseif ($isProductionAssistant) {
                                                    $new_row_ .= '<td></td>';
                                                }
                                                $dt_disp = $temp_date;
                                            }
                                        } else {
                                            self::set_satisfy_condition_for_actually_set($milestoneDetails, 'subset', $project_id, $subset->id);
                                            $exploded_date = explode("-", $proofgroupDetails["actual_date"]);
                                            $dt_disp = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                                            $date_line = "<font class=\"achieved\">" . $dt_disp . "</font>";
                                            $row_is_achieved = true;
                                            $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Front - 100% | Back - 100%\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($milestoneDetails, $proofgroupDetails) . "</td>";
                                            $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                            $new_row_ .= "<td class='percent_column_wrap'></td>";
                                            $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                        }

                                        if (isset(self::$proof_milestone_round_map[$milestoneDetails["resolution_method"]])) {
                                            ProofGroupProofSetContainer::set_due_back_date($project_id, $subset->id, 'subset', self::$proof_milestone_round_map[$milestoneDetails["resolution_method"]], $dt_disp);
                                        }
                                    }
                                } else {
                                    $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Milestone not applicable\">00/00/00</td>";
                                    $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                    $new_row_ .= "<td class='percent_column_wrap'></td>";
                                    $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                    if ($is_allowed_to_set || ($isProductionAssistant && $milestone_->name === 'Preproduction Meeting')) {
                                        if (empty($proofgroupDetails["actual_date"])) {
                                            //$response .= "<td align=\"center\"><img src=\"../images/delete.png\" title=\"Mark as Achieved\" onclick=\"setMilestone(".$proofgroupDetails["id"].", ".$sr_no.")\"></td>";
                                            $new_row_ .= "<td align=\"center\" class='set_milestone_column'><input type=\"checkbox\" name=\"set_" . $sr_no . "\" onchange=\"if(this.checked){setMilestone(" . $proofgroupDetails["id"] . ", " . $sr_no . ")}\"></td>";
                                        }
                                    } elseif ($isProductionAssistant) {
                                        $new_row_ .= '<td></td>';
                                    }
                                }
                            } else {
                                $new_row_ .= "<td class='milestoneinfoholder' id='milestoneinfoholder_{$user_to_review->id}_{$projecMilestoneDetails['id']}'>" . $milestone_->name . "</td>";
                                $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Milestone not defined\">00/00/00</td>";
                                $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                $new_row_ .= "<td class='percent_column_wrap'></td>";
                                $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                            }
                        } else {
                            $new_row_ .= "<td class='milestoneinfoholder' id='milestoneinfoholder_{$user_to_review->id}'>" . $milestone_->name . "</td>";
                            $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Milestone not found for this project\">00/00/00</td>";
                            $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                            $new_row_ .= "<td class='percent_column_wrap'></td>";
                            $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                        }
                        $new_row_ .= "</tr>";

                        if ($surpress_achieved_rows && $row_is_achieved) {

                        } else {
                            $response .= $new_row_;
                            $sr_no++;
                        }
                    }

                    if ($logProfile) {
                        self::writeLog($logProfile, "End user milestones subsets.");
                    }

                    if ($boardNumbers && count($boardNumbers)) {
                        foreach ($boardNumbers as $boardNumber) {
                            $select = $cardsClass->getAdapter()->select()
                                ->from('cards', array('no_of_cards' => 'count(*)'))
                                ->join('card_panels', 'cards.id=card_panels.card_id', array())
                                ->join('subsets', 'subsets.id=cards.subset_id', array())
                                ->join('components', 'components.id=subsets.component_id', array())
                                ->join('projects', 'projects.id=components.project_id', array())
                                ->where('projects.id = ?', $project_id)
                                ->where('subsets.id = ?', $subset->id)
                                ->where('card_panels.board = ?', $boardNumber);

                            $results = $cardsClass->getAdapter()->fetchAll($select);
                            $board_name = "{$subset->name} - Board {$boardNumber}";
                            $board_name_query = "SELECT alias FROM board_status WHERE project_id=" . $project_id . " AND board=" . $boardNumber;
                            $alias_resultset = mysql_query($board_name_query);
                            self::get_proofs_for_UI_container_display($project_id, $boardNumber, 'board');

                            if (mysql_num_rows($alias_resultset) > 0) {
                                $alias_data_set = mysql_fetch_array($alias_resultset);

                                if ($alias_data_set["alias"] != "") {
                                    $board_name .= ' - ' . ucwords($alias_data_set["alias"]);
                                }
                            }

                            foreach ($user_milestones as $milestone_id => $milestone_) {
                                if ($milestones_to_include && count($milestones_to_include)
                                    && !in_array($milestone_id, $milestones_to_include)) {
                                    continue;
                                }

                                $subBoardConcat = "{$subset->id}_{$boardNumber}";
                                $milestoneDetails = $milestonesClass->fetchById($milestone_id);
                                $sequence_class = "sequence_no_{$milestoneDetails['sequence_no']}";
                                $group_class = "group_subset_board_{$subset->id}_{$boardNumber} group_row";
                                $new_row_ = "<tr id=\"row_" . $sr_no . "\" class='{$sequence_class} {$group_class} milestoneid_{$milestone_id}'>";
                                $row_is_achieved = false;
                                $row_is_scheduled = false;
                                $new_row_ .= "<td class='project_code_td' title=\"" . $projectDetails["name"] . "\">" . $projectDetails["code"] . "</td><td title=\"" . $user_to_review->getFirstInitialLastName() . "\">" . $user_to_review->getFirstInitialLastName() . "</td>";
                                $new_row_ .= "<td><a target=\"_blank\" href=\"" . URL_APPLICATION_BASE . "Dashboard/DashSubsetDetails.php?boardId=" . $boardNumber . "&projectId=" . $projectDetails["id"] . "&showByBoard=1\">" . $board_name . " (" . $results[0]["no_of_cards"] . ")</a></td>";
                                $projecMilestoneDetails = self::gProjectMilestoneByProjectAndMilestone($project_id, $milestone_id);

                                if ($projecMilestoneDetails) {
                                    $proofgroupDetails = self::gProofGroupMilestoneBySubsetAndProjectMilestone($projecMilestoneDetails["id"], $subBoardConcat, 'subset_board');

                                    if ($proofgroupDetails) {
                                        if ($proofgroupDetails['disputed']) {
                                            $disputed_class = ' disputed';
                                            $disputed_to_name = $proofgroupDetails->get_disputed_to_full_name();
                                        } else {
                                            $disputed_class = '';
                                            $disputed_to_name = '';
                                        }

                                        $new_row_ .= "<td class='milestoneinfoholder{$disputed_class}' id='milestoneinfoholder_{$user_to_review->id}_{$projecMilestoneDetails['id']}_{$proofgroupDetails['id']}'>" . self::get_star_link($proofgroupDetails) . "<span class='milestone_name_txt'>" . $milestone_->name . "</span><span class='milestoneinfoholder_hidden'><span class='dispute_assigned_to_name_str'>{$disputed_to_name} to follow up</span></span></td>";

                                        if ($proofgroupDetails["applicable"]) {
                                            if (!empty($proofgroupDetails["estimated_date"])) {
                                                $row_is_scheduled = true;
                                            }

                                            if (empty($milestoneDetails["resolution_method"])) {
                                                $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"resolution method is not defined\">00/00/00</td>";
                                                $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                                $new_row_ .= "<td class='percent_column_wrap'></td>";
                                                $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                            } else {
                                                $dt_disp = '';

                                                if (empty($proofgroupDetails["actual_date"])) {
                                                    if ($milestoneDetails["resolution_method"] === 'calculateFilesToPrinterMilestone') {
                                                        $result = MilestoneResolutionFunctions::calculateFilesToPrinterMilestone($project_id, $subBoardConcat, 'subset_board', false, $proofgroupDetails);
                                                    } else {
                                                        $result = MilestoneResolutionFunctions::$milestoneDetails["resolution_method"]($project_id, $subBoardConcat, 'subset_board');
                                                    }

                                                    $last_resolution_response = (array)self::g_resolution_res($milestoneDetails["resolution_method"], $project_id, $subBoardConcat, 'subset_board');

                                                    if ($last_resolution_response) {
                                                        $last_resolution_percent_response = $last_resolution_response['percent_complete'];
                                                        $last_resolution_supplied_complete = "<span class='num_supplied'>{$last_resolution_response['num_supplied']}</span>/<span class='num_required'>{$last_resolution_response['num_required']}</span>";
                                                    } else {
                                                        $last_resolution_percent_response = '';
                                                        $last_resolution_supplied_complete = '';
                                                    }

                                                    if (self::is_result_complete($result)) {
                                                        self::set_pgm_complete($proofgroupDetails, $result);
                                                        self::set_satisfy_condition_for_actually_set($milestoneDetails, 'subset_board', $project_id, $subBoardConcat);
                                                    }

                                                    $exploded_result = explode(":", trim($result));

                                                    $threshold = $milestoneDetails["threshold"];
                                                    if (substr($milestoneDetails['system_name'], 0, 2) === 'r2') {
                                                        $threshold = 100;
                                                    }

                                                    if ($exploded_result[1] >= $threshold) {
                                                        $dt_disp = date("m/d/y");
                                                        $date_line = "<font class=\"achieved\" >" . $dt_disp . "</font>";
                                                        $row_is_achieved = true;
                                                        $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"" . $exploded_result[0] . "\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($milestoneDetails, $proofgroupDetails) . "</td>";
                                                        $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                                        $new_row_ .= "<td class='percent_column_wrap'>" . $last_resolution_percent_response . "</td>";
                                                        $new_row_ .= "<td class='supplied_complete_wrap'>{$last_resolution_supplied_complete}</td>";
                                                        if ($is_allowed_to_set || ($isProductionAssistant && $milestone_->name === 'Preproduction Meeting')) {
                                                            if (empty($proofgroupDetails["actual_date"])) {
                                                                //$response .= "<td align=\"center\"><img src=\"../images/delete.png\" title=\"Mark as Achieved\" onclick=\"setMilestone(".$proofgroupDetails["id"].", ".$sr_no.")\"></td>";
                                                                $new_row_ .= "<td align=\"center\" class='set_milestone_column'><input type=\"checkbox\" name=\"set_" . $sr_no . "\" onchange=\"if(this.checked){setMilestone(" . $proofgroupDetails["id"] . ", " . $sr_no . ")}\"></td>";
                                                            }
                                                        } elseif ($isProductionAssistant) {
                                                            $new_row_ .= '<td></td>';
                                                        }
                                                    } else {
                                                        $temp_date = "00/00/00";
                                                        $exploded_date = explode("-", $proofgroupDetails["estimated_date"]);

                                                        if (count($exploded_date) === 3) {
                                                            $temp_date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                                                        }

                                                        $class = $this->get_status_class($proofgroupDetails["estimated_date"], $proofgroupDetails["actual_date"]);

                                                        if ($temp_date === "00/00/00") {
                                                            $class = "";
                                                        }

                                                        $date_line = "<font class=\"" . $class . "\">" . $temp_date . "</font>" . self::get_message_link($proofgroupDetails) . self::get_estimated_date_previous_label($proofgroupDetails['estimated_date_previous']);
                                                        $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"" . $exploded_result[0] . "\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($milestoneDetails, $proofgroupDetails) . "</td>";
                                                        $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                                        $new_row_ .= "<td class='percent_column_wrap'>" . $last_resolution_percent_response . "</td>";
                                                        $new_row_ .= "<td class='supplied_complete_wrap'>{$last_resolution_supplied_complete}</td>";

                                                        if ($is_allowed_to_set || ($isProductionAssistant && $milestone_->name === 'Preproduction Meeting')) {
                                                            if (empty($proofgroupDetails["actual_date"])) {
                                                                $new_row_ .= "<td align=\"center\" class='set_milestone_column'><input type=\"checkbox\" name=\"set_" . $sr_no . "\" onchange=\"if(this.checked){setMilestone(" . $proofgroupDetails["id"] . ", " . $sr_no . ")}\"></td>";
                                                            }
                                                        } else if ($isProductionAssistant) {
                                                            $new_row_ .= '<td></td>';
                                                        }

                                                        $dt_disp = $temp_date;
                                                    }
                                                } else {
                                                    self::set_satisfy_condition_for_actually_set($milestoneDetails, 'subset_board', $project_id, $subBoardConcat);
                                                    $exploded_date = explode("-", $proofgroupDetails["actual_date"]);
                                                    $dt_disp = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                                                    $date_line = "<font class=\"achieved\">" . $dt_disp . "</font>";
                                                    $row_is_achieved = true;
                                                    $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Front - 100% | Back - 100%\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($milestoneDetails, $proofgroupDetails) . "</td>";
                                                    $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                                    $new_row_ .= "<td class='percent_column_wrap'></td>";
                                                    $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                                }

                                                if (isset(self::$proof_milestone_round_map[$milestoneDetails["resolution_method"]])) {
                                                    ProofGroupProofSetContainer::set_due_back_date($project_id, $boardNumber, 'board', self::$proof_milestone_round_map[$milestoneDetails["resolution_method"]], $dt_disp);
                                                }
                                            }
                                        } else {
                                            $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Milestone not applicable\">00/00/00</td>";
                                            $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                            $new_row_ .= "<td class='percent_column_wrap'></td>";
                                            $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                            if ($is_allowed_to_set || ($isProductionAssistant && $milestone_->name === 'Preproduction Meeting')) {
                                                if (empty($proofgroupDetails["actual_date"])) {
                                                    $new_row_ .= "<td align=\"center\" class='set_milestone_column'><input type=\"checkbox\" name=\"set_" . $sr_no . "\" onchange=\"if(this.checked){setMilestone(" . $proofgroupDetails["id"] . ", " . $sr_no . ")}\"></td>";
                                                }
                                            } elseif ($isProductionAssistant) {
                                                $new_row_ .= '<td></td>';
                                            }
                                        }
                                    } else {
                                        $new_row_ .= "<td class='milestoneinfoholder' id='milestoneinfoholder_{$user_to_review->id}_{$projecMilestoneDetails['id']}'>" . $milestone_->name . "</td>";
                                        $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Milestone not defined\">00/00/00</td>";
                                        $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                        $new_row_ .= "<td class='percent_column_wrap'></td>";
                                        $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                    }
                                } else {
                                    $new_row_ .= "<td class='milestoneinfoholder' id='milestoneinfoholder_{$user_to_review->id}'>" . $milestone_->name . "</td>";
                                    $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Milestone not found for this project\">00/00/00</td>";
                                    $new_row_ .= "<td class='priority_column'>" . $milestone_->sequence_no . "</td>";
                                    $new_row_ .= "<td class='percent_column_wrap'></td>";
                                    $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                                }

                                $new_row_ .= "</tr>";

                                if (!$row_is_scheduled || ($surpress_achieved_rows && $row_is_achieved)) {

                                } else {
                                    $response .= $new_row_;
                                    $sr_no++;
                                }
                            }
                        }
                    }

                    if ($logProfile) {
                        self::writeLog($logProfile, "End subset-boards.");
                    }
                }
            }
        }

        if ($logProfile) {
            self::writeLog($logProfile, "End loop.");
        }

        $response .= "</tbody></table></div></div>";
        $response .= "<div class='sched-wrap' data-itemnameplural='proofs assigned'>";
        $response .= "<div class='sched-wrap-head'><h1>Proofs Assigned</h1></div>";
        $response .= "<div class='sched-wrap-body'>";
        $response .= ProofGroupProofSetContainer::get_table_display();
        $response .= "</div></div>";

        if ($logProfile) {
            self::writeLog($logProfile, "End proof container table display.");
        }

        $response .= "<script type=\"text/javascript\">";
        $response .= "document.getElementById('rows').value = " . ($sr_no - 1);
        $response .= "</script>";

        if ($logProfile) {
            self::writeLog($logProfile, "End func.");
        }

        return $response;
    }

    public function getUserMilestoneStatusQuickLookup($user_id = null, $from_project = null, $User = null, $from_projects = null,
                                                      $managers_with_project_role = null, $suppress_achieved_rows = false,
                                                      $milestones_to_include = null, $show_filters = true)
    {
        $response = "";
        $sr_no = 1;
        $is_allowed_to_set = FALSE;
        $project = null;
        $userRolesClass = new UserRoles();
        $rolesClass = new Roles();
        $milestonesClass = new Milestones();
        $projectsClass = new Projects();
        $UsersTable = new Users();

        if (!$User) {
            $User = $UsersTable->fetchById($_SESSION['Login']['UserID'], true);
        }

        $isProductionAssistant = $User->hasRole('Production Assistant');

        if ($User->has_perm('Set Milestone', 'update')
            || $User->has_perm('Set Milestone', 'create')) {
            $is_allowed_to_set = TRUE;
        }

        $users_to_review = array();

        if ($user_id) {
            if (!is_array($user_id)) {
                $user_id = (array)$user_id;
            }

            foreach ($user_id as $u_id) {
                $users_to_review[$u_id] = $UsersTable->fetchById($u_id, true);
            }
        } else if ($from_project) {
            $project = $projectsClass->fetchById($from_project);
            $managers = $project->fetchManagers($UsersTable, $managers_with_project_role);

            foreach ($managers as $manager) {
                $users_to_review[$manager->id] = $manager;
            }
        } else if ($from_projects) {
            $user_milestones_ = array();

            foreach ($from_projects as $from_project_) {
                $managers = $from_project_->fetchManagers($UsersTable, $managers_with_project_role);
                $implemented_milstones_for_project = array();

                foreach ($managers as $manager) {
                    $users_to_review[$manager->id] = $manager;

                    $role_ = $rolesClass->fetchByName($manager->user_role_context);
                    $milestonesDetails = $milestonesClass->fetchByRoleId($role_->id, true);

                    foreach ($milestonesDetails as $milestone) {
                        if (isset($implemented_milstones_for_project[$milestone->id])) {
                            continue;
                        }

                        if (empty($milestones_to_include) || in_array($milestone->id, $milestones_to_include)) {
                            $user_milestones_[$from_project_->id][$manager->id][$milestone->id] = $milestone;
                        }

                        $implemented_milstones_for_project[$milestone->id] = true;
                    }
                }
            }
        }

        if (!count($users_to_review)) {
            return "<br><br><center><font color=\"#FF0000\"><b>No users assigned to this project</b></font></center>";
        }

        $response .= "<div class='sched-wrap' data-itemnameplural='prepress tasks'>";
        $response .= "<div class='sched-wrap-head'>
							<h1>Prepress Tasks</h1>
							<img class='export_schedule_to_excel' data-tableident='anyid' title='Export to excel' src='../images/blue-down-arrow.png'/>";

        if ($show_filters) {
            $response .= "<table style='display: none;'><tr class='sched-wrap-head-filters-wrap' id='prepress_tasks_filters'>";

            $response .= "<th><select class='project_filter prepress' data-targetid='anyid'></select></th><th></th>";

            $response .= "<th></th>
							<th><select class='milestone_filter prepress' data-targetid='anyid'></select></th>
							<th></th>
							<th class='priority_column'></th>
							<!--<th></th>-->
							<th></th>";

            if ($is_allowed_to_set || $isProductionAssistant) {
                $response .= "<th></th>";
            }

            $response .= "</tr></table>";
        }

        $response .= "</div>";

        $response .= "<div class='sched-wrap-body'>";
        $response .= "<div><div id=\"hide_show_row\" style=\"display:none;\" class=\"showHideDiv\"></div></div>";
        $response .= "<table class=\"sortable\" id=\"anyid\">";
        $response .= "<thead><tr>";

        $response .= "<th>Project</th><th>User</th>";

        $response .= "<th>Subset</th>";
        $response .= "<th align=\"center\">Task</th>";
        $response .= "<th align=\"center\" class='date_column'>Date</th>";
        $response .= "<th align=\"center\" class='priority_column'>Priority</th>";
        $response .= "<th align=\"center\" class='percent_column'>%</th>";
        $response .= "<th align=\"center\" class='supplied_complete_column' title='Supplied / Required'>S/R</th>";

        if ($is_allowed_to_set || $isProductionAssistant) {
            $response .= "<th class='set_milestone_column'>Set</th>";
        }

        $response .= "</tr></thead><tbody>";

        /*if ($_SESSION['Login']['UserID'] == 24
            && $User->username === 'kpeters') {
            echo "<pre>";
            print_r($users_to_review);
            echo "</pre>";
            echo "<hr/>";
        }*/

        foreach ($users_to_review as $user_to_review) {
            if ($project) {
                $userProjects = array($project);
            } else if ($from_projects) {
                $userProjects = $from_projects;
            } else {
                $userProjects = $projectsClass->getUserProjects($user_to_review->id, true, null, true);
            }

            $userProjectMilestoneMap = array();

            if (!$from_projects) {
                $user_milestones = array();

                if ($from_project) {
                    $role_ = $rolesClass->fetchByName($user_to_review->user_role_context);
                    $milestonesDetails = $milestonesClass->fetchByRoleId($role_->id, true);

                    foreach ($milestonesDetails as $milestone) {
                        if (!array_key_exists($milestone->id, $user_milestones)) {
                            if (empty($milestones_to_include) || in_array($milestone->id, $milestones_to_include)) {
                                $user_milestones[$milestone->id] = $milestone;
                            }
                        }
                    }
                } else {
                    $userRoles = $userRolesClass->getUserRolesByUserId($user_to_review->id);

                    foreach ($userProjects as $userProject) {
                        $userProjectMilestoneMap[$userProject['id']] = array();

                        foreach ($userProject as $userProjectProp => $userProjectPropVal) {
                            if ($userProjectPropVal === $user_to_review->id &&
                                array_key_exists($userProjectProp, Projects::$userRoleProjectPropMap)) {
                                foreach ($userRoles as $userRole) {
                                    if (Projects::$userRoleProjectPropMap[$userProjectProp] === $userRole->getRole()->role_name) {
                                        $milestonesDetails = $milestonesClass->fetchByRoleId($userRole->role_id, true);

                                        foreach ($milestonesDetails as $milestone) {
                                            if (empty($milestones_to_include) || in_array($milestone->id, $milestones_to_include)) {
                                                if (!array_key_exists($milestone->id, $user_milestones)) {
                                                    $user_milestones[$milestone->id] = $milestone;
                                                }

                                                $userProjectMilestoneMap[$userProject['id']][$milestone->id] = $milestone;
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            /*if ($_SESSION['Login']['UserID'] == 24
                && $User->username === 'kpeters') {
                echo "<pre>";
                print_r($managers_with_project_role);
                print_r($milestones_to_include);
                if (isset($user_milestones)) {
                    print_r($user_milestones);
                }
                print_r($userProjectMilestoneMap);
                echo "</pre>";
                echo "<hr/>";
            }*/

            $projectIdsSql = array();
            $milestoneIdsSql = array();

            foreach ($userProjects as $project_info_arr) {
                if ($from_projects) {
                    if (!isset($user_milestones_[$project_info_arr->id])
                        || !isset($user_milestones_[$project_info_arr->id][$user_to_review->id])) {
                        continue;
                    }

                    foreach ($user_milestones_[$project_info_arr->id][$user_to_review->id] as $milestone) {
                        if ($milestones_to_include
                            && count($milestones_to_include)
                            && !in_array($milestone->id, $milestones_to_include)) {
                            continue;
                        }

                        $milestoneIdsSql[] = $milestone->id;
                    }
                }

                $projectIdsSql[] = $project_info_arr['id'];
            }

            if (!empty($user_milestones)) {
                foreach ($user_milestones as $milestone_id__ => $user_milestone__) {
                    if (!in_array($milestone_id__, $milestoneIdsSql)) {
                        if ($milestones_to_include
                            && count($milestones_to_include)
                            && !in_array($milestone_id__, $milestones_to_include)) {
                            continue;
                        }

                        $milestoneIdsSql[] = $milestone_id__;
                    }
                }
            }

            if ($_SESSION['Login']['UserID'] == 24
                && $User->username === 'kpeters') {
                echo "<pre>";
                print_r($user_milestones);
                print_r($milestoneIdsSql);
                print_r($projectIdsSql);
                echo "</pre>";
                echo "<hr/>";
            }

            $projectIdsSql = array_unique($projectIdsSql);
            $milestoneIdsSql = array_unique($milestoneIdsSql);

            if (!count($projectIdsSql)) {
                continue;
            }

            if (!count($milestoneIdsSql)) {
                continue;
            }

            $projectIdsSql = implode(",", $projectIdsSql);
            $milestoneIdsSql = implode(",", $milestoneIdsSql);

            if ($suppress_achieved_rows) {
                $suppressAchievedSql = " and pgm.actual_date is null ";
            } else {
                $suppressAchievedSql = '';
            }

            $resTasks = mysql_query("select pr.id as project_id, 
                        pr.code as project_code,
                        pr.name as project_name,
                        su.id as subset_id,
                        su.name as subset_name,
                        pgm.applicable,
                        pgm.board_number,
                        pgm.disputed,
                        pgm.disputed_to,
                        pgm.estimated_date,
                        pgm.estimated_date_previous,
                        pgm.actual_date,
                        pm.id as project_milestone_id,
                        pgm.id as pgm_id,
                        pgm.star as pgm_star,
                        su.schedule_star as su_star,
                        su.design_dropped_for_mastering_satisfied_at,
                        m.id as milestone_id,
                        m.sequence_no,
                        m.system_name,
                        m.resolution_method,
                        m.name as milestone_name,
                        sus.all_dnc,
                        sus.milestone_response_cache,
                        pgmn.id note_id
                from projects pr
                inner join components co on pr.id = co.project_id
                inner join subsets su on co.id = su.component_id
                                        and su.name not like 'zzz%'
                inner join proofgroup_milestones pgm on su.id = pgm.subset_id
                                                        and pgm.applicable
                                                        and pgm.estimated_date is not null
                                                        {$suppressAchievedSql}
                inner join project_milestones pm on pgm.project_milestone_id = pm.id
                inner join milestones m on pm.milestone_id = m.id
                                            and m.id in ({$milestoneIdsSql})
                inner join subset_status sus on su.id = sus.subset_id
                                                and sus.all_dnc != " . DNCStatus::AllDNC . " 
                left join proofgroup_milestone_notes pgmn on pgmn.proofgroup_milestone_id = pgm.id
                where
                    co.project_id in ({$projectIdsSql})
                group by pgm.id
                order by pgm.estimated_date 
                ");

            while ($rowTask = mysql_fetch_assoc($resTasks)) {
                if ($from_projects) {
                    if (!isset($user_milestones_[$rowTask['project_id']])
                        || !isset($user_milestones_[$rowTask['project_id']][$user_to_review->id])) {
                        continue;
                    }
                }

                if (count($userProjectMilestoneMap)
                    && !isset($userProjectMilestoneMap[$rowTask['project_id']][$rowTask['milestone_id']])) {
                    continue;
                }

                $dnc_type_str = Subset::get_dnc_status_string($rowTask['all_dnc']);

                if ($rowTask['board_number']) {
                    self::get_proofs_for_UI_container_display($rowTask['project_id'],
                        $rowTask['board_number'], 'board');
                } else {
                    self::get_proofs_for_UI_container_display($rowTask['project_id'],
                        $rowTask['subset_id'], 'subset');
                }

                $milestoneResponseCache = null;

                if ($rowTask['milestone_response_cache']) {
                    $milestoneResponseCache = json_decode($rowTask['milestone_response_cache'], true);

                    if (empty($milestoneResponseCache)) {
                        $milestoneResponseCache = null;
                    }
                }

                $sequence_class = "sequence_no_{$rowTask['sequence_no']}";

                if ($rowTask['board_number']) {
                    $group_class = "group_subset_board_{$rowTask['subset_id']}_{$rowTask['board_number']} group_row";
                } else {
                    $group_class = "group_subset_{$rowTask['subset_id']} group_row";
                }

                $new_row_ = "<tr id=\"row_" . $sr_no . "\" class='{$dnc_type_str} {$sequence_class} {$group_class} milestoneid_{$rowTask['milestone_id']}'>";
                $new_row_ .= "<td class='project_code_td' title=\"" . $rowTask['project_name'] . "\">" . $rowTask["project_code"] . "</td><td title=\"" . $user_to_review->getFirstInitialLastName() . "\">" . $user_to_review->getFirstInitialLastName() . "</td>";

                if ($rowTask['board_number']) {
                    $new_row_ .= "<td><a target=\"_blank\" href=\"" . URL_APPLICATION_BASE . "Dashboard/DashSubsetDetails.php?boardId=" . $rowTask['board_number'] . "&projectId=" . $rowTask['project_id'] . "&showByBoard=1\">{$rowTask['subset_name']} - Board {$rowTask['board_number']}</a></td>";
                } else {
                    $new_row_ .= "<td class='subset_nm_link_wrap'><a target=\"_blank\" href=\"" . URL_APPLICATION_BASE . "Dashboard/DashSubsetDetails.php?subsetId=" . $rowTask['subset_id'] . "\">" . $rowTask['subset_name'] . "</a></td>";
                }

                $disputed_to_name = '';

                if ($rowTask['disputed'] && $rowTask['disputed_to']) {
                    $disputed_class = ' disputed';
                    $dispToUser = $UsersTable->fetchById($rowTask['disputed_to'], true);

                    if ($dispToUser) {
                        $disputed_to_name = $dispToUser->getFullName();
                    }
                } else {
                    $disputed_class = '';
                }

                if ($rowTask['pgm_star'] || $rowTask['su_star']) {
                    $starredFromSub = ($rowTask['su_star'] && !$rowTask['pgm_star']) ? 'pg_starred_sub' : '';
                    $starLink = " <img src='../Messaging/images/on_star.png' id='starpgid_{$rowTask['pgm_id']}' class='pg_star pg_starred {$starredFromSub}'/>";
                } else {
                    $starLink = " <img src='../Messaging/images/off_star.gif' id='starpgid_{$rowTask['pgm_id']}' class='pg_star'/>";
                }

                if ($rowTask['system_name'] === 'dm_up'
                    && $rowTask['design_dropped_for_mastering_satisfied_at']
                    && $rowTask['design_dropped_for_mastering_satisfied_at'] != '0000-00-00 00:00:00') {
                    $droppedDateFormat = date('n/j/Y', strtotime($rowTask['design_dropped_for_mastering_satisfied_at']));
                    $additionalInfo = "<img title='Dropped on {$droppedDateFormat}' src='../images/down-black-arrow.png' />";
                } else {
                    $additionalInfo = "";
                }

                $new_row_ .= "<td class='milestoneinfoholder{$disputed_class}' id='milestoneinfoholder_{$user_to_review->id}_{$rowTask['project_milestone_id']}_{$rowTask['pgm_id']}'>" . $starLink . "<span class='milestone_name_txt'>" . $rowTask['milestone_name'] . "</span>{$additionalInfo}<span class='milestoneinfoholder_hidden'><span class='dispute_assigned_to_name_str'>{$disputed_to_name} to follow up</span></span></td>";

                if (empty($rowTask["actual_date"])) {
                    $last_resolution_percent_response = '';
                    $last_resolution_supplied_complete = '';
                    $exploded_result = "";

                    if (!$rowTask['board_number'] && $milestoneResponseCache) {
                        $last_resolution_response = self::g_resolution_res_from_arr($rowTask["resolution_method"], $rowTask['project_id'], $rowTask['subset_id'], 'subset', $milestoneResponseCache);

                        if ($last_resolution_response) {
                            $last_resolution_percent_response = $last_resolution_response['percent_complete'];
                            $last_resolution_supplied_complete = "<span class='num_supplied'>{$last_resolution_response['num_supplied']}</span>/<span class='num_required'>{$last_resolution_response['num_required']}</span>";
                            $exploded_result = "{$last_resolution_response['num_supplied']}/{$last_resolution_response['num_required']} - {$last_resolution_percent_response}%";
                        }
                    }

                    $temp_date = "00/00/00";
                    $exploded_date = explode("-", $rowTask["estimated_date"]);

                    if (count($exploded_date) === 3) {
                        $temp_date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                    }

                    $class = $this->get_status_class($rowTask["estimated_date"], $rowTask["actual_date"]);

                    if ($temp_date === "00/00/00") {
                        $class = "";
                    }

                    if ($rowTask['note_id']) {
                        $msgLink = " <img src='../images/comment.png' id='openpgmessages_{$rowTask['pgm_id']}' class='open_message message_opened'/>";
                    } else {
                        $msgLink = "";
                    }

                    if ($rowTask['estimated_date_previous']) {
                        $prev_format = date("m/d/Y", strtotime($rowTask['estimated_date_previous']));

                        $prevEstimate = "
                            <img src='../images/previous_back.png' title='This estimated date was previous set to: {$prev_format}' class='estimated_date_previous_img'/>
                        ";
                    } else {
                        $prevEstimate = "";
                    }

                    $date_line = "<font class=\"" . $class . "\">" . $temp_date . "</font>" . $msgLink . $prevEstimate;
                    $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"" . $exploded_result . "\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($rowTask, $rowTask) . "</td>";
                    $new_row_ .= "<td class='priority_column'>" . $rowTask['sequence_no'] . "</td>";
                    $new_row_ .= "<td class='percent_column_wrap'>" . $last_resolution_percent_response . "</td>";
                    $new_row_ .= "<td class='supplied_complete_wrap'>{$last_resolution_supplied_complete}</td>";
                    if ($is_allowed_to_set || ($isProductionAssistant
                            && $rowTask['milestone_name'] === 'Preproduction Meeting')) {
                        $new_row_ .= "<td align=\"center\" class='set_milestone_column'><input type=\"checkbox\" name=\"set_" . $sr_no . "\" onchange=\"if(this.checked){setMilestone(" . $rowTask["pgm_id"] . ", " . $sr_no . ")}\"></td>";
                    } elseif ($isProductionAssistant) {
                        $new_row_ .= '<td></td>';
                    }

                    $dt_disp = $temp_date;
                } else {
                    $exploded_date = explode("-", $rowTask["actual_date"]);
                    $dt_disp = $exploded_date[1] . "/" . $exploded_date[2] . "/" . substr($exploded_date[0], 2, 2);
                    $date_line = "<font class=\"achieved\">" . $dt_disp . "</font>";
                    $new_row_ .= "<td class='due_date_td_wrap' id=\"cell_" . $sr_no . "\" align=\"center\" title=\"Front - 100% | Back - 100%\">" . $date_line . $this->getAdditionalEstimatedDateColumnInfo($rowTask, $rowTask) . "</td>";
                    $new_row_ .= "<td class='priority_column'>" . $rowTask['sequence_no'] . "</td>";
                    $new_row_ .= "<td class='percent_column_wrap'></td>";
                    $new_row_ .= "<td class='supplied_complete_wrap'></td>";
                }

                if (isset(self::$proof_milestone_round_map[$rowTask["resolution_method"]])) {
                    ProofGroupProofSetContainer::set_due_back_date($rowTask['project_id'], $rowTask['subset_id'], 'subset', self::$proof_milestone_round_map[$rowTask["resolution_method"]], $dt_disp);
                }

                $new_row_ .= "</tr>";
                $response .= $new_row_;
                $sr_no++;
            }
        }

        foreach (array_keys($users_to_review) as $userId_) {
            self::get_proofs_for_UI_container_display_for_user_assigned($userId_);
        }

        $response .= "</tbody></table></div></div>";
        $response .= "<div class='sched-wrap' data-itemnameplural='proofs assigned'>";
        $response .= "<div class='sched-wrap-head'><h1>Related Proofs and DMs</h1></div>";
        $response .= "<div class='sched-wrap-body'>";
        $response .= ProofGroupProofSetContainer::get_table_display();
        $response .= "</div></div>";

        $response .= "<script type=\"text/javascript\">";
        $response .= "document.getElementById('rows').value = " . ($sr_no - 1);
        $response .= "</script>";

        return $response;
    }

    public static function set_satisfy_condition_for_actually_set($milestoneDetails, $called_for, $project_id, $ident)
    {
        $unq_str = "{$called_for}_{$project_id}_{$ident}";
        $satisfied_str = "Front - 100% | Back - 100% - Milestone set:100";

        if ($milestoneDetails["resolution_method"] === 'calculateR1ProofReturnedMilestone') {
            self::$getSubsetR1ReturnedStatus_cache[$unq_str] = $satisfied_str;
        } else if ($milestoneDetails["resolution_method"] === 'calculateR2ProofPostedMilestone') {
            self::$getR2PostedStatus_cache[$unq_str] = $satisfied_str;
        } else if ($milestoneDetails["resolution_method"] === 'calculateR2ProofReturnedMilestone') {
            self::$getR2ReturnedStatus_cache[$unq_str] = $satisfied_str;
        } else if ($milestoneDetails["resolution_method"] === 'calculateFilesToPrinterMilestone') {
            self::$shipped_to_cache[$unq_str] = $satisfied_str;
        }
    }
}
