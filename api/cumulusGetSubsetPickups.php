<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

$subsetId = "";

//set vars from request
if (!empty($_REQUEST['subsetId']))
{
	$subsetId = $_REQUEST['subsetId'];
}

$api = new API();

try
{
	$api->setBody(cumulusGetSubsets($subsetId));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetSubsets($subsetId)
{
	if (!strlen($subsetId))
	{
		throw new Exception("Missing required parameter: subsetId");
	}
	
	$dbCardFactory = Zend_Registry::get("dbCardFactory");
	
	$select = $dbCardFactory->select()
							->from("card_images", array("image_name", "pickup_image"))
							->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
							->join("cards", "cards.id = card_panels.card_id", array())
							->join("subsets", "subsets.id = cards.subset_id", array())
							->where("card_images.pickup_image != ''")
							->where("subsets.id = ?", $subsetId);

	$stmt = $dbCardFactory->query($select);
	
	$rows = $stmt->fetchAll();

	$xml = "<subsetPickups>";
	
	foreach ($rows as $row)
	{
		$xml .= API::xmlencode($row["image_name"]);
		$xml .= '=';
		$xml .= API::xmlencode($row["pickup_image"]);
		$xml .= ' ';
	}
	
	//trim last space so splitting does give empty value at end
	$xml = trim($xml);

	$xml .= "</subsetPickups>";

	return $xml;
}


?>