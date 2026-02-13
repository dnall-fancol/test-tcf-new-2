<?php
exit(); // don't use this EVER
ini_set("max_execution_time", 0);
set_time_limit(0);
ini_set("memory_limit", "3G");

if(isset($_GET['subsetIdSpec'])) { exit(); }

require_once('_cron_updateCardList_panel_side.php');
