<?php

require_once('../includes/config.inc.php');
require_once('../includes/function.refreshSubset.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

if (empty($_REQUEST['specificSubset'])) {
    throw new Exception("Subset id not provided.");
}

$subsetId = (int)trim($_REQUEST['specificSubset']);

if (!$subsetId) {
    throw new Exception("Subset id not provided.");
}

refreshSubset($subsetId, true);
