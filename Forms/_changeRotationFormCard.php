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

if (empty($_POST['rotation'])) {
    formAPIError("No rotation provided.");
}

$rotation = trim($_POST['rotation']);
$rotations = FormCards::getValidRotationValues();

if (!in_array($rotation, $rotations)) {
    formAPIError("Invalid rotation provided.");
}

$formCardsT = new FormCards();
$existingOnForm = $formCardsT->fetchByFormIdAndPosition($form->id, $position);

if (!$existingOnForm) {
    if ($form->packz_template_path) {
        $existingOnForm = $formCardsT->assignCPSToFormCard($form->id, $position, null, null, $User->id, $rotation);
    } else {
        formAPIError("There is no CPS assigned to this form position {$existingOnForm->position}. Please assign a CPS first.");
    }
}

$existingOnForm->rotation = $rotation;
$existingOnForm->save();

$slot = new FormGridSlot($position, $existingOnForm);

echo json_encode(array(
    'error' => false,
    'slot' => $slot->toGrid(),
));
