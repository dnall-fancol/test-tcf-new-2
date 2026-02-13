<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DesignTask.php');

$years = array('17');

if(!empty($_GET['year'])) {
    $years = explode(',', trim($_GET['year']));
}

$subsetsT = new Subsets();

$subsetsQ = $subsetsT->select()->setIntegrityCheck(false)
    ->from('subsets', array('subsets.*'))
    ->join('components', 'components.id = subsets.component_id', array())
    ->join('projects', 'projects.id = components.project_id', array('project_code' => 'projects.code'))
    ->order(array('projects.code', 'subsets.name'));

$yearQ = '(1<>1';

foreach($years as $year) {
    $year = intval(trim($year));
    $yearQ .= " OR projects.code LIKE '{$year}%'";
    $yearQ .= " OR projects.code LIKE 'T{$year}%'";
}

$yearQ .= ')';

$subsetsQ->where($yearQ);

/**
 * @var Subset[] $subsets
 */
$subsets = $subsetsT->fetchAll($subsetsQ);

$fileName = "DesignScheduleYearlyReport.csv";

header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header('Content-Description: File Transfer');
header("Content-type: text/csv");
header("Content-Disposition: attachment; filename={$fileName}");
header("Expires: 0");
header("Pragma: public");

$fp = fopen('php://output', 'w');

$row = array(
    'Project',
    'Subset'
);

foreach(DesignTask::$design_milestones as $design_milestone) {
    $row[] = $design_milestone['name'] . " Estimated";
    $row[] = $design_milestone['name'] . " Satisfied";
}

$row[] = 'Master Due Estimated';
$row[] = 'Master Due Satisfied';
$row[] = 'Design Notes';
$row[] = 'DNR';

fputcsv($fp, $row);

foreach ($subsets as $subset) {
    $row = array(
        $subset['project_code'],
        $subset->name,
    );

    foreach(DesignTask::$design_milestones as $design_milestone) {
        $designTask = new DesignTask($subset, $design_milestone['estimated_date']);
        $row[] = $designTask->get_estimated_date('Y-m-d');
        $row[] = $designTask->get_satisfied_date('Y-m-d');
    }

    $row[] = $subset->getMasterDueDateDisplay('Y-m-d');
    $row[] = $subset->getMasterActualDate('Y-m-d');

    $row[] = $subset->design_notes;

    $row[] = ($subset->design_not_required) ? 'DNR' : '';

    fputcsv($fp, $row);
}

fclose($fp);

exit();