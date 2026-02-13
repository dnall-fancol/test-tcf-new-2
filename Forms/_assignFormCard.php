<?php

require_once('_validateSearchAssign.php');

if (empty($_POST['cardPanelId'])) {
    formAPIError("No cardPanelId provided.");
}

$cardPanelId = (int)trim($_POST['cardPanelId']);
$cardPanelsT = new CardPanels();
$cardPanel = $cardPanelsT->fetchById($cardPanelId);

if (empty($cardPanel)) {
    formAPIError("No card panel found.");
}

if (empty($_POST['cardPanelSide'])) {
    formAPIError("No card panel side provided.");
}

$side = trim($_POST['cardPanelSide']);
$sides = array('F', 'B');

if (!in_array($side, $sides)) {
    formAPIError("Invalid card panel side provided.");
}

$formCardsT = new FormCards();

$formCard = $formCardsT->assignCPSToFormCard(
    $form->id,
    $position,
    $cardPanel,
    $side,
    $_SESSION['Login']['UserID']
);

$slot = new FormGridSlot($position, $formCard);

echo json_encode(array(
    'error' => false,
    'slot' => $slot->toGrid(),
));
