<?php

require_once('../login/loginChecker.php');
require_once('services/function.createHistory.php');
require_once('services/function.reindexPriorities.php');

header('Content-Type: application/json; charset=utf-8');

function apiReturnError($message)
{
    echo json_encode(array('error' => 1, 'message' => $message));
    exit();
}

/**
 * @var User $User
 */

if (!$User->hasRole('Priority Manager')) {
    apiReturnError('User requires role to set priorities.');
}

$priorityId = null;

if (!empty($_POST['id'])) {
    $priorityId = (int)$_POST['id'];
}

if (!$priorityId) {
    apiReturnError("Priority id not formatted.");
}

$newPriorityNum = null;

if (!empty($_POST['newPriorityNum'])) {
    $newPriorityNum = (int)$_POST['newPriorityNum'];
}

if (!$newPriorityNum) {
    apiReturnError("New priority number not formatted.");
}

$oldPriorityNum = null;

if (!empty($_POST['oldPriorityNum'])) {
    $oldPriorityNum = (int)$_POST['oldPriorityNum'];
}

if (!$oldPriorityNum) {
    apiReturnError("Old priority number not formatted.");
}

mysql_query("START TRANSACTION");

try {
    mysql_query("update prepress_priorities 
            set priority_order = {$newPriorityNum},
            updated_at = now(),
            updated_by_user_id = {$User->id}
            where id = {$priorityId}");

    createHistory($priorityId);

    if ($oldPriorityNum < $newPriorityNum && $newPriorityNum !== 1) {
        mysql_query("update prepress_priorities 
            set 
            updated_at = date_add(now(), interval 1 second),
            updated_by_user_id = {$User->id}
            where active = 1 and priority_order = {$newPriorityNum} and id != {$priorityId}");
    }

    reindexPriorities();

    mysql_query("COMMIT");
} catch (Exception $e) {
    mysql_query("ROLLBACK");
    error_log($e);
    apiReturnError($e->getMessage());
}

echo json_encode(array('error' => 0));
