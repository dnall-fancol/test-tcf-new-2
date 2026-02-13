<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

$projectId = "";
$includeInactive = false;

//set vars from request
if (!empty($_REQUEST['projectId']))
{
	$projectId = $_REQUEST['projectId'];
}

if (!empty($_REQUEST['includeInactive']))
{
	$includeInactive = true;
}

$api = new API();

try
{
	$api->setBody(cumulusGetSubsets($projectId, $includeInactive));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetSubsets($projectId, $includeInactive = false)
{
	
	$dbCardFactory = Zend_Registry::get("dbCardFactory");
	
	$select = $dbCardFactory->select()
							->from("subsets", array("id", "name", 
									"NumSubsetPanels" => "(SELECT COUNT(*) FROM subset_panels nsp WHERE nsp.subset_id = subsets.id)"))
							->join("components", "components.id = subsets.component_id", array("componentId" => "id", "componentName" => "name"))
							->join("projects", "projects.id = components.project_id", array());

	if ($projectId != 0)
	{
		$select->where("components.project_id = ?", $projectId);
	}
							
	if ($includeInactive == false)
	{
		$select->where("projects.active");
	}

	$stmt = $dbCardFactory->query($select);
	
	$rows = $stmt->fetchAll();

	$xml = "<subsets>";
	
	foreach ($rows as $row)
	{
		$xml .= '<subset id="' . API::xmlencode($row["id"]) . '" name="' . API::xmlencode($row["name"]) 
					. '" componentId="' . API::xmlencode($row["componentId"]) 
					. '" componentName="' . API::xmlencode($row["componentName"]) 
					. '" isMultiPanel="' . (($row["NumSubsetPanels"] > 1) ? "1" : "0") //display as bool
					. '">';
		$xml .= API::xmlencode($row["id"]);
		$xml .= '</subset>';
	}

	$xml .= "</subsets>";

	return $xml;
}


?>