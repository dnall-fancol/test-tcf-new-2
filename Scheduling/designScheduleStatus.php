<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsT = new Projects();

$selectable_projects = $projectsT->fetchActiveAndNotShipped('code');

if (empty($_REQUEST['project_id'])) {
    $project = null;
}
else {
	if($project = $projectsT->fetchById($_REQUEST['project_id'])) {
		$designScheduleMiniMenu = '<ul id="design-schedule-mini-menu">';
		if($User->has_perm('Design Schedule', 'update')) {
			$designScheduleMiniMenu .= "<li><a href='manageDesignSchedule.php?project_id={$project->id}'>Edit this schedule</a></li>";
		}
		$designScheduleMiniMenu .= "<li><a href='#' class='export_schedule_to_excel' data-tableident='design_table' title='Export to excel'>Download list</a></li>";
		$designScheduleMiniMenu .= "<li><a target='_blank' href='projectScheduleStatus.php?projectID=".$project->id."&btnSubmit=Show+Status&rows='>Project schedule</a></li>";
		$designScheduleMiniMenu .= "<li><a target='_blank' href='../ObjectManagementTools/specificProject.php?projectId=".$project->id."'>Project admin</a></li>";
		$designScheduleMiniMenu .= '</ul>';
	}
}

$notAssignedUser = 68;
$unassignedProjects = $projectsT->fetchAll(
    $projectsT->select()
        ->where("(mastered_by IS NULL OR mastered_by = {$notAssignedUser})")
        ->where('active = 1')
        ->where('shipped_product = 0')
        ->where('is_test_project = 0'));
$numUnassignedProjects = count($unassignedProjects);
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Design Schedule</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/design_schedule.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
	    <style type="text/css">
		    .export_schedule_to_excel { position: relative; top: inherit; right: inherit; }
            .green { font-weight: bold; color: green; }
            .red { font-weight: bold; color: red; }

            #main_content, #content {  width: 99% !important; }
	    </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <?php if ($project) { ?>
                <?php
                $allSubsets = $project->getSubsets('name');
                ?>
                <div>
                    <?php include '_ds_header.php'; ?>

                    <div id="project-manager-dates">
                        <div>
	                        <div>
                                <?php
                                if(isset($designScheduleMiniMenu)) {
                                    echo $designScheduleMiniMenu;
                                }
                                ?>
	                        </div>
                            <div>
                                <table class="formatted-date-entry-tbl">
                                    <tbody>
                                    <tr>
                                        <td><b>Solicitation Date:</b></td>
                                        <td class="date-wrapper">
                                            <?php echo DesignTask::formatDesignDateDisplay($project->design_solicitation_date); ?>
                                        </td>
                                        <td><b>Cut Bait Date:</b></td>
                                        <td class="date-wrapper">
                                            <?php echo DesignTask::formatDesignDateDisplay($project->design_cut_bait_date); ?>
                                        </td>
                                        <td><b>Street Date:</b></td>
                                        <td class="date-wrapper">
                                            <?php echo DesignTask::formatDesignDateDisplay($project->design_street_date); ?>
                                        </td>
                                        <td><b>Topps Sign-off</b></td>
                                        <td>
                                            <?php
                                            if($project->design_signoff_topps_at != '0000-00-00 00:00:00') {
                                                echo "<span class='green'>";
                                                $usersT = new Users();
                                                $toppsSignoffUser = $usersT->fetchById($project->design_signoff_topps_by);
                                                if($toppsSignoffUser) {
                                                    echo $toppsSignoffUser->getFirstInitialLastName();
                                                    echo ' ' . date('n/j/y', strtotime($project->design_signoff_topps_at));
                                                }
                                                echo "</span>";
                                            } else {
                                                echo "<span class='red'>NO</span>";
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><b>Cards for Solicitation:</b></td>
                                        <td class="date-wrapper">
                                            <?php echo DesignTask::formatDesignDateDisplay($project->design_card_solicitation_date); ?>
                                        </td>
                                        <td><b>Packaging Assets:</b></td>
                                        <td class="date-wrapper">
                                            <?php echo DesignTask::formatDesignDateDisplay($project->design_packaging_assets_date); ?>
                                        </td>
                                        <td></td>
                                        <td></td>
                                        <td><b>Rex Sign-off</b></td>
                                        <td>
                                            <?php
                                            if($project->design_signoff_rex_at != '0000-00-00 00:00:00') {
                                                echo "<span class='green'>";
                                                $usersT = new Users();
                                                $rexSignoffUser = $usersT->fetchById($project->design_signoff_rex_by);
                                                if($rexSignoffUser) {
                                                    echo $rexSignoffUser->getFirstInitialLastName();
                                                    echo ' ' . date('n/j/y', strtotime($project->design_signoff_rex_at));
                                                }
                                                echo "</span>";
                                            } else {
                                                echo "<span class='red'>NO</span>";
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div>
                        <table class="design_schedule" id="design_table">
                            <thead>
                            <tr>
                                <th class="subset-col">Subset</th>
                                <th>Group</th>
                                <th class="check-sort">Manual/Artist Comp</th>
                                <th class="date-sort">Start On</th>
                                <!--<th class="date-sort">R2</th>-->
                                <th class="date-sort">Final Approval</th>
                                <th class="date-sort">Licensor</th>
                                <th class="date-sort">Handoff to Engineering</th>
                                <th class="date-sort">Design Packets Complete</th>
                                <th class="date-sort">Actual Dropped for Mastering</th>
                                <th class="date-sort">Master Due</th>
                                <th class="no-sort">Notes</th>
                                <th class="date-sort">Approved</th>
                            </tr>
                            </thead>
                            <tbody>
                            <tr>
                                <?php
                                foreach ($allSubsets as $subset) {
                                    if($subset->design_not_required) {
                                        continue;
                                    }
                                    $masterDueDate = $subset->getMasterDueDate();
                                    echo '<tr>';
	                                echo '<td>';
	                                echo '<span class="sub-nm">'.$subset->name.'</span>';
	                                echo '<div class="sub-assigned-initials">';
	                                echo $subset->get_assigned_subset_panel_designers_panel_initials_display();
	                                echo '</div>';
	                                echo '</td>';

                                    echo '<td>';
                                    if($subset->design_group_num) {
                                        echo $subset->design_group_num;
                                    }
                                    echo '</td>';

                                    echo '<td>' . $subset->getDesignSolicitDisplay() . '</td>';
                                    echo '<td data-timestamp="'.strtotime($subset->design_R1_due_at).'" class="'.DesignTask::getTextColorClassForDate($subset->design_R1_due_at, $subset->design_R1_satisfied_at).'">' . $subset->getDesignR1DueAtDisplay() . '</td>';
                                    //echo '<td data-timestamp="'.strtotime($subset->design_R2_due_at).'" class="'.DesignTask::getTextColorClassForDate($subset->design_R2_due_at, $subset->design_R2_satisfied_at).'">' . $subset->getDesignR2DueAtDisplay() . '</td>';
                                    echo '<td data-timestamp="'.strtotime($subset->design_final_approval_due_at).'" class="'.DesignTask::getTextColorClassForDate($subset->design_final_approval_due_at, $subset->design_final_approval_satisfied_at).'">' . $subset->getDesignFinalApprovalDueAtDisplay() . '</td>';
                                    echo '<td data-timestamp="'.strtotime($subset->design_licensor_due_at).'" class="'.DesignTask::getTextColorClassForDate($subset->design_licensor_due_at, $subset->design_licensor_satisfied_at).'">' . $subset->getDesignLicensorDueAtDisplay() . '</td>';
                                    echo '<td data-timestamp="'.strtotime($subset->design_dropped_for_eng_due_at).'" class="'.DesignTask::getTextColorClassForDate($subset->design_dropped_for_eng_due_at, $subset->design_dropped_for_eng_satisfied_at).'">' . $subset->getDesignDroppedForEngineeringDueAtDisplay() . '</td>';
                                    echo '<td data-timestamp="'.strtotime($subset->engineering_meeting_due_at).'" class="'.DesignTask::getTextColorClassForDate($subset->engineering_meeting_due_at, $subset->engineering_meeting_satisfied_at).'">' . $subset->getEngineeringMeetingDueAtDisplay() . '</td>';
                                    echo '<td data-timestamp="'.strtotime($subset->design_dropped_for_mastering_due_at).'" class="'.DesignTask::getTextColorClassForDate($subset->design_dropped_for_mastering_due_at, $subset->design_dropped_for_mastering_satisfied_at).'">' . $subset->getDesignDroppedForMasteringDueAtDisplay() . '</td>';
                                    echo '<td data-timestamp="'.strtotime($masterDueDate).'" class="'.DesignTask::getTextColorClassForDate($masterDueDate, $subset->getMasterActualDate()).'">' . $subset->getMasterDueDateDisplay() . '</td>';
                                    echo '<td>' . $subset->design_notes . '</td>';

                                    $finalApproval = new DesignTask($subset, 'design_final_approval_due_at');
                                    $faTs = '';
                                    if($finalApproval->is_satisfied()) {
                                        $faTs = strtotime($subset->design_final_approval_satisfied_at);
                                    }
                                    echo '<td data-timestamp="'.$faTs.'">';
                                    if($finalApproval->is_satisfied()) {
                                        echo $finalApproval->get_display_date_HTML();
                                    }
                                    echo '</td>';

                                    echo '</tr>';
                                }
                                ?>
                            </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div>
                    <h2>Design Not Required</h2>
                    <table style="width: auto;" class="design_schedule_manager">
                        <thead>
                        <tr>
                            <th>Subset</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        foreach ($allSubsets as $subset) {
                            if(!$subset->design_not_required) {
                                continue;
                            }

                            $sub_html = '';

                            $sub_html .= '<tr>';

                            $sub_html .= '<td>' . $subset->name . '</td>';

                            $sub_html .= '</tr>';

                            echo $sub_html;
                        }
                        ?>
                        </tbody>
                    </table>
                </div>
            <?php }
            else { include '_ds_project_picker.php'; } ?>
            <div>
                <table style="width: auto; margin-top: 20px;">
                    <tbody>
                        <tr>
                            <th>Unassigned Projects</th>
                            <td><?php echo $numUnassignedProjects; ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>

    <script type="text/javascript">
        var project = <?php if($project) echo json_encode($project->toArray()); else echo json_encode(null); ?>;
        var page_file = 'designScheduleStatus.php';
    </script>

    <script type="text/javascript" src="_ds_shared_js.js?v2=2"></script>
	<script type="text/javascript" src="../script/schedule_export_to_excel.js"></script>
<?php include('../includes/footer.php'); ?>