<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['formId'])) {
    formAPIError("No form id provided.");
}

if (empty($_POST['subsetId'])) {
    formAPIError("No subset id provided.");
}

$subsetId = (int)$_POST['subsetId'];
$formId = (int)$_POST['formId'];

if (!$subsetId) {
    formAPIError("Subset id not formatted.");
}

if (!$formId) {
    formAPIError("Form id not formatted.");
}

$formsT = new Forms();
$subsetsT = new Subsets();
$form = $formsT->fetchById($formId);
$subset = $subsetsT->fetchById($subsetId);

if (!$form) {
    formAPIError("Form not found.");
}

if (!$subset) {
    formAPIError("Subset not found.");
}

$formSubsetsT = new FormSubsets();

if ($formSubsetsT->fetchByFormIdAndSubsetId($form->id, $subset->id)) {
    formAPIError("This subset already exists for this form.");
}

if ((int)$subset->getComponent()->project_id !== (int)$form->project_id) {
    formAPIError("Subset does not belong to the same project as the form.");
}

$formSubset = $formSubsetsT->createFormSubset($form->id, $subset, $User->id);

echo json_encode(array(
    'error' => false,
    'formSubset' => $formSubset->toArray(),
));
