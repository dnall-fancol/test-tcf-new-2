<?php

require_once('../login/loginChecker.php');

require_once('../includes/class.Projects.php');
require_once('../includes/class.ProofgroupMilestones.php');
require_once('../includes/class.Board.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load("../info/SubjectGroups.xls");
$current_sheet = $objPHPExcel->setActiveSheetIndex(0);
$current_row = 1;

$current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Project');
$current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Project Name');
$current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Group');
$current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Subject List Due');
$current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Subject List Completed');
$current_sheet->getCellByColumnAndRow(5, $current_row)->setValue('R1 Due');
$current_sheet->getCellByColumnAndRow(6, $current_row)->setValue('Files Due');
$current_sheet->getCellByColumnAndRow(7, $current_row)->setValue('Num Subjects');
$current_sheet->getCellByColumnAndRow(8, $current_row)->setValue('Subject List');

$current_row++;

function add_row($row, &$current_sheet, &$current_row)
{
    $dueDate = '';
    $completedDate = '';
    $r1Due = '';
    $filesDue = '';

    if ($row['due_date']) {
        $dueDate = date('m/d/Y', strtotime($row['due_date']));
    }

    if ($row['completed_date']) {
        $completedDate = date('m/d/Y', strtotime($row['completed_date']));
    }

    if ($row['r1_estimate']) {
        $r1Due = date('m/d/Y', strtotime($row['r1_estimate']));
    }

    if ($row['files_estimate']) {
        $filesDue = date('m/d/Y', strtotime($row['files_estimate']));
    }

    $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($row['project_code']);
    $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($row['project_name']);
    $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($row['subset_name']);
    $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($dueDate);
    $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue($completedDate);
    $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue($r1Due);
    $current_sheet->getCellByColumnAndRow(6, $current_row)->setValue($filesDue);
    $current_sheet->getCellByColumnAndRow(7, $current_row)->setValue($row['num_subjects']);
    $current_sheet->getCellByColumnAndRow(8, $current_row)->setValue(URL_APPLICATION_BASE . "Excel_V2/subjectListUploads.php?project_id={$row['project_id']}");

    $current_row++;
}

$subsetsT = new Subsets();
$milestonesT = new Milestones();
$usersT = new Users();
$rows = array();

$subjectListMilestone = $milestonesT->fetchBySystemName('sl_up');

$maxPastDays = 365;

$resPgm = mysql_query("
	SELECT
		pgm.estimated_date task_due_at,
		pgm.actual_date task_complete_at,
        pgm.subset_id,
        pgm.board_number,
		pr.code project_code,
		pr.name project_name,
        pr.id project_id
    FROM proofgroup_milestones pgm
	INNER JOIN project_milestones pm ON pm.id = pgm.project_milestone_id
	INNER JOIN projects pr ON pm.project_id = pr.id
	WHERE
		pr.active
		AND NOT pr.is_test_project
		AND NOT pr.shipped_product
		AND pgm.applicable
	    AND pm.milestone_id = {$subjectListMilestone->id}
	    AND (pgm.subset_id IS NOT NULL OR pgm.board_number IS NOT NULL)
        AND (pgm.estimated_date IS NOT NULL OR pgm.actual_date IS NOT NULL)
	    AND (pgm.estimated_date > DATE_SUB(NOW(), INTERVAL {$maxPastDays} DAY) OR pgm.actual_date > DATE_SUB(NOW(), INTERVAL {$maxPastDays} DAY))
	ORDER BY CASE
        WHEN pgm.estimated_date IS NOT NULL THEN pgm.estimated_date
        WHEN pgm.actual_date IS NOT NULL THEN pgm.actual_date
        ELSE pgm.id END 
");

$pgmT = new Proofgroupmilestones();

function containsWord($str, $word)
{
    return !!preg_match('#\\b' . preg_quote($word, '#') . '\\b#i', $str);
}

while ($rowPgm = mysql_fetch_assoc($resPgm)) {
    if ($rowPgm['subset_id']) {
        $subset = $subsetsT->fetchById($rowPgm['subset_id']);

        if (!$subset) {
            continue;
        }

        $groupName = $subset->name;
        $allSubsetNames = array($subset->name, $subset->getComponent()->name);

        if ($rowPgm['board_number']) {
            $groupName .= " - Board {$rowPgm['board_number']}";
        }
    } else {
        $groupName = "Board: {$rowPgm['board_number']}";
        $board = new Board($rowPgm['project_id'], $rowPgm['board_number']);
        $allSubsetNames = array();
        $subsetsInBoard = $board->get_subsets();
        foreach ($subsetsInBoard as $subsetInBoard) {
            $allSubsetNames[] = $subsetInBoard->name;
            $allSubsetNames[] = $subsetInBoard->getComponent()->name;
        }
    }

    $hasAutoOrRelic = false;

    foreach ($allSubsetNames as $subName) {
        $subName_ = strtolower($subName);

        if (strpos($subName_, 'autograph') !== false) {
            $hasAutoOrRelic = true;
            break;
        } else if (strpos($subName_, 'autos') !== false) {
            $hasAutoOrRelic = true;
            break;
        } else if (strpos($subName_, 'relic') !== false) {
            $hasAutoOrRelic = true;
            break;
        } else if (containsWord($subName_, 'auto')) {
            $hasAutoOrRelic = true;
            break;
        }
    }

    if (!$hasAutoOrRelic) {
        continue;
    }

    if ($rowPgm['subset_id']) {
        $resNumSubjects = mysql_query("
            SELECT cs.id
            FROM subsets su
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE
                su.id = {$rowPgm['subset_id']}
                AND ca.active = 1");

        $r1Estimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('r1_proofs', $rowPgm['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);
        $filesEstimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('files_print', $rowPgm['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);
    } else {
        $resNumSubjects = mysql_query("
            SELECT cs.id
            FROM subsets su
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE
                su.proof_by_board = 1
                AND co.project_id = {$rowPgm['project_id']}
                AND cp.board = {$rowPgm['board_number']}
                AND ca.active = 1");

        $r1Estimate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('r1_proofs', $rowPgm['project_id'], $rowPgm['board_number'], null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
        $filesEstimate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('files_print', $rowPgm['project_id'], $rowPgm['board_number'], null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED, true, true);
    }

    $numSubjects = mysql_num_rows($resNumSubjects);

    $row = array(
        'num_subjects' => $numSubjects,
        'project_code' => $rowPgm['project_code'],
        'project_name' => $rowPgm['project_name'],
        'subset_name' => $groupName,
        'project_id' => $rowPgm['project_id'],
        'due_date' => $rowPgm['task_due_at'],
        'completed_date' => $rowPgm['task_complete_at'],
        'r1_estimate' => $r1Estimate,
        'files_estimate' => $filesEstimate,
    );

    $rows[] = $row;
}

usort($rows, function ($a, $b) {
    return strtotime($a['due_date']) - strtotime($b['due_date']);
});

foreach ($rows as $row_) {
    add_row($row_, $current_sheet, $current_row);
}

$current_sheet->getColumnDimension('A')->setWidth(15);
$current_sheet->getColumnDimension('B')->setWidth(60);
$current_sheet->getColumnDimension('C')->setWidth(60);
$current_sheet->getColumnDimension('D')->setWidth(25);
$current_sheet->getColumnDimension('E')->setWidth(25);
$current_sheet->getColumnDimension('F')->setWidth(25);
$current_sheet->getColumnDimension('G')->setWidth(25);
$current_sheet->getColumnDimension('H')->setWidth(25);
$current_sheet->getColumnDimension('I')->setWidth(60);

$current_sheet->setTitle('Tasks');

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$fileName = 'misc-files\RelicCoordinatorReport_' . date('Y-m-d_H_i_s') . '.xls';
$objWriter->save($fileName);

header("Location: " . $fileName);
exit();
