<?php


require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');

//declare vars and define defaults
$cpsNames = "";
$delimiter = "|";
$api = new API();

//set vars from request
if (!empty($_REQUEST['cpsNames']))
{
	$cpsNames = $_REQUEST['cpsNames'];
}

if (!empty($_REQUEST['delimiter']))
{
	$delimiter = $_REQUEST['delimiter'];
}

try
{
	if (!strlen($cpsNames))
	{
		throw new Exception("Missing parameter: cpsNames");
	}
	
	if (!strlen($delimiter))
	{
		throw new Exception("Missing parameter: delimiter");
	}
	
	//set libxml to use internal errors so php wargings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);
	
	//set the body from our main function for this particular page
	$api->setBody(cumulusGetCPSData(explode($delimiter, $cpsNames)));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();


function cumulusGetCPSData(Array $cpsNames)
{
	
	$cpsProjectData = getCPSProjectData($cpsNames);
	$cpsImageData = getCPSImageData($cpsNames);
//echo '<pre>';print_r($cpsImageData);die();
	$xml = "<CardPanelSides>";

	foreach ($cpsNames as $cpsName)
	{
		$cpsKey = substr($cpsName, 0, 12);
		$cpsSide = substr($cpsName, 12, 1);

		if (isset($cpsProjectData[$cpsKey]))
		{
			$xml .= "<CardPanelSide name=\"" . API::xmlencode($cpsName) . "\">";
				if (is_array($cpsProjectData[$cpsKey]) && count($cpsProjectData[$cpsKey]))
				{
					$xml .= "<ProjectCategory><![CDATA[" . $cpsProjectData[$cpsKey]["ProjectCategory"] . "]]></ProjectCategory>";
					$xml .= "<ProjectCode><![CDATA[" . $cpsProjectData[$cpsKey]["ProjectCode"] . "]]></ProjectCode>";
					$xml .= "<ComponentName><![CDATA[" . $cpsProjectData[$cpsKey]["ComponentName"] . "]]></ComponentName>";
					$xml .= "<SubsetName><![CDATA[" . $cpsProjectData[$cpsKey]["SubsetName"] . "]]></SubsetName>";
					$xml .= "<CardNumber><![CDATA[" . $cpsProjectData[$cpsKey]["CardNumber"] . "]]></CardNumber>";
					$xml .= "<Images>";
					
					if (isset($cpsImageData[$cpsKey][$cpsSide]))
					{
						foreach ($cpsImageData[$cpsKey][$cpsSide] as $imageName => $imageSubjects)
						{
							$xml .= "<Image name=\"" . API::xmlencode($imageName) . "\">";
								$xml .= "<Subjects>";
								foreach ($imageSubjects as $imageSubject)
								{
									$xml .= "<Subject first_name=\"" . API::xmlencode($imageSubject["SubjectFirstName"]) . "\" 
													  last_name=\"" . API::xmlencode($imageSubject["SubjectLastName"]) . "\" 
													  team=\"" . API::xmlencode($imageSubject["SubjectTeam"]) . "\" 
													  />";
								}
								$xml .= "</Subjects>";
							$xml .= "</Image>";
						}
					}
					
					$xml .= "</Images>";
				}
			$xml .= "</CardPanelSide>";
		}
	}

	$xml .= "</CardPanelSides>";
	
	return $xml;

}

function getCPSProjectData(Array $cpsNames)
{
	
	$cpsProjectData = array(); //array to group results, and also keep them in the order in which they were passed
	
	$dbCardFactory = Zend_Registry::get("dbCardFactory");
	
	$select = $dbCardFactory->select()
							->from("card_panels", array())
							->join("subset_panels", "subset_panels.id = card_panels.subset_panel_id", array("PanelCode" => "panel_code"))
							->join("cards", "cards.id = card_panels.card_id", array("ToppsCardID" => "topps_card_id"))
							->join("subsets", "subsets.id = cards.subset_id", array("SubsetName" => "name"))
							->join("components", "components.id = subsets.component_id", array("ComponentName" => "name"))
							->join("projects", "projects.id = components.project_id", array("ProjectCode" => "code"))
							->join("project_categories", "project_categories.id = projects.project_category_id", array("ProjectCategory" => "name"))
							//get card number from first subject/first plate
							->joinLeft(array("first_card_subjects" => "card_subjects"), "first_card_subjects.card_panel_id = card_panels.id 
														 AND first_card_subjects.subject_number = 1  
														 AND first_card_subjects.plate_number = 1",
					 			 array("CardNumber" => "card_number"));

	foreach ($cpsNames as $cpsName)
	{
		if (strlen($cpsName) != 13)
		{
			throw new Exception("Invalid CPS name: " . $cpsName);	
		}
		
		$cpsName = strtoupper($cpsName);
		
		$cpsKey = substr($cpsName, 0, 12);
		$cpsProjectData[$cpsKey] = array(); //start our array to keep output order the same as input order, 
											 //and also return nodes for which there are no results
		
		$projectCode = substr($cpsName, 0, 6);
		$toppsCardId = substr($cpsName, 7, 4);
		$panelCode = substr($cpsName, 11, 1);
		$panelSide = substr($cpsName, 12, 1);
		
		$cpsWhere = "";
		$cpsWhere .= $dbCardFactory->quoteInto("projects.code = ?", $projectCode);	
		$cpsWhere .= " AND ";
		$cpsWhere .= $dbCardFactory->quoteInto("cards.topps_card_id = ?", $toppsCardId);	
		$cpsWhere .= " AND ";
		$cpsWhere .= $dbCardFactory->quoteInto("subset_panels.panel_code = ?", $panelCode);	
		$select->orWhere($cpsWhere);
	}

	$stmt = $dbCardFactory->query($select);
	
	$rows = $stmt->fetchAll();

	//we need to group by card panel, and then image (for when we support multiple subjects per image)
	foreach ($rows as $row)
	{
		$cardPanelSideName = $row["ProjectCode"] . "_" . $row["ToppsCardID"] . $row["PanelCode"];
		$cpsProjectData[$cardPanelSideName]["ProjectCategory"] = $row["ProjectCategory"];
		$cpsProjectData[$cardPanelSideName]["ProjectCode"] = $row["ProjectCode"];
		$cpsProjectData[$cardPanelSideName]["ComponentName"] = $row["ComponentName"];
		$cpsProjectData[$cardPanelSideName]["SubsetName"] = $row["SubsetName"];
		$cpsProjectData[$cardPanelSideName]["CardNumber"] = $row["CardNumber"];
	}
	return $cpsProjectData;
}

function getCPSImageData(Array $cpsNames)
{
	
	$cpsImageData = array(); //array to group results, and also keep them in the order in which they were passed
	
	$dbCardFactory = Zend_Registry::get("dbCardFactory");
	
	$select = $dbCardFactory->select()
							->from("card_images", array("CardPanelSide" => "card_panel_side",
														"ImageName" => "image_name"))
							->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
							->join("subset_panels", "subset_panels.id = card_panels.subset_panel_id", array("PanelCode" => "panel_code"))
							//get card number from first subject/first plate
							->joinLeft(array("first_card_subjects" => "card_subjects"), "first_card_subjects.card_panel_id = card_panels.id 
														 AND first_card_subjects.subject_number = 1  
														 AND first_card_subjects.plate_number = 1",
					 			 array("CardNumber" => "card_number"))
							//get addl subject info from associated subject number/first plate
							->join("card_subjects", "card_subjects.card_panel_id = card_images.card_panel_id 
								   		AND card_subjects.subject_number = card_images.card_subject_number 
										AND card_subjects.plate_number = 1", array("SubjectFirstName" => "first_name",
																				   "SubjectLastName" => "last_name",
																				   "SubjectTeam" => "team"))
							->join("cards", "cards.id = card_panels.card_id", array("ToppsCardID" => "topps_card_id"))
							->join("subsets", "subsets.id = cards.subset_id", array())
							->join("components", "components.id = subsets.component_id", array())
							->join("projects", "projects.id = components.project_id", array("ProjectCode" => "code"));

	foreach ($cpsNames as $cpsName)
	{
		if (strlen($cpsName) != 13)
		{
			throw new Exception("Invalid CPS name: " . $cpsName);	
		}
		
		$cpsName = strtoupper($cpsName);
		
		$cpsKey = substr($cpsName, 0, 12);
		$cpsImageData[$cpsKey] = array(); //start our array to keep output order the same as input order, 
											 //and also return nodes for which there are no results
		
		$projectCode = substr($cpsName, 0, 6);
		$toppsCardId = substr($cpsName, 7, 4);
		$panelCode = substr($cpsName, 11, 1);
		$panelSide = substr($cpsName, 12, 1);
		
		$cpsWhere = "";
		$cpsWhere .= $dbCardFactory->quoteInto("projects.code = ?", $projectCode);	
		$cpsWhere .= " AND ";
		$cpsWhere .= $dbCardFactory->quoteInto("cards.topps_card_id = ?", $toppsCardId);	
		$cpsWhere .= " AND ";
		$cpsWhere .= $dbCardFactory->quoteInto("subset_panels.panel_code = ?", $panelCode);	
		$cpsWhere .= " AND ";
		$cpsWhere .= $dbCardFactory->quoteInto("card_images.card_panel_side = ?", $panelSide);	
		$select->orWhere($cpsWhere);
	}

	$stmt = $dbCardFactory->query($select);
	
	$rows = $stmt->fetchAll();

	//we need to group by card panel, and then image (for when we support multiple subjects per image)
	foreach ($rows as $row)
	{
		$cardPanelSideName = $row["ProjectCode"] . "_" . $row["ToppsCardID"] . $row["PanelCode"];
		$cpsImageData[$cardPanelSideName][$row["CardPanelSide"]][$row["ImageName"]][] = $row;
	}

	return $cpsImageData;
}



?>