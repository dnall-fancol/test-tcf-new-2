<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

if (TCF_APP_ENV !== 'PROD') {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);
}

function returnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

if (empty($_POST['mass_updater_row_id'])) {
    returnError("No Mass Updater Row ID provided.");
}

$massUpdaterRowId = (int)$_POST['mass_updater_row_id'];

if (!$massUpdaterRowId) {
    returnError("Bad Mass Updater Row ID provided.");
}

if (empty($_POST['ids']) || !is_array($_POST['ids'])) {
    returnError("No Job Jacket IDs provided.");
}

if (empty($_POST['update_to'])) {
    returnError("No update status to provided.");
}

$ids = array();

foreach ($_POST['ids'] as $id) {
    $id = (int)$id;

    if ($id) {
        $ids[] = $id;
    }
}

if (!count($ids)) {
    returnError("No formatted Job Jacket IDs provided.");
}

$updateTo = (int)$_POST['update_to'];

if (!JobJacketRushEnum::isValidStatusTopps($updateTo)) {
    returnError("Bad update status provided.");
}

$jobJacketActivitiesT = new JobJacketActivities();
$jobJacketsT = new JobJackets();
$jobJackets = $jobJacketsT->fetchAllByIds($ids);

if (!count($jobJackets)) {
    returnError("No Job Jackets found.");
}

$defaultUpdateTo = JobJacketRushEnum::Normal;

// log what happens during the mass update
$processResults = array(
    'reset_to_rush_status' => $defaultUpdateTo,
    'update_to_rush_status' => $updateTo,
    'num_rows_reset' => 0,
    'num_rows_set' => 0,
);

$resetJJs = $jobJacketsT->fetchAllByRush($updateTo);
// all JJs that are currently set to the rush need to be reset to default
foreach ($resetJJs as $resetJJ) {
    if (!in_array($resetJJ->id, $ids)) { // don't update if it will be updated anyway below
        $resetJJ->is_rush = $defaultUpdateTo;
        $resetJJ->save();
        $resetJJ->createJobJacketLocTDSNote($User);
        $processResults['num_rows_reset']++;

        $jobJacketActivitiesT->insert(array(
            'created_by' => $User->id,
            'job_jacket_id' => $resetJJ->id,
            'department_id' => $resetJJ->department_id,
            'assigned_user_id' => ($resetJJ->assigned_user_id) ? $resetJJ->assigned_user_id : new Zend_Db_Expr('NULL'),
            'rt_due' => ($resetJJ->rt_due) ? $resetJJ->rt_due : new Zend_Db_Expr('NULL'),
            'proof_due' => ($resetJJ->proof_due) ? $resetJJ->proof_due : new Zend_Db_Expr('NULL'),
            'secondary_department' => ($resetJJ->secondary_department) ? $resetJJ->secondary_department : new Zend_Db_Expr('NULL'),
            'correction_quantity' => ($resetJJ->correction_quantity) ? $resetJJ->correction_quantity : new Zend_Db_Expr('NULL'),
            'note' => $resetJJ->note,
            'note_vds_qc' => $resetJJ->note_vds_qc,
            'is_rush' => $defaultUpdateTo,
            'operation' => 'rush',
        ));
    }
}

// update the JJs in the list to the new rush status
foreach ($jobJackets as $jobJacket) {
    if ((int)$jobJacket->is_rush !== $updateTo
        && ((int)$jobJacket->is_rush === JobJacketRushEnum::Normal
            || JobJacketRushEnum::isValidStatusTopps((int)$jobJacket->is_rush))) {
        $jobJacket->is_rush = $updateTo;
        $jobJacket->save();
        $jobJacket->createJobJacketLocTDSNote($User);
        $processResults['num_rows_set']++;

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
            'is_rush' => $updateTo,
            'operation' => 'rush',
        ));
    }
}

mysql_query("update job_jacket_mass_updaters 
                    set processed_at = NOW(), 
                        processed_by_user_id = {$User->id}, 
                        processed_results = '" . json_encode($processResults) . "'
                    where id = {$massUpdaterRowId}");

echo json_encode(array(
    'error' => false,
    'message' => '',
));

exit();
