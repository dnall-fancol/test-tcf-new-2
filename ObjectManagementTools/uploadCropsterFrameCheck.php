<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

$projectId = $_REQUEST['projectId'];
$projectsTable = new Projects();
$project = $projectsTable->fetchById($projectId);

$pathToProjFolder = "../CropsterFrames/{$project['code']}/";
$panelId = $_REQUEST['panelId'];
$imageType = $_REQUEST['imageType'];

$res = mysql_query("SELECT * FROM subset_panels WHERE id='$panelId'");
$obj = mysql_fetch_object($res);

if ($obj->$imageType != '') {
    echo 'Exists';
}
