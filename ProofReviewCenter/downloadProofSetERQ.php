<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofSets.php');

$proofSet = null;
$proofSetId = (int)$_GET['proofSetId'];

if ($proofSetId) {
    $proofSetsT = new ProofSets();
    $proofSet = $proofSetsT->fetchById($proofSetId);
}

if (!$proofSet) {
    throw new Exception("Proof set not found ({$proofSetId})");
}

if (strpos($proofSet->file_path, 'cloudflow://') !== 0) {
    throw new Exception("File path is not set to Cloudflow cloud ({$proofSet->file_path})");
}

$proofSetType = $proofSet->getProofSetType();
$ERQRow = null;

if (!empty($proofSet->stitcher_id)) {
    $ERQRes = mysql_query("SELECT data_response_poll FROM external_requests WHERE id={$proofSet->stitcher_id}");
    $ERQRow = mysql_fetch_assoc($ERQRes);
} else if ($proofSetType->name === 'imposed') {
    require_once('../includes/class.Forms.php');

    $erqRequestRow = $proofSet->getLatestERQ("CloudHybridImpoStitcher");

    if ($erqRequestRow) {
        $ERQRow = $proofSet->getFullERQDetails($erqRequestRow['id']);

        if ($ERQRow && $ERQRow['status'] !== 'complete') {
            die('Stitch has not completed yet.');
        }
    }
}

if (!$ERQRow) {
    throw new Exception('ERQ row not found for proof set id: ' . $proofSet->id);
}

$ERQDataPoll = null;

if ($ERQRow['data_response_poll']) {
    $ERQDataPoll = json_decode($ERQRow['data_response_poll'], true);
}

if (!$ERQDataPoll || !is_array($ERQDataPoll)) {
    throw new Exception('ERQ data not found for proof set: ' . $proofSet->id);
}

$url = null;

if (!empty($ERQDataPoll['cf']['anonymousDownloadUrl'])) {
    $url = $ERQDataPoll['cf']['anonymousDownloadUrl'];
}

if (!$url) {
    throw new Exception('No URL found for proof set download: ' . $proofSet->id);
}

header('Location: ' . $url);

exit();
