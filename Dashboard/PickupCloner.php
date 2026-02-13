<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
$projectsTable = new Projects();
$projects = $projectsTable->fetchActive('code ASC');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Pickup Cloner</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <style type="text/css">
            #content { min-height: 400px; }
            #top_filters { margin-left: 130px; }
            h5 { text-transform: none; margin: 0px; padding: 0px; display: inline; position: absolute; top: 17px; }
            #submit_top_filters { display: none; background-color: #2D9AD3; padding: 2px 5px; }
            #submit_top_filters:hover { text-decoration: underline; }
            #top_filters_loading { display: none; width: 16px; position: absolute; right: 40px; top: 18px; }
            #subjects_holder { display: none; width: 650px; float: left; max-height: 500px; overflow: auto; }
            #subjects_wrapper th { font-size: 11px; }
            #top_filters select { margin-right: 20px; }
            #action_div { margin-top: 30px; }
            table tbody td { padding: 4px; }
            #input_info { margin-top: 35px; position: absolute; display: none; top: 100; left: 700px; }
            #select_all_subs:hover { cursor: pointer; }
            #input_info_left { float: left; }
            #input_info_right { clear: left; display: block; padding-top: 10px; }
            #subsets, #target_subsets { max-width: 220px; }
            #components { max-width: 100px; }
            #push_to_target { padding: 1px 5px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Pickup Cloner</h5>
        <div id="top_filters">
            <select id="projects">
                <option value="0">Project</option>
                <?php
                    foreach($projects as $project) {
                        echo "<option value='{$project['id']}'>{$project['code']}</option>";
                    }
                ?>
            </select>

            <select id="components">
                <option value="0">Component</option>
            </select>

            <select id="subsets">
                <option value="0">Select Source Subset</option>
            </select>

            <select id="target_subsets">
                <option value="0">Select Target Subset</option>
            </select>

            <a id="submit_top_filters" class="button2" href="javascript:;" title="">Submit</a>
            <img src="../images/spinner.gif" id="top_filters_loading"/>
        </div>
        <div id="action_div">
            <div id="subjects_holder">
                <table id="subjects_wrapper">
                    <thead>
                        <tr>
                            <th>Subject Name</th>
                            <th width="40">Source Card</th>
                            <th width="25">Source Panel</th>
                            <th width="25">Source Subject</th>
                            <th width="25">Source Plate</th>
                            <th width="40">Target Card</th>
                            <th width="25">Target Panel</th>
                            <th width="25">Target Subject</th>
                            <th width="25">Target Plate</th>
                            <th width="10" id="select_all_subs">(All)</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div id="input_info">
                <div id="input_info_left">
                    <div style="float: left">
                        <input type="checkbox" checked="checked" id="pu_image_fr"/> PU Image FR  <br/>
                        <input type="checkbox" checked="checked" id="pu_crop_fr"/> PU Crop FR  <br/>
                        <input type="checkbox" id="pu_var_fr"/> PU Variable FR  <br/>
                        <input type="checkbox" id="pu_card_fr"/> PU Card FR  <br/>
                        <input type="checkbox" id="do_not_compose"/> Do Not Compose
                    </div>
                    <div style="float: right; margin-left: 10px; margin-right: 35px;">
                        <input type="checkbox" id="pu_image_bk"/> PU Image BK  <br/>
                        <input type="checkbox" id="pu_crop_bk"/> PU Crop BK  <br/>
                        <input type="checkbox" id="pu_var_bk"/> PU Variable BK  <br/>
                        <input type="checkbox" id="pu_card_bk"/> PU Card BK
                    </div>
                </div>

                <div id="input_info_right">
                    <a id="push_to_target" class="button2" href="javascript:;" title="">Push Pickups</a>
                    <span id="status"></span>
                </div>
            </div>

            <div id="error_warnings">

            </div>
        </div>
    </div>
</div>
<script type="text/javascript">

    var errors_submitting = [], selected_subjects = [], available_subjects = {};

    $(document).ready(function() {

    });

    $('#components').change(function() {
        var id = $(this).val();
        $('#subsets').empty();
        if(id == 0) { return; }

        $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "fetchByComponent="+id,
            dataType: "text",
            cache: true,
            success: function(r) {
                $('#subsets').empty().append('<option value="0">Select Source Subset</option>'+r);
                check_if_can_submit();
            }
        });

        get_target_subsets();
    });

    $('#subsets').change(function() {
        var group_str = 'subset_'+$(this).val();
        var component_id = $('#components').val();
        $('#panels').empty();
        if(group_str == 0 || component_id == 0) { return; }

        $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "panelSelectComponentId="+component_id+"&panelSelectGroup="+group_str,
            dataType: "text",
            cache: true,
            success: function(r) {
                $('#panels').empty().append(''+r);
                check_if_can_submit();
            }
        });
    });

    $('#push_to_target').click(function() {
        $('#top_filters_loading').show();
        errors_submitting = [];

        if(errors_submitting.length > 0) {
            $.each(errors_submitting, function() {
                alert(this.message);
            });
            $('#top_filters_loading').hide();
            return;
        }

        get_selected_subjects();
        begin_sl_update_process();
    });

    function begin_sl_update_process() {
        var subjects = encodeURIComponent(JSON.stringify(selected_subjects));
        var select_options = {};
        select_options['pu_image_fr'] = $('#pu_image_fr').is(':checked');
        select_options['pu_image_bk'] = $('#pu_image_bk').is(':checked');
        select_options['pu_crop_fr'] = $('#pu_crop_fr').is(':checked');
        select_options['pu_crop_bk'] = $('#pu_crop_bk').is(':checked');
        select_options['pu_var_fr'] = $('#pu_var_fr').is(':checked');
        select_options['pu_var_bk'] = $('#pu_var_bk').is(':checked');
        select_options['pu_card_fr'] = $('#pu_card_fr').is(':checked');
        select_options['pu_card_bk'] = $('#pu_card_bk').is(':checked');
        select_options['do_not_compose'] = $('#do_not_compose').is(':checked');
        var options = encodeURIComponent(JSON.stringify(select_options));
        $('#top_filters_loading').hide();
        $('#action_div').empty().append('<img style="width: 16px; margin-right: 5px;" src="../images/spinner.gif"/>').append('Working...');
        $('#submit_top_filters').hide();
        $.ajax({
            type: "POST",
            url: "../Excel_V2/class.SubjectPlanningHelper.php",
            data: "begin_sl_update_process_osle=1&selected_subjects="+subjects+"&options="+options,
            dataType: "text",
            cache: true,
            success: function(r) {
                //console.log(r);
                $('#action_div').empty().append("PU's cloned. Redirecting to OSLE in 5 seconds.");
                setTimeout(function() {
                    window.location = "../Dashboard/SubjectListView.php?subsetId="+$('#target_subsets').val().split('_').pop();
                }, 5000);
            }
        });
    }

    function check_if_can_submit() {
        if($('#projects').val() != 0
                && $('#components').val() != 0
                && $('#subsets').val() != 0
                && $('#target_subsets').val() != 0
                && $('#panels').val() != 0
                && $('#subsets').val() != $('#target_subsets').val().split('_').pop()) {
            $('#submit_top_filters').css({display: 'inline'}).show();
        } else {
            $('#submit_top_filters').hide();
        }
    }

    $('#pu_image_fr').change(function() {
        if($(this).is(':checked')) {
            $('#pu_crop_fr').attr('disabled', '');
        } else {
            $('#pu_crop_fr').attr('disabled', 'disabled');
            $('#pu_crop_fr').attr('checked', '');
        }
    });

    $('#pu_image_bk').change(function() {
        if($(this).is(':checked')) {
            $('#pu_crop_bk').attr('disabled', '');
        } else {
            $('#pu_crop_bk').attr('disabled', 'disabled');
            $('#pu_crop_bk').attr('checked', '');
        }
    });

    Object.size = function(obj) {
        var size = 0, key;
        for (key in obj) {
            if (obj.hasOwnProperty(key)) size++;
        }
        return size;
    };

    $('#select_all_subs').click(function() {
        $('.select_subject').attr('checked', 'checked');
    });

    $('#projects').change(function() {
        var id = $(this).val();
        if(id == 0) { return; }

        $('#components').empty();
        get_components();
    });

    function get_components() {
        var project_id_ = $('#projects').val();
        if(project_id_ == 0) return;

        $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "projectId="+project_id_,
            dataType: "text",
            cache: true,
            success: function(r) {
                $('#components').empty().append('<option value="0">Component</option>'+r);
                check_if_can_submit();
            }
        });
    }

    function get_subjects() {
        $('#subjects_holder').hide();
        $('#subjects_wrapper tbody').empty();
        var subset_id = $('#subsets').val();
        var target_subset_id = $('#target_subsets').val().split('_').pop();
        $.ajax({
            type: "POST",
            url: "../Excel_V2/class.SubjectPlanningHelper.php",
            data: "get_matching_subjects=1&subset_id="+subset_id+"&target_subset_id="+target_subset_id,
            dataType: "json",
            cache: true,
            success: function(r) {
                //console.log(r);
                available_subjects = [];
                $.each(r, function() {
                    available_subjects.push(this);
                    var tr_ = $('<tr id="subject_'+this.source.id+'_'+this.target.id+'"></tr>')
                        .append('<td>'+this.target.first_name+' '+this.target.last_name+'</td>')
                        .append('<td>'+this.source.topps_card_id+'</td>')
                        .append('<td>'+this.source.panel_code+'</td>')
                        .append('<td>'+this.source.subject_number+'</td>')
                        .append('<td>'+this.source.plate+'</td>')
                        .append('<td>'+this.target.topps_card_id+'</td>')
                        .append('<td>'+this.target.panel_code+'</td>')
                        .append('<td>'+this.target.subject_number+'</td>')
                        .append('<td>'+this.target.plate+'</td>')
                        .append('<td><input type="checkbox" class="select_subject"/></td>');
                    $('#subjects_wrapper tbody').append(tr_);
                });

                if(r.length == 0) {
                    $('#error_warnings').empty().append('No matching subjects found.').show();
                    $('#submit_top_filters').show();
                } else {
                    $('#subjects_holder').show();
                    $('#input_info').show();
                    $('#error_warnings').empty().hide();
                }
            }
        });
    }

    function get_target_subsets() {
        $('#target_subsets').hide();
        $('#target_subsets').empty();
        $('#target_subsets').append('<option value="0">Select Target Subset</option>');
        var project_id = $('#projects').val().split('_').pop();
        $.ajax({
            type: "POST",
            url: "../Excel_V2/class.SubjectPlanningHelper.php",
            data: "get_target_subsets=1&project_id="+project_id,
            dataType: "json",
            cache: true,
            success: function(r) {
                //console.log(r);
                $.each(r, function() {
                     $('#target_subsets').append('<option value="subset_'+this.id+'">'+this.name+'</option>');
                });
                $('#target_subsets').show();
            }
        });
    }

    $('#target_subsets').live('change', function() {
        check_if_can_submit();
    });

    $('#submit_top_filters').live('click', function() {
        get_subjects();
        $('#submit_top_filters').hide();
        $('#error_warnings').empty().hide();
    });

    function get_selected_subjects() {
        selected_subjects = [];
        $('.select_subject:checked').each(function() {
            var id = $(this).parent().parent().attr('id').split('_');
            var subject_id = id[1];
            var target_id = id[2];
            selected_subjects.push({source_id: subject_id, target_id: target_id});
        });
    }
</script>
<?php include('../includes/footer.php'); ?>