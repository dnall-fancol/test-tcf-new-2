<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../DataTools/syncCardPanelsAndImages.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$projectsT = new Projects();
$project = $projectsT->fetchByCode('99ZZZZ');
syncCardPanelsAndImagesForProject($project->id);
