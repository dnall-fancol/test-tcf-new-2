<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrReqT = new PCRRequests();

$res = array(
    'errors' => array(),
    'success' => false,
    'emails' => array(),
);

$pcrRequestsToQueue = array();

if (isset($_GET['requestIds'])
    && is_array($_GET['requestIds'])
    && count($_GET['requestIds'])) {
    foreach ($_GET['requestIds'] as $requestId) {
        $requestId = (int)$requestId;

        if ($requestId) {
            $pcrRequest = $pcrReqT->fetchById($requestId);

            if ($pcrRequest) {
                $pcrRequestsToQueue[] = $pcrRequest;
            }
        }
    }
}

if (!count($pcrRequestsToQueue)) {
    $res['errors'][] = "No product change requests found to stitch.";
}

if (!count($res['errors'])) {
    try {
        foreach ($pcrRequestsToQueue as $pcrReq) {
            $project = $pcrReq->project(true);
            $res['emails'][$pcrReq->id] = $pcrReq->getEmailList($project, 'Submitted');
        }

        $res['success'] = true;
    } catch (Exception $e) {
        error_log($e);
        $res['errors'][] = $e->getMessage();
    }
}

echo json_encode($res);
