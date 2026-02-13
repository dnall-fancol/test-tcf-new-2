<?php
require_once('../includes/config.inc.php');

if(!isset($_GET['delete'])) {
	$user_id = mysql_real_escape_string($_GET['user_id']);
	$project_subscribing_to = mysql_real_escape_string($_GET['project_subscribing_to']);
	$user_subscribing_to = mysql_real_escape_string($_GET['user_subscribing_to']);

	mysql_query("INSERT INTO proof_assignment_subscriptions 
				 SET user_id='{$user_id}', project_subscribing_to='{$project_subscribing_to}', user_subscribing_to='{$user_subscribing_to}'");
} else {
	$delete_id = mysql_real_escape_string($_GET['delete']);
	mysql_query("DELETE FROM proof_assignment_subscriptions WHERE id='{$delete_id}'");
}


?>