<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('FormGrid.php');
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

$highestFormNumber = $formsT->getHighestFormNumberForProject($form->project_id);
$sidesOnForm = $form->sidesInForm();
$sidesOnNewForm = array();
$formCardsT = new FormCards();
$formGrid = new FormGrid($form, false);
$grid = $formGrid->getGrid();

function getOppositeSide($side)
{
    if ($side === 'F') {
        return 'B';
    } else if ($side === 'B') {
        return 'F';
    }
}

function fullSideName($side)
{
    if ($side === 'F') {
        return 'front';
    } else if ($side === 'B') {
        return 'back';
    }
}

foreach ($sidesOnForm as $sideOnForm) {
    $sidesOnNewForm[] = getOppositeSide($sideOnForm);
}

try {
    $newFormId = $formsT->insert(array(
        'project_id' => $form->project_id,
        'name' => $highestFormNumber + 1,
        'name_description' => ($form->name_description) ? $form->name . "_" . implode("_", $sidesOnNewForm) : new Zend_Db_Expr('NULL'),
        'created_at' => date('Y-m-d H:i:s'),
        'created_by_user_id' => $User->id,
        'num_slots_total' => ($form->num_slots_total) ? $form->num_slots_total : new Zend_Db_Expr('NULL'),
        'num_slots_wide' => ($form->num_slots_wide) ? $form->num_slots_wide : new Zend_Db_Expr('NULL'),
        'gutter_cut' => ($form->gutter_cut) ? $form->gutter_cut : new Zend_Db_Expr('NULL'),
        'gripper' => ($form->gripper) ? $form->gripper : new Zend_Db_Expr('NULL'),
        'vendor' => ($form->vendor) ? $form->vendor : new Zend_Db_Expr('NULL'),
        'printer' => ($form->printer) ? $form->printer : new Zend_Db_Expr('NULL'),
        'card_size_w' => ($form->card_size_w) ? $form->card_size_w : new Zend_Db_Expr('NULL'),
        'card_size_h' => ($form->card_size_h) ? $form->card_size_h : new Zend_Db_Expr('NULL'),
        'sheet_size_w' => ($form->sheet_size_w) ? $form->sheet_size_w : new Zend_Db_Expr('NULL'),
        'sheet_size_h' => ($form->sheet_size_h) ? $form->sheet_size_h : new Zend_Db_Expr('NULL'),
    ));

    foreach ($grid as $row) {
        $rowEndPos = null;

        foreach ($row as $slot) {
            if ($rowEndPos === null) {
                $rowEndPos = $slot->getPosition() + $form->num_slots_wide - 1;
            }

            $formCard = $slot->getFormCard();

            if ($formCard && $formCard->card_panel_id) {
                $newSide = getOppositeSide($formCard->card_panel_side);
                $cardPanel = $formCard->getCardPanel();
                $subsetPanel = $cardPanel->getSubsetPanel();
                $newRotation = $formCard->rotation;

                if ($formCard->card_panel_side === 'F' && $newSide === 'B') {
                    if ($formCard->rotation === 'L') {
                        $newRotation = 'R';
                    } else if ($formCard->rotation === 'R') {
                        $newRotation = 'L';
                    }
                }

                if (!$subsetPanel['composition_not_required_' . fullSideName($newSide)]) {
                    $formCardsT->insert(array(
                        'form_id' => $newFormId,
                        'created_at' => date('Y-m-d H:i:s'),
                        'created_by_user_id' => $User->id,
                        'card_panel_id' => $formCard->card_panel_id,
                        'card_panel_side' => $newSide,
                        'assigned_by_user_id' => $User->id,
                        'assigned_at' => date('Y-m-d H:i:s'),
                        'rotation' => $newRotation,
                        'position' => $rowEndPos,
                    ));
                }
            }

            $rowEndPos--;
        }
    }

    echo json_encode(array(
        'error' => false,
        'newFormId' => $newFormId,
    ));
} catch (Exception $e) {
    error_log($e);
    formAPIError("Error creating new form from {$form->id}: " . $e->getMessage());
}
