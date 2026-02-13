<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

$api = new API();

$includeInactive = false;
$includeShipped = true;
$includeBilled = true;
$includeTests = true;

//set vars from request
if (!empty($_REQUEST['includeInactive']))
{
	$includeInactive = true;
}

if (isset($_REQUEST['includeShipped']))
{
	$includeShipped = $_REQUEST['includeShipped'] == "1" ? true : false ;
}

if (isset($_REQUEST['includeBilled']))
{
	$includeBilled = $_REQUEST['includeBilled'] == "1" ? true : false ;
}

if (isset($_REQUEST['includeTests']))
{
	$includeTests = $_REQUEST['includeTests'] == "1" ? true : false ;
}

try
{
	$api->setBody(cumulusGetProjects($includeInactive,$includeShipped,$includeBilled,$includeTests));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetProjects($includeInactive = false,$includeShipped = false,$includeBilled = false,$includeTests=false)
{
	
	$dbCardFactory = Zend_Registry::get("dbCardFactory");
	
	$select = $dbCardFactory->select()
							->from("projects", array("id", "code", "name", "active", "shipped_product", "billed", "is_test_project"))
							->join("project_categories", "project_categories.id = projects.project_category_id", array('category' => 'name','parent_category_id' => 'parent_project_category_id'));

	if ($includeInactive == false)
	{
		$select->where("projects.active");
	}

	if ($includeShipped == false)
	{
		$select->where("projects.shipped_product = 0");	
	}

	if ($includeBilled == false)
	{
		$select->where("projects.billed = 0");	
	}

	if ($includeTests == false)
	{
		$select->where("projects.is_test_project = 0");	
	}

	$stmt = $dbCardFactory->query($select);
	
	$rows = $stmt->fetchAll();

	$xml = "<projects>";
	
	foreach ($rows as $row)
	{
		$parentCategoryId = API::xmlencode($row["parent_category_id"]);
		if($parentCategoryId == ""){
			$parentCategoryId = "-1";
		}
	
		$xml .= '<project id="' . API::xmlencode($row["id"]) . '"' .  
						 ' code="' . API::xmlencode($row["code"]) . '"' . 
						 ' name="' . API::xmlencode($row["name"]) . '"' . 
						 ' active="' . API::xmlencode($row["active"]) . '"' . 
						 ' shipped_product="' . API::xmlencode($row["shipped_product"]) . '"' . 
						 ' billed="' . API::xmlencode($row["billed"]) . '"' . 
						 ' is_test_project="' . API::xmlencode($row["is_test_project"]) . '"' . 
						 ' parent_category_id="' . $parentCategoryId . '"' . 
						 ' category="' . API::xmlencode($row["category"]) . '"' . 
						 '>';
		$xml .= API::xmlencode($row["id"]);
		$xml .= '</project>';
	}

	$xml .= "</projects>";

	return $xml;
}


?>