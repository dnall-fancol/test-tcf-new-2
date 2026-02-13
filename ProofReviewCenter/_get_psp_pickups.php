<?php
require_once('../includes/config.inc.php');
require_once('../ProofReviewCenter/class.ProofReviewPickups.php');

if (!isset($_POST['proof_set_page_ids'])) {
    throw new Exception('No proof set page ids provided.');
}

if (!is_array($_POST['proof_set_page_ids'])) {
    throw new Exception('Proof set page ids should be an array.');
}

$proofSetPageIds = array_map(function($proofSetPageId) {
    return intval($proofSetPageId);
}, $_POST['proof_set_page_ids']);

$proofSetPageIds = array_filter($proofSetPageIds, function($proofSetPageId) {
    return ($proofSetPageId);
});

if (!count($proofSetPageIds)) {
    throw new Exception('No proof set page ids found.');
}

$pickuper = new ProofReviewPickups($proofSetPageIds);
$pickuper->handle();
$pickups = $pickuper->getPickups();

header('Content-Type: application/json');

echo json_encode($pickups);