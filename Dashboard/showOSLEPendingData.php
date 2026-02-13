<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.SubjectLists.php');
$subjectListsTable = new SubjectLists();
$project_id = $_GET['project_id'];
$p_r = mysql_query("select * from projects where id={$project_id}");
$project = mysql_fetch_assoc($p_r);
$pending_updates = $subjectListsTable->get_pending_project_updates($project_id);

#echo "<pre>"; print_r($pending_updates); echo "</pre>";

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Pending OSLE Update</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            #content {
                background-color: transparent;
            }
            .panel-side {
                padding: 10px;
            }
            .cps-head {
                font-weight: 600;
            }
            .left15 {
                margin-left: 15px;
            }
            .locked-list {
                margin-top: 10px;
            }
            .locked-list tr td {
                padding: 4px;
            }
            .locked-list thead tr td {
                font-weight: 900;
                color: black;
                background-color: #c0c0c0;
            }
            h3 {
                display: inline;
            }
            table {
                margin-bottom: 0px;
            }
        </style>
	</head>
<body>
<div id="contatiner">
    <div id="content">
        <div id="main_content">
            <h3><?php echo "{$project['code']}"; ?> - Updated in OSLE</h3>
            <?php
                $i = 0;
                foreach($pending_updates as $k => $row) {
                        $cp_str = "{$k}";
                        echo "<div id=\"{$cp_str}\" class=\"panel-side\">";
                            echo "<div class='cps-head'>";
                                echo "{$cp_str}";
                                echo "<span class='left15'>{$row['name']}</span>";
                            echo "</div>";
                                echo "<table class='locked-list left15'>";
                                    echo "<thead><tr><td>Field Name</td><td>New Value</td><td>Previous Value</td><td>Modification Date</td> <td>User</td></tr></thead>";
                                    foreach($row['changes'] as $k2 => $locked_data_row) {
                                        $changed_to = json_decode($locked_data_row['changed_to'], true);
                                        $locked_data_row['changed_date'] = date("m-d-Y g:i A", strtotime($locked_data_row['changed_date']));
                                            if($changed_to && is_array($changed_to)) {
                                                foreach($changed_to as $ct) {
                                                    echo "<tr><td>{$locked_data_row['column_name']}</td> <td>{$ct['changed_to']}</td> <td>{$ct['changed_from']}</td> <td>{$locked_data_row['changed_date']}</td> <td>{$locked_data_row['username']}</td></tr>";
                                                }
                                            } else {
                                                $changed_to = $locked_data_row['changed_to'];
                                                echo "<tr><td>{$locked_data_row['column_name']}</td> <td>{$changed_to}</td> <td>{$locked_data_row['changed_from']}</td><td>{$locked_data_row['changed_date']}</td><td>{$locked_data_row['username']}</td></tr>";
                                            }
                                    }
                                echo "</table>";
                        echo "</div>";
                    $i++;
                }
            ?>
        </div>
    </div>
</div>
</body>
</html>

