<?php
require_once('../includes/config.inc.php');

if(empty($_REQUEST['id']) || empty($_REQUEST['collection']) || empty($_REQUEST['direction'])) {
    echo json_encode(array('error' => 'Incorrect arguments provided')); exit();
}

$id = $_REQUEST['id'];
$collection = $_REQUEST['collection'];
$direction = $_REQUEST['direction'];
$collectionPath = "../includes/class.{$collection}.php";

if(!class_exists($collection) && !require_once($collectionPath)) {
    echo json_encode(array('error' => 'Unable to include collection')); exit();
}

if(!class_exists($collection)) {
    echo json_encode(array('error' => 'Unable to find collection')); exit();
}

$collectionInst = new $collection();
$row = $collectionInst->fetchById($id);

if(!$row) {
    echo json_encode(array('error' => 'Unable to locate row')); exit();
}

$maxSequence = $collectionInst->getMaxSequence($row);

if($direction === 'increment' && $row->sequence == $maxSequence) {
    echo json_encode(array('error' => "Can't move down")); exit();
}

if($direction === 'decrement' && $row->sequence == 1) {
    echo json_encode(array('error' => "Can't move up")); exit();
}

$rowSequenceBefore = $row['sequence'];

if($direction === 'increment') {
    $row['sequence'] = $row['sequence'] + 1;
} else {
    $row['sequence'] = $row['sequence'] - 1;
}

if(substr($collection, -14) === 'SchedulePhases') {
    $res = mysql_query("select id from project_schedule_phases where project_schedule_id={$row['project_schedule_id']} AND sequence={$row['sequence']}");
} else if(substr($collection, -18) === 'ScheduleCategories') {
    if($row['parent_id']) {
        $res = mysql_query("select id from project_schedule_categories where parent_id={$row['parent_id']} AND sequence={$row['sequence']}");
    } else {
        $res = mysql_query("select id from project_schedule_categories where phase_id={$row['phase_id']} AND sequence={$row['sequence']}");
    }
} else if(substr($collection, -13) === 'ScheduleTasks') {
    $res = mysql_query("select id from project_schedule_tasks where category_id={$row['category_id']} AND sequence={$row['sequence']}");
} else if(substr($collection, -14) === 'TemplatePhases') {
    $res = mysql_query("select id from project_schedule_template_phases where template_id={$row['template_id']} AND sequence={$row['sequence']}");
} else if(substr($collection, -18) === 'TemplateCategories') {
    if($row['parent_id']) {
        $res = mysql_query("select id from project_schedule_template_categories where parent_id={$row['parent_id']} AND sequence={$row['sequence']}");
    } else {
        $res = mysql_query("select id from project_schedule_template_categories where template_phase_id={$row['template_phase_id']} AND sequence={$row['sequence']}");
    }
} else if(substr($collection, -13) === 'TemplateTasks') {
    $res = mysql_query("select id from project_schedule_template_tasks where template_category_id={$row['template_category_id']} AND sequence={$row['sequence']}");
} else {
    echo json_encode(array('error' => 'Error finding matching collection element')); exit();
}

$toSwapWithRowId = mysql_fetch_assoc($res);

if(!$toSwapWithRowId) {
    echo json_encode(array('error' => 'Matching collection element not found')); exit();
}

$toSwapWithRow = $collectionInst->fetchById($toSwapWithRowId['id']);

if(!$toSwapWithRow) {
    echo json_encode(array('error' => 'Swap row not found')); exit();
}

$toSwapWithRow['sequence'] = $rowSequenceBefore;

$row->save();
$toSwapWithRow->save();

echo json_encode(array('saved' => 1)); exit();
