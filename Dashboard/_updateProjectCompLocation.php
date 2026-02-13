<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$project = null;
$types = array('RAMPAGE', 'CLOUDFLOW_CLOUD',);
$type = null;

if (!empty($_POST['projectId'])) {
    $projectId = (int)$_POST['projectId'];

    if ($projectId) {
        $projectsT = new Projects();
        $project = $projectsT->fetchById($projectId);
    }
}

if (!empty($_POST['type'])) {
    if (in_array($_POST['type'], $types, true)) {
        $type = $_POST['type'];
    }
}

if ($project && $type) {
    $project->composition_system = $type;
    $project->save();
}
