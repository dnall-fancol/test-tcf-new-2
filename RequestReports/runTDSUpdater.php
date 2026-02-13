<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
$GLOBALS['debug'] = true;
$GLOBALS['profile'] = array('start' => microtime(true));

$updater = new ToppsDailyScheduleRowUpdater($_REQUEST['project_id'], $_REQUEST['subset_id'], null, null);

$GLOBALS['profile']["end"] = microtime(true) - $GLOBALS['profile']['start'];
echo "<pre>";
print_r($GLOBALS['profile']);
