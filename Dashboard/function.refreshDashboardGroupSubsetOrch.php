<?php

require_once('../api/dashCrons.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

function refreshDashboardGroupSubsetOrch($mod)
{
    $totalProcessed = 0;
    $maxToProcess = 24;
    $totalLoops = 0;
    $maxLoops = 60;
    $loopsSinceSleep = 0;
    $loopsToSleep = 4;
    $maxToFetch = 2;
    $lastPriority = 6;

    /*
     AND (
                qu.priority > 5
                OR HOUR(now()) >= 20
                OR HOUR(now()) <= 6
                OR WEEKDAY(now()) >= 5
            )
     */

    while ($totalProcessed < $maxToProcess && $totalLoops < $maxLoops) {
        $query = "SELECT qu.*
          FROM dashboard_api_refresh_queue_subsets qu
          WHERE 
            qu.stage = 1
            AND mod(qu.subset_id, 2) = {$mod}
          ORDER BY 
                CASE WHEN qu.priority > 5 THEN 1 ELSE 0 END DESC, 
                qu.dt_added, 
                qu.subset_id
          LIMIT {$maxToFetch}";

        $res = mysql_query($query);

        if ($res === false) {
            //error_log("Refresh Dash Sub Orch query returned false: {$query}");
            exit();
        } else {
            $numProcessedThisLoop = 0;
            RDGSProcess($res, $numProcessedThisLoop, $lastPriority);
            mysql_free_result($res);
            $totalProcessed += $numProcessedThisLoop;
            $totalLoops++;
            $loopsSinceSleep++;

            if ($lastPriority <= 5) {
                sleep(8);
                $loopsSinceSleep = 0;
            } else if ($loopsSinceSleep >= $loopsToSleep || $numProcessedThisLoop === 0) {
                sleep(4);
                $loopsSinceSleep = 0;
            } else {
                sleep(1);
            }
        }
    }
}

function RDGSProcess(&$res, &$numProcessedThisLoop, &$lastPriority)
{
    $subsets_to_refresh = array();

    while ($entry = mysql_fetch_assoc($res)) {
        $subset_id = DashCronAPI::verify_ok_id($entry['subset_id']);

        if ($subset_id) {
            $subsets_to_refresh[] = $subset_id;
            $numProcessedThisLoop++;
            $lastPriority = (int)$entry['priority'];
        }
    }

    if (count($subsets_to_refresh)) {
        DashCronAPI::refresh_multiple_queue_subset($subsets_to_refresh);
    }
}
