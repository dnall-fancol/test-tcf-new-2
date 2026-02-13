<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofgroupMilestones.php');

$subsetId = (!empty($_GET['subset_id'])) ? (int)$_GET['subset_id'] : null;
$boardNumber = (!empty($_GET['board_number'])) ? (int)$_GET['board_number'] : 0;
$milestoneSystemName = (!empty($_GET['milestone_system_name'])) ? $_GET['milestone_system_name'] : null;

if (!$subsetId || !$milestoneSystemName) {
    die('A subset and milestone must be provided');
}

if (!$boardNumber || $boardNumber < 1) {
    $boardNumber = 0;
}

$historiesT = new ProofGroupMilestoneHistories();
$histories = $historiesT->search($subsetId, $boardNumber, $milestoneSystemName, 'estimated_date');

$j = array();

foreach ($histories as $history) {
    $j[] = $history->toArray();
}

echo json_encode($j);
