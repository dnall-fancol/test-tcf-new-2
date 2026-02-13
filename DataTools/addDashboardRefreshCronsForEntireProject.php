<?php
exit();
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../includes/class.DashCronAPI.php');

$projectCode = '11AGBB';

$projectsT = new Projects();
$project = $projectsT->fetchByCode($projectCode);
$pbT = new ProjectBoards();

DashCronAPI::create_refresh_queue_entry_by_project($project->id, 1, false);

$resBoardNum = mysql_query("SELECT distinct cp.board
                    FROM projects pr
                    INNER JOIN components co ON pr.id = co.project_id
                    INNER JOIN subsets su ON co.id = su.component_id
                    INNER JOIN cards ca ON su.id = ca.subset_id
                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                    WHERE
                        pr.id = {$project->id}
                        AND ca.active
                        AND cp.board <> 0
                    ");

while ($rowBoardNum = mysql_fetch_assoc($resBoardNum)) {
    $projectBoard = $pbT->fetchByProjectIdAndBoard($project->id, $rowBoardNum['board'], true);
    DashCronAPI::create_refresh_queue_entry_by_board($project->id, $rowBoardNum['board'], 1, false);
    mysql_query("delete from board_status where project_id = {$project->id} and board = {$rowBoardNum['board']}");
}

$resSubsets = mysql_query("SELECT distinct su.id
                    FROM projects pr
                    INNER JOIN components co ON pr.id = co.project_id
                    INNER JOIN subsets su ON co.id = su.component_id
                    INNER JOIN cards ca ON su.id = ca.subset_id
                    WHERE
                        pr.id = {$project->id}
                        AND ca.active
                    ");

while ($rowSubset = mysql_fetch_assoc($resSubsets)) {
    DashCronAPI::create_refresh_queue_entry_by_subset($rowSubset['id'], true, 1, false, false);
    mysql_query("delete from subset_status where subset_id = {$rowSubset['id']}");
}
