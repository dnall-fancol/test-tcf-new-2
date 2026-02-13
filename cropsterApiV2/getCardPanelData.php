<?php
header("Access-Control-Allow-Origin: *");
require_once('../includes/config.inc.php');



require_once('../includes/class.CropsterAPI.php');


$cardPanelId = null;
$cropsterApi = new CropsterAPI();

if (!empty($_REQUEST['cardPanelId']))
{
	$cardPanelId = $_REQUEST['cardPanelId'];
}

			
try
{
	$cardPanelData = $cropsterApi->getCardImageDataByCardPanelId($cardPanelId);
	//don't write this header until after getCardImageData(), as that's where exception will occur
	if (isset($_REQUEST['format']) && strtolower($_REQUEST['format']) == 'json') {
		require_once('../includes/func.simpleXMLToArray.php');
		header('Content-type: application/json');
		header('Pragma: no-cache');
		echo json_encode(simpleXMLToArray(simplexml_load_string($cardPanelData)));
	} else {
		header('Content-type: text/xml');
		header('Pragma: no-cache');
		echo $cardPanelData;
	}
}
catch (Exception $e)
{
	$cropsterApi->displayError($e->getMessage());
}























?>