<?php

require_once('../includes/config.inc.php');

ini_set("memory_limit", "3G");
ini_set("max_execution_time", 8000);
set_time_limit(8000);

$qNotes = "DELETE cp
           FROM topps_daily_schedule_cell_parts cp
           INNER JOIN topps_daily_schedule_cells ce ON cp.cell_id = ce.id
           INNER JOIN topps_daily_schedule_columns col ON ce.column_id = col.id AND (col.name = 'front' OR col.name = 'back')
           WHERE 
               cp.is_system = 0
               AND cp.is_hidden = 1
               AND cp.is_user = 1
               AND cp.persist_through_system_updates = 1
               AND (cp.raw_value LIKE 'Cur.Loc.:%' OR cp.raw_value LIKE 'JACKET ON HOLD%')
               AND cp.dt_insert < DATE_SUB(NOW(), INTERVAL 1 HOUR)";

mysql_query($qNotes);

$qNotes = "DELETE cp
           FROM topps_daily_schedule_cell_parts cp
           INNER JOIN topps_daily_schedule_cells ce ON cp.cell_id = ce.id
           INNER JOIN topps_daily_schedule_columns col ON ce.column_id = col.id AND col.name = 'last_updated'
           WHERE 
               cp.is_system = 1
               AND cp.is_hidden = 1
               AND cp.is_user = 0
               AND cp.persist_through_system_updates = 0
               AND cp.dt_insert < DATE_SUB(NOW(), INTERVAL 1 HOUR)";

mysql_query($qNotes);
