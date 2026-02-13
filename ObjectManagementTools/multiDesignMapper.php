<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();

if(isset($_POST['change_design_map'])) {
    $subset = $subsetsTable->fetchById($_POST['subset_id']);
    $master_multi = $subsetsTable->fetchById($_POST['master_id']);

    $subset['master_subset_id'] = $master_multi['id'];
    $subset->save();

    $master_multi->set_num_design_subsets();

    exit();
}

$load = false;
$project = null;
$has_masters = false;

if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $subsets = $subsetsTable->fetchByProject($project->id);
    $load = true;
    $masters = array();

    foreach($subsets as $subset) {
        if($subset->isMasterMulti()) {
            $has_masters = true;
            $masters[] = $subset;
        }
    }

    if(!$has_masters) {
        die('This project has no master-multi subsets assigned. Please review project admin.');
    }
}

$projects = $projectsTable->fetchActive('code ASC');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Design Mapper</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <style type="text/css">
            #content { width: 96%; padding-right: 20px; }
            .red { font-weight: 900; color: red; }
            #project_info_holder b, #project_info_holder select { display: none; }
            #project_info_holder b:first-child, #project_select { display: inline !important; }
            #main_table { width: 600px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Design Mapper
            <?php include_once('../Dashboard/_project_picker_selects_display_helper.php'); ?>
        </h5>
        <?php if($load) { ?>
        <span id="right_top_menu">

        </span>
        <table id="main_table">
            <thead>
                <th>Subsets</th>
                <th>Master Subset</th>
            </thead>
            <tbody>
            <?php
                function get_multi_select($masters, $subset) {
                    $multi_select = "<select class='multi_subset_selector'>";
                    $multi_select .= "<option value=''>Select</option>";
                    foreach($masters as $master) {
                        if($master->isMasterMulti()) {
                            $selected = (!empty($subset->master_subset_id) && $subset->master_subset_id == $master->id) ? "selected='selected'" : '';
                            $multi_select .= "<option {$selected} value='{$master->id}'>{$master->name}</option>";
                        }
                    }
                    $multi_select .= "</select>";
                    return $multi_select;
                }

                foreach($subsets as $subset) {
                    if(!$subset->isMasterMulti()) {
                        echo "<tr id='subsetrow_{$subset->id}'>
                              <td><b>{$subset->name}</b></td>
                              <td>".get_multi_select($masters, $subset)."</td>
                          </tr>";
                    }
                }
            ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {

    });

    $('#project_select').change(function() {
        $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
        window.location = "multiDesignMapper.php?project_id="+$(this).val();
    });

    $('.multi_subset_selector').change(function() {
        var that = $(this);
        var master_subset_id = that.val();
        var subset_id = that.parent().parent().attr('id').split('_').pop();

        if(master_subset_id) {
            $.ajax({
                type: "POST",
                url: "multiDesignMapper.php",
                data: "change_design_map=1&subset_id="+subset_id+"&master_id="+master_subset_id,
                dataType: "text",
                cache: true,
                success: function(data) {
                    console.log(data);
                }
            });
        } else {
            alert('Once set, a design master cannot be changed.');
        }
    });
</script>
<script src="../script/project_picker_selects.js"></script>
<?php include('../includes/footer.php'); ?>