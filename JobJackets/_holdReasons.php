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

if (empty($_POST['jobJacketId'])) {
    returnError("No Job Jacket ID provided.");
}

$jobJacketId = (int)$_POST['jobJacketId'];

if (!$jobJacketId) {
    returnError("Bad Job Jacket ID provided.");
}

$jobJacketsT = new JobJackets();

$jobJacket = $jobJacketsT->fetchById($jobJacketId);

if (!$jobJacket) {
    returnError("Job Jacket not found.");
}

$customHoldReason = (!empty($_POST['customHoldReason'])) ? trim($_POST['customHoldReason']) : '';

if (empty($_POST['holdTypeIds']) || !is_array($_POST['holdTypeIds'])) {
    $holdTypeIds = array();

    if ($customHoldReason === '') {
        returnError("No Hold Type IDs provided.");
    }
} else {
    $holdTypeIds = $_POST['holdTypeIds'];
}

foreach ($holdTypeIds as $holdTypeId) {
    $holdTypeId = (int)$holdTypeId;

    if (!$holdTypeId) {
        returnError("Bad Hold Type ID provided.");
    }

    $holdTypeIds[] = $holdTypeId;
}

$jobJacketHoldTypesT = new JobJacketHoldTypes();
$holdTypesToAdd = array();

if (count($holdTypeIds)) {
    $holdTypesToAdd = $jobJacketHoldTypesT->fetchAllByIds($holdTypeIds);
}

$sendHoldEmail = false;
$save = false;

if ((int)$jobJacket->is_on_hold !== 1) {
    $jobJacket->hold_added_at = date('Y-m-d H:i:s');
    $sendHoldEmail = true;
    $jobJacket->is_on_hold = 1;
    $save = true;
}

if ($customHoldReason !== $jobJacket->custom_hold_reason) {
    $jobJacket->custom_hold_reason = $customHoldReason;
    $save = true;
}

if ($save) {
    $jobJacket->save();
}

$jobJacket->addHoldTypes($holdTypesToAdd, $User);

if ($sendHoldEmail) {
    $jobJacket->sendHoldEmail($User);
}

echo json_encode(array(
    'error' => false,
    'message' => '',
));

exit();
