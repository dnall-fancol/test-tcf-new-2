<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.JobJackets.php');

if (TCF_APP_ENV === 'PROD') {
    define('IS_EPACE_STAGING', false);
} else {
    define('IS_EPACE_STAGING', true);
}

require_once('class.EPace.php');

if (empty($_GET['paceJobPartId'])) {
    die("Pace job part id not found.");
}

$paceJobPartsT = new PaceJobParts();
$paceJobPartId = intval($_GET['paceJobPartId']);
$paceJobPart = $paceJobPartsT->fetchById($paceJobPartId);

if (!$paceJobPart) {
    die("Pace job part not found.");
}

$paceJob = $paceJobPart->paceJob();

$epace = new EPace(IS_EPACE_STAGING);

$report_path = 'reports/jobcontrol/jobcontrol-jacket-prep-CC.rpt?init=pdf';

$prompts['prompt0'] = $paceJob->job_number;
$prompts['prompt1'] = $paceJobPart->job_part;

foreach ($prompts as $key => $val) {
    $report_path .= '&' . urlencode($key) . '=' . urlencode($val);
}

$report = $epace->getFileByPath($report_path);

if (substr($report, 0, 5) == '%PDF-') {
    header("Content-type: application/pdf");
    header('Content-Disposition: attachment; filename="prep_ticket.pdf"');
}

echo $report;
