<?php
exit();
require_once('../includes/config.inc.php');
require_once('../Dashboard/function.refreshDashboardGroupCPSOrch.php');

$SLPrio = 151;
$ProofRetPrio = 200;

/*
AND (
                qu.priority > 5
                OR HOUR(now()) >= 20
                OR HOUR(now()) <= 6
                OR WEEKDAY(now()) >= 5
            )
 */

$query = "SELECT qu.*
          FROM dashboard_api_refresh_queue_subsets qu
          WHERE 
            qu.stage = 0
            AND qu.update_images_received_first = 0
            AND mod(qu.subset_id, 2) = 1
            AND qu.priority NOT IN ({$SLPrio}, {$ProofRetPrio})
          ORDER BY 
            CASE WHEN qu.priority > 5 THEN 1 ELSE 0 END DESC, 
            qu.dt_added, 
            qu.subset_id
          ";

refreshDashboardGroupCPSOrch($query);
