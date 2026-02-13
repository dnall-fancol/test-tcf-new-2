<?php

require_once('../includes/config.inc.php');
require_once('../includes/function.refreshProject.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

if (isset($_REQUEST['specificProjectId'])) {
    refreshProject((int)$_REQUEST['specificProjectId']);
}
