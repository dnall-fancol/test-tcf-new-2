<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.LicensorSchedule.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$load_project = false;
$subsets = array();

if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $load_project = true;
    $subsets = $subsetsTable->fetchByProject($project->id);
}

$projects = $projectsTable->fetchActiveAndNotShipped('code ASC');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Licensor Status</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            #content { width: 96.5%; padding-right: 14px; }
            .licensorSchedHistory { width: 13px; }
            .licensorSchedHistory:hover { cursor: pointer; }
            select { font-size: 12px; font-family: Arial; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Licensor Status
            <span id="project_info_holder">
                <b>Project:</b>
                <select id="project_select">
                <option value="0">Project</option>
                <?php
                foreach($projects as $project_) {
                    if(isset($project) && $project_['id'] == $project['id'])
                        $selected = " selected='selected' ";
                    else
                        $selected = '';

                    echo "<option {$selected} value='{$project_['id']}'>{$project_['code']}</option>";
                }
                ?>
                </select>
            </span>
        </h5>
        <?php if($load_project) { ?>
        <span id="right_top_menu">

        </span>
        <table id="main_table">
            <thead>
                <th>Image</th>
                <th>FR Status</th>
                <th>BK Status</th>
            </thead>
            <tbody>
            <?php
            foreach($subsets as $subset) {
                $licensor_schedule_f = LicensorSchedule::find($subset['id'], 'F');
                $licensor_schedule_b = LicensorSchedule::find($subset['id'], 'B');

                echo "<tr>
                          <td>{$subset->name}</td>
                          <td id='licensorschedule_{$licensor_schedule_f->subset_id}_{$licensor_schedule_f->side}'>
                              {$licensor_schedule_f->status_select_box}
                              <img class='licensorSchedHistory' src='../images/info_grey.png'/>
                          </td>
                          <td id='licensorschedule_{$licensor_schedule_b->subset_id}_{$licensor_schedule_b->side}'>
                              {$licensor_schedule_b->status_select_box}
                              <img class='licensorSchedHistory' src='../images/info_grey.png'/>
                          </td>
                      </tr>";
            }
            ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        <?php if($load_project) { ?>
            $('#main_table').dataTable({
                "aaSorting": [[0,'asc']],
                "iDisplayLength": 99999,
                "bAutoWidth": false,
                "oLanguage": {
                    "sLengthMenu": 'Display <select>'+
                        '<option selected="selected" value="99999">All</option>'+
                        '<option value="20">20</option>'+
                        '<option value="60">60</option>'+
                        '<option value="100">100</option>'+
                        '</select> records'
                }
            });
        <?php } ?>
    });

    $('#project_select').change(function() {
        window.location = "ToppsLicensorsSchedule.php?project_id="+$(this).val();
    });

    $('.licensorSchedStatus').change(function() {
        var info_arr = $(this).parent().attr('id').split('_');
        var subset_id = info_arr[1];
        var side = info_arr[2];

        $.ajax({
            type: "POST",
            url: "../includes/class.LicensorSchedule.php",
            data: "ajax_req=1&update_licensor_status="+$(this).val()+"&subset_id="+subset_id+"&side="+side,
            dataType: "html",
            success: function(msg) {

            }
        });
    });

    $('.licensorSchedHistory').click(function() {
        var info_arr = $(this).parent().attr('id').split('_');
        var subset_id = info_arr[1];
        var side = info_arr[2];

        $.ajax({
            type: "POST",
            url: "../includes/class.LicensorSchedule.php",
            data: "ajax_req=1&get_licensor_status_history="+$(this).val()+"&subset_id="+subset_id+"&side="+side,
            dataType: "json",
            success: function(msg) {
                var popup_html = $('<div/>');
                var table_html = $('<table/>')
                        .append('<thead><tr><th>Date</th><th>User</th><th>Status</th></tr></thead>');
                var table_body_html = $('<tbody/>');
                var num_history = 0;

                $.each(msg, function() {
                    table_body_html.append('<tr class="licensor_history_record"><td>'+this.dt_updated_str+'</td><td>'+this.user.username+'</td><td style="background-color: '+this.status_display_info['color']+';">'+this.status_display_short_w_tooltip+'</td></tr>');
                    num_history++;
                });

                table_html.append(table_body_html);
                popup_html.append($('<div/>').append(table_html));

                if(!num_history)
                    popup_html.append('No history available for this subset side.');

                $.fancybox(
                    popup_html.html(),
                    {
                        'autoDimensions'	: false,
                        'width'         	: 400,
                        'height'        	: 400
                    }
                );
            }
        });
    });
</script>
<?php include('../includes/footer.php'); ?>