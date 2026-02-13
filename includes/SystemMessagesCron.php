<?php
exit(); // ticker no longer used
set_time_limit(0);
ini_set("memory_limit", "200M");
ini_set("max_execution_time", "0");

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.SystemMessagesTicker.php');
require_once('class.CheckMessagingMailbox.php');

$projectsTable = new Projects();
$projects = $projectsTable->fetchActive();

foreach($projects as $project) {
    $ticker = new SystemMessagesTicker($project['id'], true);
}
