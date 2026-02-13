<?php

require_once '../includes/cumulusQueueAPIHelper.php';
require_once '../includes/class.Subsets.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

if (empty($_POST['subsetId'])) {
    $apiHelper->sendErrorResponse("Subset id not provided.");
}

$subsetId = intval($_POST['subsetId']);

if (!$subsetId) {
    $apiHelper->sendErrorResponse("Subset id not formatted correctly.");
}

$subsetsT = new Subsets();

$subset = $subsetsT->fetchById($subsetId);

if (!$subset) {
    $apiHelper->sendErrorResponse("Subset not found for id {$subsetId}");
}

$subsetImagePlatesT = new SubsetImagePlates();
$imagePlateId = 0;

$select = $subsetImagePlatesT->select()
    ->from("subset_panels", array())
    ->join("subset_image_plates", "subset_image_plates.subset_panel_id = subset_panels.id")
    ->where("subset_image_plates.image_plate_id = ?", $imagePlateId)
    ->where("subset_panels.subset_id = ?", $subset->id);

$subsetImagePlates = $subsetImagePlatesT->fetchAll($select);
$message = "No plates found.";

if (count($subsetImagePlates)) {
    $message = "Subset image plates retrieved.";
}

$apiHelper->sendSuccessResponse($message, array('subset_image_plates' => $subsetImagePlates->toArray()));
