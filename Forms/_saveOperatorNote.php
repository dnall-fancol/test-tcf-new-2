<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('FormGrid.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.Impositions.php');
require_once('../includes/function.createExternalRequest.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['formId'])) {
    formAPIError("No form id provided.");
}

$formId = (int)$_POST['formId'];

if (!$formId) {
    formAPIError("Form id not formatted.");
}

$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (!$form) {
    formAPIError("Form not found.");
}

$note = trim($_POST['note']);

if ($note === '') {
    $note = new Zend_Db_Expr('NULL');
}

$form->operator_note = $note;
$form->save();

echo json_encode(array(
    'error' => false,
));
