<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsClass = new Projects();
$projects = $projectsClass->fetchActiveAndNotShipped('code ASC');
$sourceProjects = $projectsClass->fetchAllProjects('code ASC');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Pickup Frames</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../script/frame_helper.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            #content { width: 96.5%; padding-right: 14px; }
            select { font-size: 12px; font-family: Arial; }
            #projects { margin-left: 25px; }
            #frames_table { display: none; }
            table thead tr th { padding: 5px 7px; }
            #frames_table {
                width: auto;
                height: auto;
                margin-top: 25px;
            }
            #copy_frames_button {
                display: none;
                padding: 4px 7px;
            }
            #copy_frames_button:hover { text-decoration: none; }
            .new_frame_name_col { display: none; }
            #error_list { margin-top: 15px; }
            #error_list li { color: red; }
            #target_projects { margin-left: 20px; }
            #completed_links { display: block; margin-top: 15px; }
            #completed_links a { margin-right: 20px; }
            #pickup_panel_options_wrap { margin-bottom: 15px; display: none; }
            .pu_inv_wrap { display: block; clear: both; margin-top: 10px; margin-bottom: 10px; }
            .pu_main_wrap { margin-top: 10px; }
            .copy_to { margin-right: 10px; margin-left: 10px; }
        </style>

        <script type="text/javascript" src="../script/jquery.zclip.min.js"></script>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Pickup Frames</h5>
        <select id="projects">
            <option value=''>Source Project</option>
            <?php
            foreach($sourceProjects as $project) {
                echo "<option value='{$project['code']}'>{$project['code']}</option>";
            }
            ?>
        </select>

        <select id="target_projects">
            <option value=''>Target Project</option>
            <?php
            foreach($projects as $project) {
                echo "<option value='{$project['code']}'>{$project['code']}</option>";
            }
            ?>
        </select>

        <table id="frames_table">
            <thead>
                <tr>
                    <th>Source Frames</th>
                    <th>Sel</th>
                    <!--<th class="new_frame_name_col">Target Project</th>-->
                </tr>
            </thead>
            <tbody></tbody>
        </table>

        <div id="pickup_panel_options_wrap">
            <input type="checkbox" checked="checked" id="pickup_panel_options"/>
            Pickup panel options
        </div>

        <a id="copy_frames_button" class="button2" href="javascript:;">Copy</a>
        <div id="status_report">
            <ul id="error_list"></ul>
        </div>
    </div>
</div>
<script type="text/javascript">
    var frames_table = null;
    var frames_tbody = null;
    var copy_frames_button = null;
    var projects = <?php echo json_encode($sourceProjects->toArray()); ?>;
    var selected_project = null;
    //var target_project_select = null;
    var last_project_selected = null;

    $(document).ready(function() {
        frames_table = $('#frames_table');
        frames_tbody = frames_table.find('tbody');
        copy_frames_button = $('#copy_frames_button');

        /*target_project_select = $("<select class='target_project_select'/>");

        $.each(projects, function() {
            target_project_select.append('<option value="'+this.code+'">'+this.code+'</option>');
        });*/
    });

    /*$('.target_project_select').live('change', function() {
        last_project_selected = $(this).val();
    });*/

    $('#projects').change(function() {
        selected_project = $(this).val();

        if(!selected_project) return;

        var target_project_code = $('#target_projects').val();
        if(!target_project_code) return;

        frames_table.hide();
        copy_frames_button.hide();
        $('#pickup_panel_options_wrap').hide();
        get_project_frames(selected_project);
    });

    $('#target_projects').change(function() {
        $('#projects').trigger('change');
    });

    function display_frames(frames) {
        frames_tbody.empty();
        var select_chk = $('<input type="checkbox" class="frame_chk"/>');
        var select_w_wrap = $('<td/>').append(select_chk);

        $.each(frames, function() {
            var tr = $('<tr class="frame_tr_wrap"></tr>')
                .append('<td class="old_frame_name_col">'+this.name+'</td>')
                .append(select_w_wrap.clone());
                //.append('<td class="new_frame_name_col"></td>');

            frames_tbody.append(tr);
        });
        frames_table.show();
        copy_frames_button.show();
        $('#pickup_panel_options_wrap').show();
    }

    function is_valid_project_frame(first_six) {
        var found_project = false;

        $.each(projects, function() {
            if(this.code.toUpperCase() == first_six.toUpperCase()) {
                found_project = true;
                return false;
            }
        });

        return found_project;
    }

    function first_six_characters(new_frame_name) {
        return new_frame_name.substring(0, 6);
    }

    $('#copy_frames_button').click(function() {
        var selected = $('.frame_chk:visible:checked');
        var error_list = $('#error_list');
        error_list.empty();

        if(selected.length == 0) {
            alert('Please select the frames you want to pick up.');
            return;
        }

        $('#copy_frames_button').hide();
        $('#pickup_panel_options_wrap').hide();

        var frames_ = [];
        var errors = [];
        var new_frame_names = [];

        var target_project_code = $('#target_projects').val();

        selected.each(function() {
            var frame_wrap = $(this).closest('.frame_tr_wrap');
            var frame_ = {};
            frame_.name_old = frame_wrap.find('.old_frame_name_col').text();
            frame_.name_new = frame_.name_old;
            frame_.project_code_new = target_project_code;
            frame_.project_code_old = selected_project;

            if($.inArray(frame_.name_new, new_frame_names) != -1)
                errors.push(frame_.name_new+' - New frames cannot have the same name.');

            $.ajax({
                type: "POST",
                url: "../includes/class.FrameHelper.php",
                data: "api_req=1&get_project_frames="+frame_.project_code_new,
                dataType: "json",
                cache: true,
                async: false,
                success: function(r) {
                    $.each(r, function() {
                        if(this.name == frame_.name_new) {
                            errors.push(frame_.name_new+' - Frame already exists in target project. It cannot be copied again.');
                        }
                    });
                }
            });

            new_frame_names.push(frame_.name_new);

            frames_.push(frame_);
        });

        if(errors.length > 0) {
            $.each(errors, function() {
                error_list.append('<li>'+this+'</li>');
            });
            $('#copy_frames_button').show();
            $('#pickup_panel_options_wrap').show();
            return;
        }

        var frames_url = encodeURIComponent(JSON.stringify(frames_));

        if($('#pickup_panel_options').is(':checked'))
            var pu_panel_options = "&pickup_panel_options=1";
        else
            var pu_panel_options = '';

        $.ajax({
            type: "POST",
            url: "../includes/class.FrameHelper.php",
            data: "api_req=1"+pu_panel_options+"&pickup_frames="+frames_url,
            dataType: "json",
            success: function(r) {
                //console.log(r); return;
                if(r.error && r.error == 1) {
                    $.each(r.errors, function() {
                        error_list.append('<li>'+this+'</li>');
                    });
                    $('#copy_frames_button').show();
                    $('#pickup_panel_options_wrap').show();
                    return;
                } else {
                    //console.log(r);
                    var results = $('<div id="status_report"></div>');
                    var results_list = $('<ul id="results_list"></ul>');
                    results_list.append('<li>The following frames have been created</li>');
                    $.each(r.copied_frames, function() {
                        results_list.append('<li>'+this+'</li>');
                    });
                    results.append(results_list);
                    var showing_pu_groups = 0;

                    if(r.pickup_options && r.pickup_options.length > 0) {
                        var pu_opt_wrap = $('<div class="pu_main_wrap"/>');
                        pu_opt_wrap.append('<b>Set pickup panel options</b> <br/>');

                        $.each(r.pickup_options, function() {
                            var that_pickup_opt = this;
                            var single_pu_wrap = $("<div class='pu_inv_wrap' id='subset_panel_with_orig_id_"+this.subset_panels_with_original_frame.id+"'/>");

                            var panel_complete_nm = this.subset_panels_with_original_frame.project_code + '-' + this.subset_panels_with_original_frame.subset_name + '-' + this.subset_panels_with_original_frame.panel_code;
                            single_pu_wrap.append(panel_complete_nm);

                            var sub_panels_in_project_select = $('<select />');
                            var panels_to_show = 0;
                            sub_panels_in_project_select.append('<option value="0"></option>');
                            $.each(r.subset_panels_in_new_project, function() {
                                if(that_pickup_opt.subset_panels_with_original_frame.id != this.subset_panel_id) {
                                    sub_panels_in_project_select.append('<option value="'+this.subset_panel_id+'">'+this.project_code+'-'+this.subset_name+'-'+this.panel_code+'</option>');
                                    panels_to_show++;
                                }
                            });

                            single_pu_wrap.append(' <b class="copy_to">Copy panel options to &raquo;</b> ');
                            single_pu_wrap.append(sub_panels_in_project_select);

                            if(panels_to_show > 0) {
                                pu_opt_wrap.append(single_pu_wrap);
                                showing_pu_groups++;
                            }
                        });

                        if(showing_pu_groups > 0)
                            results.append(pu_opt_wrap);
                    }

                    if(showing_pu_groups > 0)
                        results.append('<a href="javascript:;" id="copy_panel_options">Copy panel options</a>');

                    results.append('<div id="completed_links"><a href="pickupFrames.php">Pickup More Frames</a><a href="#" onclick="window.close();return false;"">Close this window</a></div>');
                    $('#main_content').empty().append(results);
                }
            }
        });
    });

    $('#copy_panel_options').live('click', function() {
        var options_pickup_map = [];
        $('.pu_inv_wrap').each(function() {
            var that = $(this);
            var source_panel_id = that.attr('id').split('_').pop();
            var target_panel_id = that.find('select').val();

            if(target_panel_id) {
                options_pickup_map.push({
                    'source': source_panel_id,
                    'target': target_panel_id
                });
            }
        });

        if(options_pickup_map.length > 0) {
            $('.pu_main_wrap').empty();
            var options_map_ = encodeURIComponent(JSON.stringify(options_pickup_map));
            //console.log(options_pickup_map); return;

            $.ajax({
                type: "POST",
                url: "pickupSubsetPanelOptions.php",
                data: "pickup_panel_options="+options_map_,
                dataType: "text",
                success: function(r) {
                    //console.log(r);
                }
            });
        }

        $(this).hide();
    });

    /*$('.frame_chk').live('click', function() {
        var that_chk = $(this);
        $('.new_frame_name_col').show();
        var new_frame_name_td_wrap = that_chk.closest('.frame_tr_wrap').find('.new_frame_name_col');

        if(that_chk.is(':checked')) {
            var targ_proj = target_project_select.clone();
            new_frame_name_td_wrap.append(targ_proj);
            if(last_project_selected !== null) {
                targ_proj.val(last_project_selected);
            }
        } else {
            new_frame_name_td_wrap.empty();
        }
    });*/
</script>
<?php include('../includes/footer.php'); ?>