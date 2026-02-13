<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.SubsetImages.php');

$projectsClass = new Projects();
$componentsClass = new Components();
$subsetsClass = new Subsets();
$subsetPanelsClass = new SubsetPanels();
$subsetImagesClass = new SubsetImages();

if(!isset($_REQUEST['project_id']) || empty($_REQUEST['project_id']))
    die("No project provided.");

$project = $projectsClass->fetchById($_REQUEST['project_id']);
$components = $componentsClass->fetchByProject($project, 'name');

$project_tree = $project->toArray();

foreach($components as $component) {
    $component_array = $component->toArray();
    $subsets = $subsetsClass->fetchByComponent($component, 'name');
    foreach($subsets as $subset) {
        $subset_array = $subset->toArray();
        $subset_panels = $subsetPanelsClass->fetchPanelsBySubsetId($subset->id, 'panel_code');
        foreach($subset_panels as $subset_panel) {
            $subset_panel_array = $subset_panel->toArray();
            $subset_images = $subsetImagesClass->fetchBySubsetPanelId($subset_panel->id);
            foreach($subset_images as $subset_image) {
                $subset_image_array = $subset_image->toArray();
                $subset_panel_array['subset_images'][] = $subset_image_array;
            }
            $subset_array['subset_panels'][] = $subset_panel_array;
        }
        $component_array['subsets'][] = $subset_array;
    }
    $project_tree['components'][] = $component_array;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Project Structure</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles_no_tables.css"/>
        <script type='text/javascript' src='https://www.google.com/jsapi'></script>
        <style type="text/css">
            #contatiner {
                width: 100%;
            }
            #content {
                padding-left: 0px;
                padding-right: 0px;
                width: 100%;
            }
            #main_content {
                width: 98%;
            }
            #tree_viewer {
                overflow-x: auto;
            }
        </style>
	</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <div id="content">
        <div id="main_content">
            <div id="tree_viewer"></div>
        </div>
    </div>
<script type="text/javascript">
    var data, rows;
    var project_tree = <?php echo json_encode($project_tree); ?>;

    function t() {

    }

    google.load('visualization', '1', {packages:['orgchart']});
    google.setOnLoadCallback(t);

    $(document).ready(function() {
        parse_tree();
    });

    function parse_tree() {
        data = new google.visualization.DataTable();
        data.addColumn('string', 'Name');
        data.addColumn('string', 'Manager');
        data.addColumn('string', 'ToolTip');
        rows = '';

        show_project(project_tree);

        rows = '['+rows.substring(0, rows.length-1)+']';
        var rows_arr = eval(rows);
        data.addRows(rows_arr);

        var chart = new google.visualization.OrgChart(document.getElementById('tree_viewer'));
        chart.draw(data, {allowHtml:true});
    }

    function show_project(project) {
        rows += "[{v:'project_"+project.id+"', f:'"+project.code+"'}, '', 'Project'],";
        if(!project.components) return true;
        $.each(project.components, function() {
            var component = this;
            rows += "[{v:'component_"+component.id+"', f:'"+component.name+"'}, 'project_"+project.id+"', 'Component'],";
            if(!component.subsets) return true;
            $.each(component.subsets, function() {
                var subset = this;
                rows += "[{v:'subset_"+subset.id+"', f:'"+subset.name+"'}, 'component_"+component.id+"', 'Subset'],";
                if(!subset.subset_panels) return true;
                $.each(subset.subset_panels, function() {
                    var subset_panel = this;
                    rows += "[{v:'subset_panel_"+subset_panel.id+"', f:'"+subset_panel.panel_code+"'}, 'subset_"+subset.id+"', 'Panel'],";
                    if(!subset_panel.subset_images) return true;
                    $.each(subset_panel.subset_images, function() {
                        var subset_image = this;
                        rows += "[{v:'subset_image_"+subset_image.id+"', f:'"+subset_image.panel_side+subset_image.image_position+"'}, 'subset_panel_"+subset_panel.id+"', 'Image'],";
                    });
                });
            });
        });
    }
</script>
</div>
</body>
</html>