<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

header('Content-Type: application/json');

function returnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

if (!isset($_GET['coordinatorId'])) {
    returnError('No coordinator element found.');
}

if (empty($_GET['coordinatorId'])) {
    returnError('No coordinator supplied.');
}

$coordinatorId = (int)$_GET['coordinatorId'];

if (!$coordinatorId) {
    returnError('Coordinator value not found.');
}

$usersT = new Users();
$coordinator = $usersT->fetchById($coordinatorId);

if (!$coordinator) {
    returnError("Coordinator not found.");
}

$projectsT = new Projects();
$projects = $projectsT->fetchAll(
    $projectsT->select()
        ->where('active = 1')
        ->where('shipped_product = 0')
        ->where('is_test_project = 0')
        ->where(
            '(production_coordinator = ? OR production_coordinator_topps = ? OR subject_list_editor = ? OR art_director = ? OR designer = ? OR lead_designer = ?)',
            $coordinator->id, $coordinator->id, $coordinator->id, $coordinator->id, $coordinator->id, $coordinator->id
        )
        ->order('code')
);

$projectCodes = array();
foreach ($projects as $project) {
    $projectCodes[] = $project->code;
}

echo json_encode(array(
    'projects' => $projectCodes,
    'error' => false,
    'message' => '',
));
