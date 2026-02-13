<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

//declare vars and define defaults
$imageName = "";
$delimiter = "|";

$api = new API();

//set vars from request
if (!empty($_REQUEST['imageName']))
{
	$imageName = $_REQUEST['imageName'];
}

if (!empty($_REQUEST['delimiter']))
{
	$delimiter = $_REQUEST['delimiter'];
}

try
{
	if (!strlen($imageName))
	{
		throw new Exception("Missing parameter: imageName");
	}
	
	if (!strlen($delimiter))
	{
		throw new Exception("Missing parameter: delimiter");
	}
	
	$targetNames = cumulusGetPickupTargets($imageName);

	if (count($targetNames))
	{
		header("location: cumulusGetImageData.php?imageNames="
			   . implode($delimiter, $targetNames)
			   . "&delimiter=" . $delimiter
			   . "&excludeInactive=1");
		exit;
	}
	else
	{
		$api->setBody("<images></images>");
	}
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetPickupTargets($sourceImageName)
{
	
	$dbCardFactory = Zend_Registry::get("dbCardFactory");
	
	$select = $dbCardFactory->select()
							->from("card_images", array("CropsterData" => "cropster_data", "CropsterNotes" => "cropster_notes", 
								"ImageName" => "(CONCAT(projects.code, '_', cards.topps_card_id, subset_panels.panel_code, card_images.card_panel_side, card_images.image_position))"
							))
							->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
							->join("subset_panels", "subset_panels.id = card_panels.subset_panel_id", array())
							->join("cards", "cards.id = card_panels.card_id", array("Active" => "active"))
							->join("subsets", "subsets.id = cards.subset_id", array("SubsetName" => "name"))
							->join("components", "components.id = subsets.component_id", array("ComponentName" => "name"))
							->join("projects", "projects.id = components.project_id", array("ProjectCode" => "code"))
							->where("cards.active")
							->where("pickup_image = ?", $sourceImageName)
							->orWhere("pickup_image = ?", $sourceImageName . "*");

	$stmt = $dbCardFactory->query($select);
	
	$rows = $stmt->fetchAll();

	$targetNames = array();
	
	foreach ($rows as $row)
	{
		$targetNames[] = $row["ImageName"];
	}

	return $targetNames;
}


?>