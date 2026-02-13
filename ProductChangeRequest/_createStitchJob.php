<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRStitchJobs.php');

$pcrReqT = new PCRRequests();
$pcrSJs = new PCRStitchJobs();
$pcrSJPs = new PCRStitchJobParts();
$userId = (isset($User) && $User) ? $User->id : 24;

$res = array(
    'errors' => array(),
    'success' => false,
);

$pcrRequestsToQueue = array();

if (isset($_POST['requestIds'])
    && is_array($_POST['requestIds'])
    && count($_POST['requestIds'])) {
    foreach ($_POST['requestIds'] as $requestId) {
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
    $adapter = $pcrSJs->getAdapter();
    $adapter->beginTransaction();

    try {
        $stitchJobId = $pcrSJs->insert(array(
            'created_by' => $userId,
            'created_at' => date("Y-m-d H:i:s"),
        ));

        foreach ($pcrRequestsToQueue as $pcrReq) {
            $pcrSJPs->insert(array(
                'pcr_stitch_job_id' => $stitchJobId,
                'pcr_request_id' => $pcrReq->id,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }

        $adapter->commit();
        $res['success'] = true;
    } catch (Exception $e) {
        $adapter->rollback();
        error_log($e);
        $res['errors'][] = $e->getMessage();
    }
}

echo json_encode($res);
