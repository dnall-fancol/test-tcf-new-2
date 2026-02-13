<?php

require_once('../includes/config.inc.php');

require_once('../includes/class.CropsterAPI.php');


$cardPanelId = null;
$cropsterApi = new CropsterAPI();

if (!empty($_REQUEST['cardPanelId'])) {
	$cardPanelId = $_REQUEST['cardPanelId'];
} else {
	throw new Exception('Missing required parameterL cardPanelId');
}

if (!empty($_REQUEST['cardPanelSide'])) {
	if (strtoupper($_REQUEST['cardPanelSide']) == 'F' || strtoupper($_REQUEST['cardPanelSide']) == 'B') {
		$cardPanelSide = $_REQUEST['cardPanelSide'];
	} else {
		throw new Exception('Invalid parameter value: \'cardPanelSide\' must be "F" or "B"');
	}
} else {
	throw new Exception('Missing required parameter: cardPanelSide');
}

			
try
{
		$cardPanelData = $cropsterApi->getCardPanelSideData($cardPanelId, $cardPanelSide);
		header("Access-Control-Allow-Origin: *");
		header('Content-type: application/json');
		header('Pragma: no-cache');
		echo json_encode($cardPanelData);
}
catch (Exception $e)
{
	$cropsterApi->displayError($e->getMessage());
}























?>