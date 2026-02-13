<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');


$cardImageId = null;
$api = new API();

if (!empty($_REQUEST['cardImageId']))
{
	$cardImageId = $_REQUEST['cardImageId'];
}


try
{
	$cardImageData = $api->getCardImageData($cardImageId);
	
	//don't write this header until after getCardImageData(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $cardImageData;
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}


?>