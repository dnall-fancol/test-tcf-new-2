<?php

require_once('../includes/config.inc.php');
require_once('../includes/function.refreshSubsetCPS.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

if (!empty($_REQUEST['update_images_received_first'])) {
    $update_images_received_first = true;
} else {
    $update_images_received_first = false;
}

if (isset($_REQUEST['subsetIdSpec']) || !isset($_REQUEST['updateBySubset'])) {
    exit();
}

refreshSubsetCPS($_REQUEST['updateBySubset'], $update_images_received_first, true);
