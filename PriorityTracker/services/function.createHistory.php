<?php

function createHistory($prepressPriorityId)
{
    $resGroupExists = mysql_query("select * from prepress_priorities where id = {$prepressPriorityId}");
    $rowGroupExists = mysql_fetch_assoc($resGroupExists);

    if ($rowGroupExists) {
        $historyJ = json_encode($rowGroupExists);
        $historyJ = mysql_real_escape_string($historyJ);

        mysql_query("insert into prepress_priority_histories
            set prepress_priority_id = {$rowGroupExists['id']},
            history = '{$historyJ}'
            ");
    }
}
