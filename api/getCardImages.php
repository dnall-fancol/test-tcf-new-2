<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');

$api = new API();
$cardId = mysql_real_escape_string($_GET['cardId']);

try
{
	$cardImages = $api->getCardImages($cardId);
	
	//don't write this header until after getComponents(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $cardImages;
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}



?>