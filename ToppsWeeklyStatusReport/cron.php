<?php

require_once('../includes/config.inc.php');
require_once('TWSRGenerator.php');
require_once('../includes/class.ToppsWeeklyStatusReports.php');

$twsrT = new ToppsWeeklyStatusReports();
$nextReport = $twsrT->fetchNextCron();

if ($nextReport) {
    $nextReport->started_at = date('Y-m-d H:i:s');
    $nextReport->save();

    try {
        $generator = new TWSRGenerator();
        $generator->generate();
        $nextReport->completed_at = date('Y-m-d H:i:s');
        $nextReport->file_name = $generator->getSaveFileName();
    } catch (Exception $e) {
        error_log($e);
        $nextReport->has_errors = 1;
        $nextReport->errors = $e->getMessage();
    }

    $nextReport->save();
}
