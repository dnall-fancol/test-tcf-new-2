<?php
/*
Dan Nall
dnall@rex3.com
2011-06-17
Utility to duplicate existing subset variables from one subset panel to another.
*/

require_once("../includes/config.inc.php");
require_once("../includes/class.SubsetPanels.php");
require_once("../includes/class.SubsetVariables.php");
require_once("../includes/class.CardPanels.php");
require_once("../includes/class.CardVariables.php");

//declared to store table objects
$subsetPanels = NULL;
$subsetVariables = NULL;
$cardPanels = NULL;
$cardVariables = NULL;

//delcared to hold params from post
$sourcePanelId = NULL;
$targetPanelId = NULL;

//array to store existing targets to prevent duplication
$existingCompositionDataTargetFields = array();

//set source panel id from post if exists
if (!empty($_POST["sourcePanelId"]))
{
	$sourcePanelId = $_POST["sourcePanelId"];
}

//set target panel id from post if exists
if (!empty($_POST["targetPanelId"]))
{
	$targetPanelId = $_POST["targetPanelId"];
}

//process submit
if (!empty($_POST["submitDuplicateVariables"]))
{
	$subsetPanels = new SubsetPanels();

	//assert source panel id
	if (!$sourcePanelId)
	{
		throw new Exception("Missing required parameter: sourcePanelId");
	}
	
	//fetch source panel
	$sourcePanel = $subsetPanels->fetchById($sourcePanelId);
	
	//assert source panel
	if (!$sourcePanel)
	{
		throw new Exception("Source Panel not found with ID: " . $sourcePanelId);
	}

	//assert target panel id
	if (!$targetPanelId)
	{
		throw new Exception("Missing required parameter: targetPanelId");
	}
	
	//fetch target panel
	$targetPanel = $subsetPanels->fetchById($targetPanelId);
	
	//assert target panel
	if (!$targetPanel)
	{
		throw new Exception("Target Panel not found with ID: " . $targetPanelId);
	}
	
	$subsetVariables = new SubsetVariables();

	//get source variables as array
	$sourceVariables = $subsetVariables->fetchBySubsetPanelId($sourcePanelId)->toArray();
	
	//assert source variables
	if (!$sourceVariables)
	{
		throw new Exception("Source Variables not found for Source Panel ID: " . $sourcePanelId);
	}
	
	//get existing target variables as array to see what exists (will not be duped)
	$targetVariables = $subsetVariables->fetchBySubsetPanelId($targetPanelId)->toArray();
	
	//we only care about composition_data_target_field so build an array for fast search
	//todo: a direct query qould be much faster
	foreach ($targetVariables as $targetVariable)
	{
		$existingCompositionDataTargetFields[] = $targetVariable["composition_data_target_field"];
	}
	
	$cardPanels = new CardPanels();

	//get all card panels associated with target panel
	$targetCardPanels = $cardPanels->fetchBySubsetPanelId($targetPanelId);
	
	//we only care about id so build an array for fast search
	//todo: a direct query qould be much faster
	foreach ($targetCardPanels as $targetCardPanel)
	{
		$targetCardPanelIds[] = $targetCardPanel["id"];
	}
	
	$cardVariables = new CardVariables();

	//start a transaction
	$subsetVariables->getAdapter()->beginTransaction();
	
	//try/catch to control transaction
	try
	{
		//for each source variable, duplicate to target panel if it doesn't already exist (by composition_data_target_field)
		foreach ($sourceVariables as $sourceVariable)
		{
			//only dupe if we dont have a match in existingCompositionDataTargetFields
			if (!in_array($sourceVariable["composition_data_target_field"], $existingCompositionDataTargetFields))
			{
				$newSubsetVariable = $sourceVariable;
				
				unset($newSubsetVariable["id"]);
				
				$newSubsetVariable["subset_panel_id"] = $targetPanelId;
				
				$newSubsetVariableId = $subsetVariables->insert($newSubsetVariable);
				
				//create card variables for all cards in subset
				foreach ($targetCardPanelIds as $targetCardPanelId)
				{
					$newCardVariable["card_panel_id"] = $targetCardPanelId;
					$newCardVariable["subset_variable_id"] = $newSubsetVariableId;
					
					$cardVariables->insert($newCardVariable);
				}
			}
		}
		
		//if all s well to this point, commit the changes
		$subsetVariables->getAdapter()->commit();
		
		echo "DUPLICATION COMPLETE!";
	}
	catch (Exception $e)
	{
		//rollback transaction before throwing exception
		$subsetVariables->getAdapter()->rollback();
		throw $e;
	}
}


?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Duplicate Panel Variables</title>
</head>

<body>
<form id="form1" name="form1" method="post" action="">
	<label for="sourcePanelId">Source Panel ID:</label>
	<input type="text" name="sourcePanelId" id="sourcePanelId" value="<?php echo htmlentities($sourcePanelId); ?>" /> 
	<label for="targetPanelId">Target Panel ID:</label>
	<input type="text" name="targetPanelId" id="targetPanelId" value="<?php echo htmlentities($targetPanelId); ?>" />
	<input type="submit" name="submitDuplicateVariables" id="submitDuplicateVariables" value="Duplicate Variables" />
</form>
</body>
</html>
