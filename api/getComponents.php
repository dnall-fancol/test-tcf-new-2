<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');

if(isset($_GET['comma']))
{
	$projectsTable = new Projects();
	$componentsTable = new Components();
	$project = null;

	if(isset($_GET['projectId'])) {
		$project = $projectsTable->fetchById($_GET['projectId']);
	} else if(isset($_GET['projectCode'])) {
		$project = $projectsTable->fetchByCode($_GET['projectCode']);
	}

	if(!$project) {
		echo "No project found.";
		exit();
	}

	$components = $componentsTable->fetchByProject($project);

	if($components)
	{
		$components_list = array();
		foreach ($components as $component)
		{
			$components_list[] = $component['name'];
		}
		echo implode(",", $components_list);
	}
}
else
{
	$api = new API();
	$projectId = mysql_real_escape_string($_GET['projectId']);

	try
	{
		$components = $api->getComponents($projectId);

		//don't write this header until after getComponents(), as that's where exception will occur
		header('Content-type: text/xml');
		header('Pragma: no-cache');
		echo $components;
	}
	catch (Exception $e)
	{
		$api->displayError($e->getMessage());
	}
}

?>
