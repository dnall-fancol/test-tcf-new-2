<?php
exit();
require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

ini_set("max_execution_time", 0);
set_time_limit(0);
ini_set("memory_limit", "3G");

$res = mysql_query("select distinct pj.project_id, pjp.subset_id
                from job_jacket_activities jja
                         inner join job_jackets jj on jja.job_jacket_id = jj.id
                         inner join pace_jobs pj on jj.pace_job_id = pj.id
                         inner join pace_job_parts pjp on pj.id = pjp.pace_job_id
                         inner join projects pr on pj.project_id = pr.id
                         left join subset_status ss on pjp.subset_id = ss.subset_id
                where jja.operation = 'move'
                  and jja.created_at > '2024-07-02 00:00:00'
                  and ss.dash_stamp_updated < '2024-07-02 03:00:00'
                  and pjp.subset_id != 0
                  and pr.active = 1
                order by jja.id");

$numSinceSleep = 0;

while ($row = mysql_fetch_assoc($res)) {
    new ToppsDailyScheduleRowUpdater($row['project_id'], $row['subset_id']);
    $numSinceSleep++;

    if ($numSinceSleep > 15) {
        $numSinceSleep = 0;
        sleep(5);
    }
}
