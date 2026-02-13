<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.SubsetImagePlates.php');

$res = mysql_query("SELECT id FROM subset_image_plates WHERE subset_panel_side = 'B'");
if(mysql_num_rows($res) > 0) die('Script should only be run once.');

mysql_query("UPDATE subset_image_plates SET subset_panel_side = 'F'");

$subsetImagePlatesClass = new SubsetImagePlates();
$allSubsetImagePlates = $subsetImagePlatesClass->fetchAll();

foreach($allSubsetImagePlates as $subsetImagePlate)
{
    $new_arr = array();
    $new_arr['subset_panel_side'] = 'B';
    $new_arr['subset_panel_id'] = $subsetImagePlate->subset_panel_id;
    $new_arr['image_plate_id'] = $subsetImagePlate->image_plate_id;
    $new_arr['updated_by'] = $subsetImagePlate->updated_by;
    $subsetImagePlatesClass->insert($new_arr);
}
