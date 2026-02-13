<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');


$data = null;
$api = new API();

if (!empty($_REQUEST['data']))
{
	$data = $_REQUEST['data'];
}


try
{
	//lock the card image immediately upon saving
	$api->lockCardImageForRetouching($api->saveCroptserData($data));
	
	//don't write this header until after saveCroptserData(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo '<?xml version="1.0" encoding="UTF-8" ?>
	<project>
		<error>0</error>
		<message/>
	</project>
	';
}
catch (CardImageLockedException $e)
{
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo '<?xml version="1.0" encoding="UTF-8" ?>
	<project>
		<locked>1</locked>
		<error>1</error>
		<message>Image has been locked. Data cannot be saved at this time.</message>
	</project>
	';
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}


?>