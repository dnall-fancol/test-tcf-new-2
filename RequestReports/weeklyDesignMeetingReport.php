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

$current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('User');
$current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Project');
$current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Subset');
$current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Task');
$current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Due Date');

$current_row++;

function add_row($row, &$current_sheet, &$current_row)
{
    $dueDate = date('m/d/Y', strtotime($row['due_date']));

    $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($row['user_names']);
    $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($row['project_code']);
    $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($row['subset_name']);
    $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($row['task_name']);
    $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue($dueDate);

    $current_row++;
}

$subsetsT = new Subsets();
$milestonesT = new Milestones();
$usersT = new Users();

$resDesignFinalApprovals = mysql_query("
	SELECT
		su.design_final_approval_due_at task_due_at,
		su.id subset_id,
		su.name subset_name,
		pr.code project_code,
		pr.art_director
	FROM subsets su
	INNER JOIN components co ON su.component_id = co.id
	INNER JOIN projects pr ON co.project_id = pr.id
	WHERE
		pr.active
		AND NOT pr.is_test_project
		AND NOT pr.shipped_product
		AND NOT pr.billed
		AND su.design_final_approval_satisfied_at = '0000-00-00 00:00:00'
		AND su.design_final_approval_due_at <> '0000-00-00 00:00:00'
		AND (
			DATE(su.design_final_approval_due_at) <= CURRENT_DATE()
			OR su.design_final_approval_due_at BETWEEN NOW() and DATE_ADD(NOW(), INTERVAL 14 DAY)
		)
	ORDER BY su.design_final_approval_due_at ASC
");

$rows = array();

while ($rowDesignFinalApprovals = mysql_fetch_assoc($resDesignFinalApprovals)) {
    $subset = $subsetsT->fetchById($rowDesignFinalApprovals['subset_id']);
    $designTask = new DesignTask($subset, 'design_final_approval_due_at');

    $assigned_to_users = $designTask->get_assigned_flat();
    $user_names = array_map(function ($user) {
        return $user->getFirstInitialLastName();
    }, $assigned_to_users);
    $user_names_subset = implode(', ', $user_names);

    $row = array(
        'user_names' => $user_names_subset,
        'project_code' => $rowDesignFinalApprovals['project_code'],
        'subset_name' => $rowDesignFinalApprovals['subset_name'],
        'task_name' => 'Final Approval',
        'due_date' => $rowDesignFinalApprovals['task_due_at']
    );

    $rows[] = $row;
}

$designMasterMilestone = $milestonesT->fetchBySystemName('dm_up');

$resMasterDue = mysql_query("
	SELECT
		pgm.estimated_date task_due_at,
		su.id subset_id,
		su.name subset_name,
		pr.code project_code,
		pr.mastered_by,
		pgm.board_number
	FROM subsets su
	INNER JOIN components co ON su.component_id = co.id
	INNER JOIN projects pr ON co.project_id = pr.id
	INNER JOIN project_milestones pm ON pm.project_id = pr.id
	INNER JOIN proofgroup_milestones pgm ON pgm.project_milestone_id = pm.id AND pgm.subset_id = su.id
	WHERE
		pr.active
		AND NOT pr.is_test_project
		AND NOT pr.shipped_product
		AND NOT pr.billed
		AND pm.milestone_id = {$designMasterMilestone->id}
		AND pgm.estimated_date IS NOT NULL
		AND pgm.actual_date IS NULL
		AND (
			DATE(pgm.estimated_date) <= CURRENT_DATE()
			OR pgm.estimated_date BETWEEN NOW() and DATE_ADD(NOW(), INTERVAL 14 DAY)
		)
	ORDER BY pgm.estimated_date ASC
");

while ($rowMasterDue = mysql_fetch_assoc($resMasterDue)) {
    $subset = $subsetsT->fetchById($rowMasterDue['subset_id']);

    if ($rowMasterDue['mastered_by'] && $masteredBy = $usersT->fetchById($rowMasterDue['mastered_by'])) {
        $user_names_subset = $masteredBy->getFirstInitialLastName();
    } else {
        $user_names_subset = 'F. Harami'; // Just default it for now while we test.
    }

    $nm = $rowMasterDue['subset_name'];

    if ($rowMasterDue['board_number']) {
        $nm .= " - Board {$rowMasterDue['subset_name']}";
    }

    $row = array(
        'user_names' => $user_names_subset,
        'project_code' => $rowMasterDue['project_code'],
        'subset_name' => $nm,
        'task_name' => 'Design Master',
        'due_date' => $rowMasterDue['task_due_at']
    );

    $rows[] = $row;
}

usort($rows, function ($a, $b) {
    return strtotime($a['due_date']) - strtotime($b['due_date']);
});

foreach ($rows as $row_) {
    add_row($row_, $current_sheet, $current_row);
}

$current_sheet->getColumnDimension('A')->setWidth(25);
$current_sheet->getColumnDimension('B')->setWidth(15);
$current_sheet->getColumnDimension('C')->setWidth(35);
$current_sheet->getColumnDimension('D')->setWidth(20);
$current_sheet->getColumnDimension('E')->setWidth(15);

$current_sheet->setTitle('Tasks');

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$fileName = 'WeeklyDesignMeetingReport_' . strtotime('now') . '.xls';
$objWriter->save($fileName);

header("Location: " . $fileName);
exit();
