<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../ProofReviewCenter/class.CardPanelSideAnnotation.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$cardsTable = new Cards();
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = false;
$link_id_root = 0;
$link_id_disp = '';

if(isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $components = $componentsTable->fetchByProject($project['id']);
    $subsets = $subsetsTable->fetchByComponent($component);
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
} else if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = true;
}

if(isset($_GET['side']))
    $side = $_GET['side'];
else
    $side = 'F';

$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Cropping Requests</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            .image_warning_wrap { position: absolute; right: 250px; top: 25px; }
            .image_warning_wrap img { width: 18px; }
            .green_color_text { background-color: #e2fbdb !important; }
            #rex_image_view_printable_csv { margin-left: 15px; position: absolute; top: 20px; right: 15px; }
            #rex_image_view_printable_csv:hover { cursor:pointer; }
            .show_annotations_on_click:hover { cursor: pointer; }
            .anno_details_pu { display: block; margin-bottom: 10px !important; }
            #content { width: 96%; padding-right: 20px; }
            #main_table_length, #main_table_info, #main_table_paginate { display: none; }
            #main_table_filter { margin-bottom: 10px; }
            .red { font-weight: 900; color: red; }
            #right_top_menu { margin-top: 10px; margin-bottom: 10px; }
            #project_info_holder select {
                margin-left: 4px;
                margin-right: 13px;
            }
            #project_info_holder { margin-left: 0px !important; }
            .totals_row td { background-color: #d0e1fe; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5 style="display: block; clear: both; margin-bottom: 15px;">Cropping Requests</h5>
        <?php include_once('_project_picker_selects_display_helper.php'); ?>
        <b>Side:</b>
        <select id='side_select'>
            <option <?php if($side == 'B') echo "selected='selected'"; ?> value="B">B</option>
            <option <?php if($side == 'F') echo "selected='selected'"; ?> value="F">F</option>
        </select>
        <?php if($load_subset) { ?>
        <span id="right_top_menu">
            <img id='rex_image_view_printable_csv' src='../images/blue-down-arrow.png' title='Export to csv'/>
        </span>
        <table id="main_table">
            <thead>
                <tr>
                    <th>CPS</th>
                    <th>Num Requests</th>
                    <th>Request Annotations</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $res_with_cats = mysql_query("
                SELECT
                    CONCAT(ca.topps_card_id, sp.panel_code, psp.card_panel_side) cps_disp,
                    COUNT(pspa.id) num_requests,
                    group_concat(pspa.id separator ',') annotation_ids_comma
                FROM cards ca
                INNER JOIN card_panels cp ON ca.id = cp.card_id
                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                INNER JOIN proof_set_pages psp ON cp.id = psp.card_panel_id
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                INNER JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                INNER JOIN proof_set_page_annotation_categories pspac ON pspa.category_id = pspac.id
                WHERE
                    ca.subset_id = {$subset['id']}
                    AND ca.active = 1
                    AND psp.is_blank = 0
                    AND psp.card_panel_side = '{$side}'
                    AND ps.licensor_num = 0
                    AND pspac.name = 'Cropping'
                    AND ps.date_published!='0000-00-00 00:00:00'
                GROUP BY cp.id
            ");

            $total_cropping_requests_subset = 0;

            while($row_with_cats = mysql_fetch_assoc($res_with_cats)) {
                $annotation_ids = explode(',', $row_with_cats['annotation_ids_comma']);
                $anno_strings = '';
                $total_cropping_requests_subset += $row_with_cats['num_requests'];
                
                foreach($annotation_ids as $anno_id) {
                    $anno_id = trim($anno_id);
                    $anno_o = CardPanelSideAnnotation::get_annotation($anno_id);
                    $anno_strings .= "<li>{$anno_o->annotation_with_details}</li>";
                }

                echo "
                    <tr>
                        <td>{$row_with_cats['cps_disp']}</td>
                        <td>{$row_with_cats['num_requests']}</td>
                        <td><ul>{$anno_strings}</ul></td>
                    </tr>
                ";
            }

            if($total_cropping_requests_subset) {
                echo "
                    <tr class='totals_row'>
                        <td>TOTALS</td>
                        <td>{$total_cropping_requests_subset}</td>
                        <td></td>
                    </tr>
                ";
            }
            ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        <?php if($load_subset) { ?>
            $('#main_table').dataTable({
                "aaSorting": [[0,'asc']],
                "iDisplayLength": 99999,
                "aoColumns": [
                    null,
                    null,
                    null
                ],
                "bAutoWidth": false,
                "oLanguage": {
                "sLengthMenu": 'Display <select>'+
                    '<option value="99999">All</option>'+
                    '<option value="20">20</option>'+
                    '<option value="60">60</option>'+
                    '<option selected="selected" value="100">100</option>'+
                    '</select> records',
                    "sEmptyTable": "No cropping requests found for this group."
                }
            });
        <?php } ?>
        <?php if($preload_component) { ?>
            $('#project_select').change();
        <?php } ?>
    });

    $('#subset_select').change(function() {
        var subset_id_ = $(this).val();

        if(subset_id_) {
            $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
            window.location = "croppingRequests.php?subset_id="+subset_id_+"&side=<?php echo $side; ?>";
        }
    });

    $('#side_select').change(function() {
        var sub_sel = $('#subset_select');
        var sub_sel_val = sub_sel.val();
        if(sub_sel_val) {
            $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
            window.location = "croppingRequests.php?subset_id="+sub_sel_val+"&side="+$(this).val();
        }
    });

    <?php if($load_subset) { ?>
        $('#rex_image_view_printable_csv').click(function() {
            $('#main_table_length select option[value=99999]').attr('selected', 'selected');
            $('#main_table_length select').change();

            table_to_csv($('#main_table'), "<?php echo $link_id_root; ?>", "CroppingRequestsOutput", "<?php echo $link_id_disp; ?>");
        });
    <?php } ?>
</script>
<script src="../script/project_picker_selects.js"></script>
<script src="../script/subset_info_shared.js"></script>
<?php include('../includes/footer.php'); ?>
