<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.DesignTask.php');
require_once('function.designSignoffEmail.php');
require_once('function.finalApprovalEmail.php');

$projectsT = new Projects();
$subsetsT = new Subsets();

if(isset($_POST['manager_project'])) {
    foreach($_POST['manager_project'] as $project_id => $project_info) {
        $project = $projectsT->fetchById($project_id);

        if($project) {
            $design_solicitation_date = '0000-00-00 00:00:00';
            $design_cut_bait_date = '0000-00-00 00:00:00';
            $design_street_date = '0000-00-00 00:00:00';
            $design_card_solicitation_date = '0000-00-00 00:00:00';
            $design_packaging_assets_date = '0000-00-00 00:00:00';
            $design_signoff_rex_at = '0000-00-00 00:00:00';
            $design_signoff_rex_by = new Zend_Db_Expr('NULL');
            $design_signoff_topps_at = '0000-00-00 00:00:00';
            $design_signoff_topps_by = new Zend_Db_Expr('NULL');
            $rexSignoffNew = false;
            $toppsSignoffNew = false;

            if(!empty($project_info['design_solicitation_date'])) {
                $design_solicitation_time = strtotime($project_info['design_solicitation_date']);
                if($design_solicitation_time) {
                    $design_solicitation_date = date('Y-m-d 00:00:00', $design_solicitation_time);
                }
            }

            if(!empty($project_info['design_cut_bait_date'])) {
                $design_cut_bait_time = strtotime($project_info['design_cut_bait_date']);
                if($design_cut_bait_time) {
                    $design_cut_bait_date = date('Y-m-d 00:00:00', $design_cut_bait_time);
                }
            }

            if(!empty($project_info['design_street_date'])) {
                $design_street_time = strtotime($project_info['design_street_date']);
                if($design_street_time) {
                    $design_street_date = date('Y-m-d 00:00:00', $design_street_time);
                }
            }

            if(!empty($project_info['design_card_solicitation_date'])) {
                $design_card_solicitation_time = strtotime($project_info['design_card_solicitation_date']);
                if($design_card_solicitation_time) {
                    $design_card_solicitation_date = date('Y-m-d 00:00:00', $design_card_solicitation_time);
                }
            }

            if(!empty($project_info['design_packaging_assets_date'])) {
                $design_packaging_assets_time = strtotime($project_info['design_packaging_assets_date']);
                if($design_packaging_assets_time) {
                    $design_packaging_assets_date = date('Y-m-d 00:00:00', $design_packaging_assets_time);
                }
            }

            if(!empty($project_info['design_signoff_topps'])) {
                if($project->design_signoff_topps_at == '0000-00-00 00:00:00') {
                    $design_signoff_topps_at = date('Y-m-d H:i:s');
                    $design_signoff_topps_by = $User->id;
                    $toppsSignoffNew = true;
                } else {
                    $design_signoff_topps_at = $project->design_signoff_topps_at;
                    $design_signoff_topps_by = $project->design_signoff_topps_by;
                }
            }

            if(!empty($project_info['design_signoff_rex'])) {
                if($project->design_signoff_rex_at == '0000-00-00 00:00:00') {
                    $design_signoff_rex_at = date('Y-m-d H:i:s');
                    $design_signoff_rex_by = $User->id;
                    $rexSignoffNew = true;
                } else {
                    $design_signoff_rex_at = $project->design_signoff_rex_at;
                    $design_signoff_rex_by = $project->design_signoff_rex_by;
                }
            }

            $project->design_solicitation_date = $design_solicitation_date;
            $project->design_cut_bait_date = $design_cut_bait_date;
            $project->design_street_date = $design_street_date;
            $project->design_card_solicitation_date = $design_card_solicitation_date;
            $project->design_packaging_assets_date = $design_packaging_assets_date;
            $project->design_signoff_rex_at = $design_signoff_rex_at;
            $project->design_signoff_topps_at = $design_signoff_topps_at;
            $project->design_signoff_rex_by = $design_signoff_rex_by;
            $project->design_signoff_topps_by = $design_signoff_topps_by;

            $project->save();

            if(($rexSignoffNew || $toppsSignoffNew) &&
                $project->design_signoff_rex_at != '0000-00-00 00:00:00' &&
                $project->design_signoff_topps_at != '0000-00-00 00:00:00') {
                designSignoffEmail($project);
            }
        }
    }
}

if(isset($_POST['manager'])) {
    foreach($_POST['manager'] as $subset_id => $subset_info) {
        $subset = $subsetsT->fetchById($subset_id);

        if($subset) {
            $design_R1_due_at = '0000-00-00 00:00:00';
            //$design_R2_due_at = '0000-00-00 00:00:00';
            $design_final_approval_due_at = '0000-00-00 00:00:00';
            $design_licensor_due_at = '0000-00-00 00:00:00';
            $design_dropped_for_mastering_due_at = '0000-00-00 00:00:00';
            $design_dropped_for_engineering_due_at = '0000-00-00 00:00:00';
            $engineering_meeting_due_at = '0000-00-00 00:00:00';

            $design_R1_due_at_by = new Zend_Db_Expr('NULL');
            //$design_R2_due_at_by = new Zend_Db_Expr('NULL');
            $design_final_approval_due_at_by = new Zend_Db_Expr('NULL');
            $design_licensor_due_at_by = new Zend_Db_Expr('NULL');
            $design_dropped_for_mastering_due_at_by = new Zend_Db_Expr('NULL');
            $design_dropped_for_engineering_due_at_by = new Zend_Db_Expr('NULL');
            $engineering_meeting_due_at_by = new Zend_Db_Expr('NULL');

            if(!empty($subset_info['design_R1_due_at'])) {
                $design_R1_due_at_time = strtotime($subset_info['design_R1_due_at']);
                if($design_R1_due_at_time) {
                    $design_R1_due_at = date('Y-m-d 00:00:00', $design_R1_due_at_time);

                    if(!empty($subset_info['design_R1_due_at_by'])) {
                        $design_R1_due_at_by = $subset_info['design_R1_due_at_by'];
                    }
                }
            }

            /*if(!empty($subset_info['design_R2_due_at'])) {
                $design_R2_due_at_time = strtotime($subset_info['design_R2_due_at']);
                if($design_R2_due_at_time) {
                    $design_R2_due_at = date('Y-m-d 00:00:00', $design_R2_due_at_time);

                    if(!empty($subset_info['design_R2_due_at_by'])) {
                        $design_R2_due_at_by = $subset_info['design_R2_due_at_by'];
                    }
                }
            }*/

            if(!empty($subset_info['design_final_approval_due_at'])) {
                $design_final_approval_due_at_time = strtotime($subset_info['design_final_approval_due_at']);
                if($design_final_approval_due_at_time) {
                    $design_final_approval_due_at = date('Y-m-d 00:00:00', $design_final_approval_due_at_time);

                    if(!empty($subset_info['design_final_approval_due_at_by'])) {
                        $design_final_approval_due_at_by = $subset_info['design_final_approval_due_at_by'];
                    }
                }
            }

            if(!empty($subset_info['design_licensor_due_at'])) {
                $design_licensor_due_at_time = strtotime($subset_info['design_licensor_due_at']);
                if($design_licensor_due_at_time) {
                    $design_licensor_due_at = date('Y-m-d 00:00:00', $design_licensor_due_at_time);

                    if(!empty($subset_info['design_licensor_due_at_by'])) {
                        $design_licensor_due_at_by = $subset_info['design_licensor_due_at_by'];
                    }
                }
            }

            if(!empty($subset_info['engineering_meeting_due_at'])) {
                $engineering_meeting_due_at_time = strtotime($subset_info['engineering_meeting_due_at']);
                if($engineering_meeting_due_at_time) {
                    $engineering_meeting_due_at = date('Y-m-d 00:00:00', $engineering_meeting_due_at_time);

                    if(!empty($subset_info['engineering_meeting_due_at_by'])) {
                        $engineering_meeting_due_at_by = $subset_info['engineering_meeting_due_at_by'];
                    }
                }
            }

            if(!empty($subset_info['design_dropped_for_mastering_due_at'])) {
                $design_dropped_for_mastering_due_at_time = strtotime($subset_info['design_dropped_for_mastering_due_at']);
                if($design_dropped_for_mastering_due_at_time) {
                    $design_dropped_for_mastering_due_at = date('Y-m-d 00:00:00', $design_dropped_for_mastering_due_at_time);

                    if(!empty($subset_info['design_dropped_for_mastering_due_at_by'])) {
                        $design_dropped_for_mastering_due_at_by = $subset_info['design_dropped_for_mastering_due_at_by'];
                    }
                }
            }

            if(!empty($subset_info['design_dropped_for_eng_due_at'])) {
                $design_dropped_for_engineering_due_at_time = strtotime($subset_info['design_dropped_for_eng_due_at']);
                if($design_dropped_for_engineering_due_at_time) {
                    $design_dropped_for_engineering_due_at = date('Y-m-d 00:00:00', $design_dropped_for_engineering_due_at_time);

                    if(!empty($subset_info['design_dropped_for_eng_due_at_by'])) {
                        $design_dropped_for_engineering_due_at_by = $subset_info['design_dropped_for_eng_due_at_by'];
                    }
                }
            }

            $design_notes = trim($subset_info['design_notes']);
            $mastering_notes = trim($subset_info['mastering_notes']);

            $design_solicit = (!empty($subset_info['design_solicit'])) ? 1 : 0;
            $design_not_required = (!empty($subset_info['design_not_required'])) ? 1 : 0;

            $design_group_num = new Zend_Db_Expr('NULL');

            if(!empty($subset_info['design_group_num']) && is_numeric($subset_info['design_group_num'])) {
                $design_group_num = intval($subset_info['design_group_num']);
            }

            if ($design_notes === '') {
                $design_notes = new Zend_Db_Expr('NULL');
            }

            if ($mastering_notes === '') {
                $mastering_notes = new Zend_Db_Expr('NULL');
            }

            $subset->design_R1_due_at = $design_R1_due_at;
            //$subset->design_R2_due_at = $design_R2_due_at;
            $subset->design_final_approval_due_at = $design_final_approval_due_at;
            $subset->design_licensor_due_at = $design_licensor_due_at;
            $subset->design_dropped_for_mastering_due_at = $design_dropped_for_mastering_due_at;
            $subset->design_dropped_for_eng_due_at = $design_dropped_for_engineering_due_at;
            $subset->engineering_meeting_due_at = $engineering_meeting_due_at;
            $subset->design_notes = $design_notes;
            $subset->mastering_notes = $mastering_notes;
            $subset->design_solicit = $design_solicit;
            $subset->design_not_required = $design_not_required;
            $subset->design_group_num = $design_group_num;

            $subset->design_R1_due_at_by = $design_R1_due_at_by;
            //$subset->design_R2_due_at_by = $design_R2_due_at_by;
            $subset->design_final_approval_due_at_by = $design_final_approval_due_at_by;
            $subset->design_licensor_due_at_by = $design_licensor_due_at_by;
            $subset->design_dropped_for_mastering_due_at_by = $design_dropped_for_mastering_due_at_by;
            $subset->design_dropped_for_eng_due_at_by = $design_dropped_for_engineering_due_at_by;
            $subset->engineering_meeting_due_at_by = $engineering_meeting_due_at_by;

            foreach(DesignTask::$design_milestones as $dm_) {
                if(isset($dm_['set_on_manage_page']) && $dm_['set_on_manage_page'] === true) {
                    $dt = new DesignTask($subset, $dm_['estimated_date']);

                    if(empty($subset_info['set_'.$dm_['actual_date']])) {
                        if($dt->is_satisfied()) {
                            $dt->unsatisfy(true);
                        }
                    } else {
                        if(!$dt->is_satisfied()) {
                            $dt->satisfy(true);
                        }
                    }
                }
            }

            $subset->save();
        }
    }
}

if(isset($_POST['dnr_manager'])) {
    foreach($_POST['dnr_manager'] as $subset_id => $subset_info) {
        $design_not_required = (!empty($subset_info['design_required'])) ? 0 : 1;

        if($subset = $subsetsT->fetchById($subset_id)) {
            $subset->design_not_required = $design_not_required;

            $subset->save();
        }
    }
}

header("Location: manageDesignSchedule.php?project_id=".$_POST['project_id']);
exit();
