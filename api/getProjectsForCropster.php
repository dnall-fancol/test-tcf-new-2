<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');

$api = new API();

try
{
	$projects = $api->getProjectsForCropster();
	
	//don't write this header until after getProjects(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $projects;
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}



?>