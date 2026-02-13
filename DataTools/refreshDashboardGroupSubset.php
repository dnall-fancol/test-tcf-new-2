<?php

require_once('../includes/config.inc.php');
require_once('../Dashboard/function.refreshDashboardGroupSubsetOrch.php');

refreshDashboardGroupSubsetOrch(0);

/*mysql_query("UPDATE dashboard_api_refresh_queue_subsets
                SET stage=0, dt_started_stage=NULL
                WHERE dt_started_stage IS NOT NULL
                AND dt_started_stage < DATE_SUB(NOW(), INTERVAL 3 HOUR)");*/
