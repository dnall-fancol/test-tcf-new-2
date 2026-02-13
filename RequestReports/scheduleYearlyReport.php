<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DesignTask.php');

$years = array(23);

$milestones = array(
    'Subject List Upload',
    'Images Supplied',
    'Text Content Supplied',
);

if (!empty($_GET['year'])) {
    $years = array();
    $yrs = explode(',', trim($_GET['year']));

    foreach ($yrs as $year) {
        $year = intval(trim($year));

        if ($year) {
            $years[] = $year;
        }
    }
}

if (!count($years)) {
    die('No years provided.');
}

$codeSearch = " AND (";
$codeOrs = array();

foreach ($years as $yearIn) {
    $codeOrs[] = " pr.code LIKE '{$yearIn}%' ";
}

$codeSearch .= implode(' OR ', $codeOrs);
$codeSearch .= " ) ";

$milestoneSearch = " AND (";
$milestoneOrs = array();

foreach ($milestones as $ms) {
    $milestoneOrs[] = " m.name = '{$ms}' ";
}

$milestoneSearch .= implode(' OR ', $milestoneOrs);
$milestoneSearch .= " ) ";

$query = "SELECT
                pgm.estimated_date,
                pgm.actual_date,
                s.name subset_name,
                pgm.board_number,
                pr.code project_code,
                m.name milestone_name
            FROM proofgroup_milestones pgm
            INNER JOIN project_milestones pm ON pm.id = pgm.project_milestone_id
            INNER JOIN milestones m ON pm.milestone_id = m.id
            INNER JOIN projects pr ON pm.project_id = pr.id
            LEFT JOIN subsets s ON pgm.subset_id = s.id
            WHERE
                NOT pr.is_test_project
                AND pgm.applicable
                AND (pgm.subset_id IS NOT NULL OR pgm.board_number IS NOT NULL)
                AND pgm.estimated_date IS NOT NULL
                {$codeSearch}            
                {$milestoneSearch}
            ORDER BY pr.code, s.name, pgm.board_number";

$resPgm = mysql_query($query);
$table = array();

while ($rowPgm = mysql_fetch_assoc($resPgm)) {
    $groupName = "";

    if ($rowPgm['subset_name']) {
        $groupName .= " {$rowPgm['subset_name']}";
    }

    if ($rowPgm['board_number']) {
        $groupName .= " Board: {$rowPgm['board_number']}";
    }

    $key = $rowPgm['project_code'] . "_" . $groupName;

    if (!isset($table[$key])) {
        $baseArr = array(
            'Project' => $rowPgm['project_code'],
            'Group' => trim($groupName),
        );

        foreach ($milestones as $milestoneNm) {
            $baseArr[$milestoneNm . ' Estimated'] = '';
            $baseArr[$milestoneNm . ' Satisfied'] = '';
        }

        $table[$key] = $baseArr;
    }

    if ($rowPgm['estimated_date']) {
        $table[$key][$rowPgm['milestone_name'] . ' Estimated'] = $rowPgm['estimated_date'];
    }

    if ($rowPgm['actual_date']) {
        $table[$key][$rowPgm['milestone_name'] . ' Satisfied'] = $rowPgm['actual_date'];
    }
}

$fileName = "PrepressYearlyReport.csv";
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header('Content-Description: File Transfer');
header("Content-type: text/csv");
header("Content-Disposition: attachment; filename={$fileName}");
header("Expires: 0");
header("Pragma: public");
$fp = fopen('php://output', 'w');
$row = 1;

foreach ($table as $tblRow) {
    if ($row === 1) {
        fputcsv($fp, array_keys($tblRow));
    }

    fputcsv($fp, $tblRow);
    $row++;
}

fclose($fp);
