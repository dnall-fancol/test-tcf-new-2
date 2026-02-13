<?php

require_once '../includes/cumulusQueueAPIHelper.php';
require_once '../includes/class.Subsets.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

if (empty($_POST['subsetId'])) {
    $apiHelper->sendErrorResponse("Subset id not provided.");
}

$subsetId = intval($_POST['subsetId']);

if (!$subsetId) {
    $apiHelper->sendErrorResponse("Subset id not formatted correctly.");
}

$subsetsT = new Subsets();

$subset = $subsetsT->fetchById($subsetId);

if (!$subset) {
    $apiHelper->sendErrorResponse("Subset not found for id {$subsetId}");
}

$retouchVendor = $subset->get_retouch_vendor();
$retouchVendorInfo = null;
$message = "No retouch vendor set for subset.";

if ($retouchVendor) {
    $retouchVendorInfo = $retouchVendor->toArray();
    $message = "Retouch vendor fetched.";
}

$apiHelper->sendSuccessResponse($message, array('retouch_vendor' => $retouchVendorInfo));
