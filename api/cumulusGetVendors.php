<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

$api = new API();

try
{
	$api->setBody(cumulusGetVendors());
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetVendors()
{
	
	$dbCardFactory = Zend_Registry::get("dbCardFactory");
	
	$select = $dbCardFactory->select()
							->from("vendors", array("*"));

	$stmt = $dbCardFactory->query($select);
	
	$rows = $stmt->fetchAll();

	$xml = "<vendors>";
	
	foreach ($rows as $row)
	{
		$xml .= '<vendor';
		foreach ($row as $col => $val)
		{
			//col names should not need encoding, but just in case
			//vals definitely need encoding though
			$xml .= ' ' . API::xmlencode($col) . '="' . API::xmlencode($val) . '"';
		}
		$xml .= ' />';
	}

	$xml .= "</vendors>";

	return $xml;
}


?>