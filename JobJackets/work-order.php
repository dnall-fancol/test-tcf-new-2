<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.JobJackets.php');

if (TCF_APP_ENV === 'PROD') {
    define('IS_EPACE_STAGING', false);
} else {
    define('IS_EPACE_STAGING', true);
}

require_once('class.EPace.php');

if (empty($_GET['changeOrderId'])) {
    die("Change order id not found.");
}

$epace = new EPace(IS_EPACE_STAGING);

$report_path = 'reports/jobcontrol/extra/jobcontrol-changeorder.rpt?init=pdf';

$prompts['prompt0'] = $_GET['changeOrderId'];

foreach ($prompts as $key => $val) {
    $report_path .= '&' . urlencode($key) . '=' . urlencode($val);
}

$report = $epace->getFileByPath($report_path);

if (substr($report, 0, 5) == '%PDF-') {
    header("Content-type: application/pdf");
    header('Content-Disposition: attachment; filename="work_order.pdf"');
}

echo $report;
