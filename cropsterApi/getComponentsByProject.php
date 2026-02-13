<?php

require_once('../includes/config.inc.php');

require_once('../includes/class.CropsterAPI.php');

$projectId = null;
$cropsterApi = new CropsterAPI();

//get the project id
if (!empty($_REQUEST['projectId'])){
	$projectId = $_REQUEST['projectId'];
}



try{
	set_time_limit(120);
	
	$componentData = $cropsterApi->getComponents($projectId);
	
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $componentData;
}catch (Exception $e){
	$cropsterApi->displayError($e->getMessage());
}


?>
