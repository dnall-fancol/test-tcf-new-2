<?php
require_once('../includes/config.inc.php');
require_once('../includes/function.updateCardImageReceivedStatus.php');

$subsetId = isset($update_img_rec_spec_subset) ? $update_img_rec_spec_subset : null;

updateCardImageReceivedStatus($subsetId);
