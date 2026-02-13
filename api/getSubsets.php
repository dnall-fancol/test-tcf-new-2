<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.php');

$api = new API();
$componentId = mysql_real_escape_string($_GET['componentId']);

try
{
	$subsets = $api->getSubsets($componentId);
	
	//don't write this header until after getComponents(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $subsets;
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}



?>