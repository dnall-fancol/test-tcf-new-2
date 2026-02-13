<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('FormGrid.php');
require_once('../includes/class.CardPanels.php');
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

$subsetIds = array();

foreach ($_POST['subsetIds'] as $subsetId) {
    $subsetId = (int)$subsetId;

    if ($subsetId) {
        $subsetIds[] = $subsetId;
    }
}

if (!count($subsetIds)) {
    formAPIError("No subset ids provided.");
}

$sides = array();
$validSides = array('F', 'B');

foreach ($_POST['sides'] as $side) {
    if (in_array($side, $validSides, true)) {
        $sides[] = $side;
    }
}

if (!count($sides)) {
    formAPIError("No sides provided.");
}

$onlyEmptySlots = (!isset($_POST['onlyEmptySlots']) || (int)$_POST['onlyEmptySlots'] === 0) ? false : true;

$resCardPanels = mysql_query("select cap.*
                from cards ca 
                inner join card_panels cap on ca.id = cap.card_id 
                where ca.subset_id in (" . implode(",", $subsetIds) . ")
                    and ca.active = 1
                order by ca.topps_card_id");

if (!mysql_num_rows($resCardPanels)) {
    formAPIError("No cards found.");
}

$cardPanelSidesToDist = array();

while ($rowCardPanel = mysql_fetch_object($resCardPanels)) {
    foreach ($sides as $side) {
        $cardPanelSidesToDist[] = array(
            'card_panel' => $rowCardPanel,
            'card_panel_side' => $side,
        );
    }
}

$formGrid = new FormGrid($form, false);
$grid = $formGrid->getGrid();
$formCardsT = new FormCards();

foreach ($grid as $row) {
    foreach ($row as $slot) {
        $formCard = $slot->getFormCard();
        $slotPos = (int)$slot->getPosition();

        if (!$onlyEmptySlots || !$formCard || !$formCard->card_panel_id) {
            $slotCardPanel = array_shift($cardPanelSidesToDist);

            $formCard = $formCardsT->assignCPSToFormCard(
                $form->id,
                $slotPos,
                $slotCardPanel['card_panel'],
                $slotCardPanel['card_panel_side'],
                $User->id
            );
        }
    }
}

echo json_encode(array(
    'error' => false,
));
