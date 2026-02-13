<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.MilestoneResolutionFunctions.php');

$milestoneResolutionClass = new MilestoneResolutionFunctions();
$subsetsClass = new Subsets();

$users = Users::fetchActive();
$result = "";
$userID = (array)$User->id;
$usersClass = new Users();

if (!empty($_REQUEST["user"])) {
    $userID = $_REQUEST["user"];
}

if (count($userID)) {
    $result = $milestoneResolutionClass->getUserMilestoneStatusQuickLookup($userID, null, $User);
}

$is_topps_coord = $User->has_perm('Topps Coordinating');
$design_tasks = DesignTask::fetch_all_by_user($subsetsClass, $userID, false);
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script type="text/javascript" src="../script/schedulingScript.js?v=5"></script>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
          media="screen"/>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/task_report.css?v=5"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

    <script type="text/javascript" src="../script/schedule_date_range.js"></script>
    <script type="text/javascript" src="../script/date.js"></script>
    <script type="text/javascript" src="../script/jquery.datePicker.js"></script>
    <link rel="stylesheet" href="../css/datePicker.css" type="text/css" media="screen" title="custom" charset="utf-8"/>
    <link rel="stylesheet" href="../css/schedule_displays.css" media="all"/>
    <title>Task Report</title>
    <style type="text/css">
        .subset_nm_link_wrap a, .file_name_wrap a {
            font-size: 10px !important;
        }

        .milestone_name_txt {
            font-size: 10px;
        }

        .dnc_display_right {
            float: right;
            font-weight: 900;
            font-size: 8px;
            color: #DF2C26;
        }

        .subset_nm_link_wrap, .file_name_wrap {
            max-width: 270px !important;
        }

        .export_schedule_to_excel {
            position: relative;
            top: 4px;
            margin-bottom: 1px;
            right: 0;
        }

        .dropdown_filters_button {
            float: none;
            margin-right: 10px;
        }

        .sched-wrap-head-filters-wrap {
            padding-top: 5px;
        }

        .hide_out_of_sequence {
            display: inline;
        }

        .selected-users-wrap {
            margin-left: 15px;
            margin-top: 5px;
        }

        .selected-users-wrap h4 {
            display: inline;
            margin-right: 5px;
            border-bottom: none;
        }

        .selected-user {
            margin-right: 10px;
        }

        .selected-user:hover {
            cursor: pointer;
        }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div>
            <form name="frmMilestoneReport" method="GET" action="" class="basic_filter">
                <label>Users</label>
                <select name="user[]" id="user" multiple
                        style="visibility: hidden; display: none; width: 0; height: 0;">
                    <option value="">Select User</option>
                    <?php
                    foreach ($users as $user) {
                        echo "<option value=\"" . $user["id"] . "\"";
                        if (in_array($user["id"], $userID)) {
                            echo " selected";
                        }
                        echo ">" . $user["first_name"] . " " . $user["last_name"] . "</option>";
                    }
                    ?>
                </select>
                <select name="userMock" id="userMock">
                    <option value="">Select User</option>
                    <?php
                    foreach ($users as $user) {
                        echo "<option value='{$user["id"]}'>{$user['first_name']} {$user['last_name']}</option>";
                    }
                    ?>
                </select>
                <input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Tasks"
                       name="btnSubmit" id="btnSubmit" class="button2">
                <input type="hidden" name="rows" id="rows" value="">

                <div class="selected-users-wrap">
                    <h4>Selected users:</h4>
                    <span id="selectedUsers"></span>
                </div>
            </form>
        </div>
        <?php
        if (count($design_tasks)) {
            echo "<div class='sched-wrap' id='design_task_wrap' data-itemnameplural='design tasks'>";
            echo "<div class='sched-wrap-head'>";
            echo "<h1>Design Tasks</h1>";
            echo "<img class='export_schedule_to_excel' data-tableident='design_task_table' title='Export to excel' src='../images/blue-down-arrow.png'/>";

            echo "</div>";

            echo "<table style='display: none;'><tr class='sched-wrap-head-filters-wrap design_tasks_filters' data-targetid='design_task_table' id='design_tasks_filters'>
								<th>
									<select class='project_filter design' data-targetid='design_task_table'>
										<option value=''>Projects</option>
									</select>
								</th>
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
            echo "<thead>";
            echo "<tr><th>Project</th><th>User</th><th>Subset</th><th>Task</th><th>Date</th><th>Complete</th></tr>";
            echo "</thead>";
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
        <?php
        if (!empty($result)) {
            echo "<div id='date_range_wrapper'></div>";
        }
        ?>
    </div>
</div>
<?php
if (!empty($result)) {
    ?>
    <script type="text/javascript">
        hideRows();
    </script>
    <?php
}
?>
<?php include('../includes/footer.php'); ?>
<script type="text/javascript">
    var user_id = <?php echo $User->id; ?>;
    var users_viewing = <?php echo json_encode($userID); ?>;

    var is_topps_coord = <?php echo ($is_topps_coord) ? 'true' : 'false'; ?>;
    var selectedUsers = [];
    var $user, $userMock;

    $(document).ready(function () {
        var anyid = $("#anyid");
        var design_task_table = $('#design_task_table');

        if (anyid.find('tbody').find('tr').length > 0) {
            anyid.tablesorter({
                sortList: [[4, 0], [5, 0]],
                textExtraction: function (node) {
                    var node_ = $(node);

                    var find_font = node_.find('font');
                    if (find_font.length == 1) {
                        var find_font_text = find_font.text();
                        return $.trim(find_font_text.replace('!', ''));
                    } else {
                        return node_.text();
                    }
                }
            });
        }

        if (design_task_table.find('tbody').find('tr').length > 0) {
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

        $('.priority_column').hide();

        add_dispute_task_links();
        put_starred_first();
        set_date_range_first_last_dates();

        $('.DNC').each(function () {
            $(this).find('.subset_nm_link_wrap').append('<span class="dnc_display_right">DNC</span>');
        });

        $('.Semi-DNC').each(function () {
            $(this).find('.subset_nm_link_wrap').append('<span title="Semi-DNC" class="dnc_display_right">S-DNC</span>');
        });

        $('table tr').live('mouseover mouseout', function (event) {
            if (event.type == 'mouseover') {
                $(this).css('background-color', '#F6F6F6').find('td').css('background-color', '#F6F6F6');
            } else {
                $(this).css('background-color', '#FFF').find('td').css('background-color', '#FFF');
            }
        });

        $user = $('#user');
        $userMock = $('#userMock');

        $userMock.change(function () {
            var uId = $userMock.val();
            var alreadySelected = $user.val() || [];

            if (uId && alreadySelected.indexOf(uId) === -1) {
                alreadySelected.push(uId);
            }

            $user.val(alreadySelected);
            $userMock.val('');

            drawSelectedUsers();
        });

        drawSelectedUsers();
    });

    function setSelectedUserHandler() {
        $('.selected-user').unbind('click');

        $('.selected-user').click(function () {
            var selectedUId = $(this).attr('data-user-id');
            var alreadySelected = $user.val() || [];
            var index = alreadySelected.indexOf(selectedUId);

            if (index !== -1) {
                alreadySelected.splice(index, 1);
            }

            $user.val(alreadySelected);

            drawSelectedUsers();
        });
    }

    function drawSelectedUsers() {
        var $selectedUsers = $('#selectedUsers');
        var userIds = $user.val() || [];

        $selectedUsers.empty();

        $.each(userIds, function (i, uId) {
            var userName = $userMock.find('option[value="' + uId + '"]').text();
            $selectedUsers.append($('<span class="selected-user" data-user-id="' + uId + '" />').append(userName));
        });

        setSelectedUserHandler();
    }

    $('.hide_out_of_sequence.prepress').click(function () {
        var $that = $(this);
        var selector = $that.attr('data-targetid');
        hide_out_of_sequence($('#' + selector));
    });

    function hide_out_of_sequence(wrapper) {
        var group_rows = wrapper.find('.group_row:visible');
        var max_sequence = 11;
        var i = 0;

        group_rows.each(function () {
            var that_group_row = $(this);
            var r_info = get_info_from_tr_row(that_group_row);

            for (i = r_info.sequence_no + 1; i <= max_sequence; i++) {
                wrapper.find('tr.group_row.sequence_no_' + i + '.group_' + r_info.group_type + '_' + r_info.group_id + ':visible')
                    .hide();
            }
        });
    }

    function get_info_from_tr_row(that_group_row) {
        var classes = that_group_row.attr('class').split(/\s+/);
        var milestone_id = null;
        var group_id = null;
        var group_type = null;
        var sequence_no = null;
        var class_nm_split = null;
        var classes_split_len = null;

        $.each(classes, function (index, class_nm) {
            class_nm = $.trim(class_nm);
            class_nm_split = class_nm.split('_');
            classes_split_len = class_nm_split.length;

            if (class_nm_split && classes_split_len > 0) {
                if (class_nm_split[0] == 'milestoneid') {
                    milestone_id = class_nm_split[1];
                } else if (classes_split_len == 3 && class_nm_split[0] == 'group') {
                    if (class_nm_split[1] == 'subset') {
                        group_type = 'subset';
                        group_id = class_nm_split[2];
                    } else if (class_nm_split[1] == 'board') {
                        group_type = 'board';
                        group_id = class_nm_split[2];
                    }
                } else if (classes_split_len == 3 && class_nm_split[0] == 'sequence' && class_nm_split[1] == 'no') {
                    sequence_no = class_nm_split[2];
                }
            }
        });

        return {
            milestone_id: milestone_id,
            group_id: group_id,
            group_type: group_type,
            sequence_no: parseInt(sequence_no)
        };
    }
</script>
</body>
<script type="text/javascript" src="../script/schedule_export_to_excel.js"></script>
<script type="text/javascript" src="../script/scheduling_handlers.js"></script>
<script type="text/javascript" src="../script/design_task.js"></script>
<script type="text/javascript" src="../script/design_task_list_filter.js?v=2"></script>
<script type="text/javascript" src="../script/schedule_displays.js"></script>
<script type="text/javascript" src="../script/scheduling_filters.js"></script>
</html>