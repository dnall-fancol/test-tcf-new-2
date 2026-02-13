<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

if (empty($_POST['distId'])) {
    dcaError("No distribution type id provided.");
}

if (empty($_POST['projectId'])) {
    dcaError("No project provided.");
}

$distId = (int)$_POST['distId'];

if (!$distId) {
    dcaError("Distribution type id not formatted.");
}

$projectId = (int)$_POST['projectId'];

if (!$projectId) {
    dcaError("Project id not formatted.");
}

$distT = new PCRDistributionTypes();
$distType = $distT->fetchById($distId);

if (!$distType) {
    dcaError("No distribution type found.");
}

$projectsT = new Projects();
$project = $projectsT->fetchById($projectId);

if (!$project) {
    dcaError("No project found.");
}

$overridesT = new PCRProjectDistributionOverrides();

if ($overridesT->fetchByProjectId($project->id)) {
    dcaError("This project already has an override.");
}

$overridesT->insert(array(
    'project_id' => $project->id,
    'pcr_distribution_type_id' => $distType->id,
));

echo json_encode(array(
    'error' => false,
));

function dcaError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}
