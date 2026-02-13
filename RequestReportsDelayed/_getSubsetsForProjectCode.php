<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');

$projectCode = null;

if (!empty($_GET['project_code'])) {
    $projectCode = trim($_GET['project_code']);
}

if (empty($projectCode)) {
    die('Bad project code.');
}

$projT = new Projects();
$project = $projT->fetchByCode($projectCode);

if (!$project) {
    die("Project does not exist.");
}

$subT = new Subsets();
$subsets = $subT->getSubsetsForProject($project->id);
$subRes = array();

foreach ($subsets as $subset) {
    $subRes[] = $subset->name;
}

echo json_encode($subRes);
