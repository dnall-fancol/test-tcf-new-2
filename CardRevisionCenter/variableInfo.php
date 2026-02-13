<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$projectsClass = new Projects();

if(isset($_GET['project_id']) && !empty($_GET['project_id']))
{
    $project_id = trim($_GET['project_id']);
    $project = $projectsClass->fetchById($project_id);

    $res_ = mysql_query("");
}
else
{
    $project_id = null;
    $project = null;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Variable Info</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">

        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Variable Info</h5>
        <?php include_once('../Dashboard/_project_picker_selects_display_helper.php'); ?>
        <b>Panel:</b>
        <select id='panel_select'>
            <option></option>

        </select>
        <b>Side:</b>
        <select id='side_select'>
            <option></option>
            <option <?php if($side == 'B') echo "selected='selected'"; ?> value="B">B</option>
            <option <?php if($side == 'F') echo "selected='selected'"; ?> value="F">F</option>
        </select>
        <?php if($project) { ?>
        <span id="right_top_menu">
        </span>
        <table id="main_table">
            <thead>
                <th></th>
            </thead>
            <tbody>
            <?php

            ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {

    });
</script>
<?php include('../includes/footer.php'); ?>