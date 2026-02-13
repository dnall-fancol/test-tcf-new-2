<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.WeeklyTDSReportCSV.php');
require_once('../includes/class.ProjectCategories.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$projectCategoriesT = new ProjectCategories();
$allProjectCategories = $projectCategoriesT->fetchAll('name');

$csv_name = 'misc-files/BRWeeklyPrepressRepMilestones_' . date('Y-m-d') . '_' . strtotime('now') . '.csv';
$output = fopen($csv_name, 'w');

function sortGroupStatusCol($a, $b) {
    $aBreakout = WeeklyTDSReportCSV::breakoutKeyForSorting($a);
    $bBreakout = WeeklyTDSReportCSV::breakoutKeyForSorting($b);

    if ($aBreakout['group'] !== $bBreakout['group']) {
        return strnatcmp($aBreakout['group'], $bBreakout['group']);
    }

    if ($aBreakout['version'] !== $bBreakout['version']) {
        return strnatcmp($aBreakout['version'], $bBreakout['version']);
    }

    if ($aBreakout['side'] !== $bBreakout['side']) {
        return strnatcmp($bBreakout['side'], $aBreakout['side']);
    }

    if ($aBreakout['status'] !== $bBreakout['status']) {
        return strnatcmp($bBreakout['status'], $aBreakout['status']);
    }

    return strnatcmp($a, $b);
}

fputcsv($output, array(
    'Week Num',
    'Start Date',
    'End Date',
    'Milestone',
    'Project Category',
    'Num Estimated to Complete',
    'Num Completed on Time',
    'Num Completed Past Due',
));

$now = new DateTime;
//$now = $now->setISODate('2023', 52);
$from = new DateTime;
$from = $from->setISODate('2024', 1);

while ($from < $now) {
    $weekNum = $from->format('W');
    $startDate = $from->format('Y-m-d');
    $endHelp = new DateTime($from->format('Y-m-d H:i:s'));
    $endDate = $endHelp->modify('+6 days')->format('Y-m-d');
    $weeklyReport = new WeeklyTDSReportCSV($startDate, $endDate);

    foreach (array('sl_up', 'dm_up', 'prepro_meet', 'img_supp', 'text_supp', 'r1_proofs', 'r1_ret', 'r2_proofs', 'lic_proofs', 'r2_ret', 'impo_r1_pub', 'files_print') as $milestoneSysName) {
        foreach ($allProjectCategories as $projectCategory) {
            $weeklyReport->addSingleMilestoneEntry($milestoneSysName, $projectCategory);
        }
    }

    foreach ($weeklyReport->getRows() as $wrRow) {
        if ($wrRow['overallEstimatedForWeek'] || $wrRow['overallnumOnTimeForWeek'] || $wrRow['overallCompletedLastWeekNotIncluded']) {
            fputcsv($output, array(
                $weekNum,
                $startDate,
                $endDate,
                $wrRow['milestone'],
                $wrRow['project_category'],
                $wrRow['overallEstimatedForWeek'],
                $wrRow['overallnumOnTimeForWeek'],
                $wrRow['overallCompletedLastWeekNotIncluded'],
            ));
        }
    }

    $from->modify("+1 week");
}

fclose($output);

echo "Sched: https://toppscardfactory.rex3.com/RequestReports/{$csv_name}<br/>" . PHP_EOL;

$csv_name = 'misc-files/BRWeeklyPrepressRepProofs_' . date('Y-m-d') . '_' . strtotime('now') . '.csv';
$output = fopen($csv_name, 'w');

$now = new DateTime;
//$now = $now->setISODate('2023', 52);
$from = new DateTime;
$from = $from->setISODate('2024', 1);
$headerCols = array(
    'Week Num',
    'Start Date',
    'End Date',
    'Project Category',
);

$allWeekRows = array();
$allWeekStats = array();
$allStatColumns = array();

while ($from < $now) {
    $weekNum = $from->format('W');
    $startDate = $from->format('Y-m-d');
    $endHelp = new DateTime($from->format('Y-m-d H:i:s'));
    $endDate = $endHelp->modify('+6 days')->format('Y-m-d');
    $weeklyReport = new WeeklyTDSReportCSV($startDate, $endDate);
    $statsCat = $weeklyReport->getCPSDescription();

    foreach ($statsCat as $statsCatName => &$stats) {
        $row = array(
            $weekNum,
            $startDate,
            $endDate,
            $statsCatName,
        );

        foreach ($stats as $statK => $stat) {
            if (!in_array($statK, $allStatColumns, true)) {
                $allStatColumns[] = $statK;
            }

            $allWeekStats[$statsCatName][$weekNum] = $stats;
        }

        $allWeekRows[$statsCatName][$weekNum] = $row;
    }

    $from->modify("+1 week");
}

//usort($allStatColumns, 'strnatcmp');
usort($allStatColumns, 'sortGroupStatusCol');

foreach ($allWeekStats as &$allWeekStatsCat) {
    foreach ($allWeekStatsCat as &$allWeekStat) {
        foreach ($allStatColumns as $allStatColumn) {
            if (!array_key_exists($allStatColumn, $allWeekStat)) {
                $allWeekStat[$allStatColumn] = 0;
            }
        }

        //uksort($allWeekStat, 'strnatcmp');
        uksort($allWeekStat, 'sortGroupStatusCol');
    }

    uksort($allWeekStatsCat, 'strnatcmp');
}

$first = true;

foreach ($allWeekRows as $awrCatName => $allWeekCatRows) {
    foreach ($allWeekCatRows as $weekNum_ => $allWeekRow) {
        $wRow = $allWeekRow;

        foreach ($allWeekStats[$awrCatName][$weekNum_] as $allWeekStat_) {
            $wRow[] = $allWeekStat_;
        }

        if ($first) {
            $hRow = $headerCols;

            foreach ($allStatColumns as $allStatColumn_) {
                $hRow[] = $allStatColumn_;
            }

            fputcsv($output, $hRow);
        }

        fputcsv($output, $wRow);
        $first = false;
    }
}

fclose($output);

echo "Proofs: https://toppscardfactory.rex3.com/RequestReports/{$csv_name}<br/>" . PHP_EOL;
