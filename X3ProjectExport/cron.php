<?php
exit();
require_once('../includes/config.inc.php');
require_once('X3ProjectExportGenerator.php');
require_once('X3ProjectExportGeneratorVariables.php');

$x3pefT = new X3ProjectExportFiles();
$nextReport = $x3pefT->fetchNextCron();

if ($nextReport) {
    $nextReport->started_at = date('Y-m-d H:i:s');
    $nextReport->save();

    try {
        if ($nextReport->includesOnlyModule('variables')) {
            $generator = new X3ProjectExportGeneratorVariables($nextReport);
        } else {
            $generator = new X3ProjectExportGenerator($nextReport);
        }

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
