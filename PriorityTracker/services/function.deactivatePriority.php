<?php

require_once('function.reindexPriorities.php');
require_once('function.createHistory.php');

function deactivatePriority($prepressPriority, $User, $reason, $reindexImmediately = true)
{
    $userId = ($User && $User->id) ? $User->id : 68;

    mysql_query("update prepress_priorities
            set 
            updated_at = now(),
            updated_by_user_id = {$userId},
            priority_order = null,
            active = 0,
            active_reason = '{$reason}'
            where id = {$prepressPriority['id']}");

    createHistory($prepressPriority['id']);

    if ($reindexImmediately) {
        reindexPriorities();
    }
}
