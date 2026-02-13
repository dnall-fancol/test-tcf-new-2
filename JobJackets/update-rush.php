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
$jobJacketActivitiesT = new JobJacketActivities();

foreach ($_POST['jobJackets'] as $jobJacketInfo) {
    if (!isset($jobJacketInfo['job_jacket_id']) || !isset($jobJacketInfo['is_rush'])) {
        returnError("Bad jj request.");
    }

    $jobJacketId = (int)$jobJacketInfo['job_jacket_id'];
    $isRush = (int)$jobJacketInfo['is_rush'];

    if (!$jobJacketId) {
        returnError("Job jacket id not formatted correctly.");
    }

    $jobJacket = $jobJacketsT->fetchById($jobJacketId);

    if (!$jobJacket) {
        returnError("Job jacket not found {$jobJacketId}.");
    }

    $oldIsRush = (int)$jobJacket->is_rush;
    $jobJacket->is_rush = $isRush;
    $jobJacket->save();

    if ($isRush !== $oldIsRush) {
        $jobJacket->createJobJacketLocTDSNote($User);
    }

    $jobJacketActivitiesT->insert(array(
        'created_by' => $User->id,
        'job_jacket_id' => $jobJacket->id,
        'department_id' => $jobJacket->department_id,
        'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
        'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
        'proof_due' => ($jobJacket->proof_due) ? $jobJacket->proof_due : new Zend_Db_Expr('NULL'),
        'secondary_department' => ($jobJacket->secondary_department) ? $jobJacket->secondary_department : new Zend_Db_Expr('NULL'),
        'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
        'note' => $jobJacket->note,
        'note_vds_qc' => $jobJacket->note_vds_qc,
        'is_rush' => $isRush,
        'operation' => 'rush',
    ));
}

echo json_encode(array(
    'error' => false,
    'message' => '',
));

exit();
