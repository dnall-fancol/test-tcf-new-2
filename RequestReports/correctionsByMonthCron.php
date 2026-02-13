<?php

require_once('../includes/config.inc.php');
require_once('CorrectionsByMonth.php');

$csvName = 'misc-files/correctionsByMonth_' . date('Y-m-d') . '_' . uniqid('', true) . '.csv';
$csv = fopen($csvName, 'w');

$startDtO = new DateTime('2021-01-01');
$start = $startDtO->modify('first day of this month');
$endDtO = new DateTime('2021-12-31');
$end = $endDtO->modify('first day of next month');
$interval = DateInterval::createFromDateString('1 month');
$period = new DatePeriod($start, $interval, $end);

foreach ($period as $dt) {
    $dtStart = $dt->format("Y-m-d");
    $dtEnd = $dt->modify('last day of this month')->format('Y-m-d');
    $cbm = new CorrectionsByMonth($dtStart, $dtEnd);
    $numbers = $cbm->getNumbers();

    fputcsv($csv, array(
        "{$dtStart} - {$dtEnd}",
        '',
        '',
    ));

    foreach ($numbers as $projectCode => $projectCorrectionsNumber) {
        fputcsv($csv, array(
            '',
            $projectCode,
            $projectCorrectionsNumber,
        ));
    }

    fputcsv($csv, array(
        '',
        '',
        '',
    ));
}

fclose($csv);
