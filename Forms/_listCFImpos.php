<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('FormGrid.php');
require_once('_formAPIFuncs.php');

if (empty($_GET['formId'])) {
    formAPIError("No formId provided.");
}

$formId = (int)trim($_GET['formId']);
$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (empty($form)) {
    formAPIError("No form found.");
}

$requests = array();
$impositionsIndexedBySide = $form->getImpositionsIndexedBySide();

foreach ($impositionsIndexedBySide as $impoSide => $imposition) {
    if ($imposition) {
        $requests[] = $imposition;
    }
}

echo json_encode(array(
    'error' => false,
    'impos' => $requests,
));
