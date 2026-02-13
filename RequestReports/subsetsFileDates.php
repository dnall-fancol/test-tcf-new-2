<?php
require_once('../login/loginChecker.php');

require_once('../includes/class.Projects.php');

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
$current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Subset / Board');
$current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Estimate');
$current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Actual');

$current_row++;

function add_row($row, &$current_sheet, &$current_row) {
	if ($row['due_date']) {
		$dueDate = date('m/d/Y', strtotime($row['due_date']));
	} else {
		$dueDate = '';
	}

	if ($row['done_date']) {
		$doneDate = date('m/d/Y', strtotime($row['done_date']));
	} else {
		$doneDate = '';
	}

	$current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($row['project_code']);
	$current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($row['group_name']);
	$current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($dueDate);
	$current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($doneDate);

	$current_row++;
}

$subsetsT = new Subsets();
$milestonesT = new Milestones();

$milestone = $milestonesT->fetchBySystemName('files_print');

$res = mysql_query("
	SELECT
		pgm.estimated_date task_due_at,
		pgm.actual_date task_done_at,
		pr.code project_code,
		pgm.subset_id,
		pgm.board_number
	FROM projects pr
	INNER JOIN project_milestones pm ON pm.project_id = pr.id
	INNER JOIN proofgroup_milestones pgm ON pgm.project_milestone_id = pm.id
	WHERE
		pr.active
		AND NOT pr.is_test_project
		AND NOT pr.shipped_product
		AND NOT pr.billed
		AND pm.milestone_id = {$milestone->id}
	ORDER BY pgm.estimated_date
");

while($row = mysql_fetch_assoc($res)) {
	if ($row['subset_id']) {
        $subset = $subsetsT->fetchById($row['subset_id']);
        $groupName = $subset->name;

        if ($row['board_number']) {
            $groupName .= " - Board {$row['board_number']}";
        }
	} else {
        $groupName = 'Board: ' . $row['board_number'];
	}

	$row = array(
		'project_code' => $row['project_code'],
		'group_name' => $groupName,
		'due_date' => $row['task_due_at'],
		'done_date' => $row['task_done_at']
	);

	$rows[] = $row;
}

usort($rows, function($a, $b) {
	return strtotime($a['due_date']) - strtotime($b['due_date']);
});

foreach($rows as $row_) {
	add_row($row_, $current_sheet, $current_row);
}

$current_sheet->getColumnDimension('A')->setWidth(25);
$current_sheet->getColumnDimension('B')->setWidth(15);
$current_sheet->getColumnDimension('C')->setWidth(35);
$current_sheet->getColumnDimension('D')->setWidth(20);
$current_sheet->getColumnDimension('E')->setWidth(15);

$current_sheet->setTitle('Tasks');

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$fileName = 'SubsetsFileDates_'.strtotime('now').'.xls';
$objWriter->save($fileName);

header("Location: ".$fileName);
exit();
