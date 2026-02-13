<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$preApprovedIds = array();

if (!empty($_POST['pre_approved_cropster']) && !empty($_POST['pre_approved_cropster']['ids']) && is_array($_POST['pre_approved_cropster']['ids'])) {
    foreach ($_POST['pre_approved_cropster']['ids'] as $preapprovedId) {
        $preapprovedId = intval($preapprovedId);

        if ($preapprovedId) {
            $preApprovedIds[] = $preapprovedId;
        }
    }
}

if (!count($preApprovedIds)) {
    $apiHelper->sendErrorResponse("No pre approved ids found in request.");
}

$preApprovedT = new CumulusQueuePreapprovedCropsters();

$where = $preApprovedT->getAdapter()->quoteInto('id IN (?)', $preApprovedIds);
$preApprovedT->delete($where);

$apiHelper->sendSuccessResponse("Pre approved cropster has been deleted.");
