<?php

require_once('function.reindexPriorities.php');
require_once('function.createHistory.php');

function activatePriority($prepressPriority,
                          $userId,
                          $priorityOrder,
                          $notes,
                          $activeReason,
                          $reindexImmediately = true)
{
    mysql_query("update prepress_priorities
            set 
            updated_at = now(),
            updated_by_user_id = {$userId},
            priority_order = {$priorityOrder},
            notes = {$notes},
            active = 1,
            active_reason = '{$activeReason}'
            where id = {$prepressPriority['id']}");

    createHistory($prepressPriority['id']);

    if ($reindexImmediately) {
        reindexPriorities();
    }
}
