<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');

$api = new API();
$subsetId = mysql_real_escape_string($_GET['subsetId']);

try
{
	$cards = $api->getCards($subsetId);
	
	//don't write this header until after getComponents(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $cards;
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}



?>