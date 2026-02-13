<?php

require_once('../includes/config.inc.php');

require_once('../includes/class.API.php');

$subsetPanelId = null;
$api = new API();

//get the subset id
if (!empty($_REQUEST['subsetPanelId'])){
	$subsetPanelId = $_REQUEST['subsetPanelId'];
}
		
try{
	set_time_limit(120);
	
	$panelData 		= $api->getCardImagesByPanel($subsetPanelId);
	
	//don't write this header until after getProjectData(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $panelData;
}catch (Exception $e){
	$api->displayError($e->getMessage());
}


?>
