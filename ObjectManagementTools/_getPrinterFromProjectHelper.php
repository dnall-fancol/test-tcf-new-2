<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

$printer = null;

if (isset($_REQUEST['project_id'])) {
    $projectId = intval($_REQUEST['project_id']);
    $projectsT = new Projects();
    $project = $projectsT->fetchById($projectId);

    if ($project) {
        $printer = $project->get_print_vendor();
    }
}

if ($printer) {
    echo json_encode(array(
        'id' => $printer->id,
        'company' => $printer->company,
    ));
} else {
    echo json_encode(null);
}