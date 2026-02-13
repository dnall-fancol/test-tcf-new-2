<?php


require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

$api = new API();

try
{
	//set libxml to use internal errors so php wargings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);
	
	//set the body from our main function for this particular page
	$api->setBody(cumulusGetImagePlateList());
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetImagePlateList()
{
	require_once("../includes/class.ImagePlates.php");
	
	$ipTable = new ImagePlates();
	$ipRows = $ipTable->fetchAll();
	
	$xml = '<plates>';

	foreach ($ipRows as $ipRow)
	{
		$xml .= '<plate ';
		$xml .= 'id="' . API::xmlencode($ipRow["id"]) . '" ';
		$xml .= 'name="' . API::xmlencode($ipRow["action_name"]) . '" ';
		$xml .= 'dscr="' . API::xmlencode($ipRow["action_label"]) . '" ';
		$xml .= 'ext="' . API::xmlencode($ipRow["filename_suffix"]) . '" ';
		$xml .= '/>';
	}

	$xml .= '</plates>';

	return $xml;
}






?>