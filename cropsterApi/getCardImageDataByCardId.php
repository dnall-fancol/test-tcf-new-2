<?php
//getCardImageDataByCardId







require_once('../includes/config.inc.php');

require_once('../includes/class.CropsterAPI.php');

$cardImageId = null;
$cropsterApi = new CropsterAPI(); 

//get the project id
if (!empty($_REQUEST['cardImageId'])){
	$cardImageId = $_REQUEST['cardImageId'];
}



try{
	set_time_limit(120);
	
	$cardPanelData = $cropsterApi->getCardImageDataByCardId($cardImageId);
	
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $cardPanelData;
}catch (Exception $e){
	$cropsterApi->displayError($e->getMessage());
}
















?>