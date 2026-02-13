<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');

$subsetsClass = new Subsets();
$subset = $subsetsClass->fetchById($_GET['subsetId']);

if($subset) {
    echo json_encode($subset->getBoardNumbers());
} else {
    throw new Exception('Subset could not be found.');
}
