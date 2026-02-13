<?php

require_once('../login/loginChecker.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

$cardPanelId = null;
$version = null;
$side = null;

if (!empty($_GET['cardPanelId'])) {
    $cardPanelId = (int)$_GET['cardPanelId'];
}

if (!empty($_GET['version'])) {
    $version = (int)$_GET['version'];
}

if (!empty($_GET['side'])
    && in_array($_GET['side'], array('F', 'B'), true)) {
    $side = $_GET['side'];
}

if (!$cardPanelId || !$side || !$version) {
    exit();
}

$psUrl = HybridHelpers::getProofscopeUrl($cardPanelId, $side, $version, $User);

if ($psUrl) {
    header('Location: ' . $psUrl);
    exit();
}
