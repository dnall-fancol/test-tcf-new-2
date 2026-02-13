<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.LicensorFinishedCards.php');

$projectsTable = new Projects();
$download_on_load = false;

if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    if($project) {
        $load_project = true;
        if(isset($_REQUEST['download_on_load']) && !empty($_REQUEST['download_on_load']))
            $download_on_load = true;
    }
} else {
    $load_project = false;
}

$projects = $projectsTable->fetchActiveAndNotShipped('code ASC');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Licensor Finished Cards</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            #content { width: 96.5%; padding-right: 14px; }
            select { font-size: 12px; font-family: Arial; }
            #main_table_length, #main_table_info, #main_table_paginate { display: none; }
            #main_table_filter { margin-bottom: 10px; }
            #export_to_excel { margin-left: 10px; float: right; margin-right: 10px; }
            #export_to_excel:hover { cursor: pointer; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Estate-Licensor Sample Listing
            <span id="project_info_holder">
                <b>Project:</b>
                <select id="project_select">
                <option value="0">Project</option>
                <?php
                foreach($projects as $project_) {
                    if($project_['id'] == $project['id'])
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
            <img id='export_to_excel' src='../images/blue-down-arrow.png' title='Export to Excel'/>
        </span>
        <table id="main_table">
            <thead>
                <th>Player</th>
                <th>Card ID</th>
                <th>Card #</th>
                <th>Subset</th>
                <th># Cards</th>
            </thead>
            <tbody>
            <?php
                $instances = array();

                $instances[] = new LFCBabeRuth($project);
                $instances[] = new LFCBaseRelic($project);
                $instances[] = new LFCHallOfFame($project);
                $instances[] = new LFCHankAaron($project);
                $instances[] = new LFCNumOfBase($project);
                $instances[] = new LFCOlympics($project);

                $licensor_finished_cards = LicensorFinishedCards::group_instances($instances);

                foreach($licensor_finished_cards as $finished) {
                    if(!$finished['number_cards']) continue;

                    echo "<tr>
                             <td>{$finished['first_name']} {$finished['last_name']}</td>
                             <td>{$finished['topps_card_id']}</td>
                             <td>{$finished['card_number']}</td>
                             <td>{$finished['subset_name']}</td>
                             <td>{$finished['number_cards']}</td>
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
                "aaSorting": [[0,'asc'], [1,'asc'], [2,'asc'], [3,'asc'], [4,'asc']],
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

            <?php
            if($download_on_load) {
                echo "$('#export_to_excel').trigger('click');";
            }
            ?>
        <?php } ?>
    });

    $('#project_select').change(function() {
        window.location = "LicensorFinishedCards.php?project_id="+$(this).val();
    });

    <?php if($load_project) { ?>
    $('#export_to_excel').click(function() {
        var table_exp = $('#main_table').clone();
        table_exp.find('.tableFloatingHeader').remove();
        table_to_excel(table_exp, <?php echo $project['id']; ?>, "LicensorFinishedCards", "project_id");
    });
    <?php } ?>
</script>
<?php include('../includes/footer.php'); ?>