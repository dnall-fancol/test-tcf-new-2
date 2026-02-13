<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';

function returnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

if (!isset($_POST['jobJackets']) || !is_array($_POST['jobJackets'])) {
    returnError("Bad request.");
}

$jobJacketsT = new JobJackets();

foreach ($_POST['jobJackets'] as $jobJacketInfo) {
    if (!isset($jobJacketInfo['job_jacket_id']) || !isset($jobJacketInfo['is_oca'])) {
        returnError("Bad jj request.");
    }

    $jobJacketId = (int)$jobJacketInfo['job_jacket_id'];
    $isOca = (int)$jobJacketInfo['is_oca'];

    if (!$jobJacketId) {
        returnError("Job jacket id not formatted correctly.");
    }

    $jobJacket = $jobJacketsT->fetchById($jobJacketId);

    if (!$jobJacket) {
        returnError("Job jacket not found {$jobJacketId}.");
    }

    if ($isOca !== (int)$jobJacket->is_oca) {
        $jobJacket->is_oca = $isOca;
        $jobJacket->save();
        $jobJacket->createDashboardRefreshQueueEntry();
    }
}

echo json_encode(array(
    'error' => false,
    'message' => '',
));

exit();
