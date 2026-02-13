<?php

require_once("class.ProofgroupMilestone.php");
require_once("class.Projects.php");
require_once("class.Milestones.php");
require_once("class.ProjectMilestones.php");
require_once("class.Users.php");
require_once("class.Board.php");
require_once("class.ProjectBoards.php");
require_once("class.ProofgroupMilestoneHistories.php");

require_once(PATH_APPLICATION_BASE . 'Messaging\\class.APIMessageCreate.php');
require_once(PATH_APPLICATION_BASE . 'api\\dashCrons.php');
require_once(PATH_APPLICATION_BASE . 'Scheduling\\includes\\ManageProjectScheduleViewHelper.php');
require_once(PATH_APPLICATION_BASE . 'Scheduling\\includes\\ManageProjectScheduleSaveHelper.php');

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class Proofgroupmilestones extends TableBaseAbstract
{
    protected $_name = 'proofgroup_milestones';
    protected $_rowClass = 'ProofgroupMilestone';

    /**
     * @param int $id
     * @return ProofgroupMilestone
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param $project_milestone_id
     * @return Proofgroupmilestone[]
     */
    public function fetchByProjectMilestoneId($project_milestone_id)
    {
        return $this->fetchAll($this->select()->where('project_milestone_id = ?', $project_milestone_id));
    }

    /**
     * @param int $subset_id
     * @param null|int $applicable
     * @return Proofgroupmilestone[]
     */
    public function fetchBySubsetId($subset_id, $applicable = null)
    {
        $q = $this->select()->where('subset_id = ?', $subset_id);

        if ($applicable !== null) {
            $q->where('applicable = ?', $applicable);
        }

        return $this->fetchAll($q);
    }

    /**
     * @param $project_milestone_id
     * @param $subset_id
     * @return ProofgroupMilestone
     */
    public function fetchByMilestoneAndSubset($project_milestone_id, $subset_id)
    {
        return $this->fetchRow(
            $this->select()
                ->where('project_milestone_id = ?', $project_milestone_id)
                ->where("subset_id = ?", $subset_id)
                ->where("board_number IS NULL")
        );
    }

    /**
     * @param $project_milestone_id
     * @param $board_number
     * @return ProofgroupMilestone
     */
    public function fetchByMilestoneAndBoard($project_milestone_id, $board_number)
    {
        return $this->fetchRow(
            $this->select()
                ->where('project_milestone_id = ?', $project_milestone_id)
                ->where("board_number = ?", $board_number)
                ->where("subset_id IS NULL")
        );
    }

    /**
     * @param $projectMilestoneId
     * @param $subsetId
     * @param $boardNumber
     * @return ProofgroupMilestone|null
     */
    public function fetchByMilestoneSubsetAndBoard($projectMilestoneId, $subsetId, $boardNumber)
    {
        return $this->fetchRow(
            $this->select()
                ->where('project_milestone_id = ?', $projectMilestoneId)
                ->where("subset_id = ?", $subsetId)
                ->where("board_number = ?", $boardNumber)
        );
    }

    /**
     * @param string $dateCol
     * @param string $start
     * @param string $end
     * @param array $includeMilestones
     * @param array $excludeMilestones
     * @return ProofgroupMilestone[]
     */
    public function fetchColDateBetween($dateCol, $start, $end, $includeMilestones = array(),
                                        $excludeMilestones = array(), $subject_list_editor = null)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pm' => 'project_milestones'), array())
            ->join(array('pr' => 'projects'), 'pr.id = pm.project_id', array())
            ->join(array('pgm' => 'proofgroup_milestones'), 'pm.id = pgm.project_milestone_id')
            ->where("pgm.{$dateCol} IS NOT NULL")
            ->where("NOT pr.is_test_project")
            ->where("pr.active")
            ->where('pgm.applicable = 1')
            ->where("NOT pr.shipped_product")
            ->where("DATE(pgm.{$dateCol}) >= ?", date('Y-m-d', strtotime($start)))
            ->where("DATE(pgm.{$dateCol}) <= ?", date('Y-m-d', strtotime($end)));

        if ($subject_list_editor) {
            $sel->where('pr.subject_list_editor = ?', $subject_list_editor->id);
        }

        if (count($includeMilestones)) {
            $sel->where('pm.milestone_id IN (?)', $includeMilestones);
        } else if (count($excludeMilestones)) {
            $sel->where('pm.milestone_id NOT IN (?)', $excludeMilestones);
        }

        return $this->fetchAll($sel);
    }

    /**
     * @param string $dateCol
     * @param string $start
     * @param string $end
     * @param array $includeMilestones
     * @param array $excludeMilestones
     * @return ProofgroupMilestone[]
     */
    public function fetchColDateBetweenWindow($dateCol, $start, $end, $includeMilestones = array(),
                                              $excludeMilestones = array(), ProjectCategory $projectCategory = null)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pm' => 'project_milestones'), array())
            ->join(array('pr' => 'projects'), 'pr.id = pm.project_id', array())
            ->join(array('pgm' => 'proofgroup_milestones'), 'pm.id = pgm.project_milestone_id')
            ->where("pgm.{$dateCol} IS NOT NULL")
            ->where("NOT pr.is_test_project")
            ->where('pgm.applicable = 1')
            ->where("DATE(pgm.{$dateCol}) >= ?", date('Y-m-d', strtotime($start)))
            ->where("DATE(pgm.{$dateCol}) <= ?", date('Y-m-d', strtotime($end)));

        if ($projectCategory) {
            $sel->where('pr.project_category_id = ?', $projectCategory->id);
        }

        if (count($includeMilestones)) {
            $sel->where('pm.milestone_id IN (?)', $includeMilestones);
        } else if (count($excludeMilestones)) {
            $sel->where('pm.milestone_id NOT IN (?)', $excludeMilestones);
        }

        return $this->fetchAll($sel);
    }

    /**
     * @param array $includeMilestones
     * @param array $excludeMilestones
     * @return ProofgroupMilestone[]
     */
    public function fetchPastDue($includeMilestones = array(), $excludeMilestones = array(),
                                 $subject_list_editor = null)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pm' => 'project_milestones'), array())
            ->join(array('pr' => 'projects'), 'pr.id = pm.project_id', array())
            ->join(array('pgm' => 'proofgroup_milestones'), 'pm.id = pgm.project_milestone_id')
            ->where("pgm.estimated_date IS NOT NULL")
            ->where("NOT pr.is_test_project")
            ->where("pr.active")
            ->where('pgm.applicable = 1')
            ->where("NOT pr.shipped_product")
            ->where("pgm.actual_date IS NULL")
            ->where("DATE(pgm.estimated_date) < ?", date('Y-m-d'));

        if ($subject_list_editor) {
            $sel->where('pr.subject_list_editor = ?', $subject_list_editor->id);
        }

        if (count($includeMilestones)) {
            $sel->where('pm.milestone_id IN (?)', $includeMilestones);
        }

        if (count($excludeMilestones)) {
            $sel->where('pm.milestone_id NOT IN (?)', $excludeMilestones);
        }

        return $this->fetchAll($sel);
    }

    /**
     * @param array $includeMilestones
     * @param array $excludeMilestones
     * @return ProofgroupMilestone[]
     */
    public function fetchPastDueWindow($windowStart, $windowEnd, $includeMilestones = array(), $excludeMilestones = array(),
                                       ProjectCategory $projectCategory = null)
    {
        $start = date('Y-m-d', strtotime($windowStart));
        $end = date('Y-m-d', strtotime($windowEnd));

        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pm' => 'project_milestones'), array())
            ->join(array('pr' => 'projects'), 'pr.id = pm.project_id', array())
            ->join(array('pgm' => 'proofgroup_milestones'), 'pm.id = pgm.project_milestone_id')
            ->where("pgm.estimated_date IS NOT NULL")
            ->where("NOT pr.is_test_project")
            ->where('pgm.applicable = 1')
            ->where("(pgm.actual_date IS NULL OR pgm.estimated_date > pgm.actual_date)")
            ->where("(DATE(pgm.estimated_date) >= ? OR (pgm.actual_date is not null AND DATE(pgm.actual_date) >= ?))", $start, $start)
            ->where("(DATE(pgm.estimated_date) <= ? OR (pgm.actual_date is not null AND DATE(pgm.actual_date) <= ?))", $end, $end);

        if ($projectCategory) {
            $sel->where('pr.project_category_id = ?', $projectCategory->id);
        }

        if (count($includeMilestones)) {
            $sel->where('pm.milestone_id IN (?)', $includeMilestones);
        }

        if (count($excludeMilestones)) {
            $sel->where('pm.milestone_id NOT IN (?)', $excludeMilestones);
        }

        return $this->fetchAll($sel);
    }

    public function get_estimated_date_previous_label($estimated_date_previous)
    {
        if (empty($estimated_date_previous)) return '';

        $prev_format = date("m/d/Y", strtotime($estimated_date_previous));

        return "
            <img src='../images/previous_back.png' title='This estimated date was previous set to: {$prev_format}' class='estimated_date_previous_img'/>
        ";
    }

    /**
     * @param Project|null $project
     * @return string
     * @throws Exception
     */
    public function fetchProjectSchedule($project)
    {
        if (!$project) {
            return "<center><font color=\"#FF0000\"><big><strong>Please select a project</strong></big></font></center>";
        }

        $milestone_array = array();
        $milestone_days_array = array();
        $projectMilestonesClass = new ProjectMilestones();
        $milestonesClass = new Milestones();
        $projectMilestones = $projectMilestonesClass->fetchByProjectId($project->id);

        if (!count($projectMilestones)) {
            return "<br><br><center><font color=\"#FF0000\"><big><strong>There are no milestones defined for project<br>Please define milestones first</strong></big></font></center>";
        }

        foreach ($projectMilestones as $projectMilestone) {
            $milestone_details = $milestonesClass->fetchById($projectMilestone["milestone_id"]);
            $milestone_array[$projectMilestone["id"]] = $milestone_details["name"];
            $milestone_days_array[$projectMilestone["id"]] = $projectMilestone["num_days_estimated"];
        }

        $milestoneKeys = array_keys($milestone_array);
        $max_id = array_pop($milestoneKeys);
        $response = "<form name=\"frmUpdateSchedule\" method=\"post\" action=\"\" onsubmit=\"populateEditArray();\">";
        $response .= "<table class=\"sortable tableWithFloatingHeader\" id=\"anyid\">";
        $response .= "<thead><tr><th><input class='group_chk_all' type='checkbox'/></th><th>Subset / Board</th>";

        foreach ($milestone_array as $milestone_name) {
            if (!empty(DesignTask::$prepress_manage_settings[$milestone_name])) {
                foreach (DesignTask::$prepress_manage_settings[$milestone_name] as $designTaskNameTP => $designTaskInfoTP) {
                    $response .= "<th class=\"milestone-datesorter\">" . DesignTask::$design_milestones[$designTaskNameTP]['name'] . "</th>";
                }
            }

            $response .= "<th class=\"milestone-datesorter\">" . $milestone_name . "</th>";
        }

        $response .= "</tr></thead><tbody>";
        $componentsClass = new Components();
        $subsetsClass = new Subsets();
        $components = $componentsClass->fetchByProject($project->id, "name");
        $MPSViewHelper = new ManageProjectScheduleViewHelper($project, $this, $milestone_array);

        foreach ($components as $component) {
            $subsets = $subsetsClass->fetchByComponent($component->id, "name", true);

            foreach ($subsets as $subset) {
                $response .= $MPSViewHelper->renderSubset($subset);
            }
        }

        $response .= "<tr class=\"sortbottom\" id=\"the_bottom_one\"><td align=\"center\" colspan=\"" . (count($milestone_array) + count(DesignTask::$prepress_manage_settings) + 2) . "\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px; max-width: 110px; display: inline;\" value=\"Update Schedule\" name=\"btnUpdate\" id=\"btnUpdate\" class=\"button2\"/></td></tr>";
        $response .= "</tbody></table>";
        $response .= "<input type=\"hidden\" name=\"max_id\" id=\"max_id\" value=\"" . $max_id . "\">";
        $response .= "<input type=\"hidden\" name=\"userID\" id=\"userID\" value=\"" . $_SESSION["Login"]["UserID"] . "\">";
        $response .= "<input type=\"hidden\" name=\"projectID\" id=\"projectID\" value=\"" . $project->id . "\">";
        $response .= "<input type=\"hidden\" name=\"clear_group_manual_dates\" id=\"clear_group_manual_dates\" value=\"\">";
        $response .= "<input type=\"hidden\" name=\"to_save_previous_dates\" id=\"to_save_previous_dates\" value=\"\">";
        $response .= "<input type=\"hidden\" name=\"edit_array_string\" id=\"edit_array_string\" value=\"\">";

        if ($MPSViewHelper->getScheduleExists()) {
            $response .= "<input type=\"hidden\" name=\"scheduleExists\" id=\"scheduleExists\" value=\"1\">";
        } else {
            $response .= "<input type=\"hidden\" name=\"scheduleExists\" id=\"scheduleExists\" value=\"0\">";
        }

        $response .= "</form>";

        $response .= "<script>";
        $response .= " var subset_days_array = {}; ";

        foreach ($milestone_days_array as $milestone_id => $milestone_days) {
            $response .= " subset_days_array[" . $milestone_id . "] = " . $milestone_days . "; ";

        }

        $response .= " var old_dates_array = {}; ";

        foreach ($MPSViewHelper->getOldDates() as $target_id => $target_value) {
            $response .= " old_dates_array[" . $target_id . "] = '" . $target_value . "'; ";
        }

        $response .= " var subsetsWithEstimatedBoardDates = " . json_encode($MPSViewHelper->getSubsetsWithEstimatedBoardDates()) . '; ';
        $allBoardNums = $MPSViewHelper->getAllBoardNumbers();
        sort($allBoardNums);
        $response .= " var allBoardNumbers = " . json_encode($allBoardNums) . '; ';
        $response .= " var subsetBoardMap = " . json_encode($MPSViewHelper->getSubsetBoardMap()) . '; ';

        $response .= "</script>";
        return $response;
    }

    /*public function fetchProjectManualMilestones($vals = array())
    {
        $project_id = $vals["projectID"];
        $id_array = explode("-", $vals["component"]);
        $component_id = $id_array[0];
        $subset_id = $id_array[1];
        $sr_no = 1;
        $milestonesClass = new Milestones();
        $projectMilestonesClass = new ProjectMilestones();
        $manualMilestones = $milestonesClass->fetchAllManualMilestones();
        $return_page = "";
        $return_page .= "<form name=\"frmUpdateManualMilestones\" method=\"post\" action=\"\">";
        $return_page .= "<table>";
        $return_page .= "<tr>";
        $return_page .= "<th>Sr. No.</th>";
        $return_page .= "<th>&nbsp;</th>";
        $return_page .= "<th>Milestone Name</th>";
        $return_page .= "</tr>";
        foreach ($manualMilestones as $manualMilestone) {
            $project_milestone_exists = $projectMilestonesClass->fetchByProjectAndMilestoneId($project_id, $manualMilestone->id);
            if (count($project_milestone_exists) > 0) {
                if ($component_id == "board") {
                    $is_exists = $this->fetchByMilestoneAndBoard($project_milestone_exists->id, $subset_id);
                } else {
                    $is_exists = $this->fetchByMilestoneAndSubset($project_milestone_exists->id, $subset_id);
                }

                if (count($is_exists) > 0 && $is_exists->applicable) {
                    $return_page .= "<tr>";
                    $return_page .= "<td>" . $sr_no . "</td>";
                    $return_page .= "<td><input type=\"checkbox\" name=\"checkbox_" . $sr_no . "\" value=\"" . $is_exists->id . "\"";
                    if (!empty($is_exists["actual_date"])) {
                        $return_page .= " checked";
                    }
                    $return_page .= "></td>";
                    $return_page .= "<td>" . $manualMilestone->name . "</td>";
                    $return_page .= "</tr>";
                    $sr_no++;
                }
            }
        }
        if ($sr_no == 1) {
            $return_page .= "<tr>";
            $return_page .= "<td colspan=\"3\"><font color=\"#FF0000\"><b>No manually completed milestone is defined for selected subset</b></font></td>";
            $return_page .= "</tr>";
        } else {
            $return_page .= "<tr>";
            $return_page .= "<td colspan=\"3\" align=\"center\"><font color=\"#FF0000\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;\" value=\"Mark Achieved\" name=\"btnUpdate\" id=\"btnSubmit\" class=\"button2\"/></font></td>";
            $return_page .= "</tr>";
        }
        $return_page .= "</table>";
        $return_page .= "<input type=\"hidden\" name=\"proofGroupId\" id=\"proofGroupId\" value=\"\">";
        $return_page .= "<input type=\"hidden\" name=\"rows\" id=\"rows\" value=\"" . ($sr_no - 1) . "\">";
        $return_page .= "<input type=\"hidden\" name=\"projectID\" id=\"projectID\" value=\"" . $project_id . "\">";
        $return_page .= "<input type=\"hidden\" name=\"component\" id=\"component\" value=\"" . $vals["component"] . "\">";
        $return_page .= "</form>";
        return $return_page;
    }*/

    /*public function updateManualMilestone($vals = array())
    {
        $rows = $vals["rows"];
        $project_id = $vals["projectID"];
        $id_array = explode("-", $vals["component"]);
        $component_id = $id_array[0];
        $subset_id = $id_array[1];
        $selected_milestones = array();
        $set_milestones = array();
        if ($component_id == "board") {
            $select = $this->getAdapter()->select()
                ->from('proofgroup_milestones', '*')
                ->join('project_milestones', 'project_milestones.id = proofgroup_milestones.project_milestone_id', array())
                ->where('project_milestones.project_id = ?', $project_id)
                ->where('proofgroup_milestones.board_number');
            $proofGroupMilestones = $this->getAdapter()->fetchAll($select);
            foreach ($proofGroupMilestones as $proofGroupMilestone) {
                if (!empty($proofGroupMilestone["actual_date"])) {
                    $set_milestones[] = $proofGroupMilestone["id"];
                }
            }
        } else {
            $proofGroupMilestones = $this->fetchBySubsetId($subset_id);
            foreach ($proofGroupMilestones as $proofGroupMilestone) {
                if (!empty($proofGroupMilestone->actual_date)) {
                    $set_milestones[] = $proofGroupMilestone->id;
                }
            }
        }
        for ($i = 1; $i <= $rows; $i++) {
            if (!empty($vals["checkbox_" . $i])) {
                $selected_milestones[] = $vals["checkbox_" . $i];
                if (!in_array($vals["checkbox_" . $i], $set_milestones)) {
                    $is_exists = $this->fetchById($vals["checkbox_" . $i]);
                    $data_array = array(
                        "actual_date" => date("Y-m-d"),
                        "updated_by" => $_SESSION["Login"]["UserID"]
                    );
                    $is_exists->setFromArray($data_array);
                    $return_value = $is_exists->save();
                    if ($return_value) {

                    } else {
                        return "Error while updating milestone - Please try again";
                    }
                }
            }
        }
        foreach ($set_milestones as $index => $proofGroupID) {
            if (!in_array($proofGroupID, $selected_milestones)) {
                $is_exists = $this->fetchById($proofGroupID);
                $data_array = array(
                    "actual_date" => NULL,
                    "updated_by" => $_SESSION["Login"]["UserID"]
                );
                $is_exists->setFromArray($data_array);
                $return_value = $is_exists->save();
                if ($return_value) {

                } else {
                    return "<font color=\"#FF0000\"><b>Error while updating milestone - Please try again</b></font>";
                }
            }
        }
        return "<font color=\"#FF0000\"><b>Milestones have been updated successfully</b></font>";
    }*/

    public function sendNotificationEmail($email_subject, $email_body, $rex_coordinator_email, $rex_coordinator_name, $relic_email_array)
    {
        // Create transport
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();
        //$mail->addTo($rex_coordinator_email, $rex_coordinator_name);
        $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
        /*foreach($relic_email_array as $name => $mail)
        {
            $mail->addCc($email, $name);
        }*/
        //$mail->addCc('csukhadia@rex3.com', 'Chaitan Sukhadia');
        $mail->setFrom("noreply@rex3.com", "TCF Project Scheduler");
        $mail->setSubject($email_subject);
        $mail->setBodyHtml($email_body);
        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
            return FALSE;
        }
        return TRUE;
    }

    public function send_manual_close_request($to_req_close)
    {
        $usersTable = null;
        $prMs = new ProjectMilestones();
        $milestonesTable = new Milestones();
        $usersTable = new Users();
        $user_disputing = $usersTable->fetchById($_SESSION["Login"]["UserID"]);
        $projectsT = new Projects();
        $usercoord = null;

        $pgM = $this->fetchById($to_req_close['proofgroup_milestone_id']);
        $project_milestone = $prMs->fetchById($pgM->project_milestone_id);
        $milestone = $milestonesTable->fetchById($project_milestone->milestone_id);

        if ($project_milestone->project_id) {
            $project = $projectsT->fetchById($project_milestone->project_id);

            if ($project->associate_project_manager)
                $usercoord = $usersTable->fetchById($project->associate_project_manager);
        }

        $pgM['disputed'] = 1;
        $pgM['disputed_by'] = $to_req_close['disputed_by'];

        if ($usercoord)
            $pgM['disputed_to'] = $usercoord->id;

        $pgM['disputed_note'] = mysql_real_escape_string($to_req_close['disputed_note']);
        $pgM['disputed_dt'] = new Zend_Db_Expr('NOW()');
        $pgM->save();

        $messageAPI = new APIMessageCreate();

        $assigned_to = null;

        if (TCF_APP_ENV == 'PROD') {
            $messageAPI->add_recipient(12); // vsita

            if ($usercoord) {
                $messageAPI->add_recipient($usercoord->id);
                $messageAPI->assign_to($usercoord->id);
                $assigned_to = $usercoord;
            } else {
                $messageAPI->assign_to(12);
                $assigned_to = $usersTable->fetchById(12);
            }
        } else {
            $messageAPI->assign_to(24);
            $assigned_to = $usersTable->fetchById(24);
            $messageAPI->add_recipient(24); // krio
        }

        $messageAPI->set_schedule_date($pgM['estimated_date']);
        $messageAPI->from($pgM['disputed_by']);
        $messageAPI->set("subject", "Milestone dispute. {$milestone->name}");
        $messageAPI->set_message_type('Scheduling');
        $messageAPI->set("projectSelect", $project_milestone->project_id);

        if (!empty($pgM->subset_id))
            $messageAPI->set("subsetSelect", $pgM->subset_id);

        if (empty($to_req_close['disputed_note']))
            $to_req_close['disputed_note'] = 'None provided.';

        $emailBody = "{$user_disputing->first_name} {$user_disputing->last_name} has indicated that {$milestone->name} is complete. <br/><br/>Further information: {$to_req_close['disputed_note']}";
        $emailBody .= "<br/><br/>Please <a href='" . URL_APPLICATION_BASE . "Scheduling/milestoneReport.php?user={$user_disputing->id}&pending_close_only=1&btnSubmit=Show+Tasks'>Click here</a> to view the tasks.";

        $messageAPI->set("message", $emailBody);

        $messageAPI->send();
        return array('user_assigned_to' => $assigned_to->toArray());
    }

    public function add_note($add_note)
    {
        $usersTable = null;
        $prMs = new ProjectMilestones();
        $milestonesTable = new Milestones();
        $usersTable = new Users();
        $user_adding_note = $usersTable->fetchById($_SESSION["Login"]["UserID"]);
        $projectsT = new Projects();
        $usercoord = null;

        $pgM = $this->fetchById($add_note['proofgroup_milestone_id']);
        $project_milestone = $prMs->fetchById($pgM->project_milestone_id);
        $milestone = $milestonesTable->fetchById($project_milestone->milestone_id);

        if ($project_milestone->project_id) {
            $project = $projectsT->fetchById($project_milestone->project_id);

            if ($project->production_coordinator_topps)
                $usercoord = $usersTable->fetchById($project->production_coordinator_topps);

            if ($project->production_coordinator)
                $usercoord_rex = $usersTable->fetchById($project->production_coordinator);
        }

        $messageAPI = new APIMessageCreate();
        $messageAPI->add_recipient(24); // krio
        $assigned_to = null;

        if (TCF_APP_ENV === 'PROD') {
            $messageAPI->add_recipient(12); // vsita

            if ($usercoord) {
                $messageAPI->add_recipient($usercoord->id);
                $messageAPI->assign_to($usercoord->id);
                $assigned_to = $usercoord;
            } else {
                $messageAPI->assign_to(12);
                $assigned_to = $usersTable->fetchById(12);
            }

            if ($usercoord_rex)
                $messageAPI->add_recipient($usercoord_rex->id);
        } else {
            $messageAPI->assign_to(24);
            $assigned_to = $usersTable->fetchById(24);
        }

        $messageAPI->set_schedule_date($pgM['estimated_date']);
        $messageAPI->from($user_adding_note->id);
        $messageAPI->set("subject", "Milestone complication. {$milestone->name}");
        $messageAPI->set_message_type('Scheduling');
        $messageAPI->set("projectSelect", $project_milestone->project_id);

        if (!empty($pgM->subset_id))
            $messageAPI->set("subsetSelect", $pgM->subset_id);

        if (empty($add_note['disputed_note']))
            $add_note['disputed_note'] = 'None provided.';

        $emailBody = "{$user_adding_note->first_name} {$user_adding_note->last_name} has indicated that {$milestone->name} cannot be completed. <br/><br/>Further information: {$add_note['disputed_note']}";
        $emailBody .= "<br/><br/>Please <a href='" . URL_APPLICATION_BASE . "Scheduling/milestoneReport.php?user={$user_adding_note->id}&btnSubmit=Show+Tasks'>Click here</a> to view the tasks.";

        $messageAPI->set("message", $emailBody);
        $messageAPI->proof_group_milestone_id = $add_note['proofgroup_milestone_id'];

        $messageAPI->send();
        return array();
    }
}
