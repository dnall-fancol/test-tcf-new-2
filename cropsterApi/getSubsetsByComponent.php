<?php

require_once('../includes/config.inc.php');

require_once('../includes/class.CropsterAPI.php');

$componentId = null;
$cropsterApi = new CropsterAPI(); 

//get the project id
if (!empty($_REQUEST['componentId'])){
	$componentId = $_REQUEST['componentId'];
}



try{
	set_time_limit(120);
	
	$subsetData = $cropsterApi->getSubSets($componentId);
	
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $subsetData;
}catch (Exception $e){
	$cropsterApi->displayError($e->getMessage());
}


?>
