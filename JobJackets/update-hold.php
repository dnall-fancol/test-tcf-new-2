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
    if (!isset($jobJacketInfo['job_jacket_id']) || !isset($jobJacketInfo['is_on_hold'])) {
        returnError("Bad jj request.");
    }

    $jobJacketId = (int)$jobJacketInfo['job_jacket_id'];
    $isOnHold = (int)$jobJacketInfo['is_on_hold'];
    $sendHoldEmail = false;

    if (!$jobJacketId) {
        returnError("Job jacket id not formatted correctly.");
    }

    $jobJacket = $jobJacketsT->fetchById($jobJacketId);

    if (!$jobJacket) {
        returnError("Job jacket not found {$jobJacketId}.");
    }

    if ($isOnHold && (int)$jobJacket->is_on_hold !== $isOnHold) {
        $jobJacket->hold_added_at = date('Y-m-d H:i:s');
        $sendHoldEmail = true;
    }

    if (!$isOnHold) {
        $jobJacket->custom_hold_reason = '';
    }

    $jobJacket->is_on_hold = $isOnHold;
    $jobJacket->deleteHoldReasons();
    $jobJacket->save();
    $jobJacket->createJobJacketHoldTDSNote($User);

    if ($sendHoldEmail) {
        $jobJacket->sendHoldEmail($User);
    }
}

echo json_encode(array(
    'error' => false,
    'message' => '',
    'holdAddedAtDtFormat' => date(JobJacket::holdAtFormat()),
));

exit();
