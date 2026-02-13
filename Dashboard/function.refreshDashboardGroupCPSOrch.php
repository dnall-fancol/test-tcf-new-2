<?php

require_once('../api/dashCrons.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

function refreshDashboardGroupCPSOrch($query, $refreshImagesReceived = false)
{
    $totalProcessed = 0;
    $maxToProcess = 24;
    $totalLoops = 0;
    $maxLoops = 60;
    $loopsSinceSleep = 0;
    $loopsToSleep = 4;
    $maxToFetch = 2;
    $query = "{$query} LIMIT {$maxToFetch}";
    $lastPriority = 6;

    while ($totalProcessed < $maxToProcess && $totalLoops < $maxLoops) {
        $res = mysql_query($query);

        if ($res === false) {
            //error_log("Refresh Dash Orch query returned false: {$query}");
            exit();
        } else {
            $numProcessedThisLoop = 0;
            RDGSProcess($res, $numProcessedThisLoop, $lastPriority, $refreshImagesReceived);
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

function RDGSProcess(&$res, &$numProcessedThisLoop, &$lastPriority, $refreshImagesReceived)
{
    $subset_cps_to_refresh = array();

    while ($entry = mysql_fetch_assoc($res)) {
        $subset_id = DashCronAPI::verify_ok_id($entry['subset_id']);

        if ($subset_id) {
            $subset_cps_to_refresh[] = $subset_id;
            $numProcessedThisLoop++;
            $lastPriority = (int)$entry['priority'];
        }
    }

    if (count($subset_cps_to_refresh)) {
        DashCronAPI::refresh_multiple_queue_subset_cps($subset_cps_to_refresh, $refreshImagesReceived);
    }
}
