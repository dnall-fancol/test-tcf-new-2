<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');

$projectId = null;
$api = new API();

//get the project id
if (!empty($_REQUEST['projectId']))
{
	$projectId = $_REQUEST['projectId'];
}

try
{
	set_time_limit(120);
	
	$projectData = $api->getCropsterProjectData($projectId);
	
	//don't write this header until after getProjectData(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $projectData;
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}


?>
