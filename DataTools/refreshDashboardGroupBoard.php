<?php

require_once '..\includes\config.inc.php';
require_once PATH_APPLICATION_BASE . 'includes\class.Board.php';
require_once PATH_APPLICATION_BASE . 'api\dashCrons.php';

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$query = "SELECT qu.*
          FROM dashboard_api_refresh_queue_boards qu
          WHERE mod(qu.board, 2) = 0 
          ORDER BY 
              CASE WHEN qu.priority > 5 THEN 1 ELSE 0 END DESC, 
              qu.dt_added, 
              qu.project_id, 
              qu.board
          LIMIT 14";

$resQueue = mysql_query($query);
$boards = array();

while ($rowQueue = mysql_fetch_assoc($resQueue)) {
    $boards[] = array(
        'project_id' => $rowQueue['project_id'],
        'board' => $rowQueue['board'],
    );
}

DashCronAPI::refresh_multiple_queue_boards($boards);
