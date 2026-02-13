<?php

require_once(PATH_APPLICATION_BASE . 'includes\\class.DesignTask.php');

class ManageProjectScheduleViewHelper
{
    protected $project;
    protected $proofgroupMilestones;
    protected $projectMilestoneIdNameMap;
    protected $scheduleExists = false;
    protected $oldDates = array();
    protected $subsetsWithEstimatedBoardDates = array();
    protected $allBoardNumbers = array();
    protected $subsetBoardMap = array();

    protected static $usersT;

    public function __construct(Project $project, Proofgroupmilestones $proofgroupMilestones,
                                        $projectMilestoneIdNameMap)
    {
        $this->project = $project;
        $this->proofgroupMilestones = $proofgroupMilestones;
        $this->projectMilestoneIdNameMap = $projectMilestoneIdNameMap;

        if (!self::$usersT) {
            self::$usersT = new Users();
        }
    }

    public function getScheduleExists()
    {
        return $this->scheduleExists;
    }

    public function getOldDates()
    {
        return $this->oldDates;
    }

    public function getAllBoardNumbers()
    {
        return $this->allBoardNumbers;
    }

    public function getSubsetsWithEstimatedBoardDates()
    {
        return $this->subsetsWithEstimatedBoardDates;
    }

    public function getSubsetBoardMap()
    {
        return $this->subsetBoardMap;
    }

    public function renderSubset(Subset $subset)
    {
        $boardNumbers = null;

        if ($subset->proof_by_board) {
            $boardNumbers = $subset->getBoardNumbers();
        }

        $response = "<tr class='mps-row mps-subset-row' data-mps-group-type='subset' data-mps-group-id='{$subset->id}'>";
        $response .= "<td><input class='group_chk' type='checkbox'/>";

        if ($boardNumbers && count($boardNumbers)) {
            $response .= "<span class='expand-subset-board'>&#9660;</span>";
            $response .= "<span class='collapse-subset-board'>&#9650;</span>";
        }

        $response .= "</td>";
        $response .= "<td>";
        $response .= $subset->name;

        if ($subset->all_dnc() !== DNCStatus::NoDNC) {
            $response .= "<span class='subset_is_dnc'>{$subset->get_dnc_status_str()}</span>";
        }

        $response .= "</td>";
        $hasFilesToPrinterScheduled = false;

        foreach ($this->projectMilestoneIdNameMap as $project_milestone_id => $milestone_name) {
            $isFilesToPrinter = false;
            $is_exists = $this->proofgroupMilestones->fetchByMilestoneAndSubset($project_milestone_id, $subset->id);

            if (!empty(DesignTask::$prepress_manage_settings[$milestone_name])) {
                foreach (DesignTask::$prepress_manage_settings[$milestone_name] as $designTaskNameTP => $designTaskInfoTP) {
                    $this->renderDesignTask(
                        $designTaskNameTP,
                        $subset,
                        $designTaskInfoTP['days'],
                        $response
                    );
                }
            }

            $td_classes = '';

            if ($milestone_name === 'Files to Printer') {
                $td_classes .= ' files_to_printer';
                $isFilesToPrinter = true;
            }

            if (!$is_exists) {
                $response .= "<td class='{$td_classes}' align=\"center\"><input class=' pgm_date_input' type=\"text\" name=\"datesArray[subset][" . $subset->id . "][" . $project_milestone_id . "]\" id=\"" . $project_milestone_id . "\" size=\"8\" onKeyPress=\"return disableEnterKey(event)\" onblur=\"validateDate(this, " . $project_milestone_id . ", 'subset', " . $subset->id . ");\"></td>";
            } else {
                $pgmidwrap = "pgmidwrap_{$is_exists["id"]}";
                $response .= "<td id='{$pgmidwrap}' class='{$td_classes}' align=\"center\"><input type=\"text\" size=\"8\" name=\"datesArray[subset][" . $subset->id . "][" . $project_milestone_id . "]\" id=\"" . $project_milestone_id . "\" onKeyPress=\"return disableEnterKey(event)\" onblur=\"validateDate(this, " . $project_milestone_id . ", 'subset', " . $subset->id . ");\" value=\"";
                $classes = ' pgm_date_input';

                if ($is_exists["applicable"]) {
                    if (!empty($is_exists["actual_date"])) {
                        $this->scheduleExists = true;
                        $exploded_date = explode("-", $is_exists["actual_date"]);
                        $date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . $exploded_date[0];
                        $response .= $date;
                        $this->oldDates[$subset->id] = $date;
                    } else if (!empty($is_exists["estimated_date"])) {
                        $this->scheduleExists = true;
                        $exploded_date = explode("-", $is_exists["estimated_date"]);
                        $date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . $exploded_date[0];
                        $response .= $date;
                        $this->oldDates[$subset->id] = $date;
                    }

                    if (!empty($is_exists["estimated_date"]) && $isFilesToPrinter) {
                        $hasFilesToPrinterScheduled = true;
                    }
                } else {
                    $response .= "N/A";
                }

                $response .= "\"";
                $manual_set_ghost_mask = '';

                if (!empty($is_exists["actual_date"])) {
                    $response .= " disabled style=\"color:#00a200;\"";
                    $classes .= ' satisfied_pgm_input';

                    if (!empty($is_exists['manual_set_by'])) {
                        $classes .= ' satisfied_pgm_input_manually';
                        $date_manually_set = date("m-d-y", strtotime($is_exists['actual_date_set_dt']));
                        $user_satisfied_manually = self::$usersT->fetchById($is_exists['manual_set_by'], true);

                        if ($user_satisfied_manually) {
                            $manual_title = "Milestone satisfied manually by {$user_satisfied_manually->getFirstInitialLastName()} on {$date_manually_set}";
                        } else {
                            $manual_title = "Milestone satisfied manually on {$date_manually_set}";
                        }

                        $manual_set_ghost_mask = "<img title='{$manual_title}' src='../images/green_check.gif' class='satisfied_pgm_manually_ghost_image'/> ";
                    }
                }

                $response .= " class='{$classes}'";
                $response .= ">{$manual_set_ghost_mask}" . $is_exists->get_edit_schedule_lock_display() . $this->proofgroupMilestones->get_estimated_date_previous_label($is_exists['estimated_date_previous']) . "</td>";
            }
        }

        $response .= "</tr>";

        if ($hasFilesToPrinterScheduled && $boardNumbers && count($boardNumbers)) {
            foreach ($boardNumbers as $boardNumForSub) {
                $response .= $this->renderSubsetBoard($subset, $this->project, (int)$boardNumForSub);
            }
        }

        return $response;
    }

    protected function renderDesignTask($designMilestoneName, Subset $subset, $days, &$response)
    {
        $uniqKey = "{$subset->id}_{$designMilestoneName}";
        $td_classes = '';
        $input_classes = 'pgm_date_input_for_design_task';
        $val = '';
        $disabled = '';
        $DNRFlag = '';
        $inputStyle = '';
        $designTask = new DesignTask($subset, $designMilestoneName);

        if ($designTask->is_satisfied()) {
            $val = $designTask->get_satisfied_date('m/d/Y');
            $disabled = 'disabled';
            $inputStyle = "style=\"color: #00a200;\"";
        } else if ($designTask->is_estimated()) {
            $val = $designTask->get_estimated_date('m/d/Y');
        }

        if ($subset->design_not_required) {
            $DNRFlag = '<span class="dnr-flag" title="Design not required for this subset.">DNR</span>';
            $disabled = 'disabled';
        }

        $inp = "<input class='{$input_classes}' type=\"text\" {$disabled} {$inputStyle} data-days=\"{$days}\"
                            name=\"designTaskDates[{$subset->id}][{$designMilestoneName}]\" value=\"{$val}\"
                            id=\"{$uniqKey}\" size=\"8\" onKeyPress=\"return disableEnterKey(event)\" 
                            onblur=\"validateDate(this, '{$designMilestoneName}', 'designTask', {$subset->id});\">";

        $response .= "<td class='{$td_classes}' align=\"center\">{$inp}{$DNRFlag}</td>";
    }

    protected function renderDesignTaskEmptyForSubsetBoard($designMilestoneName, $subsetBoardConcatId, $days, &$response)
    {
        $uniqKey = "{$subsetBoardConcatId}_{$designMilestoneName}";
        $td_classes = '';
        $input_classes = 'pgm_date_input_for_design_task';
        $disabled = 'disabled';
        $inputStyle = '';
        $DNRFlag = '<span class="dnr-flag" title="Design tasks cannot be assigned to boards.">BDT</span>';

        $inp = "<input class='{$input_classes}' type=\"text\" {$disabled} {$inputStyle} data-days=\"{$days}\"
                            name=\"designTaskSubsetBoardDates[{$subsetBoardConcatId}][{$designMilestoneName}]\" value=\"\"
                            id=\"{$uniqKey}\" size=\"8\" onKeyPress=\"return disableEnterKey(event)\" 
                            onblur=\"validateDate(this, '{$designMilestoneName}', 'designTask', {$subsetBoardConcatId});\">";

        $response .= "<td class='{$td_classes}' align=\"center\">{$inp}{$DNRFlag}</td>";
    }

    protected function getBoardName(Project $project, $boardNumber)
    {
        $boardName = "Board {$boardNumber}";
        $board_name_query = "SELECT alias FROM board_status WHERE project_id={$project->id} AND board={$boardNumber}";
        $alias_resultset = mysql_query($board_name_query);
        $alias_data_set = mysql_fetch_assoc($alias_resultset);

        if ($alias_data_set && $alias_data_set["alias"]) {
            $boardName .= " - " . ucwords($alias_data_set["alias"]);
        }

        return $boardName;
    }

    public function renderSubsetBoard(Subset $subset, Project $project, $boardNumber)
    {
        if (!in_array($boardNumber, $this->allBoardNumbers, true)) {
            $this->allBoardNumbers[] = $boardNumber;
        }

        $this->subsetBoardMap[$subset->id][] = $boardNumber;
        $boardName = $this->getBoardName($project, $boardNumber);
        $subsetBoardConcatId = "{$subset->id}_{$boardNumber}";
        $response = "<tr class='mps-row mps-subset-board-row' data-mps-group-type='subset_board' data-mps-group-id='{$subsetBoardConcatId}' data-mps-subset-id='{$subset->id}' data-mps-board='{$boardNumber}'>";
        $response .= "<td><input class='group_chk' type='checkbox'/></td>";
        $response .= "<td>{$subset->name} - {$boardName}</td>";

        foreach ($this->projectMilestoneIdNameMap as $project_milestone_id => $milestone_name) {
            $is_exists = $this->proofgroupMilestones->fetchByMilestoneSubsetAndBoard($project_milestone_id, $subset->id, $boardNumber);
            $td_classes = '';

            if (!empty(DesignTask::$prepress_manage_settings[$milestone_name])) {
                foreach (DesignTask::$prepress_manage_settings[$milestone_name] as $designTaskNameTP => $designTaskInfoTP) {
                    $this->renderDesignTaskEmptyForSubsetBoard(
                        $designTaskNameTP,
                        $subsetBoardConcatId,
                        $designTaskInfoTP['days'],
                        $response
                    );
                }
            }

            if (stripos($milestone_name, 'printer') !== false) {
                $td_classes .= ' files_to_printer';
            }

            if (!$is_exists) {
                $response .= "<td class='{$td_classes}' align=\"center\"><input class=' pgm_date_input' type=\"text\" name=\"datesArray[subset_board][{$subsetBoardConcatId}][{$project_milestone_id}]\" id=\"{$project_milestone_id}\" size=\"8\" onblur=\"validateDate(this, " . $project_milestone_id . ", 'subset_board', " . $subsetBoardConcatId . ");\"></td>";
            } else {
                $pgmidwrap = "pgmidwrap_{$is_exists["id"]}";
                $response .= "<td id='{$pgmidwrap}' class='{$td_classes}' align=\"center\"><input type=\"text\" size=\"8\" name=\"datesArray[subset_board][{$subsetBoardConcatId}][{$project_milestone_id}]\" id=\"{$project_milestone_id}\" onblur=\"validateDate(this, " . $project_milestone_id . ", 'subset_board', " . $subsetBoardConcatId . ");\" value=\"";
                $classes = ' pgm_date_input';

                if ($is_exists["applicable"]) {
                    if (!empty($is_exists["actual_date"])) {
                        $this->scheduleExists = true;
                        $exploded_date = explode("-", $is_exists["actual_date"]);
                        $date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . $exploded_date[0];
                        $response .= $date;
                        $this->oldDates[$subsetBoardConcatId] = $date;
                    } else if (!empty($is_exists["estimated_date"])) {
                        $this->scheduleExists = true;
                        $exploded_date = explode("-", $is_exists["estimated_date"]);
                        $date = $exploded_date[1] . "/" . $exploded_date[2] . "/" . $exploded_date[0];
                        $response .= $date;
                        $this->oldDates[$subsetBoardConcatId] = $date;
                    }

                    if (!empty($is_exists["estimated_date"]) && !in_array($subset->id, $this->subsetsWithEstimatedBoardDates, true)) {
                        $this->subsetsWithEstimatedBoardDates[] = $subset->id;
                    }
                } else {
                    $response .= "N/A";
                }

                $response .= "\"";
                $manual_set_ghost_mask = '';

                if (!empty($is_exists["actual_date"])) {
                    $response .= " disabled style=\"color:#00a200;\"";
                    $classes .= ' satisfied_pgm_input';

                    if (!empty($is_exists['manual_set_by'])) {
                        $classes .= ' satisfied_pgm_input_manually';
                        $date_manually_set = date("m-d-y", strtotime($is_exists['actual_date_set_dt']));
                        $user_satisfied_manually = self::$usersT->fetchById($is_exists['manual_set_by'], true);

                        if ($user_satisfied_manually) {
                            $manual_title = "Milestone satisfied manually by {$user_satisfied_manually->getFirstInitialLastName()} on {$date_manually_set}";
                        } else {
                            $manual_title = "Milestone satisfied manually on {$date_manually_set}";
                        }

                        $manual_set_ghost_mask = "<img title='{$manual_title}' src='../images/green_check.gif' class='satisfied_pgm_manually_ghost_image'/> ";
                    }
                }

                $response .= " class='{$classes}'";
                $response .= ">{$manual_set_ghost_mask}" . $is_exists->get_edit_schedule_lock_display() . $this->proofgroupMilestones->get_estimated_date_previous_label($is_exists['estimated_date_previous']) . "</td>";
            }
        }

        $response .= "</tr>";
        return $response;
    }
}
