<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

if (!$User->has_perm('Design Schedule', 'update')) {
    die('You do not have sufficient permissions to access this view.');
}

$projectsT = new Projects();
$projectCategory = null;
$interval = null;
$selectable_projects = $projectsT->fetchActiveAndNotShipped('code');

if (empty($_REQUEST['project_id'])) {
    $project = null;
} else {
    $project = $projectsT->fetchById($_REQUEST['project_id']);
}

if ($project) {
    $projectCategory = $project->getProjectCategory();
    $subsets = $project->getSubsets('name');

    /**
     * @var Subset[] $not_dnr_subsets
     */
    $not_dnr_subsets = array();
    $dnr_subsets = array();

    foreach ($subsets as $subset) {
        if ($subset->design_not_required) {
            $dnr_subsets[] = $subset;
        } else {
            $not_dnr_subsets[] = $subset;
        }
    }

    $designScheduleMiniMenu = '<ul id="design-schedule-mini-menu">';
    $designScheduleMiniMenu .= "<li><a href='designScheduleStatus.php?project_id={$project->id}'>View this schedule</a></li>";

    $interval = null;

    if ($projectCategory) {
        $interval = $projectCategory->getDesignMilestoneInterval();
    }

    if ($interval) {
        $designScheduleMiniMenu .= "<li><button class=\"use-interval\">Use Category Interval</button></li>";
    } else if ($projectCategory) {
        $designScheduleMiniMenu .= "<li><a href='manageDesignMilestones.php?projectCategoryId={$projectCategory->id}'>Create Category Interval</a></li>";
    }

    $designScheduleMiniMenu .= '</ul>';
}

function outputSetFromManagerPageTds($subset, $dm_, &$sub_html)
{
    if (isset($dm_['set_on_manage_page']) && $dm_['set_on_manage_page'] === true) {
        $dmt_ = new DesignTask($subset, $dm_['estimated_date']);
        $faChecked = '';

        if ($dmt_->is_satisfied()) {
            $faChecked = 'checked="checked"';
        }

        $sub_html .= '<td>';
        $sub_html .= '<input name="manager[' . $subset->id . '][set_' . $dm_['actual_date'] . ']" class="" type="checkbox" value="1" ' . $faChecked . ' />';
        $sub_html .= '</td>';

        $faTs = '';

        if ($dmt_->is_satisfied()) {
            $faTs = strtotime($dmt_->get_satisfied_date('Y-m-d H:i:s'));
        }

        $sub_html .= '<td data-timestamp="' . $faTs . '">';

        if ($dmt_->is_satisfied()) {
            $sub_html .= $dmt_->get_display_date_HTML();
        }

        $sub_html .= '</td>';
    }
}

function outputSetFromManagerPageTdsSingle($subset, $dm_, &$sub_html)
{
    if (isset($dm_['set_on_manage_page']) && $dm_['set_on_manage_page'] === true) {
        $dmt_ = new DesignTask($subset, $dm_['estimated_date']);
        $faChecked = '';
        $faTs = '';

        if ($dmt_->is_satisfied()) {
            $faChecked = 'checked="checked"';
            $faTs = strtotime($dmt_->get_satisfied_date('Y-m-d H:i:s'));
        }

        $sub_html .= '<td data-timestamp="' . $faTs . '">';
        $sub_html .= '<input name="manager[' . $subset->id . '][set_' . $dm_['actual_date'] . ']" class="" type="checkbox" value="1" ' . $faChecked . ' />';

        if ($dmt_->is_satisfied()) {
            $sub_html .= "<br/>";
            $sub_html .= $dmt_->get_display_date_HTML();
        }

        $sub_html .= '</td>';
    }
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Design Schedule Manager</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/design_schedule.css?v5=5"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="../script/fancybox2/jquery.fancybox.css" type="text/css" media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

        <style>
            .green {
                font-weight: bold;
                color: green;
            }

            #main_content, #content {
                width: 99% !important;
            }

            .interval-notifications-wrap {
                display: none;
                padding: 10px;
                border: 1px solid darkred;
            }

            .column-error, .column-notification {
                font-weight: bold;
                font-size: 11px;
                display: block;
            }

            .column-error {
                color: red;
            }

            .column-notification {
                color: dodgerblue;
            }

            .view_edit_designers {
                text-decoration: underline;
            }

            .view_edit_designers:hover {
                cursor: pointer;
                text-decoration: none;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <?php if ($project) { ?>
                <div>
                    <?php include '_ds_header.php'; ?>
                    <form id="dm_manager_form" action="_ds_manager_save.php" method="post">
                        <div id="project-manager-dates">
                            <div>
                                <?php
                                if (isset($designScheduleMiniMenu)) {
                                    echo $designScheduleMiniMenu;
                                }
                                ?>

                                <input type="submit" value="Save" style="float: right;"/>
                            </div>
                            <div>
                                <table class="formatted-date-entry-tbl">
                                    <tbody>
                                    <tr>
                                        <td><b>Solicitation Date:</b></td>
                                        <td class="date-wrapper">
                                            <input
                                                    name="manager_project[<?php echo $project->id; ?>][design_solicitation_date]"
                                                    class="date-input design_solicitation_date" type="text"
                                                    value="<?php echo DesignTask::formatDesignDateDisplay($project->design_solicitation_date); ?>"/>
                                        </td>
                                        <td><b>Cut Bait Date:</b></td>
                                        <td class="date-wrapper">
                                            <input
                                                    name="manager_project[<?php echo $project->id; ?>][design_cut_bait_date]"
                                                    class="date-input design_cut_bait_date" type="text"
                                                    value="<?php echo DesignTask::formatDesignDateDisplay($project->design_cut_bait_date); ?>"/>
                                        </td>
                                        <td><b>Street Date:</b></td>
                                        <td class="date-wrapper">
                                            <input
                                                    name="manager_project[<?php echo $project->id; ?>][design_street_date]"
                                                    class="date-input design_street_date" type="text"
                                                    value="<?php echo DesignTask::formatDesignDateDisplay($project->design_street_date); ?>"/>
                                        </td>
                                        <td><b>Topps Sign-off</b></td>
                                        <td>
                                            <input
                                                    name="manager_project[<?php echo $project->id; ?>][design_signoff_topps]"
                                                    class="signoff-input"
                                                    type="checkbox" <?php if ($project->design_signoff_topps_at != '0000-00-00 00:00:00') echo 'checked'; ?> />
                                        </td>
                                        <td class="green">
                                            <?php
                                            if ($project->design_signoff_topps_at != '0000-00-00 00:00:00') {
                                                $usersT = new Users();
                                                $toppsSignoffUser = $usersT->fetchById($project->design_signoff_topps_by);
                                                if ($toppsSignoffUser) {
                                                    echo $toppsSignoffUser->getFirstInitialLastName();
                                                    echo ' ' . date('n/j/y', strtotime($project->design_signoff_topps_at));
                                                }
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><b>Cards for Solicitation:</b></td>
                                        <td class="date-wrapper">
                                            <input
                                                    name="manager_project[<?php echo $project->id; ?>][design_card_solicitation_date]"
                                                    class="date-input design_card_solicitation_date" type="text"
                                                    value="<?php echo DesignTask::formatDesignDateDisplay($project->design_card_solicitation_date); ?>"/>
                                        </td>
                                        <td><b>Packaging Assets:</b></td>
                                        <td class="date-wrapper">
                                            <input
                                                    name="manager_project[<?php echo $project->id; ?>][design_packaging_assets_date]"
                                                    class="date-input design_packaging_assets_date" type="text"
                                                    value="<?php echo DesignTask::formatDesignDateDisplay($project->design_packaging_assets_date); ?>"/>
                                        </td>
                                        <td></td>
                                        <td></td>
                                        <td><b>Rex Sign-off</b></td>
                                        <td>
                                            <input
                                                    name="manager_project[<?php echo $project->id; ?>][design_signoff_rex]"
                                                    class="signoff-input"
                                                    type="checkbox" <?php if ($project->design_signoff_rex_at != '0000-00-00 00:00:00') echo 'checked'; ?> />
                                        </td>
                                        <td class="green">
                                            <?php
                                            if ($project->design_signoff_rex_at != '0000-00-00 00:00:00') {
                                                $usersT = new Users();
                                                $rexSignoffUser = $usersT->fetchById($project->design_signoff_rex_by);
                                                if ($rexSignoffUser) {
                                                    echo $rexSignoffUser->getFirstInitialLastName();
                                                    echo ' ' . date('n/j/y', strtotime($project->design_signoff_rex_at));
                                                }
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="interval-notifications-wrap">
                            <ul class="interval-notifications"></ul>
                        </div>
                        <div>
                            <table class="design_schedule_manager">
                                <thead>
                                <tr>
                                    <th class="no-sort" title="Design Not Required">DNR</th>
                                    <th class="subset-col">Subset</th>
                                    <th>Group</th>
                                    <th class="check-sort">Manual / Artist Comp</th>
                                    <th class="no-sort">Start On</th>
                                    <!--<th class="no-sort">R2</th>-->
                                    <th class="no-sort">Final Approval</th>
                                    <th class="date-sort" title="Set Final Approval">Set Final Approval</th>
                                    <th class="no-sort">Licensor</th>
                                    <th class="no-sort">Handoff Engineering</th>
                                    <th class="date-sort" title="Set Handoff to Engineering">Set Handoff Engineering</th>
                                    <th class="no-sort">Design Packets Complete</th>
                                    <th class="date-sort" title="Set Engineering Meet Complete">Set Eng Meet Complete</th>
                                    <th class="no-sort">Dropped for Mastering</th>
                                    <th class="date-sort" title="Set Designs Dropped For Mastering">Set Dropped Mastering</th>
                                    <th class="date-sort">Master Due</th>
                                    <th class="date-sort">Set Design Master Approved and Uploaded</th>
                                    <th class="no-sort" title="Design Notes">Design Notes</th>
                                    <th class="no-sort" title="Mastering Notes">Mastering Notes</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                foreach ($not_dnr_subsets as $subset) {
                                    $has_design_milestone_set = $subset->hasDesignMilestoneSet();
                                    $dnr_check = ($subset->design_not_required) ? 'checked="checked"' : '';
                                    $solicit_chk = ($subset->design_solicit) ? 'checked="checked"' : '';
                                    $design_note_img = (empty($subset->design_notes)) ? '../images/light-blue-plus.png' : '../images/paper-edit.png';
                                    $mastering_note_img = (empty($subset->mastering_notes)) ? '../images/light-blue-plus.png' : '../images/paper-edit.png';

                                    $row_clases = array();
                                    if (!$has_design_milestone_set) {
                                        $row_clases[] = 'design_milestone_not_set';
                                    }

                                    if ($subset->design_not_required) {
                                        $row_clases[] = 'design_not_required';
                                    }

                                    $sub_html = '';

                                    $sub_html .= '<tr data-designmasterduedate="' . $subset->getMasterDueDate() . '" class="subset-row ' . implode(' ', $row_clases) . '" id="dssubrowid_' . $subset->id . '">';

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input type="checkbox" name="manager[' . $subset->id . '][design_not_required]" class="design_not_required" ' . $dnr_check . ' />';
                                    $sub_html .= '</td>';

                                    $sub_html .= '<td>';
                                    $sub_html .= '<span class="sub-nm">' . $subset->name . '</span>';
                                    $sub_html .= '<div class="sub-assigned-initials view_edit_designers">';
                                    $sub_html .= $subset->get_assigned_subset_panel_designers_panel_initials_display();
                                    $sub_html .= '</div>';
                                    $sub_html .= '</td>';

                                    $sub_html .= '<td>';
                                    $sub_html .= '<select name="manager[' . $subset->id . '][design_group_num]">';
                                    $sub_html .= '<option value=""></option>';
                                    for ($i = 1; $i <= 10; $i++) {
                                        $sel = ($subset->design_group_num == $i) ? 'selected' : '';
                                        $sub_html .= '<option value="' . $i . '" ' . $sel . '>' . $i . '</option>';
                                    }
                                    $sub_html .= '</select>';
                                    $sub_html .= '</td>';

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][design_solicit]" class="design_solicit" type="checkbox" ' . $solicit_chk . ' />';
                                    $sub_html .= '</td>';

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input data-milestone-id="design_R1_due_at" name="manager[' . $subset->id . '][design_R1_due_at]" class="date-input design_R1_due_at subset-design-task-input color-change-on-edit ' . DesignTask::getTextColorClassForDate($subset->design_R1_due_at, $subset->design_R1_satisfied_at) . '" type="text" value="' . $subset->getDesignR1DueAtDisplay() . '" />';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][design_R1_due_at_by]" class="design_R1_due_at_by" type="hidden" value="' . $subset->design_R1_due_at_by . '" />';
                                    if ($taskSetUser = $subset->getDesignMilestoneSetByUser('design_R1_due_at')) {
                                        $sub_html .= '<span class="column-notification">' . $taskSetUser->getFirstInitialLastName() . '</span>';
                                    }
                                    $sub_html .= '</td>';

                                    /*$sub_html .= '<td>';
                                    $sub_html .= '<input data-milestone-id="design_R2_due_at" name="manager[' . $subset->id . '][design_R2_due_at]" class="date-input design_R2_due_at subset-design-task-input color-change-on-edit ' . DesignTask::getTextColorClassForDate($subset->design_R2_due_at, $subset->design_R2_satisfied_at) . '" type="text" value="' . $subset->getDesignR2DueAtDisplay() . '" />';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][design_R2_due_at_by]" class="design_R2_due_at_by" type="hidden" value="' . $subset->design_R2_due_at_by . '" />';
                                    if ($taskSetUser = $subset->getDesignMilestoneSetByUser('design_R2_due_at')) {
                                        $sub_html .= '<span class="column-notification">' . $taskSetUser->getFirstInitialLastName() . '</span>';
                                    }
                                    $sub_html .= '</td>';*/

                                    //outputSetFromManagerPageTds($subset, DesignTask::$design_milestones['design_R1_due_at'], $sub_html);

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input data-milestone-id="design_final_approval_due_at" name="manager[' . $subset->id . '][design_final_approval_due_at]" class="date-input design_final_approval_due_at subset-design-task-input color-change-on-edit ' . DesignTask::getTextColorClassForDate($subset->design_final_approval_due_at, $subset->design_final_approval_satisfied_at) . '" type="text" value="' . $subset->getDesignFinalApprovalDueAtDisplay() . '" />';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][design_final_approval_due_at_by]" class="design_final_approval_due_at_by" type="hidden" value="' . $subset->design_final_approval_due_at_by . '" />';
                                    if ($taskSetUser = $subset->getDesignMilestoneSetByUser('design_final_approval_due_at')) {
                                        $sub_html .= '<span class="column-notification">' . $taskSetUser->getFirstInitialLastName() . '</span>';
                                    }
                                    $sub_html .= '</td>';

                                    outputSetFromManagerPageTdsSingle($subset, DesignTask::$design_milestones['design_final_approval_due_at'], $sub_html);

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input data-milestone-id="design_licensor_due_at" name="manager[' . $subset->id . '][design_licensor_due_at]" class="date-input design_licensor_due_at subset-design-task-input color-change-on-edit ' . DesignTask::getTextColorClassForDate($subset->design_licensor_due_at, $subset->design_licensor_satisfied_at) . '" type="text" value="' . $subset->getDesignLicensorDueAtDisplay() . '" />';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][design_licensor_due_at_by]" class="design_licensor_due_at_by" type="hidden" value="' . $subset->design_licensor_due_at_by . '" />';
                                    if ($taskSetUser = $subset->getDesignMilestoneSetByUser('design_licensor_due_at')) {
                                        $sub_html .= '<span class="column-notification">' . $taskSetUser->getFirstInitialLastName() . '</span>';
                                    }
                                    $sub_html .= '</td>';

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input data-milestone-id="design_dropped_for_eng_due_at" name="manager[' . $subset->id . '][design_dropped_for_eng_due_at]" class="date-input design_dropped_for_eng_due_at subset-design-task-input color-change-on-edit ' . DesignTask::getTextColorClassForDate($subset->design_dropped_for_eng_due_at, $subset->design_dropped_for_eng_satisfied_at) . '" type="text" value="' . $subset->getDesignDroppedForEngineeringDueAtDisplay() . '" />';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][design_dropped_for_eng_due_at_by]" class="design_dropped_for_eng_due_at_by" type="hidden" value="' . $subset->design_dropped_for_eng_due_at_by . '" />';
                                    if ($taskSetUser = $subset->getDesignMilestoneSetByUser('design_dropped_for_eng_due_at')) {
                                        $sub_html .= '<span class="column-notification">' . $taskSetUser->getFirstInitialLastName() . '</span>';
                                    }
                                    $sub_html .= '</td>';

                                    outputSetFromManagerPageTdsSingle($subset, DesignTask::$design_milestones['design_dropped_for_eng_due_at'], $sub_html);

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input data-milestone-id="engineering_meeting_due_at" name="manager[' . $subset->id . '][engineering_meeting_due_at]" class="date-input engineering_meeting_due_at subset-design-task-input color-change-on-edit ' . DesignTask::getTextColorClassForDate($subset->engineering_meeting_due_at, $subset->engineering_meeting_satisfied_at) . '" type="text" value="' . $subset->getEngineeringMeetingDueAtDisplay() . '" />';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][engineering_meeting_due_at_by]" class="engineering_meeting_due_at_by" type="hidden" value="' . $subset->engineering_meeting_due_at_by . '" />';
                                    if ($taskSetUser = $subset->getDesignMilestoneSetByUser('engineering_meeting_due_at')) {
                                        $sub_html .= '<span class="column-notification">' . $taskSetUser->getFirstInitialLastName() . '</span>';
                                    }
                                    $sub_html .= '</td>';

                                    outputSetFromManagerPageTdsSingle($subset, DesignTask::$design_milestones['engineering_meeting_complete_due_at'], $sub_html);

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input data-milestone-id="design_dropped_for_mastering_due_at" name="manager[' . $subset->id . '][design_dropped_for_mastering_due_at]" class="date-input design_dropped_for_mastering_due_at subset-design-task-input color-change-on-edit ' . DesignTask::getTextColorClassForDate($subset->design_dropped_for_mastering_due_at, $subset->design_dropped_for_mastering_satisfied_at) . '" type="text" value="' . $subset->getDesignDroppedForMasteringDueAtDisplay() . '" />';
                                    $sub_html .= '<input name="manager[' . $subset->id . '][design_dropped_for_mastering_due_at_by]" class="design_dropped_for_mastering_due_at_by" type="hidden" value="' . $subset->design_dropped_for_mastering_due_at_by . '" />';
                                    if ($taskSetUser = $subset->getDesignMilestoneSetByUser('design_dropped_for_mastering_due_at')) {
                                        $sub_html .= '<span class="column-notification">' . $taskSetUser->getFirstInitialLastName() . '</span>';
                                    }
                                    $sub_html .= '</td>';

                                    outputSetFromManagerPageTdsSingle($subset, DesignTask::$design_milestones['design_dropped_for_mastering_due_at'], $sub_html);

                                    $masterDueDate = $subset->getMasterDueDate();

                                    $sub_html .= '<td data-timestamp="' . strtotime($masterDueDate) . '" class="' . DesignTask::getTextColorClassForDate($masterDueDate, $subset->getMasterActualDate()) . '">' . $subset->getMasterDueDateDisplay() . '</td>';

                                    outputSetFromManagerPageTdsSingle($subset, DesignTask::$design_milestones['design_master_approved_uploaded_due_at'], $sub_html);

                                    $sub_html .= '<td><p class="design_notes_disp"><img src="' . $design_note_img . '" class="design_notes_show_edit"/>' . $subset->design_notes . '</p><textarea name="manager[' . $subset->id . '][design_notes]" class="design_notes">' . $subset->design_notes . '</textarea></td>';
                                    $sub_html .= '<td><p class="mastering_notes_disp"><img src="' . $mastering_note_img . '" class="mastering_notes_show_edit"/>' . $subset->mastering_notes . '</p><textarea name="manager[' . $subset->id . '][mastering_notes]" class="mastering_notes">' . $subset->mastering_notes . '</textarea></td>';

                                    $sub_html .= '</tr>';

                                    echo $sub_html;
                                }
                                ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="text-align: right;">
                            <input type="hidden" name="project_id" value="<?php echo $project->id; ?>"/>
                            <input type="submit" value="Save"/>
                        </div>
                        <div>
                            <table style="width: auto;" class="design_schedule_manager">
                                <thead>
                                <tr>
                                    <th>Design Required</th>
                                    <th>Subset</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                foreach ($dnr_subsets as $subset) {
                                    $sub_html = '';

                                    $sub_html .= '<tr>';

                                    $sub_html .= '<td>';
                                    $sub_html .= '<input type="checkbox" name="dnr_manager[' . $subset->id . '][design_required]" />';
                                    $sub_html .= '</td>';

                                    $sub_html .= '<td>' . $subset->name . '</td>';

                                    $sub_html .= '</tr>';

                                    echo $sub_html;
                                }
                                ?>
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
                <?php
            } else {
                include '_ds_project_picker.php';
            } ?>
        </div>
    </div>

    <div id="designer_role_popup" style="display:none;">
        <div>
            <h5>Manage Designers</h5>
            <span class="drp_project_code"></span> - <span class="drp_component"></span>
            <div>
                <span class="drp_subset"></span>
            </div>
        </div>
        <div>
            <table class="drp_panel_tbl">
                <thead>
                <tr>
                    <th>Panel</th>
                    <th>Designers</th>
                </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <script type="text/javascript" src="../script/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/lodash.min.js"></script>
    <script type="text/javascript" src="../script/moment217.min.js"></script>
    <script type="text/javascript" src="../script/momentBusinessDaysAddon.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script type="text/javascript" src="../script/fancybox2/jquery.fancybox.pack.js"></script>

    <script type="text/javascript">
        var user = <?php echo json_encode($User->toArray()); ?>;
        var project = <?php if ($project) echo json_encode($project->toArray()); else echo json_encode(null); ?>;
        var interval = <?php if ($interval) echo json_encode($interval->toArray()); else echo json_encode(null); ?>;
        var page_file = 'manageDesignSchedule.php';
    </script>

    <script type="text/javascript" src="_ds_shared_js.js"></script>
    <script type="text/javascript" src="_ds_manager_js.js?v4=4"></script>
    <script type="text/javascript" src="../script/useDesignInterval.js"></script>
<?php include('../includes/footer.php'); ?>