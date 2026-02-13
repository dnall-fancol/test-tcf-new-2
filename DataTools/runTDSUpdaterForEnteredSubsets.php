<?php
exit();
require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');

$res = mysql_query("SELECT project_id, subset_id FROM topps_daily_schedule_rows GROUP BY subset_id");

while($row = mysql_fetch_assoc($res)) {
    $updater = new ToppsDailyScheduleRowUpdater($row['project_id'], $row['subset_id']);
}

$res = mysql_query("
    SELECT project_id, imposition_id, imposition_name
    FROM topps_daily_schedule_rows
    WHERE
        subset_id = 0
        AND (imposition_name!='' OR imposition_id!=0)");

while($row = mysql_fetch_assoc($res)) {
    $updater = new ToppsDailyScheduleRowUpdater($row['project_id'], null, $row['imposition_id'], $row['imposition_name']);
}