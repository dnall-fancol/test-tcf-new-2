<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$preApprovedIds = array();

if (!empty($_POST['action_queue']) && !empty($_POST['action_queue']['ids']) && is_array($_POST['action_queue']['ids'])) {
    foreach ($_POST['action_queue']['ids'] as $preapprovedId) {
        $preapprovedId = intval($preapprovedId);

        if ($preapprovedId) {
            $preApprovedIds[] = $preapprovedId;
        }
    }
}

if (!count($preApprovedIds)) {
    $apiHelper->sendErrorResponse("No action queue ids found in request.");
}

$preApprovedT = new Cumulus_Queue_Actions();

$where = $preApprovedT->getAdapter()->quoteInto('id IN (?)', $preApprovedIds);
$preApprovedT->delete($where);

$apiHelper->sendSuccessResponse("Action queues have been deleted.");
