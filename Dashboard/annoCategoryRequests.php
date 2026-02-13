<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../ProofReviewCenter/class.CardPanelSideAnnotation.php');
require_once('../ProofReviewCenter/class.CardPanelSideAnnotationCategory.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$cardsTable = new Cards();

$categories = CardPanelSideAnnotationCategory::fetch_all();

$load = false;
$link_id_root = 0;
$link_id_disp = '';
$components = array();
$subsets = array();
$total_cropping_requests_subset = 0;

if(isset($_GET['anno_cat_name']))
    $anno_cat_name = trim($_GET['anno_cat_name']);
else
    $anno_cat_name = 'Cropping';

if(isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $load = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
} else if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    if($project) {
        $load = true;
        $link_id_disp = 'project_id';
        $link_id_root = $project['id'];
    }
}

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
            #rex_image_view_printable_csv, .quick_view_printable { margin-left: 25px; position: absolute; top: 20px; right: 15px; }
            #rex_image_view_printable_csv:hover, .quick_view_printable:hover { cursor:pointer; }
            .quick_view_printable { right: 50px; }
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
            .totals_row td { background-color: #d0e1fe; }
            #component_select_label_wrap, #component_select, #subset_select_label_wrap, #subset_select { display: none; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>
            Annotation Category Requests
            <?php include_once('_project_picker_selects_display_helper.php'); ?>
            <b style='margin-left: 25px;'>Categtory:</b>
            <select id="anno_cat_select">
            <?php
            foreach($categories as $category_) {

                if($category_->name == $anno_cat_name)
                    $selected = " selected='selected' ";
                else
                    $selected = '';

                echo "<option {$selected} value='{$category_->name}'>{$category_->name}</option>";
            }
            ?>
            </select>
        </h5>
        <?php if($load) { ?>
        <span id="right_top_menu">
            <img class='quick_view_printable' src='../images/print.png' title='View Printable' id='quickprintable__main_table'/>
            <img id='rex_image_view_printable_csv' src='../images/blue-down-arrow.png' title='Export'/>
        </span>
        <table id="main_table">
            <thead>
                <tr>
                    <th>Subset</th>
                    <th>CPS</th>
                    <th>Num Annos</th>
                    <th>Annotations</th>
                </tr>
            </thead>
            <tbody>
            <?php
            if($link_id_disp == 'subset_id') {
                $where = "ca.subset_id = {$subset['id']}";
            } else {
                $where = "
                    pr.id = {$project['id']}
                ";
            }

            $res_with_cats = mysql_query("
                SELECT
                    CONCAT(ca.topps_card_id, sp.panel_code, psp.card_panel_side) cps_disp,
                    COUNT(pspa.id) num_requests,
                    group_concat(pspa.id separator ',') annotation_ids_comma,
                    su.name subset_name
                FROM projects pr
                INNER JOIN components co ON pr.id = co.project_id
                INNER JOIN subsets su ON co.id = su.component_id
                INNER JOIN cards ca ON su.id = ca.subset_id
                INNER JOIN card_panels cp ON ca.id = cp.card_id
                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                INNER JOIN proof_set_pages psp ON cp.id = psp.card_panel_id
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                INNER JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id
                INNER JOIN proof_set_page_annotation_categories pspac ON pspa.category_id = pspac.id
                WHERE
                    {$where}
                    AND ca.active = 1
                    AND psp.is_blank = 0
                    AND ps.licensor_num = 0
                    AND pspac.name = '{$anno_cat_name}'
                    AND ps.date_published!='0000-00-00 00:00:00'
                GROUP BY cp.id
                ORDER BY su.name, CONCAT(ca.topps_card_id, sp.panel_code, psp.card_panel_side), COUNT(pspa.id)
            ");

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
                        <td>{$row_with_cats['subset_name']}</td>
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
                        <td></td>
                        <td>{$total_cropping_requests_subset}</td>
                        <td></td>
                    </tr>
                ";
            }
            ?>
            </tbody>
        </table>
        <?php
        if($total_cropping_requests_subset == 0) {
            echo "<li>No {$anno_cat_name} requests found.</li>";
        }
        }
        ?>
    </div>
</div>
<script type="text/javascript">
    function filter_page(project_id, anno_cat_name) {
        if(!project_id) return;
        anno_cat_name = anno_cat_name || null;

        $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
        var loc = "annoCategoryRequests.php?project_id="+project_id;

        if(anno_cat_name)
            loc += "&anno_cat_name="+anno_cat_name;

        window.location = loc;
    }

    $('#project_select').change(function() {
        var id_ = $(this).val();

        if(id_) {
            filter_page(id_, $('#anno_cat_select').val());
        }
    });

    $('#anno_cat_select').change(function() {
        filter_page($('#project_select').val(), $('#anno_cat_select').val());
    });

    <?php if($load) { ?>
        $('#rex_image_view_printable_csv').click(function() {
            $('#main_table_length select option[value=99999]').attr('selected', 'selected');
            $('#main_table_length select').change();

            table_to_csv($('#main_table'), "<?php echo $link_id_root; ?>", "AnnoCategoryRequestsOutput", "<?php echo $link_id_disp; ?>");
        });
    <?php } ?>
</script>
<script src="../script/project_picker_selects.js"></script>
<script src="../script/subset_info_shared.js"></script>
 <script src="../script/quick_view_printable.js"></script>
<?php include('../includes/footer.php'); ?>
