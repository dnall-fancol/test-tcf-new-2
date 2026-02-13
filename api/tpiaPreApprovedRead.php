<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$catName = null;

if (!empty($_POST['pre_approved_cropster']) && !empty($_POST['pre_approved_cropster']['catName'])) {
    $catName = trim($_POST['pre_approved_cropster']['catName']);
}

if (empty($catName)) {
    $apiHelper->sendErrorResponse("Unable to get catName from provided data.");
}

$preApprovedT = new CumulusQueuePreapprovedCropsters();

$dumps = $preApprovedT->fetchAll(
    $preApprovedT->select()
        ->where("NameNoExt LIKE ?", $catName)
);

$apiHelper->sendSuccessResponse("Import dumps retrieved.", array('pre_approved_cropster' => $dumps->toArray()));
