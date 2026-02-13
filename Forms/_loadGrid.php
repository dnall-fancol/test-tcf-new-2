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

try {
    $grid = new FormGrid($form);

    echo json_encode(array(
        'error' => false,
        'grid' => $grid->toGrid(),
    ));
} catch (Exception $e) {
    error_log($e);
    formAPIError($e->getMessage());
}
