<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProofgroupMilestones.php');
require_once('../includes/class.DashCronAPI.php');

$proofgroupMilestonesClass = new Proofgroupmilestones();

$result = "";
$loaded_sched = false;
$projectsClass = new Projects();
$project_o = null;
$usersT = new Users();

if (isset($_REQUEST["projectID"]) && !empty($_REQUEST["projectID"])) {
    $project_o = $projectsClass->fetchById($_REQUEST["projectID"]);
}

if (!empty($_REQUEST["btnSubmit"])) {
    $result = $proofgroupMilestonesClass->fetchProjectSchedule($project_o);
    $loaded_sched = true;
}

if (!empty($_POST["btnUpdate"])) {
    $loaded_sched = true;
    $MPSSaveHelper = new ManageProjectScheduleSaveHelper($_POST, $proofgroupMilestonesClass);
    $result = $MPSSaveHelper->updater();

    if (isset($_REQUEST['updateFTPGroup']) && !empty($_REQUEST['updateFTPGroup'])) {
        DashCronAPI::create_refresh_queue_entry_by_subset($_REQUEST['updateFTPGroup'], false, 230);
        echo "<script>window.close();</script>";
        exit();
    }
}

$milestonesClass = new Milestones();
$projectMilestonesClass = new ProjectMilestones();
$projects = $projectsClass->fetchActiveAndNotShipped();
$project_array = array();

foreach ($projects as $project) {
    $project_array[$project->id] = $project->code . " - " . $project->name;
}

asort($project_array);

if ($User->has_perm('Set Milestone', 'update') || $User->has_perm('Set Milestone', 'create')) {
    $is_allowed_to_set_milestones = true;
} else {
    $is_allowed_to_set_milestones = false;
}
?>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <script type="text/javascript" src="../script/schedulingScript.js?v4=4"></script>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
          media="screen"/>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" href="../css/page_full_width_flow.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../css/manage_project_schedule.css?v=2"/>
    <script type="text/javascript" src="../script/date_calculator.js"></script>
    <script type="text/javascript" src="../script/moment2.min.js"></script>
    <title>Manage Project Schedule</title>
    <script language="JavaScript">
        var edit_array = [];

        function disableEnterKey(e) {
            var key;

            if (window.event)
                key = window.event.keyCode; //IE
            else
                key = e.which; //firefox

            return (key != 13);
        }
    </script>
</head>
<body OnKeyPress="return disableEnterKey(event)">
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <form name="frmManageProjectSchedule" method="post" action="" class="basic_filter">
            <input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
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
            <input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Schedule"
                   name="btnSubmit" id="btnSubmit" class="button2"
                   onClick="return validateFrmManageProjectSchedule();"/>
        </form>
        <?php
        if ($loaded_sched) {
            echo "<label>Select F2P Dates Matching</label>";
            echo "<input type='text' id='selectf2p'/>";

            echo "<label>Copy to Checked F2P</label>";
            echo "<input type='text' id='copycheckedf2p'/>";

            echo "<button style='margin-left: 25px; margin-right: 10px;' id='copyCheckedRow'>Copy</button>";
            echo "<button id='pasteToCheckedRows'>Paste</button>";
            echo "<button id='recalculateCategoryIntervals' style='margin-left: 10px;'>Recalculate Category Intervals</button>";

            echo "<a class='view_proj_sched_link' target='_blank'
                            href='projectScheduleStatus.php?projectID={$_REQUEST["projectID"]}&btnSubmit=Show+Status&rows='>
                            View Project Schedule
                          </a>";

            if ($project_o && empty($_POST["btnUpdate"])) {
                if ($project_o->confirm_vendor_sched_at) {
                    $vendorSetDt = date('m/d/Y', strtotime($project_o->confirm_vendor_sched_at));
                } else {
                    $vendorSetDt = '';
                }

                $vendorSetByUsername = '';

                if ($project_o->confirm_vendor_sched_by) {
                    $vendorSetBy = $usersT->fetchById($project_o->confirm_vendor_sched_by);

                    if ($vendorSetBy) {
                        $vendorSetByUsername = $vendorSetBy->username;
                    }
                }

                if ($project_o->confirm_vendor_sched) {
                    $vendorInpChecked = 'checked';
                } else {
                    $vendorInpChecked = '';
                }

                $vendorInput = "<input type='checkbox' {$vendorInpChecked} id='vendor-input-chk' />";

                echo "<div class='confirm-vendor-schedule-wrap' style='float: right; margin-right: 15px; width: 200px;'>";
                echo "<label for='vendor-input-chk'>Vendor Sched</label>";
                echo $vendorInput;

                echo "<span id='confirm-vendor-schedule-last-updated'>";
                if ($project_o->confirm_vendor_sched && ($vendorSetByUsername || $vendorSetDt)) {
                    echo "{$vendorSetDt} {$vendorSetByUsername}";
                }
                echo "</span>";

                echo "</div>";
            }
        }

        echo '<div id="board-numbers-filter-wrap"><span>Focus boards: </span></div>';

        echo $result;

        if (!empty($_POST["btnUpdate"])) {
            echo "<br>";
            echo "<center><font color=\"#FF0000\"><big><strong>Please select a project</strong></big></font></center>";
        }
        ?>
    </div>
</div>
<?php include('../includes/footer.php'); ?>
<script type="text/javascript">
    var project_o = <?php if ($project_o && empty($_POST["btnUpdate"])) echo json_encode($project_o->toArray()); else echo 'null'; ?>;
    var page_load_dates = {};
    var clear_group_manual_dates_element = null;
    var last_changed_files_to_printer_input = null;
    var clear_group_manual_dates_obj = {
        'subset': {},
        'board': {}
    };
    var to_save_previous_dates_element = null;
    var to_save_previous_dates_obj = {
        'subset': {},
        'board': {}
    };
    var is_allowed_to_set_milestones = <?php echo ($is_allowed_to_set_milestones) ? 'true' : 'false'; ?>;
    var User_viewing = <?php echo json_encode($User->toArray()); ?>;
    let vendor_input_check;

    $(document).ready(function () {
        clear_group_manual_dates_element = $('#clear_group_manual_dates');
        to_save_previous_dates_element = $('#to_save_previous_dates');
        vendor_input_check = $('#vendor-input-chk');

        $.tablesorter.addParser({
            id: 'date_input_parser',
            is: function (s) {
                return false;
            },
            format: function (s, table, cell) {
                var cellVal = $('input', cell).val();
                if (cellVal) {
                    var cellMoment = moment(cellVal, "MM/DD/YYYY");
                    cellVal = cellMoment.format("X");
                } else {
                    cellVal = 0;
                }
                return cellVal;
            },
            type: 'numeric'
        });

        $("#anyid").tablesorter({
            sortList: [[1, 0]],
            headers: {
                0: {
                    sorter: false
                },
                1: {
                    sorter: 'text'
                },
                2: {
                    sorter: 'date_input_parser'
                },
                3: {
                    sorter: 'date_input_parser'
                },
                4: {
                    sorter: 'date_input_parser'
                },
                5: {
                    sorter: 'date_input_parser'
                },
                6: {
                    sorter: 'date_input_parser'
                },
                7: {
                    sorter: 'date_input_parser'
                },
                8: {
                    sorter: 'date_input_parser'
                },
                9: {
                    sorter: 'date_input_parser'
                },
                10: {
                    sorter: 'date_input_parser'
                },
                11: {
                    sorter: 'date_input_parser'
                },
                12: {
                    sorter: 'date_input_parser'
                },
                13: {
                    sorter: 'date_input_parser'
                }
            }
        });

        $("#anyid").bind("sortEnd", function () {
            var aae = $('#the_bottom_one');
            aae.remove();
            $("#anyid").append(aae);
        });

        //overlap_manual_set_ghost_image_with_input();
        <?php
        if(isset($_REQUEST['updateFTPGroup']) && !empty($_REQUEST['updateFTPGroup']) && !isset($_REQUEST['btnUpdate'])) {
        $ftpMilestone = $milestonesClass->fetchByName('Files to Printer');
        $updatePm = $projectMilestonesClass->fetchByProjectAndMilestoneId($_REQUEST['projectID'], $ftpMilestone->id);
        $pgm = $proofgroupMilestonesClass->fetchByMilestoneAndSubset($updatePm->id, $_REQUEST['updateFTPGroup']);
        echo "var updateFTPPGM = {$pgm->id};";
        ?>
        window.parent.opener.focus();
        var pgmUpdateWrap = $('#pgmidwrap_' + updateFTPPGM);
        var pgmUpdateInput = pgmUpdateWrap.find('.pgm_date_input');
        pgmUpdateInput.val('<?php echo $_REQUEST['updateFTPEstimate']; ?>');
        pgmUpdateInput.trigger('change');
        $('#btnUpdate').trigger('click');
        <?php } ?>

        if (vendor_input_check.length) {
            vendor_input_check.change(function () {
                vendor_input_check.attr('disabled', 'disabled')
                let setVal = 0

                if (vendor_input_check.is(':checked')) {
                    setVal = 1
                }

                $.post(
                    '_confirm_vendor_sched.php',
                    {
                        projectId: project_o.id,
                        setVal: setVal,
                    },
                    function (res) {
                        vendor_input_check.attr('disabled', '')

                        if (!res || (res.hasOwnProperty('error') && res.error)) {
                            alert(res.message)
                        } else {
                            let $msg = $("#confirm-vendor-schedule-last-updated")

                            if ($msg.length) {
                                $msg.text(`${res.at} ${res.by}`)
                            }
                        }
                    },
                    'json',
                )
            })
        }
    });

    $('form[name="frmUpdateSchedule"]').submit(function () {
        clear_group_manual_dates_element.val(JSON.stringify(clear_group_manual_dates_obj));
        to_save_previous_dates_element.val(JSON.stringify(to_save_previous_dates_obj));
        return true;
    });

    $('.pgm_date_input').live('click', function (e) {
        var that_input = $(this);
        var that_td = that_input.parent();
        var ident = that_input.attr('name');
        var current_value = that_input.val();

        if (!page_load_dates.hasOwnProperty(ident))
            page_load_dates[ident] = current_value;

        if (e.shiftKey && current_value) {
            var proof_group_id_ = that_td.attr('id');
            if (!proof_group_id_ || that_input.hasClass('satisfied_pgm_input')) return;
            proof_group_id_ = proof_group_id_.split('_').pop();
            var confirm_ = confirm('Manually set this milestone?');
            if (confirm_ != true) return;
            $.ajax({
                type: "POST",
                url: "class.ScheduleAPI.php",
                data: "api_req=1&set_complete=" + proof_group_id_ + "&user_id=<?php echo $User->id; ?>",
                dataType: "json",
                success: function (new_pgm) {
                    that_input.attr('disabled', 'disabled');
                    that_input.css({
                        color: 'green'
                    });
                    that_input.addClass('satisfied_pgm_input_manually');
                    that_input.addClass('satisfied_pgm_input');
                    that_input.val(new_pgm.actual_date_formatted);
                    var manual_title = "Milestone satisfied manually by " + User_viewing.username + " on " + new_pgm.actual_date_formatted;
                    var manual_set_ghost_mask = "<img title='" + manual_title + "' src='../images/green_check.gif' class='satisfied_pgm_manually_ghost_image'/> ";
                    that_td.append(manual_set_ghost_mask);
                }
            });
        }
    });

    function close_fancy_() {
        setTimeout(function () {
            $.fancybox.close();
        }, 100);
    }

    $('#cancel_previous_estimated_date_button').live('click', function () {
        last_changed_files_to_printer_input.val($('#save_prev_estimate_dt').val());
        close_fancy_();
    });

    function validate_the_date(group_info_val) {
        var group_info_obj = get_group_info_obj(group_info_val);
        validateDate(last_changed_files_to_printer_input.get(0), group_info_obj.project_milestone_id, group_info_obj.group_type, group_info_obj.group_ident, true);
    }

    $('#save_previous_estimated_date_confirm_button').live('click', function () {
        var that = $(this);
        var group_info_val = $('#group_info').val();
        validate_the_date(group_info_val);

        var save_previous_estimated_date_chk = $('#save_previous_estimated_date_chk');
        var save_previous_est_dt_is_checked = save_previous_estimated_date_chk.is(':checked');
        var set_files_to_printer_save_previous_estimate_chk = $('#set_files_to_printer_save_previous_estimate_chk');
        var remember_save_previous = set_files_to_printer_save_previous_estimate_chk.is(':checked');

        if (remember_save_previous) {
            var save_previous_setting = (save_previous_est_dt_is_checked) ? 1 : 0;
        }

        if (save_previous_est_dt_is_checked) {
            save_previous_estimated_date(group_info_val, $('#save_prev_estimate_dt').val());

            if (remember_save_previous)
                set_files_to_printer_save_previous_estimate(save_previous_setting);
        } else if (remember_save_previous) {
            set_files_to_printer_save_previous_estimate(save_previous_setting);
        }

        close_fancy_();
    });

    function set_files_to_printer_save_previous_estimate(setting) {
        if (project_o) {
            $.ajax({
                type: "POST",
                url: "class.ScheduleAPI.php",
                data: "api_req=1&set_files_to_printer_save_previous_estimate=1&project_id=" + project_o['id'] + "&setting=" + setting,
                dataType: "text",
                success: function () {
                }
            });

            project_o['schedule_save_previous_estimated_date'] = setting;
        }
    }

    function get_group_info_obj(group_info_str) {
        var group_info_arr = group_info_str.split('_');
        return {
            'project_milestone_id': group_info_arr.pop(),
            'group_ident': group_info_arr.pop(),
            'group_type': group_info_arr.pop()
        };
    }

    function save_previous_estimated_date(group_info_str, previous_estimated_dt) {
        var info = get_group_info_obj(group_info_str);
        to_save_previous_dates_obj[info.group_type]['' + info.project_milestone_id + '_' + info.group_ident] = previous_estimated_dt;
    }

    $('.pgm_date_input').live('change', function () {
        var that_input = $(this);
        var that_td = that_input.parent();
        var ident = that_input.attr('name');
        var current_value = that_input.val();
        var page_load_value = page_load_dates[ident];
        var check_boxes_appended = that_td.find('.estimated_date_set_manual');
        var is_files_to_printer = that_td.hasClass('files_to_printer');

        var group_nm_split = ident.split('[');
        var project_milestone_id_ = parseInt(group_nm_split.pop());
        var group_ident = parseInt(group_nm_split.pop());

        if (ident.indexOf('subset') != -1)
            var group_str = 'subset';
        else
            var group_str = 'board';

        var group_info__ = group_str + '_' + group_ident + '_' + project_milestone_id_;

        if (is_files_to_printer) {
            if (page_load_value && page_load_value != current_value && project_o) {
                var save_prev_est_dt = project_o['schedule_save_previous_estimated_date'];
                last_changed_files_to_printer_input = that_input;

                if (save_prev_est_dt === null || save_prev_est_dt == 1) {
                    if (save_prev_est_dt === null) {
                        var popup_html = $('<div />')
                            .append('<input type="checkbox" id="save_previous_estimated_date_chk"/> Remember previous files to printer date? <br/>')
                            .append('<input type="checkbox" id="set_files_to_printer_save_previous_estimate_chk"/> Remember this choice for future edits? <br/>')
                            .append('<input type="hidden" value="' + group_info__ + '" id="group_info"/>')
                            .append('<input type="hidden" value="' + page_load_value + '" id="save_prev_estimate_dt"/>')
                            .append('<br/><a href="javascript:;" id="save_previous_estimated_date_confirm_button">Submit Printer Date Change</a> | <a href="javascript:;" id="cancel_previous_estimated_date_button">Cancel</a>');

                        $.fancybox(
                            popup_html.html(),
                            {'autoDimensions': true, 'modal': true}
                        );
                    } else if (save_prev_est_dt == 1) {
                        validate_the_date(group_info__);
                        save_previous_estimated_date(group_info__, page_load_value);
                    }
                } else {
                    validate_the_date(group_info__);
                }
            } else if (!page_load_value) {
                last_changed_files_to_printer_input = that_input;
                validate_the_date(group_info__);
            }

            return;
        }

        if (page_load_value != current_value) {
            if (check_boxes_appended.length > 0) {
                check_boxes_appended.attr('checked', 'checked');
                check_boxes_appended.val('true');
            } else {
                var new_check_box_nm = ident.split('[');
                new_check_box_nm[0] = 'manual_set_in_session';
                new_check_box_nm = new_check_box_nm.join('[');
                var hidden_checkbox = $('<input checked="checked" value="true" type="checkbox" class="estimated_date_set_manual" name="' + new_check_box_nm + '"/>');
                that_td.append(hidden_checkbox);
            }
        } else {
            if (check_boxes_appended.length > 0) {
                check_boxes_appended.attr('checked', '');
                check_boxes_appended.val('false');
            }
        }

        clear_group_manual_dates_obj[group_str]['' + project_milestone_id_ + '_' + group_ident] = false;

        if (that_td.find('.edit_proj_schedule_lock').length == 0)
            that_td.append("<img class='edit_proj_schedule_lock' src='../images/lock.png' />");
    });

    $('.satisfied_pgm_input').live('click', function () {
        var that_satisfied_input = $(this);

        if (is_allowed_to_set_milestones && that_satisfied_input.hasClass('satisfied_pgm_input_manually')) {
            var confirm_ = confirm('Do you want to unsatisfy this milestone?');
            if (confirm_ == true) {
                var that_satisfied_td = that_satisfied_input.parent();
                var proof_group_id_ = that_satisfied_td.attr('id');
                if (!proof_group_id_) return;
                proof_group_id_ = proof_group_id_.split('_').pop();
                $.ajax({
                    type: "POST",
                    url: "class.ScheduleAPI.php",
                    data: "api_req=1&remove_complete=" + proof_group_id_,
                    dataType: "json",
                    success: function (new_pgm) {
                        that_satisfied_input.attr('disabled', '');
                        that_satisfied_input.css({
                            color: 'black'
                        });
                        that_satisfied_input.removeClass('satisfied_pgm_input_manually');
                        that_satisfied_input.removeClass('satisfied_pgm_input');
                        that_satisfied_td.find('.satisfied_pgm_manually_ghost_image').remove();
                        that_satisfied_input.val(new_pgm.estimated_date_formatted);
                    }
                });
            }
        } else {
            alert('This subset milestone has already been satisfied. The estimated date cannot be changed by a user.');
        }
    });

    $('.edit_proj_schedule_lock').live('click', function () {
        var c = confirm('Remove the lock?');
        var that_lock = $(this);

        var ident = that_lock.parent().find('.pgm_date_input').attr('name');
        var group_nm_split = ident.split('[');
        var project_milestone_id_ = parseInt(group_nm_split.pop());
        var group_ident = parseInt(group_nm_split.pop());

        if (ident.indexOf('subset') != -1)
            var group_str = 'subset';
        else
            var group_str = 'board';

        if (c == true) {
            $.ajax({
                type: "POST",
                url: "class.ScheduleAPI.php",
                data: "api_req=1&remove_lock=1&group_type=" + group_str + "&group_ident=" + group_ident + "&project_milestone_id=" + project_milestone_id_,
                dataType: "text",
                success: function (msg) {
                    //console.log(msg);
                }
            });

            that_lock.remove();
        }
    });

    var last_copied = null;

    $('#copyCheckedRow').click(function () {
        var checked = $('.group_chk:checked');
        if (checked.length > 1) {
            alert('Please select only one row to copy.');
            return;
        }
        if (checked.length < 1) {
            alert('Please select at least one row to copy.');
            return;
        }
        var row = checked.closest('tr');
        last_copied = [];
        row.find('input[type=text]').each(function () {
            last_copied.push($(this).val());
        });

        checked.attr("checked", false);
    });

    $('#pasteToCheckedRows').click(function () {
        var checked = $('.group_chk:checked');
        if (checked.length < 1) {
            alert('Please select at least one row to paste to.');
            return;
        }
        var row = checked.closest('tr');
        var i = 0;

        row.find('input[type=text]').each(function () {
            $(this).val(last_copied[i]);
            i++;
        });
    });

    $('#recalculateCategoryIntervals').click(function () {
        $('td.files_to_printer input.pgm_date_input:not(.satisfied_pgm_input):not(.satisfied_pgm_input_manually)').each(function () {
            let f2pInput = $(this);
            let f2pVal = f2pInput.val();

            if (f2pVal) {
                validateDate(this, f2pInput.attr('id'), 'subset', f2pInput.closest('tr').attr('data-mps-group-id'), true);
            }
        });
    });

    $('#copycheckedf2p').blur(function () {
        var newVal = $('#copycheckedf2p').val();
        $('.group_chk:checked').each(function () {
            var f2pInput = $(this).closest('tr').find('.files_to_printer .pgm_date_input:first');
            f2pInput.val(newVal);
            f2pInput.trigger('change');
        });
    });

    $('#selectf2p').blur(function () {
        $('.group_chk').attr('checked', false);
        var matchInput = $('#selectf2p').val();
        $('.files_to_printer').each(function () {
            var f2p = $(this).find('.pgm_date_input:first');
            if (f2p.val() == matchInput) {
                f2p.closest('tr').find('.group_chk').attr('checked', 'checked');
            }
        });
    });

    $('span.expand-subset-board').click(function () {
        let $button = $(this)
        let $row = $button.closest('tr')
        let groupId = $row.attr('data-mps-group-id')
        let $expandingRows = $(`tr.mps-subset-board-row[data-mps-subset-id='${groupId}']`)

        if ($expandingRows.length > 0) {
            $expandingRows.show()
            $button.hide()
            $row.find('.collapse-subset-board').show()
        } else {
            alert('Please schedule the subset first and save the schedule before attempting to edit the board.')
        }
    });

    $('span.collapse-subset-board').click(function () {
        let $button = $(this)
        let $row = $button.closest('tr')
        let groupId = $row.attr('data-mps-group-id')
        let $expandingRows = $(`tr.mps-subset-board-row[data-mps-subset-id='${groupId}']`)
        $expandingRows.hide()
        $button.hide()
        $row.find('.expand-subset-board').show()
    });

    if (typeof subsetsWithEstimatedBoardDates !== 'undefined'
        && subsetsWithEstimatedBoardDates
        && subsetsWithEstimatedBoardDates.length > 0) {
        for (let i = 0; i < subsetsWithEstimatedBoardDates.length; i++) {
            let $subsetRow = $(`tr.mps-subset-row[data-mps-group-id='${subsetsWithEstimatedBoardDates[i]}']`)
            $subsetRow.find('.expand-subset-board').css({color: 'red'})
            $subsetRow.find('.collapse-subset-board').css({color: 'red'})
        }
    }

    if (typeof allBoardNumbers !== 'undefined'
        && allBoardNumbers
        && allBoardNumbers.length > 0) {
        let $boardNumFilterWrap = $("#board-numbers-filter-wrap")

        for (const boardNum_ of allBoardNumbers) {
            $boardNumFilterWrap.append(`<span class="board-number-filter">
                <label for="brdfilter_${boardNum_}">${boardNum_}</label>
                    <input class="board-number-filter-chk" id="brdfilter_${boardNum_}" type="checkbox" value="${boardNum_}"/>
                </span>`)
        }

        $boardNumFilterWrap.show()

        $('.board-number-filter-chk').change(function () {
            let $checkedBoardNumFilters = $('.board-number-filter-chk:checked')
            let $rows = $('tr.mps-row')

            if ($checkedBoardNumFilters.length === 0) {
                $rows.show()
                return
            }

            $rows.hide()
            let boardNumbersToShow = new Set()

            $checkedBoardNumFilters.each(function () {
                let boardNum = +$(this).val()

                if (!boardNumbersToShow.has(boardNum)) {
                    boardNumbersToShow.add(boardNum)
                }
            })

            let $allBoardRows = $('.mps-subset-board-row')

            $allBoardRows.each(function () {
                let $boardRow = $(this)
                let boardNum = +$boardRow.attr('data-mps-board')

                if (boardNumbersToShow.has(boardNum)) {
                    $boardRow.show()
                }
            })

            let $allSubsetRows = $('.mps-subset-row')

            $allSubsetRows.each(function () {
                let $subsetRow = $(this)
                let subsetId = +$subsetRow.attr('data-mps-group-id')

                if (subsetBoardMap
                    && subsetBoardMap[subsetId]
                    && subsetBoardMap[subsetId].length) {
                    let subsetHasBoard = false;

                    for (let i = 0; i < subsetBoardMap[subsetId].length; i++) {
                        if (boardNumbersToShow.has(subsetBoardMap[subsetId][i])) {
                            subsetHasBoard = true;
                        }
                    }

                    if (subsetHasBoard) {
                        $subsetRow.show()
                    }
                }
            })
        })
    }
</script>
<script type="text/javascript" src="../script/floating_table_header.js"></script>
</body>
</html>