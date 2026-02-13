<?php

require_once('../login/loginChecker.php');
require_once('services/function.deactivatePriority.php');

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
    apiReturnError('User requires role to deactivate groups.');
}

mysql_query("START TRANSACTION");

try {
    $prepressPriority = null;

    if (!empty($_POST['id'])) {
        $id = (int)$_POST['id'];

        if ($id) {
            $ppRes = mysql_query("select id, active from prepress_priorities where id = {$id}");
            $prepressPriority = mysql_fetch_assoc($ppRes);
        }
    }

    if (!$prepressPriority) {
        throw new Exception("Priority not found");
    }

    if (!$prepressPriority['active']) {
        throw new Exception("Priority is not active");
    }

    deactivatePriority($prepressPriority, $User, 'Deactivated by user');

    mysql_query("COMMIT");
} catch (Exception $e) {
    mysql_query("ROLLBACK");
    error_log($e);
    apiReturnError($e->getMessage());
}

echo json_encode(array('error' => 0));
