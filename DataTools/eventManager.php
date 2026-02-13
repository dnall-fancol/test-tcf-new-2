<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.EventManagerProofPublished.php');
require_once('../includes/class.EventManagerImpositionShipped.php');

$eventManagerProofPublished = new EventManagerProofPublished();
$eventManagerImpositionShipped = new EventManagerImpositionShipped();
