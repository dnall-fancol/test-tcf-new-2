<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.DelayedRequestReports.php');

$drrT = new DelayedRequestReports();

$drrT->insert(array(
    'generator' => 'RRDGlobalAnnotationsGenerator',
    'settings' => '{"start":"' . date('Y-m-d', strtotime('last week monday')) . '","end":"' . date('Y-m-d', strtotime('last week sunday')) . '"}',
    'created_at' => date('Y-m-d H:i:s'),
    'created_by_user_id' => 68,
));

$drrT->insert(array(
    'generator' => 'RRDPCRListGenerator',
    'settings' => 'null',
    'created_at' => date('Y-m-d H:i:s'),
    'created_by_user_id' => 68,
));