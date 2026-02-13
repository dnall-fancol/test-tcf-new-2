<?php

require_once('../login/loginChecker.php');
require_once '../includes/class.Subsets.php';
require_once '../includes/class.ProjectBoards.php';

$settings = array();
$groupData = null;
$side = null;

if (!empty($_GET['subset_id'])) {
    $subsetId = (int)$_GET['subset_id'];

    $subsetsT = new Subsets();
    $subset = $subsetsT->fetchById($subsetId);

    if ($subset) {
        $groupData = $subset;
    }
} else if (!empty($_GET['project_id']) && !empty($_GET['board'])) {
    $projectId = (int)$_GET['project_id'];
    $board = (int)$_GET['board'];

    $projectBoardsT = new ProjectBoards();
    $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard($projectId, $board);

    if ($projectBoard) {
        $groupData = $projectBoard;
    }
}

if (!empty($_GET['side'])
    && in_array($_GET['side'], array('F', 'B'), true)) {
    $side = $_GET['side'];
}

if ($groupData && $side) {
    $sideLong = ($side[0] === 'F') ? 'front' : 'back';

    if (isset($groupData["trap_off_{$sideLong}"])) {
        $settings['trap_off'] = (int)$groupData["trap_off_{$sideLong}"];
    }
}

echo json_encode($settings);
