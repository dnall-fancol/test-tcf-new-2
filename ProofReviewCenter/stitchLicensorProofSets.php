<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.LicensorProofSets.php');

$licensorProofSetsT = new LicensorProofSets();

foreach ($licensorProofSetsT->fetchStitcherQueued() as $licensorProofSet) {
	try {
		$licensorProofSet->setStitcherId();
	} catch (Exception $e) {
		echo $e->getMessage() . PHP_EOL;
	}
}

sleep(5);

foreach ($licensorProofSetsT->fetchStitching() as $licensorProofSet) {
	try {
		$status = $licensorProofSet->setStitcherStatus();

		if ($status == 'error') {
			throw new Exception('Error for proof set ID ' . $licensorProofSet->id . ': ' . $licensorProofSet->stitcher_last_error);
		}
	} catch (Exception $e) {
		echo $e->getMessage() . PHP_EOL;
	}
}

// todo: find proof sets where num attempts > threshold and set 'queue' to error
