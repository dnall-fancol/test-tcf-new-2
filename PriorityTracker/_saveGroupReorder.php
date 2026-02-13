<?php

require_once('../login/loginChecker.php');
require_once('services/function.createHistory.php');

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

if (!isset($_POST['updates'])
    || !is_array($_POST['updates'])
    || empty($_POST['updates'])) {
    apiReturnError("No updates provided.");
}

$toUpdates = array();

foreach ($_POST['updates'] as $update) {
    if (!empty($update['id'])
        && !empty($update['priority_order'])) {
        $toUpdates[] = array(
            'id' => (int)$update['id'],
            'priority_order' => (int)$update['priority_order'],
        );
    }
}

if (!count($toUpdates)) {
    apiReturnError("No updates found.");
}

mysql_query("START TRANSACTION");

try {
    foreach ($toUpdates as $toUpdate) {
        mysql_query("update prepress_priorities 
            set priority_order = {$toUpdate['priority_order']},
            updated_at = now(),
            updated_by_user_id = {$User->id}
            where id = {$toUpdate['id']}");

        createHistory($toUpdate['id']);
    }

    mysql_query("COMMIT");
} catch (Exception $e) {
    mysql_query("ROLLBACK");
    error_log($e);
    apiReturnError($e->getMessage());
}

echo json_encode(array('error' => 0));
