<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.Projects.php');

$projectMilstonesClass = new ProjectMilestones();

if(isset($_REQUEST['update_all'])) {
    $projectsClass = new Projects();
    $projects = $projectsClass->fetchActiveWithSchedule();
    while($project = mysql_fetch_assoc($projects)) {
        $projectMilstonesClass->insertDefaultMilesotes($project['id']);
    }
} else {
    $id = $_REQUEST['id'];
    $projectMilstonesClass->insertDefaultMilesotes($id);
}


?>