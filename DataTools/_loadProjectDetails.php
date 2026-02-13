<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

function dpcError($msg)
{
    echo json_encode(array(
        'error' => true,
        'message' => $msg,
    ));

    exit();
}

function dpcSuccess($projectDetails)
{
    echo json_encode(array(
        'error' => false,
        'result' => $projectDetails,
    ));

    exit();
}

$projectId = null;

if (!empty($_GET['projectId'])) {
    $projectId = (int)$_GET['projectId'];
}

if (!$projectId) {
    dpcError('No project id provided.');
}

$projectsT = new Projects();
$project = $projectsT->fetchById($projectId);

if (!$project) {
    dpcError('Project not found.');
}

dpcSuccess(array(
    'id' => $project->id,
    'code' => $project->code,
    'clean_proofing' => (bool)$project->clean_proofing,
    'composition_system' => $project->composition_system,
    'tier' => $project->tier,
));
