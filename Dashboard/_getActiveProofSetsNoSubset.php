<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.Projects.php');

$cars = new CumulusAssetRecords('cumulus_mirror_topps_proofs');
$proofSets = new ProofSets();
$projectsTable = new Projects();

$proofSetsToReview = array();
//get all asset records that have been published, but not yet reviewed
$publishedColumnName = $cars->getColumnName('Published');
$projectNameColumn = $cars->getColumnName('Topps Project Name');
$subsetNameColumn = $cars->getColumnName('Subset Name');
$subsetNameColumn = $cars->getColumnName('Subset Name');
$fileNameColumn = $cars->getColumnName('NameNoExt');

$projects = $projectsTable->fetchActive();
$recordsWithoutSubsetsFound = 0;
foreach($projects as $project)
{
	$selectToReview = $cars->select()
						   ->where($publishedColumnName)
						   ->where("{$projectNameColumn} = ?", $project['code'])
						   ->where("{$subsetNameColumn} IS NULL");
				
	$carsToReview = $cars->fetchAll($selectToReview);

	foreach ($carsToReview as $car)
	{
		echo "<b>Record ID:</b> {$car['RECORD_ID']} <b>Filename:</b> {$car[$fileNameColumn]} <br/>";
		$recordsWithoutSubsetsFound++;
	}
}

echo "<br/><br/> Records without subsets found: {$recordsWithoutSubsetsFound}";

?>