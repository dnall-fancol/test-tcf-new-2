<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('../includes/class.CardPanels.php');
require_once('FormGrid.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['position'])) {
    formAPIError("No position provided.");
}

$position = (int)trim($_POST['position']);

if (!$position) {
    formAPIError("Position not formatted.");
}

if (empty($_POST['formId'])) {
    formAPIError("No formId provided.");
}

$formId = (int)trim($_POST['formId']);
$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (empty($form)) {
    formAPIError("No form found.");
}

if ($position > $form->num_slots_total) {
    formAPIError("Position is greater than the total number of slots.");
}
