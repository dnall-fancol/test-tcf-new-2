<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.MilestoneResolutionFunctions.php');
require_once('../includes/class.Users.php');

$milestoneResolutionClass = new MilestoneResolutionFunctions();
$subsetsClass = new Subsets();

$projectsClass = new Projects();
$usersClass = new Users();
$milestonesClass = new Milestones();
$projects = $projectsClass->fetchActiveWithSchedule();
$result = null;
$projectID = "";
$can_close = false;
$show_admin_controls = false;
$imitate_user = null;
$User_to_imitate = $User;
$design_tasks = array();
$milestones_to_include = array();

if (isset($_REQUEST['view'])) {
    if ($_REQUEST['view'] == 'associate' && $User_to_imitate->hasRole('Associate Project Manager')) {
        $view = 'APM View';
    } else if ($_REQUEST['view'] == 'project'
        && ($User_to_imitate->has_perm('Topps Coordinating')
            || $User_to_imitate->has_perm('Rex Coordinating')
            || $User_to_imitate->has_perm('Imitate User Controls')
            || $User_to_imitate->hasRole('Associate Project Manager'))) {
        $view = 'Project Manager View';
    } else if ($_REQUEST['view'] == 'brand'
        && ($User_to_imitate->has_perm('Brand Managing')
            || $User_to_imitate->has_perm('Imitate User Controls'))) {
        $view = 'Brand Manager Task View';
    } else if ($_REQUEST['view'] == 'mastering'
        && ($User_to_imitate->hasRole('Master Due')
            || $User_to_imitate->has_perm('Imitate User Controls'))) {
        $view = 'Mastering Task View';
        $masteringMilestone = $milestonesClass->fetchBySystemName('dm_up');
        $milestones_to_include[] = $masteringMilestone->id;
    } else if ($_REQUEST['view'] === 'file_to_print'
        && ($User_to_imitate->hasRole('Assistant Brand Manager')
            || $User_to_imitate->has_perm('Imitate User Controls'))) {
        $view = 'Files to Printer View';
        $f2pMilestone = $milestonesClass->fetchBySystemName('files_print');
        $milestones_to_include[] = $f2pMilestone->id;
    } else if ($_REQUEST['view'] === 'csr_r1_due'
        && ($User_to_imitate->has_perm('Rex Coordinating')
            || $User_to_imitate->has_perm('Imitate User Controls'))) {
        $view = 'CSR R1 Proofs';
        $r1CSRMilestone = $milestonesClass->fetchBySystemName('r1_proofs');
        $milestones_to_include[] = $r1CSRMilestone->id;
    } else if ($_REQUEST['view'] === 'design' && $User_to_imitate->hasRole('Designer')) {
        $view = 'Designer View';
    } else {
        die('Insufficient permissions to view.');
    }
} else {
    if ($User_to_imitate->has_perm('Topps Coordinating')
        || $User_to_imitate->has_perm('Rex Coordinating')
        || $User_to_imitate->has_perm('Imitate User Controls')
        || $User_to_imitate->hasRole('Associate Project Manager')) {
        $view = 'Project Manager View';
    } else if ($User_to_imitate->has_perm('Brand Managing') || $User_to_imitate->has_perm('Imitate User Controls')) {
        $view = 'Brand Manager Task View';
    } else {
        die('You do not have the permissions necessary to view this page.');
    }
}

if ($User->has_perm('Imitate User Controls')) {
    $show_admin_controls = true;

    if (isset($_REQUEST['imitate_user']) && !empty($_REQUEST['imitate_user'])) {
        $imitate_user = $_REQUEST['imitate_user'];
        $User_to_imitate = $usersClass->fetchById($imitate_user);
    }

    if ($view === 'Brand Manager Task View') {
        $admin_managers_to_imitate = $usersClass->getUsersByRole('Brand Manager');
    } else if ($view === 'APM View') {
        $admin_managers_to_imitate = $usersClass->getUsersByRole('Associate Project Manager');
    } else if ($view === 'Mastering Task View') {
        $admin_managers_to_imitate = $usersClass->getUsersByRole('Master Due');
    } else if ($view === 'Files to Printer View') {
        $admin_managers_to_imitate = $usersClass->getUsersByRole('Assistant Brand Manager');
    } else if ($view === 'CSR R1 Proofs') {
        $admin_managers_to_imitate = $usersClass->getUsersByRole('Rex Coordinator');
    } else if ($view === 'Designer View') {
        $admin_managers_to_imitate = $usersClass->getUsersByRole('Designer');
    } else {
        $admin_managers_to_imitate = $usersClass->getUsersByRole(array('Topps Coordinator', 'Rex Coordinator'));
    }
}

if ($view === 'Brand Manager Task View') {
    $proj_where = "pr.brand_manager='{$User_to_imitate->id}'";
    $roles_to_use_restrict = null;
} else if ($view === 'APM View') {
    $proj_where = "pr.associate_project_manager='{$User_to_imitate->id}'";
    $roles_to_use_restrict = null;
} else if ($view === 'Mastering Task View') {
    $proj_where = "pr.mastered_by='{$User_to_imitate->id}'";
    $roles_to_use_restrict = null;
} else if ($view === 'Files to Printer View') {
    $proj_where = "pr.assistant_brand_manager='{$User_to_imitate->id}'";
    $roles_to_use_restrict = null;
} else if ($view === 'CSR R1 Proofs') {
    $proj_where = "pr.production_coordinator='{$User_to_imitate->id}'";
    $roles_to_use_restrict = null;
} else if ($view === 'Designer View') {
    $proj_where = " (pr.lead_designer='{$User_to_imitate->id}' OR pr.designer='{$User_to_imitate->id}') ";
    $roles_to_use_restrict = null;
} else {
    $proj_where = "pr.production_coordinator='{$User_to_imitate->id}'
                       OR pr.production_coordinator_topps='{$User_to_imitate->id}'";

    $roles_to_use_restrict = null;
}

$User_projects = $projectsClass->getUserProjects($User_to_imitate->id, false, $proj_where);

$projects_list = array();
$my_projects = array();

while ($project = mysql_fetch_assoc($projects)) {
    if (in_array($project['id'], $User_projects))
        $projects_list[] = $project;

    if (in_array($project['id'], $User_projects)) {
        $my_projects[] = $projectsClass->fetchById($project['id']);
    }
}

if (!empty($_REQUEST["project"])) {
    $projectID = $_REQUEST["project"];

    if ($view == 'Project Manager View' || $view == 'APM View')
        $can_close = $User_to_imitate->has_perm('Topps Coordinating');

    if ($projectID == 'all_my_projects') {
        $result = $milestoneResolutionClass->getUserMilestoneStatusQuickLookup(null, false, $User_to_imitate, $my_projects, $roles_to_use_restrict, true, $milestones_to_include, true);
        if ($view === 'Designer View') {
            $design_tasks = DesignTask::fetch_all_by_user($subsetsClass, $User_to_imitate->id, false);
        }
    } else {
        $result = $milestoneResolutionClass->getUserMilestoneStatusQuickLookup(null, $projectID, $User_to_imitate, null, $roles_to_use_restrict, false, $milestones_to_include, true);
        if ($view === 'Designer View') {
            $design_tasks = DesignTask::fetch_all_by_user($subsetsClass, $User_to_imitate->id, false, $projectID);
        }
    }
}

$is_topps_coord = ($User_to_imitate->has_perm('Topps Coordinating')) ? true : false;
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>

    <script type="text/javascript" src="../script/schedulingScript.js?v=5"></script>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/schedule_date_range.js"></script>
    <script type="text/javascript" src="../script/date.js"></script>
    <script type="text/javascript" src="../script/jquery.datePicker.js"></script>

    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/task_report.css?v=5"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
    <link rel="stylesheet" href="../css/datePicker.css" type="text/css" media="screen" title="custom" charset="utf-8"/>
    <link rel="stylesheet" href="../css/schedule_displays.css" media="all"/>

    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
          media="screen"/>

    <title><?php echo $view; ?></title>

    <style type="text/css">
        #admin_controls {
            position: absolute;
            right: 45px;
            top: 15px;
        }

        table th {
            font-size: 11px !important;
        }

        #anyid {
            width: auto !important;
            height: auto !important;
        }

        .subset_nm_link_wrap, .file_name_wrap {
            max-width: 270px !important;
        }

        .subset_nm_link_wrap a, .file_name_wrap a {
            font-size: 10px !important;
        }

        .dropdown_filters_button {
            float: none;
            margin-right: 10px;
        }

        .sched-wrap-head-filters-wrap {
            padding-top: 5px;
        }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <form name="frmMilestoneReport" method="GET" action="" class="basic_filter">
                    <label>Projects</label>
                    <select name="project" id="user">
                        <option value="all_my_projects">Show My Projects</option>
                        <?php
                        foreach ($projects_list as $project) {
                            echo "<option value=\"" . $project["id"] . "\"";

                            if ($project["id"] == $projectID)
                                echo " selected";

                            echo ">{$project["code"]}</option>";
                        }
                        ?>
                    </select>
                    <input type="hidden" name="view"
                           value="<?php echo isset($_REQUEST['view']) ? $_REQUEST['view'] : 'project'; ?>">
                    <?php
                    if ($imitate_user) {
                        echo "<input type='hidden' name='imitate_user' value='{$imitate_user}'/>";
                    }
                    ?>
                    <input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;"
                           value="Show Tasks" name="btnSubmit" id="btnSubmit" class="button2">
                    <input type="hidden" name="rows" id="rows" value="">
                </form>
            </div>
            <?php
            if (($view === 'Designer View' && $projectID) || count($design_tasks)) {
                echo "<div class='sched-wrap' id='design_task_wrap' data-itemnameplural='design tasks'>";
                echo "<div class='sched-wrap-head'>
								<h1>Design Tasks</h1>
								<img class='export_schedule_to_excel' data-tableident='design_task_table' title='Export to excel' src='../images/blue-down-arrow.png'/>
							  </div>";

                echo "<table style='display: none;'><tr class='sched-wrap-head-filters-wrap design_tasks_filters' data-targetid='design_task_table' id='design_tasks_filters'>
								<th>
									<select class='project_filter design' data-targetid='design_task_table'>
										<option value=''>Projects</option>
									</select>
								</th>
								<th></th>
								<th></th>
								<th></th>
								<th>
								    <select class='milestone_filter design' data-targetid='design_task_table' multiple='multiple' id='design_task_milestone_filter' name='designTasksToFilter[]'>
									</select> 
								</th>
								<th></th>
							</tr></table>";

                echo "<div class='sched-wrap-body'>";
                echo "<div style='text-align: right;'><button class='set_checked_design_tasks'>Update</button></div>";
                echo "<table id='design_task_table'>";
                echo "<thead><tr><th>Project</th><th>User</th><th>Subset</th><th>Task</th><th>Date</th><th>Complete</th></tr></thead>";
                echo "<tbody>";
                foreach ($design_tasks as $design_task) {
                    echo "<tr class='design_task_row' data-projectcode='{$design_task->get_project()->code}' data-milestonename='{$design_task->get_name()}' data-subsetid='{$design_task->get_subset()->id}' data-estimateddatecol='{$design_task->get_estimated_col()}'>";
                    echo "<td>" . $design_task->get_project()->code . "</td>";
                    echo "<td>" . $design_task->get_users_assigned_str() . "</td>";
                    echo "<td>" . $design_task->get_subset()->name . "</td>";
                    echo "<td>" . $design_task->get_name() . "</td>";
                    echo "<td class='date-col-wrap'>" . $design_task->get_display_date_HTML() . "</td>";
                    echo '<td>';
                    if ($design_task->can_mark_completed($User->id)) {
                        echo '<input type="checkbox" class="design_task_satisfy" />';
                    }
                    echo '</td>';
                    echo "</tr>";
                }
                echo "</tbody>";
                echo "</table>";
                echo "<div style='text-align: right;'><button class='set_checked_design_tasks'>Update</button></div>";
                echo "</div>";
                echo "</div>";
            }

            echo $result;
            ?>
            <?php if (!empty($result)) {
                echo "<div id='date_range_wrapper'></div>";
            } ?>
            <?php if ($show_admin_controls) { ?>
                <div id="admin_controls">
                    <select id="imitate_user">
                        <?php
                        echo "<option value=''>Imitate a user</option>";
                        while ($a_bm = mysql_fetch_assoc($admin_managers_to_imitate)) {
                            $selected = '';
                            if ($imitate_user && $imitate_user == $a_bm['id'])
                                $selected = "selected='selected'";

                            echo "<option {$selected} value='{$a_bm['id']}'>{$a_bm['username']}</option>";
                        }
                        ?>
                    </select>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
<?php
if ($result !== null) {
    ?>
    <script type="text/javascript">
        <?php if ($projectID == 'all_my_projects') echo "var show_all_my_projects = true;"; ?>
        hideRows();
    </script>
    <?php
}
?>
<?php include('../includes/footer.php'); ?>
<script type="text/javascript">
    var user_id = <?php echo $User_to_imitate->id; ?>;
    var is_topps_coord = <?php echo ($is_topps_coord) ? 'true' : 'false'; ?>;
    var any_id_object = null;
    var any_id_object_tbody = null;
    var any_id_object_tbody_rows = null;
    var any_id_object_tbody_rows_visible = null;
    var any_id_object_tbody_rows_visible_starred = null;
    var date_column_index = 3;
    var priority_column_index = 4;
    var current_index = 0;

    $(document).ready(function () {
        any_id_object = $("#anyid");
        var design_task_table = $('#design_task_table');

        any_id_object_tbody = any_id_object.find('tbody');
        any_id_object_tbody_rows = any_id_object_tbody.find('tr');
        any_id_object_tbody_rows_visible = any_id_object_tbody_rows.filter(':visible');
        any_id_object_tbody_rows_visible_starred = any_id_object_tbody_rows_visible.find('img.pg_starred');

        any_id_object.find('thead:first').find('tr:first').find('th').each(function () {
            if ($(this).hasClass('date_column')) {
                date_column_index = current_index;
                priority_column_index = current_index + 1;
                return false;
            }

            current_index++;
        });

        if (any_id_object_tbody_rows.length) {
            any_id_object.tablesorter({
                sortList: [[date_column_index, 0], [priority_column_index, 0]],
                textExtraction: function (node) {
                    var node_ = $(node);
                    var find_font = node_.find('font');

                    if (find_font.length == 1) {
                        return find_font.text().replace(' !', '');
                    } else {
                        return node_.text();
                    }
                }
            });
        }

        if (design_task_table.find('tbody').find('tr').length) {
            design_task_table.tablesorter({
                sortList: [[4, 0]],
                textExtraction: function (node) {
                    var node_ = $(node);
                    var find_font = node_.find('span');

                    if (find_font.length == 1) {
                        var find_font_text = find_font.text();
                        return $.trim(find_font_text.replace('!', ''));
                    } else {
                        return node_.text();
                    }
                }
            });
        }

        setup_ps_container();
        add_dispute_task_links();
        $('td.priority_column, th.priority_column').hide();
        put_starred_first();
        set_date_range_first_last_dates();

        $('table tr').live('mouseover mouseout', function (event) {
            if (event.type == 'mouseover') {
                $(this).css('background-color', '#F6F6F6').find('td').css('background-color', '#F6F6F6');
            } else {
                $(this).css('background-color', '#FFF').find('td').css('background-color', '#FFF');
            }
        });
    });

    $('#imitate_user').change(function () {
        var user_id = $(this).val();
        <?php if($view == 'Project Manager View') { ?>
        window.location = "milestoneReportProjectUser.php?view=project&imitate_user=" + user_id;
        <?php } else if($view == 'APM View') { ?>
        window.location = "milestoneReportProjectUser.php?view=associate&imitate_user=" + user_id;
        <?php } else if($view == 'Mastering Task View') { ?>
        window.location = "milestoneReportProjectUser.php?view=mastering&imitate_user=" + user_id;
        <?php } else if($view == 'Files to Printer View') { ?>
        window.location = "milestoneReportProjectUser.php?view=file_to_print&imitate_user=" + user_id;
        <?php } else if($view == 'CSR R1 Proofs') { ?>
        window.location = "milestoneReportProjectUser.php?view=csr_r1_due&imitate_user=" + user_id;
        <?php } else if($view == 'Designer View') { ?>
        window.location = "milestoneReportProjectUser.php?view=design&imitate_user=" + user_id;
        <?php } else { ?>
        window.location = "milestoneReportProjectUser.php?view=brand&imitate_user=" + user_id;
        <?php } ?>
    });
</script>
</body>
<script type="text/javascript" src="../script/schedule_export_to_excel.js"></script>
<script type="text/javascript" src="../script/scheduling_handlers.js"></script>
<script type="text/javascript" src="../script/design_task.js"></script>
<script type="text/javascript" src="../script/design_task_list_filter.js?v=2"></script>
<script type="text/javascript" src="../script/schedule_displays.js"></script>
<script type="text/javascript" src="../script/scheduling_filters.js"></script>
</html>