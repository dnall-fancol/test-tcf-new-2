<?php
require_once '../includes/config.inc.php';
require_once('../includes/function.ProcessParallelInspection.php');

$res = mysql_query("SELECT *
        FROM parallels_rapid_inspections
        WHERE
            processed = 0
            AND created_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ORDER BY created_at ASC");

while ($row = mysql_fetch_assoc($res)) {
    $result = ProcessParallelInspection($row['project_code'], $row['panel'], $row['parallel'], $row['card_num_prefix'],
        $row['card_num'], $row['num_inspected'], $row['num_rejected'], $row['note'], $row['user_id']);

    $processed = 1;
    $process_errors = "NULL";

    if ($result !== true) {
        $processed = 0;

        if(is_array($result) && count($result)) {
            $process_errors = "'".mysql_real_escape_string(json_encode($result))."'";
        }
    }

    mysql_query("UPDATE parallels_rapid_inspections SET processed={$processed}, process_attempted=1, process_errors={$process_errors} WHERE id={$row['id']}");
}
