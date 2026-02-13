<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.DelayedRequestReports.php');

set_time_limit(4000);
ini_set("memory_limit", "2000M");
ini_set("max_execution_time", "3500");

function processReport(DelayedRequestReport $rep)
{
    $rep->started_at = date("Y-m-d H:i:s");
    $rep->save();

    try {
        $generator = $rep->getGeneratorInstance();
        $generator->generate();
        $rep->generated_file_name = $generator->getFilePathFromCF();
        $rep->save();
        $rep->sendSuccessEmail($generator->getCcEmails());
    } catch (Exception $e) {
        $rep->errors = json_encode(array($e->getMessage()));
        $rep->save();
        error_log($e);
        echo $e->getMessage();
    }
}

$repsT = new DelayedRequestReports();

$reps = $repsT->fetchAll(
    $repsT->select()
        ->where('started_at IS NULL')
        ->order('created_at')
        ->limit(5)
);

foreach ($reps as $rep) {
    processReport($rep);
}
