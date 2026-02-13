<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$project = null;
$cards = null;

if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $cards = mysql_query("SELECT
                              ca.topps_card_id,
                              su.id AS subset_id,
                              su.name AS subset_name
                          FROM projects pr
                          INNER JOIN components co ON pr.id = co.project_id
                          INNER JOIN subsets su ON co.id = su.component_id
                          INNER JOIN cards ca ON su.id = ca.subset_id
                                              AND ca.active=1
                          INNER JOIN card_panels cp ON ca.id = cp.card_id
                          INNER JOIN proof_set_pages psp ON cp.id = psp.card_panel_id
                                                         AND psp.is_blank=0
                          INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                   AND ps.licensor_num=0
                                                   AND ps.date_published!='0000-00-00 00:00:00'
                          WHERE
                              pr.id={$project['id']}
                          GROUP BY ca.id");

    $num_cards = mysql_num_rows($cards);
}

$projects = $projectsTable->fetchActive('code ASC');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Composed In Project</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <style type="text/css">
            .green_color_text { background-color: #e2fbdb !important; }
            #rex_image_view_printable_csv { margin-left: 15px; }
            #rex_image_view_printable_csv:hover { cursor:pointer; }
            #main_table_length, #main_table_paginate, #main_table_info { display: none; }
            #main_table_filter { margin-bottom: 10px; }
            #top_nav { width: 974px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5 style='display: inline;'>Composed In Project</h5>

        <div style='display: inline;'>
            <?php
                echo "<select style='margin-left: 25px;' id='project_select'>";
                echo "<option value=''>Projects</option>";
                foreach($projects as $project_sel) {
                    $sel = '';

                    if($project && $project_sel['id'] == $project['id'])
                        $sel = "selected='selected'";

                    echo "<option {$sel} value='{$project_sel['id']}'>{$project_sel['code']}</option>";
                }
                echo "</select>";
            ?>
            <?php if($project) echo "<b style='margin-left: 25px;'>Project:</b> {$project['name']} <b style='margin-left: 25px;'>Cards Composed:</b> {$num_cards}"; ?>
        </div>

        <?php if($project) { ?>
        <span id="right_top_menu">
            <!--<img id='rex_image_view_printable_csv' src='../images/blue-down-arrow.png' title='Export to csv'/>-->
        </span>
        <table id="main_table">
            <thead>
                <th>Card</th>
                <th>Subset</th>
            </thead>
            <tbody>
            <?php
            while($card = mysql_fetch_assoc($cards)) {
                echo "<tr>
                          <td><b>{$card['topps_card_id']}</b></td>
                          <td>{$card['subset_name']}</td>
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
        <?php if($project) { ?>
            $('#main_table').dataTable({
                "aaSorting": [[0,'asc']],
                "iDisplayLength": 999999,
                "aoColumns": [
                    null,
                    null
                ],
                "bAutoWidth": false,
                "oLanguage": {
                "sLengthMenu": 'Display <select>'+
                    '<option value="99999">All</option>'+
                    '<option value="20">20</option>'+
                    '<option value="60">60</option>'+
                    '<option selected="selected" value="999999">999999</option>'+
                    '</select> records'
                }
            });
        <?php } ?>
    });

    $('#project_select').change(function() {
        $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
        var val = $(this).val();

        if(val)
            window.location = "showComposedInProject.php?project_id="+val;
    });

    <?php if($project) { ?>
        /*$('#rex_image_view_printable_csv').click(function() {
            $('#main_table_length select option[value=99999]').attr('selected', 'selected');
            $('#main_table_length select').change();

            table_to_csv($('#main_table'), "", "ImageOutput", "");
        });*/
    <?php } ?>
</script>
<?php include('../includes/footer.php'); ?>