<?php

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../includes/config.inc.php');
require_once('_removeErroneousProjectGroupMilestones.php');

mysql_query("DELETE FROM schedule_cache_queries WHERE created_at < DATE_SUB(NOW(), INTERVAL 3 WEEK)");

require_once('_confirmFilesPrinterRowSatisfied.php');
