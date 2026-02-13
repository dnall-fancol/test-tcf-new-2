<?php

require_once('../includes/config.inc.php');

require_once('../includes/class.CropsterAPI.php');

$subsetId = null;
$cropsterApi = new CropsterAPI(); 


if (!empty($_REQUEST['subsetId'])){
	$subsetId = $_REQUEST['subsetId'];
}



try{
	set_time_limit(120);
	
	$cardPanelData = $cropsterApi->getCardImagesBySubsetId($subsetId);
	
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $cardPanelData;
}catch (Exception $e){
	$cropsterApi->displayError($e->getMessage());
}


?>
