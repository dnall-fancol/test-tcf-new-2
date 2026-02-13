<?php

require_once '../includes/cumulusQueueAPIHelper.php';
require_once '../includes/class.Projects.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

if (empty($_POST['id'])) {
    $apiHelper->sendErrorResponse("Project id not provided.");
}

$id = intval($_POST['id']);

if (!$id) {
    $apiHelper->sendErrorResponse("Project id not formatted correctly.");
}

$projectsT = new Projects();

$project = $projectsT->fetchById($id);

if (!$project) {
    $apiHelper->sendErrorResponse("Project not found for id {$id}");
}

$retouchVendor = $project->get_retouch_vendor();
$retouchVendorInfo = null;
$message = "No retouch vendor set for project.";

if ($retouchVendor) {
    $retouchVendorInfo = $retouchVendor->toArray();
    $message = "Retouch vendor fetched.";
}

$apiHelper->sendSuccessResponse($message, array('retouch_vendor' => $retouchVendorInfo));
