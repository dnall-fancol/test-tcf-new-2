<?php

set_time_limit(1000);
ini_set("memory_limit", "150M");

require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');
$proofSetsTable = new ProofSets();
$cars = new CumulusAssetRecords('cumulus_mirror_topps_proofs');
$publishedColName = $cars->getColumnName('Published');
$proofSetsToReview = array();
$proofSetsToReview[0]['file_name'] = 'file_name';
$proofSetsToReview[0]['date_checked_in'] = 'date_checked_in';
$proofSetsToReview[0]['cps'] = 'cps';
$proofSetsToReview[0]['approved'] = 'approved';
$proofSetsToReview[0]['rejected'] = 'rejected';

$proofSets = $proofSetsTable->fetchReturned();
while ($proofSet = mysql_fetch_assoc($proofSets)) {
	$proof_from_cumulus = (empty($proofSet['cumulus_record_id'])) ? false : true;
	if($proof_from_cumulus) { 
		$car = $cars->fetchById($proofSet['cumulus_record_id']);
		if(!$car[$publishedColName]) { continue; }
	}
	$proofSetsToReview[$proofSet['file_name']]['file_name'] = $proofSet['file_name'];
	$proofSetsToReview[$proofSet['file_name']]['date_checked_in'] = date("m-d-Y", strtotime($proofSet['date_checked_in']));
	$proofSetsToReview[$proofSet['file_name']]['cps'] = $proofSetsTable->fetchTotalCPSInProof($proofSet['id']);
    $proofSetsToReview[$proofSet['file_name']]['approved'] = $proofSetsTable->fetchTotalCPSApprovedInProof($proofSet['id']);
    $proofSetsToReview[$proofSet['file_name']]['rejected'] = $proofSetsTable->fetchTotalCPSRejectedInProof($proofSet['id']);
}

$time = strtotime("now");
$fp = fopen("csv/ARCHIVE-{$time}.csv", 'w');

foreach ($proofSetsToReview as $fields) {
    fputcsv($fp, $fields);
}

fclose($fp);
header("location: csv/ARCHIVE-{$time}.csv");

?>