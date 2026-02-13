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
		<title>TCF :: Subject Planner</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <style type="text/css">
            #content { min-height: 400px; }
            #top_filters { margin-left: 150px; }
            h5 { text-transform: none; margin: 0px; padding: 0px; display: inline; position: absolute; top: 17px; }
            #submit_top_filters { display: none; background-color: #2D9AD3; padding: 2px 5px; }
            #submit_top_filters:hover { text-decoration: underline; }
            #top_filters_loading { display: none; width: 16px; position: absolute; right: 40px; top: 18px; }
            #subjects_holder { display: none; width: 200px; float: left; max-height: 500px; overflow: auto; }
            #subjects_wrapper th { font-size: 11px; }
            #top_filters select { margin-right: 20px; }
            #target_subsets, #target_panels { float: left; margin-left: 20px; display: none; }
            #action_div { margin-top: 30px; }
            table tbody td { padding: 4px; }
            #input_info { margin-top: 35px; position: absolute; display: none; top: 100; left: 245px; }
            #select_all_subs:hover { cursor: pointer; }
            #input_info_left { float: left; }
            #input_info_right { float: right; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Subject Planner</h5>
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
                <option value="0">Subset</option>
            </select>

            <select id="panels"><option value="0"></option></select>

            <a id="submit_top_filters" class="button2" href="javascript:;" title="">Submit</a>
            <img src="../images/spinner.gif" id="top_filters_loading"/>
        </div>
        <div id="action_div">
            <div id="subjects_holder">
                <table id="subjects_wrapper">
                    <thead><tr><th>Name</th><th id="select_all_subs">Select (All)</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
            <select id="target_subsets"></select>
            <select id="target_panels"></select>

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
                    <input type="text" id="card_id_start" value="First Card ID"/> <br/>
                    <select id="card_number_schemes">
                        <option value="copy_card_num">Copy Card Number</option>
                        <option value="zero_9_with_starting_num">[000-999]</option>
                        <option value="ss_code_with_initials">[SS Code – Initials]</option>
                        <option value="prefix_plus_two">[Prefix+2]</option>
                    </select>
                    <input type="text" id="card_number_scheme_extra" value="Prefix"/>
                    <br/>
                    <a id="push_to_target" class="button2" href="javascript:;" title="">Push Subjects</a>
                    <span id="status"></span>
                </div>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript">

    var errors_submitting = [], selected_subjects = {}, available_subjects = {};

    $(document).ready(function() {

    });

    $('#components').change(function() {
        var id = $(this).val();
        $('#subsets').empty();
        if(id == 0) { return; }

        $.ajax({
            type: "POST",
            url: "../includes/projectPickerSelects.php",
            data: "componentId="+id,
            dataType: "text",
            cache: true,
            success: function(r) {
                $('#subsets').empty().append('<option value="0">Subset</option>'+r);
                check_if_can_submit();
            }
        });
    });

    $('#subsets').change(function() {
        var group_str = $(this).val();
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
        check_card_id_lengths();

        if(errors_submitting.length > 0) {
            $.each(errors_submitting, function() {
                alert(this.message);
            });
            $('#top_filters_loading').hide();
            return;
        }

        begin_sl_update_process();
    });

    function begin_sl_update_process() {
        var subjects = JSON.stringify(selected_subjects);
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
        var options = JSON.stringify(select_options);
        $.ajax({
            type: "POST",
            url: "class.SubjectPlanningHelper.php",
            data: "begin_sl_update_process=1&selected_subjects="+subjects+"&target_subset_panel_id="+$('#target_panels').val().split('_').pop()+"&card_id_start="+$('#card_id_start').val()+"&card_number_scheme="+$('#card_number_schemes').val()+"&card_number_scheme_extra="+$('#card_number_scheme_extra').val()+"&options="+options,
            dataType: "text",
            cache: true,
            success: function(r) {
                console.log(r);
            }
        });

        $('#top_filters_loading').hide();
        $('#push_to_target').hide();
        $('#status').show().text('You will be emailed the updated SL shortly.');
    }

    function check_card_id_lengths() {
        var project_id = $('#projects').val();
        get_selected_subjects();
        var card_id_start = $('#card_id_start').val();
        var selected_subjects_size = Object.size(selected_subjects);
        var max_card_id_possible = parseInt(card_id_start)+parseInt(selected_subjects_size);
        if(card_id_start < 1000 || max_card_id_possible > 9999) {
            errors_submitting.push({'message': 'Invalid card id provided.', 'error_type': 'invalid_card_id_start'});
            return;
        }
        $.ajax({
            type: "POST",
            url: "class.SubjectPlanningHelper.php",
            data: "check_card_id_lengths=1&project_id="+project_id+"&card_id_start="+card_id_start+"&number_needed="+selected_subjects_size,
            dataType: "json",
            cache: true,
            async: false,
            success: function(r) {
                //console.log(r);
                if(r.error)
                    errors_submitting.push({'message': 'Provided card ids already exist in CF for this project', 'error_type': 'invalid_card_id_provided'});
            }
        });
    }

    $('#card_number_scheme_extra').focus(function() {
        if($(this).val() == 'Prefix')
            $(this).val('');
    });

    $('#card_id_start').focus(function() {
        if($(this).val() == 'First Card ID')
            $(this).val('');
    });

    function check_if_can_submit() {
        if($('#projects').val() != 0
                && $('#components').val() != 0
                && $('#subsets').val() != 0
                && $('#panels').val() != 0) {
            $('#submit_top_filters').css({display: 'inline'}).show();
        } else {
            $('#submit_top_filters').hide();
        }
    }
</script>
<script src="../script/planner_funcs.js"></script>
<?php include('../includes/footer.php'); ?>