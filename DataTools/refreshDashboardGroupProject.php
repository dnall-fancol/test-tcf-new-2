<?php

require_once('../includes/config.inc.php');
require_once('../api/dashCrons.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$waitForBoardsAndSubsets = false;

/*
(
                qu.priority > 5
                OR HOUR(now()) >= 20
                OR HOUR(now()) <= 6
                OR WEEKDAY(now()) >= 5
            )
 */

$query = "SELECT qu.*
          FROM dashboard_api_refresh_queue_projects qu
          ORDER BY 
            CASE WHEN qu.priority > 5 THEN 1 ELSE 0 END DESC, 
            qu.dt_added";

$resQ = mysql_query($query);
$projectsToRefresh = array();
$maxProjects = 4;

while ($rowQ = mysql_fetch_assoc($resQ)) {
    if ($waitForBoardsAndSubsets) {
        $boardRes = mysql_query("SELECT * FROM dashboard_api_refresh_queue_boards 
            WHERE 
            project_id={$rowQ['project_id']} 
            AND (
                priority > 5 
                OR HOUR(now()) >= 20 
                OR HOUR(now()) <= 6 
                OR WEEKDAY(now()) >= 5
            )
            LIMIT 1");

        if (mysql_num_rows($boardRes) > 0) {
            continue;
        }

        $subsetRes = mysql_query("SELECT q.* 
            FROM dashboard_api_refresh_queue_subsets q
            INNER JOIN subsets su ON q.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            WHERE 
                co.project_id={$rowQ['project_id']} 
                AND (
                     q.priority > 5 
                        OR HOUR(now()) >= 20 
                        OR HOUR(now()) <= 6 
                        OR WEEKDAY(now()) >= 5
                )
            LIMIT 1");

        if (mysql_num_rows($subsetRes) > 0) {
            continue;
        }
    }

    $projectsToRefresh[] = $rowQ['project_id'];

    if (count($projectsToRefresh) >= $maxProjects) {
        break;
    }
}

if (count($projectsToRefresh)) {
    DashCronAPI::refresh_multiple_queue_projects($projectsToRefresh);
}
