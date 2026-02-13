<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.MilestoneResolutionFunctions.php');
require_once('../messaging/class.userPreferences.php');

$milestoneResolutionClass = new MilestoneResolutionFunctions();
$projectsClass = new Projects();
$projects = $projectsClass->fetchActiveWithSchedule();
$project_array = array();
$result = "";
$show_excel_link = false;
$selectedProject = null;

while ($project = mysql_fetch_object($projects)) {
    $project_array[$project->id] = $project->code . " - " . $project->name;
}

asort($project_array);

if (!empty($_REQUEST["btnSubmit"])) {
    $result = $milestoneResolutionClass->getProjectScheduleStatus($_REQUEST);
    $show_excel_link = true;
    $selectedProject = $projectsClass->fetchById($_REQUEST['projectID']);
}

if ($User->has_perm('Set Milestone', 'update') || $User->has_perm('Set Milestone', 'create')) {
    $is_allowed_to_set_milestones = true;
} else {
    $is_allowed_to_set_milestones = false;
}

$user_prefs = new MessagingUserPreferences($User->id);
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script type="text/javascript" src="../script/schedulingScript.js"></script>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
          media="screen"/>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" href="../css/page_full_width_flow.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/task_report.css"/>
    <link rel="stylesheet" href="../css/schedule_displays.css" media="all"/>
    <link rel="stylesheet" href="../css/project_schedule_status.css?v=2" media="all"/>
    <title>Project Schedule Status</title>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content" >
        <div>
            <?php
            if ($show_excel_link) {
                echo "<a class='view_proj_sched_link' target='_blank'
                                href='manageProjectSchedule.php?projectID={$_REQUEST["projectID"]}&userID={$User->id}&btnSubmit=Show Schedule'>
                                Edit Project Schedule
                              </a>";

                echo "<img id='export_schedule_to_excel' title='Export to excel' src='../images/blue-down-arrow.png'/>";
                echo '<a href="javascript:;" class="dropdown_filters_button" data-targetid="dropdown_filters">Filters</a>';

                if ($user_prefs->schedule_show_by_date === 'estimated') {
                    $estimated_chk = 'checked="checked"';
                    $actual_chk = '';
                } else {
                    $actual_chk = 'checked="checked"';
                    $estimated_chk = '';
                }

                echo '<div id="dropdown_filters" style="display: none;">
                                    <span class="drop_filter_entry">
                                        <input type="checkbox" id="hide_master_multis_and_boards"> Hide master-multi subsets and boards?
                                    </span>
                                    <span class="drop_filter_entry">
                                        <input type="checkbox" id="hide_completely_satisfied_groups"> Hide completely satisfied groups?
                                    </span>
                                    <span class="drop_filter_entry">
                                        Sort by
                                        <select id="sort_by_selector">
                                            <option value="subset">Subset</option>
                                            <option value="completion">Completion</option>
                                            <option value="text_needed">Text needed</option>
                                            <option value="images_needed">Images needed</option>
                                            <option value="subject_list_needed">SL needed</option>
                                            <option value="design_master_needed">DM needed</option>
                                        </select>
                                    </span>
                                    <span class="drop_filter_entry">
                                        Show
                                        <input type="radio" name="show_by_date" value="estimated" ' . $estimated_chk . ' /> Estimated
                                        <input type="radio" name="show_by_date" value="actual" ' . $actual_chk . ' /> Actual
                                        Dates
                                    </span>
                                </div>';
            }
            ?>
            <form name="frmManageManualMilestones" method="GET" action="" class="basic_filter">
                <label>Project</label>
                <select name="projectID" id="project">
                    <option value="">Select Project</option>
                    <?php
                    foreach ($project_array as $project_id => $project_name) {
                        echo "<option value=\"" . $project_id . "\"";
                        if (!empty($_REQUEST["projectID"]) && $_REQUEST["projectID"] == $project_id) {
                            echo " selected";
                        }
                        echo ">" . $project_name . "</option>";
                    }
                    ?>
                </select>
                <input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Status"
                       name="btnSubmit" id="btnSubmit" class="button2">
                <input type="hidden" name="rows" id="rows" value="">
            </form>
        </div>
        <?php
        echo $result;
        ?>
    </div>
</div>
<?php
if (!empty($result)) {
    ?>
    <script type="text/javascript">
        hideHiddenRows();
    </script>
    <?php
}
?>
<?php include('../includes/footer.php'); ?>
<script type="text/javascript ">
    var schedule_page_file_name = 'projectScheduleStatus';
    var user_id = <?php echo $User->id; ?>;
    var user_o = <?php echo json_encode($User->toArray()); ?>;
    var can_manually_set_last_error = '';
    var is_allowed_to_set_milestones = <?php echo ($is_allowed_to_set_milestones) ? 'true' : 'false'; ?>;
    <?php if($selectedProject) { ?>
    var excel_create_top_row_for_values = [
        '<?php echo $selectedProject->code; ?>',
        '<?php echo $selectedProject->name; ?>',
        '<?php echo date("m/d/y"); ?>'
    ];
    <?php } ?>

    $(document).ready(function () {
        $("#anyid").tablesorter({
            sortList: [[0, 0]],
            headers: {
                13: {sorter: 'digit'}
            },
            textExtraction: function (node) {
                return $(node).text().replace('!', '');
            }
        });

        $('table tr').live('mouseover mouseout', function (event) {
            if (event.type == 'mouseover') {
                $(this).css('background-color', '#F6F6F6').find('td').css('background-color', '#F6F6F6');
            } else {
                $(this).css('background-color', '#FFF').find('td').css('background-color', '#FFF');
            }
        });

        implement_show_date_filter();

        $('input[name=show_by_date]').change(function () {
            implement_show_date_filter();

            $.post('_set_schedule_show_by_filter.php', {
                user_id: user_id,
                show_by_date: $("input[name=show_by_date]:checked").val()
            });
        });
    });

    function implement_show_date_filter() {
        var show_type = $("input[name=show_by_date]:checked").val();

        if (show_type == 'estimated') {
            $('font.achieved').each(function () {
                var $that_date_wrap = $(this);
                var $that_td = $that_date_wrap.closest('td');

                var td_title = $that_td.attr('title');
                if (td_title.indexOf('Target Date - ') !== -1) {
                    var title_split = td_title.split('|');
                    var estimated_date = $.trim(title_split.shift().split('-').pop());
                    if (estimated_date) {
                        var $that_date_wrap_new = $that_date_wrap.clone();
                        $that_date_wrap_new.addClass('created_on_show_filter');
                        $that_date_wrap_new.text(estimated_date);
                        $that_td.append($that_date_wrap_new);

                        $that_date_wrap.addClass('hidden_on_show_filter');
                        $that_date_wrap.hide();
                    }
                }
            });
        } else if (show_type == 'actual') {
            $('.hidden_on_show_filter').show();
            $('.created_on_show_filter').remove();
        }
    }

    function is_row_completely_satisfied(that_row) {
        var those_tds = that_row.find('.milestone_td');
        var all_approved = true;

        those_tds.each(function () {
            var that_td = $(this);

            if (that_td.find('.achieved').length == 0) {
                all_approved = false;
                return false;
            }
        });

        return all_approved;
    }

    function hide_row_filter_completely_satisfied_groups(that_row) {
        if (is_row_completely_satisfied(that_row)) {
            that_row.addClass('hidden_for_filter_completely_satisfied_groups');
            that_row.hide();
        }
    }

    function show_row_filter_completely_satisfied_groups(that_row) {
        if (that_row.hasClass('hidden_for_filter_completely_satisfied_groups')) {
            that_row.removeClass('hidden_for_filter_completely_satisfied_groups');
            that_row.show();
        }
    }

    $('#hide_completely_satisfied_groups').change(function () {
        var that_chk = $(this);
        var table_rows = $('#anyid').find('tbody').find('tr');

        if (that_chk.is(':checked'))
            var filter_function = hide_row_filter_completely_satisfied_groups;
        else
            var filter_function = show_row_filter_completely_satisfied_groups;

        iterator_filter(table_rows, filter_function);
    });

    function hide_row_filter_master_multis_and_boards(that_row) {
        if (that_row.hasClass('is_master_multi_subset_row') || that_row.hasClass('board_row')) {
            that_row.addClass('hidden_for_filter_hide_master_multis_and_boards');
            that_row.hide();
        }
    }

    function show_row_filter_master_multis_and_boards(that_row) {
        if (that_row.hasClass('hidden_for_filter_hide_master_multis_and_boards')) {
            that_row.removeClass('hidden_for_filter_hide_master_multis_and_boards');
            that_row.show();
        }
    }

    $('#hide_master_multis_and_boards').change(function () {
        var that_chk = $(this);
        var table_rows = $('#anyid').find('tbody').find('tr');

        if (that_chk.is(':checked'))
            var filter_function = hide_row_filter_master_multis_and_boards;
        else
            var filter_function = show_row_filter_master_multis_and_boards;

        iterator_filter(table_rows, filter_function);
    });

    function iterator_filter(table_rows, filter_function) {
        table_rows.each(function () {
            var that_row = $(this);
            filter_function(that_row);
        });
    }

    function get_group_row_completion_weight(that_row) {
        var those_tds = that_row.find('.milestone_td');
        var importance_weight = 0;

        those_tds.each(function () {
            var that_td = $(this);

            if (that_td.find('.achieved').length == 0) {
                var is_past_due = false;
                var find_past_due = that_td.find('.past_due');
                if (find_past_due.length > 0) {
                    var past_due_text = $.trim(find_past_due.text());
                    if (past_due_text != '' && past_due_text != '!')
                        is_past_due = true;
                }

                if (is_past_due)
                    importance_weight += 3;
                else if (that_td.find('.default_text').length > 0)
                    importance_weight += 2;
                else
                    importance_weight += 1;
            }
        });

        return importance_weight;
    }

    $('#sort_by_selector').change(function () {
        var that_sel = $(this);
        var table = $('#anyid');
        var table_rows = table.find('tbody').find('tr');
        var filter_type = that_sel.val();
        var sorting = [[0, 0]];

        if (filter_type == 'completion') {
            table_rows.each(function () {
                var that_row = $(this);
                var row_completion_weight = get_group_row_completion_weight(that_row);
                that_row.find('.completion_td').text(row_completion_weight);
            });

            var sorting = [[$("th.completion_td").first().index(), 1], [$("th.filestoprinter").first().index(), 0], [0, 0]];
        } else if (filter_type.indexOf('needed') != -1) {
            if (filter_type == 'text_needed')
                var sorting = [[$("th.textcontentsupplied").first().index(), 0]];
            else if (filter_type == 'images_needed')
                var sorting = [[$("th.imagessupplied").first().index(), 0]];
            else if (filter_type == 'subject_list_needed')
                var sorting = [[$("th.subjectlistupload").first().index(), 0]];
            else if (filter_type == 'design_master_needed')
                var sorting = [[$("th.designmasterupload").first().index(), 0]];
        }

        table.trigger("update")
            .trigger("sorton", [sorting])
            .trigger("appendCache")
            .trigger("applyWidgets");
    });

    function can_manually_set_milestone_td(that_td) {
        if (!is_allowed_to_set_milestones) {
            can_manually_set_last_error = 'Permission error. You need the milestone SET permission to satisfy this milestone.';
            return false;
        }

        var find_achieved = that_td.find('.achieved');
        if (find_achieved.length > 0) {
            var find_achieved_text = $.trim(find_achieved.text());
            if (find_achieved_text != '' && find_achieved_text != '!') {
                can_manually_set_last_error = 'Milestone already satisfied.';
                return false;
            }
        }

        var find_past_due = that_td.find('.past_due');
        var find_default_text = that_td.find('.default_text');

        if (find_past_due.length > 0) {
            var past_due_text = $.trim(find_past_due.text());
            if (past_due_text != '' && past_due_text != '!') {
                return true;
            }
        }

        if (find_default_text.length > 0) {
            var default_text = $.trim(find_default_text.text());
            if (default_text != '' && default_text != '!') {
                return true;
            }
        }

        can_manually_set_last_error = 'No milestone date details found for this group.';
        return false;
    }

    $('.milestone_td').click(function (e) {
        var that_td = $(this);
        var proof_group_id_ = that_td.attr('id');
        if (!proof_group_id_) return;
        proof_group_id_ = proof_group_id_.split('_').pop();
        var can_manually_set = can_manually_set_milestone_td(that_td);
        var is_shift = e.shiftKey;

        if (is_shift) {
            if (that_td.hasClass('pgm_manually_set')) {
                var confirm_ = confirm('Unset this manually set milestone?');
                if (confirm_ != true) return;
                $.ajax({
                    type: "POST",
                    url: "class.ScheduleAPI.php",
                    data: "api_req=1&unset_complete=" + proof_group_id_ + "&user_id=<?php echo $User->id; ?>",
                    dataType: "json",
                    success: function () {
                        that_td.removeClass('pgm_manually_set');
                        that_td.empty().append('refresh');
                    }
                });
            } else {
                if (can_manually_set) {
                    var confirm_ = confirm('Manually set this milestone?');
                    if (confirm_ != true) return;
                    $.ajax({
                        type: "POST",
                        url: "class.ScheduleAPI.php",
                        data: "api_req=1&set_complete=" + proof_group_id_ + "&user_id=<?php echo $User->id; ?>",
                        dataType: "json",
                        success: function (new_pgm) {
                            that_td.empty();

                            var new_date = new Date();
                            var curr_date = new_date.getDate();
                            var curr_month = new_date.getMonth();
                            curr_month++;
                            var curr_year = new_date.getFullYear();
                            var new_dt_str = curr_month + "/" + curr_date + "/" + curr_year;

                            that_td.attr('title', 'Milestone satisfied manually by ' + user_o.first_name + ' ' + user_o.last_name + ' on ' + new_dt_str);

                            that_td.append('<font class="achieved">' + new_dt_str + '</font>');
                            that_td.addClass('pgm_manually_set');
                        }
                    });
                } else if (can_manually_set_last_error) {
                    alert(can_manually_set_last_error);
                }
            }
        }
    });

    $('.sub_star').click(function () {
        var that = $(this);
        var set_subset_starred = that.attr('id').split('_').pop();
        if (that.hasClass('sub_star_on')) {
            var set_subset_starred_to = 0;
            var set_subset_starred_by = 0;
            that.removeClass('sub_star_on');
            that.attr('src', '../Messaging/images/off_star.gif');
        } else {
            var set_subset_starred_to = 1;
            var set_subset_starred_by = <?php echo $User->id; ?>;
            that.addClass('sub_star_on');
            that.attr('src', '../Messaging/images/on_star.png');
        }
        $.post(
            'class.ScheduleAPI.php',
            {
                api_req: 1,
                set_subset_starred: set_subset_starred,
                set_subset_starred_to: set_subset_starred_to,
                set_subset_starred_by: set_subset_starred_by
            }
        );
    });

    $('.board_star').click(function () {
        var that = $(this);
        var set_subset_starred = that.attr('id').split('_');
        var board_num = set_subset_starred.pop();
        var project_id = set_subset_starred.pop();
        if (that.hasClass('sub_star_on')) {
            var set_subset_starred_to = 0;
            var set_subset_starred_by = 0;
            that.removeClass('sub_star_on');
            that.attr('src', '../Messaging/images/off_star.gif');
        } else {
            var set_subset_starred_to = 1;
            var set_subset_starred_by = <?php echo $User->id; ?>;
            that.addClass('sub_star_on');
            that.attr('src', '../Messaging/images/on_star.png');
        }
        $.post(
            'class.ScheduleAPI.php',
            {
                api_req: 1,
                set_board_starred: 1,
                project_id: project_id,
                board_num: board_num,
                set_subset_starred_to: set_subset_starred_to,
                set_subset_starred_by: set_subset_starred_by
            }
        );
    });
</script>
<script type="text/javascript" src="../script/scheduling_handlers.js"></script>
<script type="text/javascript" src="../script/schedule_export_to_excel.js?v=2"></script>
<script type="text/javascript" src="../script/floating_table_header.js"></script>
<script type="text/javascript" src="../script/schedule_displays.js"></script>
<script type="text/javascript" src="../script/scheduling_filters.js"></script>
</body>
</html>