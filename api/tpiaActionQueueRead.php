<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$srcCategoryFullName = null;
$action = null;

if (!empty($_POST['action_queue']) && !empty($_POST['action_queue']['src_category_full_name']) && !empty($_POST['action_queue']['action'])) {
    $srcCategoryFullName = trim($_POST['action_queue']['src_category_full_name']);
    $action = trim($_POST['action_queue']['action']);
}

if (empty($srcCategoryFullName)) {
    $apiHelper->sendErrorResponse("Unable to get src_category_full_name from provided data.");
}

if (empty($action)) {
    $apiHelper->sendErrorResponse("Unable to get action from provided data.");
}

$preApprovedT = new Cumulus_Queue_Actions();

$dumps = $preApprovedT->fetchAll(
    $preApprovedT->select()
        ->where("image_name LIKE ?", $srcCategoryFullName)
        ->where("action LIKE ?", $action)
);

$apiHelper->sendSuccessResponse("Action queue retrieved.", array('action_queue' => $dumps->toArray()));
