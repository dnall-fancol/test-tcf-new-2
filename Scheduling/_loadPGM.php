<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofgroupMilestones.php');

$pgmId = (!empty($_GET['pgm_id'])) ? (int)$_GET['pgm_id'] : null;

if (!$pgmId) {
    die('A proofgroup milestone must be provided');
}

$pgmT = new ProofgroupMilestones();
$pgm = $pgmT->fetchById($pgmId);

if ($pgm) {
    $j = $pgm->toArray();
} else {
    $j = array();
}

echo json_encode($j);
