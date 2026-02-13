<?php
exit();
require_once('../includes/config.inc.php');
require_once('../Dashboard/function.refreshDashboardGroupCPSOrch.php');

$ProofRetPrio = 200;

$query = "SELECT qu.*
          FROM dashboard_api_refresh_queue_subsets qu
          WHERE 
            qu.stage = 0
            AND qu.update_images_received_first = 0
            AND qu.priority = {$ProofRetPrio}
          ORDER BY 
            qu.dt_added, 
            qu.subset_id
          ";

refreshDashboardGroupCPSOrch($query);
