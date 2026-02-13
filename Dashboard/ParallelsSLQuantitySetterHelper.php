<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.ParallelSubsets.php');
require_once('../includes/class.ParallelTypes.php');
require_once('../includes/class.DashCronAPI.php');

$parallelTypeId = $_REQUEST['parallel_type_id'];
$subsetId = $_REQUEST['subset_id'];
$cardSubjectCol = $_REQUEST['card_subject_col'];

if(empty($parallelTypeId) || empty($subsetId) || empty($cardSubjectCol)) {
	echo json_encode(array('errors'=>array('Invalid data provided.')));
	exit();
}

$subsetsT = new Subsets();
$psT = new ParallelSubsets();
$parallelTypesT = new ParallelTypes();

if($parallelType = $parallelTypesT->fetchById($parallelTypeId)) {
	if($subset = $subsetsT->fetchById($subsetId)) {
		if($parallel_subset = $psT->fetchBySubsetIdAndParallelTypeId($subset->id, $parallelType->id)) {
			$parallel_subset->setAllNumRequiredFromCardSubjectCol($cardSubjectCol);
		}
	}
}

DashCronAPI::create_refresh_queue_entry_by_subset($subsetId, false, 233);

echo json_encode(array());
exit();
