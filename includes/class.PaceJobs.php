<?php

require_once("class.PaceJob.php");
require_once("class.Projects.php");
require_once("class.Subsets.php");
require_once("class.PaceJobParts.php");
require_once("class.Components.php");
require_once("class.Cards.php");
require_once('class.DashCronAPI.php');
require_once('class.JobJackets.php');
require_once('class.ProjectBoards.php');

class PaceJobs extends TableBaseAbstract
{
    protected $_name = 'pace_jobs';
    protected $_rowClass = 'PaceJob';

    /**
     * @param int $id
     * @return PaceJob
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param $project_id
     * @return PaceJob|null
     */
    public function fetchByProjectId($project_id)
    {
        return $this->fetchRow($this->select()->where('project_id = ?', $project_id));
    }

    public function fetchByJobNumber($job_no)
    {
        return $this->fetchAll($this->select()->where('job_number = ?', $job_no));
    }

    /**
     * @param int $job_no
     *
     * @return PaceJob|null
     */
    public function fetchRowByJobNumber($job_no)
    {
        return $this->fetchRow($this->select()->where('job_number = ?', $job_no));
    }

    public function fetchByProjectAndJob($project_id, $job_no)
    {
        return $this->fetchRow($this->select()->where('project_id = ?', $project_id)->where('job_number = ?', $job_no));
    }

    public function fetchNewPaceJobForm($vals = array(), $User = null)
    {
        if (empty($vals["projectID"])) {
            return "<center><font color=\"#FF0000\"><strong>Please select a project</strong></font></center>";
        }
        $paceJobPartsClass = new PaceJobParts();
        $paceJob = $this->fetchByProjectId($vals["projectID"]);

        if ($paceJob) {
            $is_exists = TRUE;
        } else {
            $is_exists = FALSE;
        }

        $response = "";
        $response .= "<form name=\"frmAddNewPaceJob\" method=\"post\" action=\"\" class=\"basic_filter\">";
        $response .= "<fieldset>";
        $response .= "<legend>Add New Pace Job</legend>";
        $response .= "<table cellpadding=\"3\" cellspacing=\"3\" border=\"0\">";
        $response .= "<tr>";
        $response .= "<th align=\"right\">Job Number</th>";
        $response .= "<td align=\"left\"><input type=\"text\" name=\"job_number\" ";
        if ($is_exists) {
            $response .= " value=\"" . $paceJob["job_number"] . "\"";
        }
        $response .= "id=\"job_number\" maxlength=\"6\">";
        if ($paceJob && !empty($paceJob["job_number"]) && $User && $User->is_rex_user() && $paceJob->isBackedByPace()) {
            $response .= "
                            <a id='epace_manage_link_to_epace' title='View job in ePace' target='_blank' href='http://epace.rex3.com/epace/company:public/object/Job/detail/{$paceJob["job_number"]}'>
                                <img style='vertical-align: top;' src='../images/icons/epaceMagIcon.png'/>
                            </a>";
        }
        $response .= "</td>";
        $response .= "</tr>";
        $response .= "<tr>";
        $response .= "<th align=\"right\">Job Part(s)</th>";
        $response .= "<td>";
        $componentsClass = new Components();
        $subsetsClass = new Subsets();
        $cardsClass = new Cards();
        $cardPanelsClass = new CardPanels();
        $components = $componentsClass->fetchByProject($vals["projectID"], "name");
        $boardNumbersInProject = array();
        $sr_no = 1;
        $response .= "<dl>";
        foreach ($components as $component) {
            $subset_id_string = "";
            $response .= "<dt>" . $component->name . "</dt>";
            $subsets = $subsetsClass->fetchByComponent($component->id, "name");
            if (count($subsets) > 0) {
                $subset_id_string = "";
                foreach ($subsets as $subset) {
                    if ($subset->proof_by_board) {
                        $subset_id_string .= $subset->id . ",";
                    } else {
                        $job_part = "";
                        if ($is_exists) {
                            $paceJobPart = $paceJobPartsClass->fetchByPaceJobAndSubsetID($paceJob->id, $subset->id);
                            if (count($paceJobPart) > 0) {
                                $job_part = $paceJobPart["job_part"];
                            }
                        }
                        $sub_name_disp = $subset->name;
                        $sub_is_dnc_str = $subset->get_dnc_status_str();
                        if (!empty($sub_is_dnc_str)) $sub_name_disp = "{$sub_name_disp} <span class='subset_is_dnc'>{$sub_is_dnc_str}</span>";
                        $response .= "<dd><input type=\"text\" maxlength=\"4\" name=\"" . $sr_no . "\" id=\"" . $sr_no . "\" size=\"4\" value=\"" . $job_part . "\"><label>" . $sub_name_disp . "</label></dd>";
                        $response .= "<input type=\"hidden\" name=\"id_array[" . $sr_no . "]\" value=\"" . $subset->id . "\">";
                        $response .= "<input type=\"hidden\" name=\"type_array[" . $sr_no . "]\" value=\"subset\">";
                        $sr_no++;
                    }
                }
                if (!empty($subset_id_string)) {
                    $subset_id_string = substr($subset_id_string, 0, -1);
                    $query = "SELECT DISTINCT(board) FROM card_panels cp, cards c WHERE c.id = cp.card_id AND c.subset_id IN (" . $subset_id_string . ") AND c.active ORDER BY board";
                    $resultSet = mysql_query($query);
                    while ($dataSet = mysql_fetch_array($resultSet)) {
                        $curBoardNum = (int)$dataSet[0];

                        if (!in_array($curBoardNum, $boardNumbersInProject, true)) {
                            $boardNumbersInProject[] = $curBoardNum;
                        }
                    }
                }
            } else {
                $response .= "<br/>";
            }
        }
        $response .= "</dl>";

        if (count($boardNumbersInProject)) {
            $response .= "<dl>";
            $response .= "<dt>BOARDS</dt>";
            sort($boardNumbersInProject);

            foreach ($boardNumbersInProject as $boardNumberInProject) {
                $job_part = "";

                if ($is_exists) {
                    $paceJobPart = $paceJobPartsClass->fetchByPaceJobAndBoardNo($paceJob->id, $boardNumberInProject);

                    if (count($paceJobPart) > 0) {
                        $job_part = $paceJobPart["job_part"];
                    }
                }

                $response .= "<dd><input type=\"text\" name=\"" . $sr_no . "\" id=\"" . $sr_no . "\" maxlength=\"4\" size=\"4\" value=\"" . $job_part . "\"><label>Board " . $boardNumberInProject . "</label></dd>";
                $response .= "<input type=\"hidden\" name=\"id_array[" . $sr_no . "]\" value=\"" . $boardNumberInProject . "\">";
                $response .= "<input type=\"hidden\" name=\"type_array[" . $sr_no . "]\" value=\"board\">";
                $sr_no++;
            }

            $response .= "</dl>";
        }

        if ($paceJob) {
            $impositions = Imposition::get_by_project($paceJob->project_id);

            if (count($impositions)) {
                $response .= "<dl>";
                $response .= "<dt>IMPOSITIONS</dt>";
                foreach ($impositions as $imposition) {
                    $job_part = "";

                    if ($is_exists) {
                        $paceJobPart = $paceJobPartsClass->fetchByPaceJobAndImpositionId($paceJob->id, $imposition->imposition_id);

                        if ($paceJobPart) {
                            $job_part = $paceJobPart->job_part;
                        }
                    }

                    $response .= "<dd><input type=\"text\" maxlength=\"4\" name=\"" . $sr_no . "\" id=\"" . $sr_no . "\" size=\"4\" value=\"" . $job_part . "\"><label>" . $imposition->name . "</label></dd>";
                    $response .= "<input type=\"hidden\" name=\"id_array[" . $sr_no . "]\" value=\"" . $imposition->imposition_id . "\">";
                    $response .= "<input type=\"hidden\" name=\"type_array[" . $sr_no . "]\" value=\"imposition\">";

                    $sr_no++;
                }
                $response .= "</dl>";
            }
        }

        $response .= "<input type=\"hidden\" name=\"rows\" id=\"rows\" value=\"" . $sr_no . "\">";
        $response .= "</td>";
        $response .= "</tr>";
        $response .= "<tr>";
        $response .= "<td colspan=\"2\" align=\"center\">";
        if ($is_exists) {
            $response .= "<input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px; display: inline !important;\" value=\"Update Job\" name=\"btnCreate\" id=\"btnCreate\" class=\"button2\" onclick=\"return validateFrmAddNewPaceJob();\"/>";
        } else {
            $response .= "<input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px; display: inline !important;\" value=\"Create Job\" name=\"btnCreate\" id=\"btnCreate\" class=\"button2\" onclick=\"return validateFrmAddNewPaceJob();\"/>";
        }
        $response .= "</td>";
        $response .= "</tr>";
        $response .= "</table>";
        $response .= "</fieldset>";
        $response .= "<input type=\"hidden\" name=\"projectID\" value=\"" . $vals["projectID"] . "\">";
        $response .= "<input type=\"hidden\" name=\"userID\" value=\"" . $vals["userID"] . "\">";
        $response .= "</form>";
        return $response;
    }

    public function fetchExistingPaceJobs($vals = array())
    {
        if (empty($vals["projectID"])) {
            return "<center><font color=\"#FF0000\"><strong>Please select a project</strong></font></center>";
        }
        $project_id = $vals["projectID"];
        $paceJobPartsClass = new PaceJobParts();
        $response = "";
        $response .= "<form name=\"frmEditPaceJob\" method=\"post\" action=\"\" class=\"basic_filter\">";
        $response .= "<fieldset>";
        $response .= "<legend>Edit Existing Job(s)</legend>";
        $projectPaceJobs = $this->fetchByProjectId($project_id);
        if (count($projectPaceJobs) > 0) {
            $response .= "<table>";
            $response .= "<tr><th>Job Number</th><th>Job Part Number</th><th>Subset Id</th><th>Board ID</th></tr>";
            foreach ($projectPaceJobs as $projectPaceJob) {
                $paceJobParts = $paceJobPartsClass->fetchByPaceJobId($projectPaceJob->id);
                foreach ($paceJobParts as $paceJobPart) {
                    $response .= "<tr>";
                    $response .= "<td>" . $projectPaceJob->job_number . "</td>";
                    $response .= "<td>" . $paceJobPart->job_part . "</td>";
                    $response .= "<td>" . $paceJobPart->subset_id . "</td>";
                    $response .= "<td>" . $paceJobPart->board_number . "</td>";
                    $response .= "</tr>";
                }
            }
            $response .= "</table>";
        } else {
            $response .= "<center><font color=\"#FF0000\"><strong>No job exists for selected project</strong></font></center>";
        }
        $response .= "</fieldset>";
        $response .= "<input type=\"hidden\" name=\"projectID\" value=\"" . $vals["projectID"] . "\">";
        $response .= "<input type=\"hidden\" name=\"userID\" value=\"" . $vals["userID"] . "\">";
        $response .= "</form>";
        return $response;
    }

    public function createNewJob($vals = array())
    {
        $paceJobPartsClass = new PaceJobParts();
        $jobJacketsClass = new JobJackets();
        $jobJacketTypesClass = new JobJacketTypes();
        $departmentsClass = new Departments();
        $jobJacketActivitiesClass = new JobJacketActivities();
        $subsetsClass = new Subsets();
        $project_id = $vals["projectID"];
        $user_id = $vals["userID"];
        $id_array = $vals["id_array"];
        $type_array = $vals["type_array"];
        if (empty($vals["projectID"])) {
            return "<center><font color=\"#FF0000\"><strong>Please select a project</strong></font></center>";
        }
        $paceJob = $this->fetchByProjectId($vals["projectID"]);
        if ($paceJob) {
            if ($paceJob->job_number != $vals["job_number"]) {
                $is_exists = $this->fetchByJobNumber($vals["job_number"]);
                if (count($is_exists) > 0) {
                    return "<center><font color=\"#FF0000\"><strong>Job number already exists, please use a unique job number</strong></font></center>";
                }
            }
            $data_array = array(
                "job_number" => $vals["job_number"],
                "updated_by" => $user_id
            );
            $paceJob->setFromArray($data_array);
            $update_result = $paceJob->save();
            if ($update_result) {
                $newPaceJobId = $paceJob->id;
            } else {
                return "<center><font color=\"#FF0000\"><strong>Error occurred while updating Pace Job, Please try again</strong></font></center>";
            }
        } else {
            $is_exists = $this->fetchByJobNumber($vals["job_number"]);
            if (count($is_exists) > 0) {
                return "<center><font color=\"#FF0000\"><strong>Job number already exists, please use a unique job number</strong></font></center>";
            }
            $data_array = array(
                "project_id" => $project_id,
                "job_number" => $vals["job_number"],
                "updated_by" => $user_id
            );
            $newPaceJobId = $this->insert($data_array);
        }
        if ($newPaceJobId) {
            for ($i = 1; $i < $vals["rows"]; $i++) {
                if (!empty($vals[$i])) {
                    $job_part = $vals[$i];
                    if ($job_part < 10 && strlen((string)$job_part) < 2) {
                        $job_part = "0" . (string)$job_part;
                    }

                    unset($data_array);

                    $subset_id = 0;
                    $board_id = 0;
                    $imposition_id = 0;

                    if ($type_array[$i] === "board") {
                        $board_id = $id_array[$i];
                        $paceJobPart = $paceJobPartsClass->fetchByPaceJobAndBoardNo($newPaceJobId, $board_id);
                        DashCronAPI::create_refresh_queue_entry_by_board($project_id, $board_id, 191, false);
                        if (count($paceJobPart) > 0) {
                            $is_exists = TRUE;
                        } else {
                            $is_exists = FALSE;
                        }
                    } else if ($type_array[$i] === 'imposition') {
                        $imposition_id = $id_array[$i];
                        $paceJobPart = $paceJobPartsClass->fetchByPaceJobAndImpositionId($newPaceJobId, $imposition_id);
                        DashCronAPI::create_refresh_queue_entry_by_project($project_id, 192, false);
                        if (count($paceJobPart) > 0) {
                            $is_exists = TRUE;
                        } else {
                            $is_exists = FALSE;
                        }
                    } else {
                        $subset_id = $id_array[$i];
                        $paceJobPart = $paceJobPartsClass->fetchByPaceJobAndSubsetID($newPaceJobId, $subset_id);
                        DashCronAPI::create_refresh_queue_entry_by_subset($subset_id, false, 190, false, false);

                        if (count($paceJobPart) > 0) {
                            $is_exists = TRUE;
                        } else {
                            $is_exists = FALSE;
                        }
                    }

                    if ($is_exists) {
                        $data_array = array(
                            "job_part" => $job_part,
                            "updated_by" => $user_id
                        );

                        $paceJobPart->setFromArray($data_array);
                        $update_result = $paceJobPart->save();

                        if (!$update_result) {
                            return "<center><font color=\"#FF0000\"><strong>Error occurred while updating job part " . $vals[$i] . ", please try again</strong></font></center>";
                        }
                    } else {
                        $data_array = array(
                            "pace_job_id" => $newPaceJobId,
                            "subset_id" => $subset_id,
                            "board_number" => $board_id,
                            "imposition_id" => $imposition_id,
                            "job_part" => $job_part,
                            "updated_by" => $user_id
                        );

                        $newPaceJobPartId = $paceJobPartsClass->insert($data_array);

                        if ($newPaceJobPartId) {
                            $newPaceJobPart = $paceJobPartsClass->fetchById($newPaceJobPartId);
                            $newPaceJob = $newPaceJobPart->paceJob();
                            $newProject = $newPaceJob->project();
                            $boardJobJacketType = $jobJacketTypesClass->fetchByName('Board');
                            $subsetJobJacketType = $jobJacketTypesClass->fetchByName('Subset');
                            $impositionJobJacketType = $jobJacketTypesClass->fetchByName('Imposition');
                            $defaultDepartmentsClass = $departmentsClass->fetchByName('Production');
                            $jacketAssignedUserId = new Zend_Db_Expr('NULL');
                            $nameDescription = '';

                            if ($newProject->production_coordinator) {
                                $jacketAssignedUserId = $newProject->production_coordinator;
                            }

                            $createType = 'both';

                            if ($board_id) {
                                $jacketTypeId = $boardJobJacketType->id;
                                $projectBoardsT = new ProjectBoards();

                                $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard(
                                    $newProject->id,
                                    $board_id,
                                    true
                                );

                                if ($projectBoard->isCardTypeSpined()) {
                                    $createType = 'F';
                                }

                                $nameDescription = $board_id;
                            } else if ($subset_id) {
                                $jacketTypeId = $subsetJobJacketType->id;
                                $jjSubset = $subsetsClass->fetchById($subset_id);

                                if ($jjSubset->isCardTypeSpined()) {
                                    $createType = 'F';
                                }

                                $nameDescription = $jjSubset->name;
                            } else {
                                $jacketTypeId = $impositionJobJacketType->id;

                                $resImpo = mysql_query("SELECT name FROM imposition WHERE id={$imposition_id}");

                                if ($rowImpo = mysql_fetch_assoc($resImpo)) {
                                    $nameDescription = $rowImpo['name'];
                                }
                            }

                            $newJobJacketInfo = array(
                                'department_id' => $defaultDepartmentsClass->id,
                                'assigned_user_id' => $jacketAssignedUserId,
                                'pace_job_id' => $newPaceJob->id,
                                'pace_job_part_id' => $newPaceJobPart->id,
                                'job_jacket_type_id' => $jacketTypeId,
                                'card_panel_side' => 'F',
                                'name_description' => $nameDescription,
                            );

                            $newJJFrontId = $jobJacketsClass->insert($newJobJacketInfo);
                            $newJJBackId = null;

                            if ($createType === 'both') {
                                $newJobJacketInfo['card_panel_side'] = 'B';
                                $newJJBackId = $jobJacketsClass->insert($newJobJacketInfo);
                            }

                            $jacketActivityInfo = array(
                                'job_jacket_id' => $newJJFrontId,
                                'department_id' => $defaultDepartmentsClass->id,
                                'assigned_user_id' => $jacketAssignedUserId,
                                'operation' => 'create',
                            );

                            $jobJacketActivitiesClass->insert($jacketActivityInfo);

                            if ($newJJBackId) {
                                $jacketActivityInfo['job_jacket_id'] = $newJJBackId;
                                $jobJacketActivitiesClass->insert($jacketActivityInfo);
                            }
                        } else {
                            return "<center><font color=\"#FF0000\"><strong>Error occurred while inserting job part " . $vals[$i] . ", please try again</strong></font></center>";
                        }
                    }

                }
            }
        } else {
            return "<center><font color=\"#FF0000\"><strong>Error occurred while creating new job, please try again</strong></font></center>";
        }
        return "<center><font color=\"#FF0000\"><strong>Pace job has been created/updated successfully</strong></font></center>";
    }
}
