<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');

$types = mysql_query("SELECT * FROM proof_set_types");
$categories = mysql_query("SELECT * FROM project_categories");

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Proof Locator</title>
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
        <h5>Proof Locator</h5>

        <span id="right_top_menu">
            <b>Project:</b>
            <select id="project_select">
            <option value="0">Project</option></select>
            <b>Component:</b>
            <select id="component_select"></select>
            <b>Subset:</b>
            <select id="subset_select"></select>
            <b>Side:</b>
            <select id="side_select">
                <option value="">Side</option>
                <option value="F">FR</option>
                <option value="B">BK</option>
            </select>
            <b>Type:</b>
            <select id="type_select">
                <option value="">Type</option>
            <?php
            while($type = mysql_fetch_assoc($types)) {
                $type['name'] = ucwords($type['name']);
                echo "<option value='{$type['id']}'>{$type['name']}</option>";
            }
            ?>
            </select>
            <b>Sport:</b>
            <select id="sport_select">
                <option value="">Sport</option>
            <?php
            while($category = mysql_fetch_assoc($categories)) {
                $category['name'] = ucwords($category['name']);
                echo "<option value='{$category['id']}'>{$category['name']}</option>";
            }
            ?>
            </select>
        </span>

        <div id="out_for_proof_results">
            <div id="out_for_proof_menu">
                <b>Status:</b>
                <select id="status_select">
                    <option value="">Status</option>
                    <option value="checked_out">Checked Out</option>
                    <option value="not_checked_out">Not Checked Out</option>
                </select>
            </div>
            <div id="out_for_proof_wrapper">
                <table id="out_for_proof_table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>File Name</th>
                            <th>Assignment</th>
                            <th>Date</th>
                            <th>CPS</th>
                            <th>First</th>
                        </tr>
                    </thead>
                    <tbody>

                    </tbody>
                </table>
            </div>
        </div>

        <div id="archive_results">
            <div id="archive_menu">

            </div>
            <div id="archive_wrapper">
                <table id="archive_table">
                    <thead>
                        <tr>
                            <th></th>
                            <th></th>
                            <th>File Name</th>
                            <th>Notes</th>
                            <th>CPS</th>
                            <th>Approved</th>
                            <th>Rejected</th>
                            <th>Date</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody>

                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        get_projects();
    });

    function load_initial_proof_locator() {
        $.ajax({
            type: "POST",
            url: "class.ProofDisplayHelper.php",
            data: "load_initial_proof_locator=1",
            dataType: "json",
            cache: true,
            success: function(data) {

            }
        });
    }
</script>
 <script src="../script/project_picker_selects.js"></script>
<?php include('../includes/footer.php'); ?>