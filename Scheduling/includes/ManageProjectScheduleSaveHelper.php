<?php

require_once(PATH_APPLICATION_BASE . 'includes\\class.DesignTask.php');
require_once(PATH_APPLICATION_BASE . 'ScheduledTasks\\ERQEventHelpers\\ERQFourAllPrepressDate.php');

class ManageProjectScheduleSaveHelper
{
    protected $updateTable;
    protected $proofgroupMilestones;
    protected $updatedSubsetsWithMilestones = array();
    protected $project;

    public function __construct(array $updateTable, Proofgroupmilestones $proofgroupMilestones)
    {
        $this->updateTable = $updateTable;
        $this->proofgroupMilestones = $proofgroupMilestones;

        $projectsClass = new Projects();
        $this->project = $projectsClass->fetchById($this->updateTable["projectID"]);
    }

    public function updater()
    {
        $projectMilestonesClass = new ProjectMilestones();
        $subsets_to_refresh_dashboard = array();
        $boards_to_refresh_dashboard = array();
        $printerDateChanges = array();
        $previousDates = array();

        $this->updateTable['clear_group_manual_dates'] = json_decode($this->updateTable['clear_group_manual_dates'], true);
        $this->updateTable['to_save_previous_dates'] = json_decode($this->updateTable['to_save_previous_dates'], true);
        $pgmHistQ = new ProofgroupMilestoneHistoryQueue();

        foreach ($this->updateTable["datesArray"]["subset"] as $subset_id => $milestone_array) {
            foreach ($milestone_array as $project_milestone_id => $milestone_date) {
                $milestone_date = trim($milestone_date);

                if (!empty($milestone_date)) {
                    $projectMilestone = $projectMilestonesClass->fetchById($project_milestone_id);
                    $milestone = $projectMilestone->getMilestone();
                    $is_exists = $this->proofgroupMilestones->fetchByMilestoneAndSubset($project_milestone_id, $subset_id);

                    if ($is_exists) {
                        if (strtolower($milestone_date) === "n/a" || strtolower($milestone_date) === "na") {
                            $data_array = array(
                                "applicable" => 0,
                                "updated_by" => $this->updateTable["userID"]
                            );
                        } else {
                            $temp_date = explode("/", trim($milestone_date));
                            $new_date = $temp_date[2] . "-" . $temp_date[0] . "-" . $temp_date[1];
                            $data_array = array(
                                "applicable" => 1,
                                "estimated_date" => $new_date,
                                "updated_by" => $this->updateTable["userID"]
                            );

                            if ($is_exists->getProjectMilestone()->getMilestone()->system_name === 'files_print' && $new_date != $is_exists['estimated_date']) {
                                if ($is_exists['estimated_date']) {
                                    $previousDates[$is_exists->id] = $is_exists['estimated_date'];
                                }
                                $printerDateChanges[] = $is_exists;
                            }

                            if ($data_array['estimated_date'] != $is_exists['estimated_date']) {
                                $data_array['estimated_date_set_at'] = date('Y-m-d H:i:s');
                                $subsets_to_refresh_dashboard[$subset_id] = true;
                            }
                        }

                        $this->get_estimated_override($data_array, $this->updateTable, $project_milestone_id, 'subset', $subset_id);

                        if ($data_array['estimated_date'] != $is_exists['estimated_date']) {
                            $this->updatedSubsetsWithMilestones[] = array('subset_id' => $subset_id, 'milestone' => $milestone, 'proofgroup_milestone' => $data_array);

                            $pgmHistQ->add(array(
                                'created_at' => date('Y-m-d H:i:s'),
                                'history_created_by' => $this->updateTable["userID"],
                                'subset_id' => $subset_id,
                                'board' => 0,
                                'milestone_system_name' => $milestone->system_name,
                                'change_type' => 'estimated_date',
                                'change_value' => $data_array['estimated_date']
                            ));
                        }

                        if ($data_array['applicable'] != $is_exists['applicable']) {
                            $data_array['estimated_date_set_at'] = date('Y-m-d H:i:s');
                            $data_array['actual_date_set_at'] = date('Y-m-d H:i:s');
                            $subsets_to_refresh_dashboard[$subset_id] = true;
                        }

                        if (!$is_exists['estimated_date_original']
                            && isset($data_array['estimated_date'])
                            && $data_array['estimated_date']) {
                            $data_array['estimated_date_original'] = $data_array['estimated_date'];
                        }

                        $is_exists->setFromArray($data_array);
                        $return_value = $is_exists->save();

                        if (!$return_value) {
                            return "<center><font color=\"#FF0000\"><big><strong>Error occurred while updating, please try again</strong></big></font></center>";
                        }
                    } else {
                        if (strtolower($milestone_date) === "n/a" || strtolower($milestone_date) === "na") {
                            $data_array = array(
                                "project_milestone_id" => $project_milestone_id,
                                "subset_id" => $subset_id,
                                "applicable" => 0,
                                "updated_by" => $this->updateTable["userID"],
                            );
                        } else {
                            $temp_date = explode("/", trim($milestone_date));
                            $new_date = $temp_date[2] . "-" . $temp_date[0] . "-" . $temp_date[1];

                            $data_array = array(
                                "project_milestone_id" => $project_milestone_id,
                                "subset_id" => $subset_id,
                                "estimated_date" => $new_date,
                                "updated_by" => $this->updateTable["userID"],
                                "estimated_date_set_at" => date('Y-m-d H:i:s'),
                            );
                        }

                        $this->get_estimated_override($data_array, $this->updateTable, $project_milestone_id, 'subset', $subset_id);
                        $this->updatedSubsetsWithMilestones[] = array('subset_id' => $subset_id, 'milestone' => $milestone, 'proofgroup_milestone' => $data_array);

                        $pgmHistQ->add(array(
                            'created_at' => date('Y-m-d H:i:s'),
                            'history_created_by' => $this->updateTable["userID"],
                            'subset_id' => $subset_id,
                            'board' => 0,
                            'milestone_system_name' => $milestone->system_name,
                            'change_type' => 'estimated_date',
                            'change_value' => $data_array['estimated_date']
                        ));

                        if (isset($data_array['estimated_date']) && $data_array['estimated_date']) {
                            $data_array['estimated_date_original'] = $data_array['estimated_date'];
                        }

                        $this->proofgroupMilestones->insert($data_array);
                        $subsets_to_refresh_dashboard[$subset_id] = true;
                    }
                }
            }
        }

        if (isset($this->updateTable["datesArray"]["subset_board"]) && is_array($this->updateTable["datesArray"]["subset_board"]) && count($this->updateTable["datesArray"]["subset_board"])) {
            foreach ($this->updateTable["datesArray"]["subset_board"] as $subsetBoardIdConcat => $milestone_array) {
                $sbicSplit = explode('_', $subsetBoardIdConcat);

                if (count($sbicSplit) !== 2) {
                    return "<center><font color=\"#FF0000\"><big><strong>Error occurred while setting subset board data, please try again</strong></big></font></center>";
                }

                $subsetBoardSubsetId = (int)$sbicSplit[0];
                $subsetBoardBoardNumber = (int)$sbicSplit[1];

                foreach ($milestone_array as $project_milestone_id => $milestone_date) {
                    $milestone_date = trim($milestone_date);

                    if (!empty($milestone_date)) {
                        $projectMilestone = $projectMilestonesClass->fetchById($project_milestone_id);
                        $milestone = $projectMilestone->getMilestone();
                        $is_exists = $this->proofgroupMilestones->fetchByMilestoneSubsetAndBoard($project_milestone_id, $subsetBoardSubsetId, $subsetBoardBoardNumber);

                        if ($is_exists) {
                            if (strtolower($milestone_date) === "n/a" || strtolower($milestone_date) === "na") {
                                $data_array = array(
                                    "applicable" => 0,
                                    "updated_by" => $this->updateTable["userID"]
                                );

                                if ($data_array['applicable'] != $is_exists['applicable']) {
                                    $data_array['estimated_date_set_at'] = date('Y-m-d H:i:s');
                                    $data_array['actual_date_set_at'] = date('Y-m-d H:i:s');
                                    $boards_to_refresh_dashboard[$this->updateTable["projectID"]][$subsetBoardBoardNumber] = true;
                                }
                            } else {
                                $temp_date = explode("/", trim($milestone_date));
                                $new_date = $temp_date[2] . "-" . $temp_date[0] . "-" . $temp_date[1];

                                $data_array = array(
                                    "estimated_date" => $new_date,
                                    "updated_by" => $this->updateTable["userID"]
                                );

                                if ($is_exists->getProjectMilestone()->getMilestone()->system_name === 'files_print'
                                    && $new_date != $is_exists['estimated_date']) {
                                    if ($is_exists['estimated_date']) {
                                        $previousDates[$is_exists->id] = $is_exists['estimated_date'];
                                    }

                                    $printerDateChanges[] = $is_exists;
                                }

                                if ($data_array['estimated_date'] != $is_exists['estimated_date']) {
                                    $data_array['estimated_date_set_at'] = date('Y-m-d H:i:s');
                                    $boards_to_refresh_dashboard[$this->updateTable["projectID"]][$subsetBoardBoardNumber] = true;
                                }
                            }

                            $this->get_estimated_override($data_array, $this->updateTable, $project_milestone_id, 'subset_board', $subsetBoardIdConcat);

                            if ($data_array['estimated_date'] != $is_exists['estimated_date']) {
                                $this->updatedSubsetsWithMilestones[] = array('board_number' => $subsetBoardBoardNumber, 'subset_id' => $subsetBoardSubsetId, 'milestone' => $milestone, 'proofgroup_milestone' => $data_array);

                                $pgmHistQ->add(array(
                                    'created_at' => date('Y-m-d H:i:s'),
                                    'history_created_by' => $this->updateTable["userID"],
                                    'subset_id' => $subsetBoardSubsetId,
                                    'board' => $subsetBoardBoardNumber,
                                    'milestone_system_name' => $milestone->system_name,
                                    'change_type' => 'estimated_date',
                                    'change_value' => $data_array['estimated_date']
                                ));
                            }

                            if (!$is_exists['estimated_date_original']
                                && isset($data_array['estimated_date'])
                                && $data_array['estimated_date']) {
                                $data_array['estimated_date_original'] = $data_array['estimated_date'];
                            }

                            $is_exists->setFromArray($data_array);
                            $return_value = $is_exists->save();

                            if (!$return_value) {
                                return "<center><font color=\"#FF0000\"><big><strong>Error occurred while updating, please try again</strong></big></font></center>";
                            }
                        } else {
                            if (strtolower($milestone_date) === "n/a" || strtolower($milestone_date) === "na") {
                                $data_array = array(
                                    "project_milestone_id" => $project_milestone_id,
                                    "subset_id" => $subsetBoardSubsetId,
                                    "board_number" => $subsetBoardBoardNumber,
                                    "applicable" => 0,
                                    "updated_by" => $this->updateTable["userID"]
                                );
                            } else {
                                $temp_date = explode("/", trim($milestone_date));
                                $new_date = $temp_date[2] . "-" . $temp_date[0] . "-" . $temp_date[1];
                                $data_array = array(
                                    "project_milestone_id" => $project_milestone_id,
                                    "subset_id" => $subsetBoardSubsetId,
                                    "board_number" => $subsetBoardBoardNumber,
                                    "estimated_date" => $new_date,
                                    "updated_by" => $this->updateTable["userID"],
                                    "estimated_date_set_at" => date("Y-m-d H:i:s"),
                                );
                            }

                            $this->get_estimated_override($data_array, $this->updateTable, $project_milestone_id, 'subset_board', $subsetBoardIdConcat);

                            $this->updatedSubsetsWithMilestones[] = array('board_number' => $subsetBoardBoardNumber, 'subset_id' => $subsetBoardSubsetId, 'milestone' => $milestone, 'proofgroup_milestone' => $data_array);

                            $pgmHistQ->add(array(
                                'created_at' => date('Y-m-d H:i:s'),
                                'history_created_by' => $this->updateTable["userID"],
                                'subset_id' => $subsetBoardSubsetId,
                                'board' => $subsetBoardBoardNumber,
                                'milestone_system_name' => $milestone->system_name,
                                'change_type' => 'estimated_date',
                                'change_value' => $data_array['estimated_date']
                            ));

                            if (isset($data_array['estimated_date']) && $data_array['estimated_date']) {
                                $data_array['estimated_date_original'] = $data_array['estimated_date'];
                            }

                            $this->proofgroupMilestones->insert($data_array);

                            $boards_to_refresh_dashboard[$this->updateTable["projectID"]][$subsetBoardBoardNumber] = true;
                        }
                    }
                }
            }
        }

        $subsetsCache = array();
        $subsetsT = new Subsets();

        foreach ($this->updateTable["designTaskDates"] as $subsetIdForDT => $designTaskNames) {
            if (array_key_exists($subsetIdForDT, $subsetsCache)) {
                $subForDT = $subsetsCache[$subsetIdForDT];
            } else {
                $subForDT = $subsetsT->fetchById($subsetIdForDT);
                $subsetsCache[$subsetIdForDT] = $subForDT;
            }

            if (!$subForDT) {
                continue;
            }

            if ($subForDT->design_not_required) {
                continue;
            }

            foreach ($designTaskNames as $designTaskName => $designTaskNewEstimate) {
                $designTask = new DesignTask($subForDT, $designTaskName);

                if (!$designTask->is_satisfied()) {
                    if (empty($designTaskNewEstimate)
                        || strpos($designTaskNewEstimate, '0000') !== false
                        || strtolower($designTaskNewEstimate) === "n/a"
                        || strtolower($designTaskNewEstimate) === "na") {
                        $designTaskNewEstimateFormatted = '0000-00-00 00:00:00';
                    } else {
                        $temp_date = explode("/", trim($designTaskNewEstimate));
                        $designTaskNewEstimateFormatted = $temp_date[2] . "-" . $temp_date[0] . "-" . $temp_date[1] . ' 00:00:00';
                    }

                    $subForDT->{$designTaskName} = $designTaskNewEstimateFormatted;
                    $subForDT->save();
                    $subsets_to_refresh_dashboard[$subsetIdForDT] = true;
                }
            }
        }

        if (count($subsets_to_refresh_dashboard)) {
            DashCronAPI::queue_array_for_group($subsets_to_refresh_dashboard, 'subset', false, 20);
        }

        if (count($boards_to_refresh_dashboard)) {
            DashCronAPI::queue_array_for_group($boards_to_refresh_dashboard, 'board', false, 20);
        }

        $this->sendPrinterDateChangeEmail($printerDateChanges, $previousDates);
        $this->setUpdatedMilestonesDb();
        $pgmHistQ->save();
        return "<center><font color=\"#FF0000\"><big><strong>Project schedule has been updated successfully</strong></big></font></center>";
    }

    protected function sendPrinterDateChangeEmail($printerDateChanges, $previousDates)
    {
        $projectDetails = $this->project;

        if ($projectDetails
            && count($printerDateChanges) > 0
            && $productionCoordinator = $projectDetails->get_coordinator('rex')) {
            $f2pEmailBody = '<b>The following groups have had their file to printer dates changed.</b><br/><br/>';

            foreach ($printerDateChanges as $printerDateChange) {
                if (isset($previousDates[$printerDateChange->id])) {
                    $prevDate = date('m/d/Y', strtotime($previousDates[$printerDateChange->id]));
                } else {
                    $prevDate = '';
                }

                $f2pEmailBody .= $printerDateChange->getName() . ' - ' . date('m/d/Y', strtotime($printerDateChange['estimated_date'])) . ' (orig. ' . $prevDate . ')' . '<br/>';
            }

            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();

            if (TCF_APP_ENV === 'PROD') {
                $mail->addTo($productionCoordinator->email, $productionCoordinator->getFullName());
                $mail->addTo('fcisneros@collectfanatics.com', 'Franc Cisneros');
                $mail->addTo('tbledsoe@collectfanatics.com', 'Tiffany Bledsoe');
                $mail->addTo('fharami@collectfanatics.com', 'Fatima Harami');
                $mail->addTo('meggleston@collectfanatics.com', 'Mike Eggleston');
                $mail->addTo('cgonzalez@collectfanatics.com', 'Carlos Gonzalez');

                if ($projectManager = $projectDetails->get_manager('project_manager_topps')) {
                    $mail->addTo($projectManager->email, $projectManager->getFullName());
                }

                if ($assProjectManager = $projectDetails->get_manager('associate_project_manager')) {
                    $mail->addTo($assProjectManager->email, $assProjectManager->getFullName());
                }

                if ($prodAsst = $projectDetails->get_manager('production_assistant')) {
                    $mail->addTo($prodAsst->email, $prodAsst->getFullName());
                }
            } else {
                $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
            }

            $mail->setFrom("noreply@rex3.com", "TCF Project Scheduler");
            $mail->setSubject($projectDetails->code . ' Files to Printer Changes');
            $mail->setBodyHtml($f2pEmailBody);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }
    }

    protected function setUpdatedMilestonesDb()
    {
        if ($this->project->dam_system === '4ALL') {
            $organized = array();

            foreach ($this->updatedSubsetsWithMilestones as $up) {
                if (!empty($up['milestone'])
                    && !empty($up['milestone']->system_name)
                    && $up['milestone']->system_name === 'r1_proofs') {
                    if (!empty($up['subset_id']) && !empty($up['board_number'])) {
                        $organized[$up['subset_id']][$up['board_number']][] = $up;
                    } else if (!empty($up['subset_id'])) {
                        $organized[$up['subset_id']][0][] = $up;
                    }
                }
            }

            foreach ($organized as $subset_id => $board_numbers) {
                foreach ($board_numbers as $board_number => $milestones) {
                    $erq4PP = new ERQFourAllPrepressDate($subset_id, $board_number, $this->updateTable["userID"]);

                    foreach ($milestones as $milestone) {
                        $erq4PP->setProofgroupMilestoneChange($milestone['milestone']->system_name, $milestone['proofgroup_milestone']['estimated_date']);
                    }

                    $erq4PP->createRequest();
                }
            }
        }
    }

    protected function get_estimated_override(&$data_array, $vals, $project_milestone_id, $group_str, $group_ident)
    {
        if (isset($vals['manual_set_in_session'][$group_str][$group_ident][$project_milestone_id])
            && $vals['manual_set_in_session'][$group_str][$group_ident][$project_milestone_id] === 'true') {
            $data_array['estimated_date_override_user_id'] = $vals["userID"];
            $data_array['estimated_date_override_dt'] = new Zend_Db_Expr('NOW()');
        }

        if (isset($vals['clear_group_manual_dates'][$group_str]["{$project_milestone_id}_{$group_ident}"]) &&
            $vals['clear_group_manual_dates'][$group_str]["{$project_milestone_id}_{$group_ident}"]) {
            $data_array['estimated_date_override_user_id'] = new Zend_Db_Expr('NULL');
            $data_array['estimated_date_override_dt'] = new Zend_Db_Expr('NULL');
        }

        if (isset($vals['to_save_previous_dates'][$group_str]["{$project_milestone_id}_{$group_ident}"]) &&
            $vals['to_save_previous_dates'][$group_str]["{$project_milestone_id}_{$group_ident}"]) {
            $data_array['estimated_date_previous'] = date(
                "Y-m-d",
                strtotime($vals['to_save_previous_dates'][$group_str]["{$project_milestone_id}_{$group_ident}"])
            );
        }
    }
}
