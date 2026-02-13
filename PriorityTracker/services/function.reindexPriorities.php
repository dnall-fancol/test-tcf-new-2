<?php

function reindexPriorities($indexUpTo = null)
{
    $resActivePPs = mysql_query("select id, priority_order
            from prepress_priorities 
            where active = 1 
            order by priority_order, updated_at desc");

    $cur = 1;

    while ($rowActivePPs = mysql_fetch_assoc($resActivePPs)) {
        if ($indexUpTo && $cur > $indexUpTo) {
            break;
        }

        if ((int)$rowActivePPs['priority_order'] !== (int)$cur) {
            mysql_query("update prepress_priorities 
                    set priority_order = {$cur} 
                    where id = " . $rowActivePPs['id']);
        }

        $cur++;
    }
}
