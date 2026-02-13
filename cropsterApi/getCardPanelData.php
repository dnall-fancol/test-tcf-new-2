<?php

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
	if (isset($_REQUEST['format']) && strtolower($_REQUEST['format']) == 'json') {
		$cardPanelData = $cropsterApi->getCardImageDataByCardPanelIdAsArray($cardPanelId);
		header("Access-Control-Allow-Origin: *");
		header('Content-type: application/json');
		header('Pragma: no-cache');
		echo json_encode($cardPanelData);
	} else {
		$cardPanelData = $cropsterApi->getCardImageDataByCardPanelId($cardPanelId);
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