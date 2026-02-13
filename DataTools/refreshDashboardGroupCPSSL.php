<?php

require_once('../includes/config.inc.php');
require_once('../Dashboard/function.refreshDashboardGroupCPSOrch.php');

$SLPrio = 151;
$ProofRetPrio = 200;

$query = "SELECT qu.*
          FROM dashboard_api_refresh_queue_subsets qu
          WHERE 
            qu.stage = 0
            AND qu.update_images_received_first = 0
            AND qu.priority IN ({$SLPrio}, {$ProofRetPrio})
          ORDER BY 
            qu.dt_added, 
            qu.subset_id
          ";

refreshDashboardGroupCPSOrch($query);
