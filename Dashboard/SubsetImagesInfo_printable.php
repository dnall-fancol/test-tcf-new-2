<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$load_images = false;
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
    $subsets = $subsetsTable->fetchByComponent($component, null, true);
    $images = CardImagesNoZ::getImageStatusDisplay($subset);
    $load_images = true;
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
}

$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Subset Image View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <style type="text/css">
            .green_color_text { background-color: #e2fbdb !important; }
            .show_annotations_on_click:hover { cursor: pointer; }
            .anno_details_pu { display: block; margin-bottom: 10px !important; }
            h5 { padding-top: 0px; padding-bottom: 0px; }
            #info_wrap { margin-left: 25px; }

            html, body { background: white none; table-layout: auto; }
            #printable_ th { font-size: 10px; padding-top: 4px; padding-bottom: 4px; }
            #printable_ .inner_header_row { font-size: 10px; padding-top: 4px; padding-bottom: 4px; font-weight: 600; background-color: ##EFEFEF; }
            .b_cps { display: inline; margin-left: 20px; }
            h2 { font-size: 12px; margin-top: 5px; margin-bottom: 5px; }
            #printable_ { border-collapse:collapse !important; }
            #printable_ td { padding: 1px 5px; }
        </style>
	</head>
<body>
    <h5>
        Image View - Rex
        <span id="info_wrap"><?php echo "{$project['code']} :: {$subset['name']}"; ?></span>
    </h5>
    <?php if($load_images) { ?>
    <table id="printable_">
        <thead>
            <th>Image</th>
            <th>Image Status</th>
            <th>Last Retouch Date</th>
            <th>Cropster Status</th>
            <th>Source Subset</th>
            <th>Source Image Name</th>
            <th>Source Image Status</th>
            <th>Source CP Status</th>
        </thead>
        <tbody>
        <?php
        while($image_ = mysql_fetch_assoc($images)) {
            $image = new CardImagesNoZ($image_);
            $image->build_dependent($project['code']);
            $image->get_cropster_status();

            $source_subset = $image->get_source_subset_name();
            $source_subset_short = substr($source_subset, 0, 20);
            $class = '';
            $show_annos_on_click = '';
            $show_annos_info = '';

            if($image->source_production_status == 'Approved')
                $class .= ' green_color_text';

            $status_col = "{$image->source_rex_status}";

            if($image->source_production_status == 'Pending Revised Composition'
                && $image->is_pickup && $image->pickup_image_obj) {
                $show_annos_on_click .= ' show_annotations_on_click';
                $show_annos_info .= " cpsinfo_{$image->pickup_image_obj->card_panel_id}_{$image->pickup_image_obj->card_panel_side}";
            }

            if(!empty($image->source_received_date_str)) {
                $status_col .= " {$image->source_received_date_str}";
            }

            echo "<tr>
                      <td><b>{$image->image_name}</b></td>
                      <td>".$image->get_received_status_and_date()."</td>
                      <td>{$image->last_retouching_date_str}</td>
                      <td>{$image->cropster_status_str}</td>
                      <td class='source_subset{$class}'>{$source_subset}</td>
                      <td class='source_image_name{$class}'>{$image->pickup_image}</td>
                      <td class='{$class}'>{$status_col}</td>
                      <td id='{$show_annos_info}' class='{$class}{$show_annos_on_click}'>{$image->source_production_status}</td>
                  </tr>";
        }
        ?>
        </tbody>
    </table>
    <?php } ?>
<script type="text/javascript">
    $(document).ready(function() {
        $('#printable_').tablesorter();
    });
</script>
</body>
</html>