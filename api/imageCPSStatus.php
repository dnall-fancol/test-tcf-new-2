<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSets.php');
$psTable = new ProofSets();
$image = $_REQUEST['image'];

$page = array();
$page['project_code'] = substr($image, 0, 6);
$page['topps_card_id'] = substr($image, 7, 4);
$page['card_panel_code'] = substr($image, 11, 1);
$page['card_panel_side'] = substr($image, 12, 1);

$cps = $psTable->get_latest_cps($page);

// A - Approved
// P - Pending (Out For Proof)
// R - Rejected
// NP - Never Proofed

if($cps)
    echo $cps['status'];
else
    echo 'NP';

?>