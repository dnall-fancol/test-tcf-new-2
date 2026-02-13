<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ImageCropData.php');

$cd = new ImageCropData('13TRBB_2002AF1');
echo "<pre>";
print_r($cd->cropData);