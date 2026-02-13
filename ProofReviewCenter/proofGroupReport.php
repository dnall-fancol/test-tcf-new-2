<?php

require_once('../login/loginChecker.php');

$projects = mysql_query("SELECT id, code, name FROM projects WHERE active=1 AND shipped_product=0 ORDER BY code ASC");

if(isset($_REQUEST['project_id']))
    $project_id = $_REQUEST['project_id'];
else
    $project_id = null;

if(isset($_REQUEST['show_all_rounds']))
    $show_all_rounds = $_REQUEST['show_all_rounds'];
else
    $show_all_rounds = null;

if(isset($_REQUEST['show_impos_last']))
    $show_impos_last = $_REQUEST['show_impos_last'];
else
    $show_impos_last = null;

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Proof Group Report</title>
<link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" />
<link href="css/proof_review_center.css" rel="stylesheet" media="all" type="text/css" />
<script src="js/jquery-1.4.2.min.js"></script>
<script type="text/javascript" src="../script/table_to_csv.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
<?php if($show_all_rounds) echo '<link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>'; ?>
<style type="text/css">
    #groups_table {
        display: none;
    }
    .inner_subset {
        display: none;
    }
    .show_various {
        height: 12px;
        width: 12px;
        cursor: pointer;
    }
    #groups_table th {
        font-size: 10px !important;
        font-weight: 600 !important;
        line-height: 14px !important;
    }
    .code_side_disp {
        color: #067EBD !important;
        font-size: 10px;
        font-weight: 900;
    }
    #groups_table a {
        text-decoration: none;
        color: #067EBD;
    }
    #groups_table a:hover {
        text-decoration: underline;
    }
    .alias {
        border: 1px inset;
    }
    #spinner { display: none; width: 16px; margin-left: 10px; }
    #top_nav { width: 1240px; }
    .all_approved, .all_approved td { background-color: #b2e5bf !important; }
    #approval_status_filter { display: none; float: right; }
    #pg_table_length, #pg_table_info, #pg_table_paginate, #pg_table_filter { display: none; }
    .sorting { background: none; }
    #loading_info { margin-left: 15px; }
    #loading_info span { margin-left: 10px !important; font-weight: 900; }
    #show_all_rounds_wrapper, #impositions_last_wrapper { margin-left: 15px; margin-right: 15px; float: right; display: none; }
    #rex_image_view_printable_csv { display: none; margin-left: 10px; float: right; margin-right: 10px; }
    #rex_image_view_printable_csv:hover { cursor: pointer; }
    .subset_is_dnc { float: right; font-weight: 900; }
    .row_is_dnc { opacity: .50; }

    <?php
    if($User->id != 1 && $User->id != 24 && $User->id != 12)
        echo ".admin_verify_link { display: none !important; }";
    ?>

    <?php
    if(!$show_all_rounds) {
        echo "#contatiner, #content { width: 1200px; }";
    } else {
        echo "#top_nav { width: 99.8%; }";
        echo ".last_date_published, .last_date_checked_in { color: #067EBD; }";
    }
    ?>
</style>
</head>
<body>
 <div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="proof_top_info">
            <select id="projects">
            <option value="0">Select Project</option>
            <?php
                while($project = mysql_fetch_assoc($projects)) {
                    echo "<option value=\"{$project['id']}\">{$project['code']} - {$project['name']}</option>";
                }
            ?>
            </select>
            <img src="../images/spinner.gif" id="spinner"/>
            <span id="show_all_rounds_wrapper">Show all rounds? <input <?php if($show_all_rounds) echo "checked='checked'"; ?> type="checkbox" id="show_all_rounds"/></span>
            <span id="impositions_last_wrapper">Impositions last? <input <?php if($show_impos_last) echo "checked='checked'"; ?> type="checkbox" id="impositions_last"/></span>
            <span id="loading_info"></span>
            <select id="approval_status_filter">
                <option value="Both">Both</option>
                <option value="Approved">Approved</option>
                <option value="Not Approved">Not Approved</option>
            </select>
            <img id='rex_image_view_printable_csv' src='../images/blue-down-arrow.png' title='Export to csv'/>
        </div>

        <div id="main_content" class="fullwidth">
            <div id="groups_table">
                <table id="pg_table">
                  <thead>
                    <tr>
                        <th width="25" title="ePace Part Number">ePace</th>
                        <th title="Proof Group Name">Group</th>
                        <?php
                            if(!$show_all_rounds) {
                            echo "<th>Subsets</th>";
                        }
                        ?>
                        <th width="25" title="Last Round Published">Last Round</th>
                        <th title="Date Published">Date Pub</th>
                        <th title="Date Returned" class="dt_ret_header">Date Ret</th>
                        <th>CPS</th>
                        <th title="Approved">App</th>
                        <th title="Rejected">Rej</th>
                        <th title="Pending">Pend</th>
                        <th title="Never Composed">Never Comp</th>
                        <!--<th class='admin_verify_link'></th>-->
                    </tr>
                  </thead>
                  <tbody id="groups_container">

                  </tbody>
                </table>
            </div>

        </div>
    </div>

<script type="text/javascript">

    var boards_and_subsets_loaded = false;
    var impositions_loaded = false;
    var project_id = 0;
    var loaded_once = false;
    var oTable = null;
    var start_time = null;
    var show_all_rounds = false;
    var highest_round = 0;

    $(document).ready(function() {
        if(localStorage && localStorage['approval_status_filter']) {
            $('#approval_status_filter').val(''+localStorage['approval_status_filter']);
        }

        <?php
        if($project_id) {
            echo "project_id = {$project_id};";
        }

        if($show_all_rounds)
            echo "show_all_rounds = true;";
        ?>

        if(project_id) {
            $("#projects").val(''+project_id);
            $("#projects").trigger('change');
        }
    });

    function implement_datatables() {
        $("#pg_table").tablesorter({sortList: [[1,0]]});
        $("#pg_table").stickyTableHeaders();
    }

    $('#show_all_rounds').change(function() {
        if($(this).is(':checked'))
            show_all_rounds = true;
        else
            show_all_rounds = false;

        $('#projects').trigger('change');
    });

    function isArray(o) {
        return Object.prototype.toString.call(o) === '[object Array]';
    }

    $('#approval_status_filter').change(function() {
        var rows = $('#groups_container').find('tr');
        rows.show();

        var filter_status = $(this).val();

        if(filter_status == 'Approved')
            rows.not('.all_approved').hide();
        else if(filter_status == 'Not Approved')
            rows.filter('.all_approved').hide();

        if(localStorage) {
            localStorage['approval_status_filter'] =  $(this).val();
        }
    });

    $(".show_various").live("click", function() {
        $(this).parent().fadeOut('fast', function() {
            $(this).parent().parent()
               .find(".inner_subset").fadeIn('fast');
        });
    });

    $("#projects").change(function() {
        project_id = $("#projects").val();
        if(project_id == 0) { return; }
        $('#spinner').show();
        $('#show_all_rounds').attr('disabled', 'disabled');
        $('#rex_image_view_printable_csv').hide();
        $('#show_all_rounds_wrapper').hide();
        $('#impositions_last_wrapper').hide();

        if(show_all_rounds)
            var show_all = "&show_all_rounds=1";
        else
            var show_all = "";

        if($('#impositions_last').is(':checked'))
            var impos_last = "&show_impos_last=1";
        else
            var impos_last = "";

        if(loaded_once) {
            window.location = "proofGroupReport.php?project_id="+project_id+show_all+impos_last;
        }

        $('#projects').attr('disabled', 'disabled');
        $('#approval_status_filter').hide();

        $("#groups_table").fadeOut('fast', function() {
            start_time = new Date();
            $("#groups_container").empty();
            $('#loading_info').empty();
            get_boards_and_subsets();
            get_impositions();
        });
    });

    function put_impositions_last() {
        var impo_rows = $(".imposition_row");
        var impo_rows_out = impo_rows.clone();
        impo_rows.remove();

        var groups_container = $('#groups_container');
        groups_container.append(impo_rows_out);

        groups_container.trigger("update")
            .trigger("appendCache")
            .trigger("applyWidgets");
    }

    function all_loaded() {
        if(boards_and_subsets_loaded && impositions_loaded) {

            if(show_all_rounds) {
                var det_header = $('.dt_ret_header');

                for(var i_high=highest_round;i_high>=1;i_high--) {
                    det_header.after("<th>R"+i_high+" Ret</th>");
                    det_header.after("<th>R"+i_high+" Pub</th>");
                }

                var num_headers = $('#pg_table').find('thead').first().find('th').length;

                var start_i = det_header.index()+1;
                $("#groups_container").find('tr').each(function() {
                    var that = $(this);
                    var is_impo_row = that.hasClass('imposition_row');
                    var num_td_elements = that.find('td').length;

                    if(num_headers > num_td_elements) {
                        var num_td_needed = num_headers - num_td_elements;
                        var col_to_start = that.find('td:nth-child('+start_i+')');

                        //if(is_impo_row) {
                            //console.log(num_td_needed+' - '+num_headers+' - '+num_td_elements);
                        //}

                        for(var i_high=num_td_needed;i_high>=1;i_high--) {
                            col_to_start.after("<td></td>");
                        }
                    }
                });
            }

            $("#groups_table").show();
            $('#spinner').hide();
            $('#show_all_rounds').attr('disabled', '');
            $('#projects').attr('disabled', '');
            $('#approval_status_filter').show();
            $('#approval_status_filter').change();
            $('#rex_image_view_printable_csv').show();
            $('#show_all_rounds_wrapper').show();
            $('#impositions_last_wrapper').show();

            if(!loaded_once) {
                implement_datatables();
            } else {
                //$('#pg_table').find('.tableFloatingHeaderOriginal').find('th:eq(1)').trigger('click');
            }

            loaded_once = true;
            $('#loading_info').empty();

            if($('#impositions_last').is(':checked')) {
                put_impositions_last();
            } else {
                //$('#pg_table').find('.tableFloatingHeaderOriginal').find('th:eq(1)').trigger('click');
            }

            var end_time = new Date();
            var total_seconds = Math.round(Number((end_time.getTime() - start_time.getTime()) / 1000));

            $('#loading_info').append('<span>Load time: '+total_seconds+'s</span>');
        }
    }

    $('#impositions_last').change(function() {
        if($(this).is(":checked"))
            put_impositions_last();
    });

    function get_boards_and_subsets() {
        var row;
        boards_and_subsets_loaded = false;
        var show_all = '';

        if(show_all_rounds)
            show_all = '&show_all_rounds=1';

        $.ajax({
            type: "POST",
            url: "class.ProofGroups.php",
            data: "display_group_info_grouped=1&project_id="+project_id+show_all,
            dataType: "json",
            success: function(data) {
                //console.log(data); return;
                $('#loading_info').append('<span>Subsets and boards loaded.. waiting for impositions</span>');
                var subsets;
                data.highest_round = Number(data.highest_round);
                highest_round = Number(highest_round);

                if(show_all_rounds && data.highest_round > highest_round)
                    highest_round = data.highest_round;

                var groups_container_ = $("#groups_container");

                $.each(data.boards, function() {
                    if(this.subsets.length > 1) {
                        subsets = "<span>Various <img src=\"../images/grey_plus.png\" class=\"show_various\"/></span>";
                        $.each(this.subsets, function() {
                           subsets += "<span class=\"inner_subset\">" + this + "<br/></span>";
                        });
                    } else {
                        subsets = this.subsets[0];
                    }

                    row = $("<tr></tr>")
                            .append("<td>" + this.epace_part + "</td>")
                            .append("<td>" + this.name + "</td>");

                    if(!show_all_rounds)
                        row.append("<td>" + subsets + "</td>");

                    row.append("<td>" + this.last_round_published + "</td>")
                        .append("<td class='last_date_published'>" + this.date_published + "</td>")
                        .append("<td class='last_date_checked_in'>" + this.date_checked_in + "</td>");

                    if(show_all_rounds) {
                       for(var i_high=1;i_high<=data.highest_round;i_high++) {
                            var round_o = find_round(this.rounds, i_high);
                            var round__ = (round_o.no_rounder) ? '' : round_o.round;
                            row.append("<td>"+round_o.date_published+"</td>");
                            row.append("<td>"+round_o.date_checked_in+"</td>");
                       }
                    }

                    row.append("<td>" + this.total_cps + "</td>")
                        .append("<td>" + this.approved + "</td>")
                        .append("<td>" + this.rejected + "</td>")
                        .append("<td>" + this.pending + "</td>")
                        .append("<td>" + this.never_composed + "</td>");

                    if(this.all_approved)
                        row.addClass('all_approved');

                    groups_container_.append(row);
                });

                $.each(data.subsets, function() {
                    var row_class = '';

                    if(this.row_is_dnc)
                        row_class += 'row_is_dnc ';

                    row = $("<tr class='"+row_class+"'></tr>")
                            .append("<td>" + this.epace_part + "</td>")
                            .append("<td>" + this.name + "</td>");

                    if(!show_all_rounds)
                        row.append("<td>" + this.subset_name + "</td>");

                    row.append("<td>" + this.last_round_published + "</td>")
                        .append("<td class='last_date_published'>" + this.date_published + "</td>")
                        .append("<td class='last_date_checked_in'>" + this.date_checked_in + "</td>");

                    if(show_all_rounds) {
                        for(var i_high=1;i_high<=data.highest_round;i_high++) {
                            var round_o = find_round(this.rounds, i_high);
                            var round__ = (round_o.no_rounder) ? '' : round_o.round;
                            row.append("<td>"+round_o.date_published+"</td>");
                            row.append("<td>"+round_o.date_checked_in+"</td>");
                        }
                    }

                    row.append("<td>" + this.total_cps + "</td>")
                        .append("<td>" + this.approved + "</td>")
                        .append("<td>" + this.rejected + "</td>")
                        .append("<td>" + this.pending + "</td>")
                        .append("<td>" + this.never_composed + "</td>");

                    if(this.all_approved)
                        row.addClass('all_approved');

                    groups_container_.append(row);
                });

                boards_and_subsets_loaded = true;
                all_loaded();
            }
        });
    }

    function find_round(rounds, round_) {
        var found_round = null;
        $.each(rounds, function() {
            if(this.round == round_) {
                found_round = this;
                return false;
            }
        });
        return found_round;
    }

    function get_impositions() {
        var row;
        impositions_loaded = false;
        var show_all = '';

        if(show_all_rounds)
            show_all = '&show_all_rounds=1';

        $.ajax({
            type: "POST",
            url: "../Dashboard/_proofGroupReportImpositionHelper.php",
            data: "project_id="+project_id+show_all,
            dataType: "json",
            success: function(data) {
                //console.log(data);
                $('#loading_info').append('<span>Impositions loaded.. waiting for subsets and boards</span>');
                data.highest_round = Number(data.highest_round);
                highest_round = Number(highest_round);

                if(show_all_rounds && data.highest_round > highest_round)
                    highest_round = data.highest_round;

                delete data['highest_round'];

                var groups_container_ = $("#groups_container");

                $.each(data, function() {
                    $.each(this, function() {
                        var subsets;

                        if(this.subsets.length > 1) {
                            subsets = "<span>Various <img src=\"../images/grey_plus.png\" class=\"show_various\"/></span>";
                            $.each(this.subsets, function() {
                               subsets += "<span class=\"inner_subset\">" + this + "<br/></span>";
                            });
                        } else {
                            subsets = this.subsets[0];
                        }

                        row = $("<tr></tr>")
                                .append("<td></td>")
                                .append("<td>" + this.name + "</td>");

                        if(!show_all_rounds)
                            row.append("<td>" + subsets + "</td>");

                        row.append("<td><a href='../Dashboard/routing.php?goto_anno_center_from_ps_id="+this.id+"' target='_blank'>" + this.round + "</a></td>")
                                .append("<td class='last_date_published'>" + this.date_published + "</td>")
                                .append("<td class='last_date_checked_in'>" + this.date_checked_in + "</td>");

                        if(show_all_rounds) {
                           for(var i_high=1;i_high<=highest_round;i_high++) {
                                var round_o = find_round(this.rounds, i_high);
                                if(!round_o) {
                                    row.append("<td></td>");
                                    row.append("<td></td>");
                                } else {
                                    row.append("<td>"+round_o.date_published+"</td>");
                                    row.append("<td>"+round_o.date_checked_in+"</td>");
                                }
                           }
                        }

                        row.append("<td>" + this.total_cps + "</td>")
                            .append("<td>" + this.approved + "</td>")
                            .append("<td>" + this.rejected + "</td>")
                            .append("<td>" + this.pending + "</td>")
                            .append("<td>" + this.never_composed + "</td>");

                        //row.append("<td class='admin_verify_link'></td>");

                        if(this.all_approved)
                            row.addClass('all_approved');

                        row.addClass('imposition_row');
                        groups_container_.append(row);
                    });
                });

                impositions_loaded = true;
                all_loaded();
            }
        });
    }

    $('#rex_image_view_printable_csv').click(function() {
        var table_exp = $('#pg_table').clone();
        table_exp.find('.tableFloatingHeader').remove();
        table_to_excel(table_exp, project_id, "ProofGroupReport", "project_id");
    });
</script>
<script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
<?php include('../includes/footer.php'); ?>