<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.PaceJobs.php');

$projectsT = new Projects();

if (isset($_REQUEST['load_epace'])) {
    $epaceJob = null;
    $projectId = (int)$_REQUEST['load_epace'];
    $paceJobsT = new PaceJobs();
    $paceJob = $paceJobsT->fetchByProjectId($projectId);

    if($paceJob) {
        $epaceJob = $paceJob->job_number;
    }

    echo json_encode($epaceJob);
    exit();
}
