<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/downloadComposedSideHelpers.php');

$debug = false;

if (!empty($_GET['debug'])) {
    $debug = true;
}

if (empty($_GET['cardPanelId'])) {
    die('cardPanelId not set.');
}

if (empty($_GET['side'])) {
    die('side not set.');
}

$cardPanelId = (int)$_GET['cardPanelId'];

if (!$cardPanelId) {
    throw new Exception('Card panel id validation failed.');
}

$cardPanelsT = new CardPanels();
$cardPanel = $cardPanelsT->fetchById($cardPanelId);

if (!$cardPanel) {
    throw new Exception('Card panel not found.');
}

$subsetPanel = $cardPanel->getSubsetPanel();
$card = $cardPanel->getCard();
$subset = $card->getSubset();
$component = $subset->getComponent();
$project = $component->getProject();
$side = $_GET['side'];

$fileLoc = getLicensorPDFPath($subsetPanel, $subset, $card, $project, $side, $debug);

if ($fileLoc) {
    if ($subsetPanel->panel_code === 'A') {
        $expFileName = "{$project->code}_{$card->topps_card_id}_{$side}.pdf";
    } else {
        $expFileName = "{$project->code}_{$card->topps_card_id}{$subsetPanel->panel_code}_{$side}.pdf";
    }

    header("Content-type:application/pdf");
    header("Content-Disposition:attachment;filename={$expFileName}");
    //header("Content-Type: application/pdf; name=\"{$expFileName}\"");
    //header("Content-Transfer-Encoding: binary");

    readfile($fileLoc);
} else if ($debug) {
    echo "<pre>";
    print_r(array(
        'expected_file_name' => "{$project->code}_{$card->topps_card_id}{$subsetPanel->panel_code}_{$side}.pdf",
    ));
    echo "</pre>";
}
