<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('../includes/class.CardPanels.php');
require_once('FormGrid.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['formCardIds'])) {
    formAPIError("No formCardIds provided.");
}

$formCardIds = $_POST['formCardIds'];

if (!$formCardIds || !is_array($formCardIds) || !count($formCardIds)) {
    formAPIError("formCardIds not formatted.");
}

$formCardsT = new FormCards();
$validatedFormCardIds = array();

foreach ($formCardIds as &$formCardId) {
    $formCardId = (int)trim($formCardId);

    if ($formCardId) {
        $validatedFormCardIds[] = $formCardId;
    }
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

$copyMap = array(
    'up' => (!empty($_POST['copy']['up'])) ? 1 : 0,
    'down' => (!empty($_POST['copy']['down'])) ? 1 : 0,
    'right' => (!empty($_POST['copy']['right'])) ? 1 : 0,
    'left' => (!empty($_POST['copy']['left'])) ? 1 : 0,
);

$formCards = $formCardsT->fetchAll(
    $formCardsT
        ->select()
        ->where('id IN (?)', $validatedFormCardIds)
        ->where('form_id = ?', $form->id)
        ->order('position')
);

if (!count($formCards)) {
    formAPIError("No form cards found.");
}

$rotation = null;
$unassign = false;

if (!empty($_POST['rotation'])) {
    $rotation = trim($_POST['rotation']);
    $rotations = FormCards::getValidRotationValues();

    if (!in_array($rotation, $rotations)) {
        formAPIError("Invalid rotation provided.");
    }
}

if (isset($_POST['unassign']) && (int)$_POST['unassign'] === 1) {
    $unassign = true;
}

$hasCopyProp = $copyMap['up'] || $copyMap['down'] || $copyMap['right'] || $copyMap['left'];

if (!$rotation && !$unassign && !$hasCopyProp) {
    formAPIError("No properties provided to update.");
}

/**
 * @param FormCard $fromFormCard
 * @param FormGridSlot[] $toSlots
 * @return FormGridSlot[]
 */
function copyTo(FormCard $fromFormCard, $toSlots, FormCards $formCardsT, User $User)
{
    $updatedSlots = array();

    foreach ($toSlots as $toSlot) {
        $updatedSlots[] = assignTo($fromFormCard, $toSlot, $formCardsT, $User);
    }

    return $updatedSlots;
}

function assignTo(FormCard $fromFormCard, FormGridSlot $toSlot, FormCards $formCardsT, User $User)
{
    $existingFormCard = $toSlot->getFormCard();

    if ($existingFormCard) {
        if ($toSlot->hasCPSAssignment()) {
            throw new Exception("Cannot overwrite existing CPS assignment.");
        }

        $existingFormCard->delete();
    }

    $formCardId = $formCardsT->insert(array(
        'form_id' => $fromFormCard->form_id,
        'created_at' => date('Y-m-d H:i:s'),
        'created_by_user_id' => $User->id,
        'card_panel_id' => $fromFormCard->card_panel_id,
        'card_panel_side' => $fromFormCard->card_panel_side,
        'assigned_by_user_id' => $User->id,
        'assigned_at' => date('Y-m-d H:i:s'),
        'rotation' => $fromFormCard->rotation,
        'position' => $toSlot->getPosition(),
    ));

    return new FormGridSlot($toSlot->getPosition(), $formCardsT->fetchById($formCardId));
}

$updatedSlots = array();
$toCloneFormCards = array();

foreach ($formCards as $formCard) {
    $fcPos = $formCard->position;

    if ($unassign) {
        $formCard->delete();
        $formCard = null;
    } else {
        if ($rotation) {
            $formCard->rotation = $rotation;
        }

        $formCard->save();
        $toCloneFormCards[] = $formCard;
    }

    $slot = new FormGridSlot($fcPos, $formCard);
    $updatedSlots[$slot->getPosition()] = $slot;
}

if ($hasCopyProp) {
    foreach ($toCloneFormCards as $toCloneFormCard) {
        $formGrid = new FormGrid($form, false);
        $grid = $formGrid->getGrid();
        $toCloneColIndex = null;
        $toCloneRowIndex = null;

        foreach ($grid as $rowIndex => $row) {
            foreach ($row as $colIndex => $slot) {
                $slotFormCard = $slot->getFormCard();

                if ($slotFormCard && $slotFormCard->id === $toCloneFormCard->id) {
                    $toCloneRowIndex = $rowIndex;
                    $toCloneColIndex = $colIndex;
                    break 2;
                }
            }
        }

        if ($toCloneColIndex !== null && $toCloneRowIndex !== null) {
            $slotsToCopyTo = array();

            /**
             * @var FormGridSlot $slotInRow
             */

            if ($copyMap['right'] && $toCloneColIndex < count($grid[$toCloneRowIndex]) - 1) {
                for ($startI = $toCloneColIndex + 1; $startI <= count($grid[$toCloneRowIndex]) - 1; $startI++) {
                    $slotInRow = $grid[$toCloneRowIndex][$startI];

                    if ($slotInRow->hasCPSAssignment()) {
                        break;
                    }

                    $slotsToCopyTo[] = $slotInRow;
                }
            }

            if ($copyMap['left'] && $toCloneColIndex > 0) {
                for ($startI = $toCloneColIndex - 1; $startI >= 0; $startI--) {
                    $slotInRow = $grid[$toCloneRowIndex][$startI];

                    if ($slotInRow->hasCPSAssignment()) {
                        break;
                    }

                    $slotsToCopyTo[] = $slotInRow;
                }
            }

            if ($copyMap['up'] && $toCloneRowIndex > 0) {
                for ($startI = $toCloneRowIndex - 1; $startI >= 0; $startI--) {
                    $slotInRow = $grid[$startI][$toCloneColIndex];

                    if ($slotInRow->hasCPSAssignment()) {
                        break;
                    }

                    $slotsToCopyTo[] = $slotInRow;
                }
            }

            if ($copyMap['down'] && $toCloneRowIndex < count($grid) - 1) {
                for ($startI = $toCloneRowIndex + 1; $startI <= count($grid) - 1; $startI++) {
                    $slotInRow = $grid[$startI][$toCloneColIndex];

                    if ($slotInRow->hasCPSAssignment()) {
                        break;
                    }

                    $slotsToCopyTo[] = $slotInRow;
                }
            }

            if (count($slotsToCopyTo)) {
                $updatedSlots = array_merge($updatedSlots, copyTo($toCloneFormCard, $slotsToCopyTo, $formCardsT, $User));
            }
        }
    }
}

$slots = array();

// reindex
foreach ($updatedSlots as $updatedSlot) {
    $slots[] = $updatedSlot->toGrid();
}

echo json_encode(array(
    'error' => false,
    'slots' => $slots,
));
