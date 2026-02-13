<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['name'])) {
    formAPIError("No name provided.");
}

$name = (int)trim($_POST['name']);

if (empty($name)) {
    formAPIError("No name provided.");
}

if ($name < 1) {
    formAPIError("Form number must be greater than 0.");
}

$nameDescription = '';

if (!empty($_POST['nameDescription'])) {
    $nameDescription = trim($_POST['nameDescription']);
}

if (empty($_POST['slotsTotal'])) {
    formAPIError("No slots total provided.");
}

$slotsTotal = (int)trim($_POST['slotsTotal']);

if (empty($slotsTotal)) {
    formAPIError("No slots total provided.");
}

if ($slotsTotal < 1) {
    formAPIError("Slots total must be greater than 0.");
}

if (empty($_POST['slotsWide'])) {
    formAPIError("No slots wide provided.");
}

$slotsWide = (int)trim($_POST['slotsWide']);

if (empty($slotsWide)) {
    formAPIError("No slots wide provided.");
}

if ($slotsWide < 1) {
    formAPIError("Slots wide must be greater than 0.");
}

$projectId = (int)$_POST['projectId'];
$projectsT = new Projects();
$formsT = new Forms();

$project = $projectsT->fetchById($projectId);

if (!$project) {
    formAPIError("Invalid project id.");
}

$existingList = $formsT->fetchByProjectIdAndName($project->id, $name);

if ($existingList) {
    formAPIError("A form with this name already exists.");
}

$form = $formsT->createForm($project->id, $name, $User->id, $slotsTotal, $slotsWide, $nameDescription);

echo json_encode(array(
    'error' => false,
    'form' => $form->toArray(),
));
