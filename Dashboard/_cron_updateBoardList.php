<?php

require_once('../includes/config.inc.php');
require_once('../includes/function.refreshBoard.php');

if (!empty($_REQUEST['specificProject'])) {
    $board_req_spec = (!empty($_REQUEST['specificBoard'])) ? (int)trim($_REQUEST['specificBoard']) : null;
    $project_req_spec = (int)trim($_REQUEST['specificProject']);
    $boardNumbersInProject = IndividualBoard::getBoardNumbersInProject($project_req_spec, $board_req_spec);
    $refreshedBoards = array();

    while ($boardNumRow = mysql_fetch_assoc($boardNumbersInProject)) {
        refreshBoard($boardNumRow['project_id'], $boardNumRow['board']);
        $refreshedBoards[] = (int)$boardNumRow['board'];
        echo "Refreshed from list {$boardNumRow['project_id']}-{$boardNumRow['board']}<br/>" . PHP_EOL;
    }

    if ($board_req_spec && !in_array($board_req_spec, $refreshedBoards, true)) {
        refreshBoard($project_req_spec, $board_req_spec);
        echo "Refreshed NOT from list {$project_req_spec}-{$board_req_spec}<br/>" . PHP_EOL;
    }
}
