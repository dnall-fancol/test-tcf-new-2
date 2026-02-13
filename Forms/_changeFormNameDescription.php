<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['formId'])) {
    formAPIError("No form id provided.");
}

if (empty($_POST['nameDescription'])) {
    formAPIError("No num provided.");
}

$nameDescription = trim($_POST['nameDescription']);
$formId = (int)$_POST['formId'];

if (!$nameDescription) {
    formAPIError("nameDescription not formatted.");
}

if (!$formId) {
    formAPIError("Form id not formatted.");
}

$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (!$form) {
    formAPIError("Form not found.");
}

$form->name_description = $nameDescription;
$form->save();

echo json_encode(array(
    'error' => false,
));
