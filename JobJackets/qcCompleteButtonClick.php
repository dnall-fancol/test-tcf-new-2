<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';
require_once 'QCCompleteCheck.php';

/**
 * @var User $User
 */

function returnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

if (!$User->hasRole('System Administrator')
    && !isUserInAssignmentChoicesKey($User->username, 'QC')
    && $User->username !== 'fcisneros'
    && $User->username !== 'etanelli') {
    returnError("Invalid user permissions for QC Complete.");
}

if (empty($_POST['jobJacketId'])) {
    returnError("No job jacket id provided.");
}

$jobJacketId = (int)$_POST['jobJacketId'];

if (empty($jobJacketId)) {
    returnError("Bad job jacket id.");
}

$jobJacketsT = new JobJackets();
$jobJacket = $jobJacketsT->fetchById($jobJacketId);

if (!$jobJacket) {
    returnError("Job jacket not found.");
}

if ($jobJacket->department()->name !== 'QC' && !QCCompleteCheck::$testersOnly) {
    returnError("Job Jacket is not currently assigned to QC.");
}

$qcCompleteCheck = new QCCompleteCheck($jobJacket);
$qcCompleteCheck->check();

if ($qcCompleteCheck->hasErrors()) {
    returnError(implode("\n", $qcCompleteCheck->getErrors()));
}

if (QCCompleteCheck::$testersOnly) {
    $successMsg = 'QC Complete check is complete. Job Jacket will not be assigned to Production because QC Complete button is in TEST mode.';
} else {
    $successMsg = 'QC Complete check is complete. Job Jacket will now be assigned to Production.';
}

$res = array(
    'error' => false,
    'message' => $successMsg,
);

echo json_encode($res);
exit();
