<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.LicensorGenerationSides.php');

if (!isset($_POST['forceGenerate'])) {
    throw new Exception("Force gen not set.");
}

if (!isset($_POST['cards']) || !is_array($_POST['cards'])) {
    throw new Exception("No cards to add.");
}

$forceGen = (int)$_POST['forceGenerate'];
$capT = new CardPanels();
$lgsT = new LicensorGenerationSides();

foreach ($_POST['cards'] as $cardInfo) {
    if (empty($cardInfo['cardPanelId']) || empty($cardInfo['side'])) {
        throw new Exception("Card not formatted.");
    }

    if (!in_array($cardInfo['side'], array('FR', 'BK'))) {
        throw new Exception("Side not formatted.");
    }

    $capId = (int)$cardInfo['cardPanelId'];

    if ($capId) {
        $cardPanel = $capT->fetchById($capId);

        if ($cardPanel) {
            $lgsT->insert(array(
                'card_panel_id' => $cardPanel->id,
                'side' => $cardInfo['side'],
                'force_generate' => $forceGen,
            ));
        } else {
            throw new Exception("Card panel not found.");
        }
    }
}
