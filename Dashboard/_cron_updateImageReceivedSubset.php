<?php
require_once('../includes/config.inc.php');
require_once('../includes/function.updateCardImageReceivedStatus.php');

$subsetId = (int)$_REQUEST['subsetId'];

updateCardImageReceivedStatus($subsetId);
