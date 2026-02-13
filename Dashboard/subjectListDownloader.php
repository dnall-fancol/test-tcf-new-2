<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.SubjectLists.php');
require_once('../Excel_V2/class.SLMisc.php');

if(!isset($_GET['projectId']) || empty($_GET['projectId'])) {
    die('No projectId provided');
}

$projectsTable = new Projects();

$project = $projectsTable->fetchById($_GET['projectId']);

if(!$project) {
    die('Error loading project');
}

$slInfo = SLMisc::display_sl_download_link($project['id'], true);

if($slInfo['is_being_uploaded']) {
    die('A Subject List upload is currently in progress for this project. Please wait a few minutes until it completes and try again.');
} else if(empty($slInfo['download_url'])) {
    die('No Subject List upload can be found for this project.');
} else {
    header("Location: ".$slInfo['download_url']);
}

exit();
