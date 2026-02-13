<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofSets.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

function returnErrorQC($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

$proofSetsT = new ProofSets();
$proofSet = null;
$status = null;

if (!empty($_POST['id'])) {
    $id = (int)$_POST['id'];

    if ($id) {
        $proofSet = $proofSetsT->fetchById($id);
    }
}

if (!empty($_POST['status'])) {
    $status = $_POST['status'];
}

if (!$proofSet) {
    returnErrorQC("Proof set not found.");
}

$allowedStatuses = array('R', 'A');

if (!in_array($status, $allowedStatuses, true)) {
    returnErrorQC("Invalid status.");
}

if ($proofSet->date_published !== '0000-00-00 00:00:00') {
    returnErrorQC("Proof set already published.");
}

if ($proofSet->queue !== 'zPublished') {
    returnErrorQC("Proof set not in stitched state.");
}

if ($proofSet->note !== 'Awaiting QC') {
    returnErrorQC("Proof set not in awaiting QC state.");
}

$projectCode = substr($proofSet->file_name, 0, 6);

if (!ProofSet::shouldProjectUseERQ($projectCode)) {
    returnErrorQC("Project not on approved list for Hybrid cloud.");
}

if ($status === 'A') {
    $proofSet->date_published = date('Y-m-d H:i:s');
    $proofSet->note = "Approved by QC {$User->username}";
    $proofSet->save();
    HybridHelpers::generateLicensorsFromStitchJob($proofSet->stitcher_id);
} else if ($status === 'R') {
    $proofSet->queue = '';
    $proofSet->unpublished_by = $User->id;
    $proofSet->note = "Rejected by QC {$User->username}";
    $proofSet->save();
}

echo json_encode(array(
    'error' => false,
    'message' => '',
));
