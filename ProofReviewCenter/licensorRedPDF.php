<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Licensor.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

$licensorUrl = $_GET['licensorLoc'];

if (stripos($licensorUrl, "\\t\\topps\\CARDS\\") === false
    && stripos($licensorUrl, HybridHelpers::getHybridAPIBaseUrl()) === false) {
    die('Incorrect folder drive.');
}

header("Content-type: application/pdf");
header("Content-Disposition: inline; filename=filename.pdf"); 
readfile($licensorUrl);
