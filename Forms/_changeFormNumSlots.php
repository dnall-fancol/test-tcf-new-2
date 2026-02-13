<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['formId'])) {
    formAPIError("No form id provided.");
}

if (empty($_POST['num'])) {
    formAPIError("No num provided.");
}

if (empty($_POST['prop'])) {
    formAPIError("No prop provided.");
}

$num = (int)$_POST['num'];
$prop = trim($_POST['prop']);
$formId = (int)$_POST['formId'];

if (!$num) {
    formAPIError("num not formatted.");
}

if (!$formId) {
    formAPIError("Form id not formatted.");
}

if (empty($prop)) {
    formAPIError("prop not formatted.");
}

$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (!$form) {
    formAPIError("Form not found.");
}

if (!in_array($prop, array('num_slots_total', 'num_slots_wide'))) {
    formAPIError("Invalid prop.");
}

$form->$prop = $num;
$form->save();

echo json_encode(array(
    'error' => false,
));
