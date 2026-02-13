<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Subsets.php');
	if(empty($_REQUEST["oldSubsetId"]))
	{
		$response = Array('error_message' => 'Missing Required Parameter - Old Subset ID');
		echo json_encode($response); exit();
	}
	if(empty($_REQUEST["newSubsetName"]))
	{
		$response = Array('error_message' => 'Missing Required Parameter - New Subset Name');
		echo json_encode($response);  exit();
	}
	if(empty($_REQUEST["projectID"]))
	{
		$response = Array('error_message' => 'Missing Required Parameter - Project ID');
		echo json_encode($response);  exit();
	}
	if(empty($_REQUEST["componentID"]))
	{
		$response = Array('error_message' => 'Missing Required Parameter - Component ID');
		echo json_encode($response);  exit();
	}
	if(empty($_REQUEST["userID"]))
	{
		$response = Array('error_message' => 'Missing Required Parameter - User ID');
		echo json_encode($response);  exit();
	}
	$subsetsClass = new Subsets();
	$result = $subsetsClass->replicateSubset($_REQUEST["oldSubsetId"], $_REQUEST["newSubsetName"], $_REQUEST["userID"], $_REQUEST["projectID"], $_REQUEST["componentID"]);
	if(is_numeric($result))
	{
		$response = Array('new_subset_id' => $result, 'error_message' => false);
		echo json_encode($response);
	}
	else
	{
		$response = Array('error_message' => $result);
		echo json_encode($response);
	}
?>