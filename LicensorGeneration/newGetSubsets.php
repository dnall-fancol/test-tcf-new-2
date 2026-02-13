<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');

$projectId = null;

if (isset($_GET['projectId'])) {
    $projectId = (int)$_GET['projectId'];
}

if (!$projectId) {
    throw new Exception('Project id not provided.');
}

$subsetsT = new Subsets();
$result = array();

foreach ($subsetsT->getSubsetsForProject($projectId) as $subset) {
    $result[] = array('id' => $subset->id, 'name' => $subset->name);
}

echo json_encode($result);
