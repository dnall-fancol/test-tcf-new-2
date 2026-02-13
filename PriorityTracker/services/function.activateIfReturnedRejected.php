<?php

require_once('function.createHistory.php');
require_once('function.activatePriority.php');

function activateIfReturnedRejected($projectId, $groupType, $groupId, $groupSide, $userId)
{
    $resGroupExists = mysql_query("select *
            from prepress_priorities 
            where project_id = {$projectId} 
                and group_type = '{$groupType}' 
                and group_id = {$groupId} 
                and group_side = '{$groupSide}'
                and active = 0
                and active_reason like 'Proof published%'");

    $rowGroupExists = mysql_fetch_assoc($resGroupExists);

    if ($rowGroupExists) {
        $lastPriority = null;

        $resLastHistoryWithPriority = mysql_query("select history
            from prepress_priority_histories
            where prepress_priority_id = {$rowGroupExists['id']}
            order by id desc");

        while ($rowLastHistoryWithPriority = mysql_fetch_assoc($resLastHistoryWithPriority)) {
            $historyJ = json_decode($rowLastHistoryWithPriority['history'], true);

            if ($historyJ && $historyJ['priority_order']) {
                $lastPriority = $historyJ['priority_order'];
                break;
            }
        }

        if ($lastPriority) {
            activatePriority(
                $rowGroupExists,
                $userId,
                $lastPriority,
                "notes",
                'Proof returned rejected'
            );
        }
    }
}
