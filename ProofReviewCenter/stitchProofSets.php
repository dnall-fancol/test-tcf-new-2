<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSets.php');

$proofSetsT = new ProofSets();

foreach ($proofSetsT->fetchStitcherQueued() as $proofSet) {
	try {
		$proofSet->setStitcherId(true);
	} catch (Exception $e) {
		echo $e->getMessage() . PHP_EOL;
	}
}

sleep(5);

foreach ($proofSetsT->fetchStitching() as $proofSet) {
	try {
		$status = $proofSet->setStitcherStatus();

		if ($status == 'error') {
			throw new Exception('Error for proof set ID ' . $proofSet->id . ': ' . $proofSet->stitcher_last_error);
		}
	} catch (Exception $e) {
		echo $e->getMessage() . PHP_EOL;
	}
}

// todo: find proof sets where num attempts > threshold and set 'queue' to error
