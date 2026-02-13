<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.ParallelSubsets.php');
require_once('../includes/class.ParallelTypes.php');
require_once('../includes/class.DashCronAPI.php');

if(empty($_REQUEST['parallel_subset_id'])) {
	echo json_encode(array('errors'=>array('Invalid data provided.')));
	exit();
}

$parallel_subset_id = $_REQUEST['parallel_subset_id'];

$psT = new ParallelSubsets();

if($parallel_subset = $psT->fetchById($parallel_subset_id)) {
	$parallel_subset->resetAllNumRequiredOverrides();

	DashCronAPI::create_refresh_queue_entry_by_subset($parallel_subset->subset_id, false, 234);
}

echo json_encode(array());
exit();
