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
    $ppRes = mysql_query("select * 
            from prepress_priorities 
            where active = 1");

    while ($prepressPriority = mysql_fetch_assoc($ppRes)) {
        deactivatePriority(
            $prepressPriority,
            $User,
            'Deactivated by user',
            false
        );
    }

    reindexPriorities();

    mysql_query("COMMIT");
} catch (Exception $e) {
    mysql_query("ROLLBACK");
    error_log($e);
    apiReturnError($e->getMessage());
}

echo json_encode(array('error' => 0));
