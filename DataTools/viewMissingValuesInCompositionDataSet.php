<?php

require_once("../includes/config.inc.php");

$dataSetId = NULL;
$display = array();
$projectCode = "";
$projectName = "";
$subsetsFound = array();

if (!empty($_REQUEST["dataSetId"]))
{
	$dataSetId = $_REQUEST["dataSetId"];
}

if (!$dataSetId)
{
	throw new Exception("Missing required parameter: dataSetId");	
}

if (!empty($_POST["submitNotRequired"]) && !empty($_POST["selected"]))
{
	if (!strlen($_POST["reason_empty"]))
	{
		$_POST["reason_empty"] = "Not Required";	
	}
	
	require_once("../includes/class.CardVariables.php");
	$CardVariables = new CardVariables();
	
	$updateData = array("reason_empty" => $_POST["reason_empty"]);
	
	$updateWhere = $CardVariables->getAdapter()->quoteInto("id IN (?)", $_POST["selected"]);
	
	$CardVariables->update($updateData, $updateWhere);
}

require_once("../includes/class.CompositionDataSets.php");
$CompositionDataSets = new CompositionDataSets();
$CompositionDataSet = $CompositionDataSets->fetchByID($dataSetId);

if (!$CompositionDataSet)
{
	throw new Exception("Composition Data Set not found with ID: " . $dataSetId);	
}

$dataSetRecords = $CompositionDataSet->getRecords();

//echo '<pre>';print_r($dataSetRecords);die('</pre>');

foreach ($dataSetRecords as $recordKey => $dataSetRecord)
{
	if (!strlen($projectCode))
	{
		$projectCode = $dataSetRecord["Project_Code"];	
	}
	
	if (!strlen($projectName))
	{
		$projectName = $dataSetRecord["Project_Name"];	
	}
	
	if (!in_array($dataSetRecord["Subset_Name"], $subsetsFound))
	{
		$subsetsFound[] = $dataSetRecord["Subset_Name"];
	}
	
	require_once("../includes/class.CardVariables.php");
	$CardVariables = new CardVariables();
	$cardPanelVariables = $CardVariables->fetchByCardPanelId($dataSetRecord["Card_Panel_ID"]);
	//echo '<pre>';print_r($cardPanelVariables);die('</pre>');
	
	$display["cardList"][$dataSetRecord["Topps_Card_ID"]]["hasMissing"] = 0;
	
	foreach ($cardPanelVariables as $cardPanelVariable)
	{
		$subsetVariable = getSubsetVariable($cardPanelVariable["subset_variable_id"]);
		//echo '<pre>';print_r($subsetVariable);die('</pre>');
		
		//skip sourced vars
		if (strlen(trim($subsetVariable["source_field"])))
		{
			continue;
		}
		
		$displayVariable["name"] = $subsetVariable["name"];
		$displayVariable["composition_data_target_field"] = $subsetVariable["composition_data_target_field"];
		$displayVariable["value"] = $dataSetRecord[$subsetVariable["composition_data_target_field"]];
		$displayVariable["missing"] = 0;
		$displayVariable["reason_empty"] = "";

		if (trim($dataSetRecord[$subsetVariable["composition_data_target_field"]]) == "")
		{
			if (strlen(trim($cardPanelVariable["reason_empty"])))
			{
				$displayVariable["reason_empty"] = $cardPanelVariable["reason_empty"];
			}
			else
			{
				$displayVariable["missing"] = 1;
				$display["cardList"][$dataSetRecord["Topps_Card_ID"]]["hasMissing"] = 1;
				
				if (!isset($display["missingVariableList"][$displayVariable["name"]][$dataSetRecord["Topps_Card_ID"]]))
				{
					$display["missingVariableList"][$displayVariable["name"]][$dataSetRecord["Topps_Card_ID"]] = $dataSetRecord["Topps_Card_ID"];
				}
			}
		}

		$display["cardList"][$dataSetRecord["Topps_Card_ID"]]["panels"][$dataSetRecord["Card_Panel_Code"]]["variables"][$cardPanelVariable["id"]] = $displayVariable;
	}
}

function getSubsetVariable($subsetVariableId)
{
	static $retrievedSubsetVariables = array();
	
	if (!isset($retrievedSubsetVariables[$subsetVariableId]))
	{
		require_once("../includes/class.SubsetVariables.php");
		$SubsetVariables = new SubsetVariables();
		$SubsetVariable = $SubsetVariables->fetchById($subsetVariableId);
		
		if (!$SubsetVariable)
		{
			throw new Exception("Subset Variable could not be read with ID: " . $subsetVariableId);
		}
		
		$retrievedSubsetVariables[$subsetVariableId] = $SubsetVariable;
	}
	
	return $retrievedSubsetVariables[$subsetVariableId];
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<title>View Missing Values in Composition Data Set</title>
<style>
body
{
	font-family:Arial, Helvetica, sans-serif;
	font-size:12px;
}
#mainContentContainer
{
	width: 100%;
}
#inputContainer
{
	float: left;
}
#outputByVariableContainer
{

}
#outputByCardContainer
{
	display: none;
	visibility: hidden;
}
#fieldsetVariableList
{
	padding: 25px;
}
#fieldsetVariableList legend
{
	color: blue;
}
#fieldsetSetNotRequired
{
	padding: 25px;
}
#fieldsetSetNotRequired legend
{
	color: blue;
}
#fieldsetOutputByCard
{
	padding: 25px;
}
#fieldsetOutputByCard legend
{
	color: blue;
}
#fieldsetOutputByVariable
{
	padding: 25px;
}
#fieldsetOutputByVariable legend
{
	color: blue;
}

.greyText
{
	color: #999999;
}
.instructions
{
	color: green;
}
</style>
<script type="text/javascript"> 
function select_all(elemId)
{
var text_val=document.getElementById(elemId);
text_val.focus();
text_val.select();
}
</script>
</head>

<body>
<div id="mainContentContainer">
<h1>Missing Variable Report for Compostion Data Set ID: <?php echo htmlentities($dataSetId); ?></h1>
<h2>Project: <?php echo htmlentities($projectCode . ' - ' . $projectName); ?></h2>
<h3>Subset(s): <?php echo htmlentities(implode(" , ", $subsetsFound)); ?></h3>
<hr />
<form id="form1" name="form1" method="post" action="">
<div id="inputContainer">
<fieldset id="fieldsetVariableList">
<legend>Select Missing Variables</legend>
<?php
//echo '<pre>';print_r($display);die('</pre>');

foreach ($display["cardList"] as $toppsCardId => $card)
{
	if ($card["hasMissing"])
	{
		echo '<b>' . htmlentities($toppsCardId) . '</b>';
		echo '<span class="greyText"> - Missing:</span>';
		echo '<br>';
		foreach ($card["panels"] as $panelCode => $panel)
		{
			foreach ($panel["variables"] as $cardVariableId => $variable)
			{
				if ($variable["missing"] && !strlen($variable["reason_empty"]))
				{
					echo '<input type="checkbox" value="' . htmlentities($cardVariableId) 
							. '" name="selected[' . htmlentities($cardVariableId) . ']" '
							. '" id="selected_' . htmlentities($cardVariableId) . '" />';
					echo '<label for="selected_' . htmlentities($cardVariableId) . '">';
					echo htmlentities($variable["name"]);
					echo '<span class="greyText">';
					echo htmlentities(' (' . $variable["composition_data_target_field"] . ')');
					echo '</span>';
					echo '</label>';
					echo '<br>';
				}
			}
		}
		echo '<br>';
	}
}

?>
</fieldset>
</div>
<div id="outputByVariable">
<fieldset id="fieldsetOutputByVariable">
<legend>Output for Email by Variable</legend>
<label for="outputByVariable" class="instructions">Click in box to select all for copy/paste to email:</label>
<br />
<textarea cols="50" rows="30" id="outputByVariable" onClick="select_all('outputByVariable');">
<?php
foreach ($display["missingVariableList"] as $variableName => $toppsCardIds)
{
	echo htmlentities($variableName);
	echo ":\n";
	echo htmlentities(implode(", ", $toppsCardIds));
	echo "\n\n";
}
?>
</textarea>
</fieldset>
</div>
<div id="outputByCardContainer">
<fieldset id="fieldsetOutputByCard">
<legend>Output for Email by Card</legend>
<label for="outputByCard" class="instructions">Click in box to select all for copy/paste to email:</label>
<br />
<textarea cols="30" rows="50" id="outputByCard" onClick="select_all('outputByCard');">
<?php
//echo '<pre>';print_r($display);die('</pre>');

foreach ($display["cardList"] as $toppsCardId => $card)
{
	if ($card["hasMissing"])
	{
		echo htmlentities($toppsCardId);
		echo ' - Missing:';
		echo "\n";
		foreach ($card["panels"] as $panelCode => $panel)
		{
			foreach ($panel["variables"] as $cardVariableId => $variable)
			{
				if ($variable["missing"] && !strlen($variable["reason_empty"]))
				{
					echo htmlentities($variable["name"]);
					echo "\n";
				}
			}
		}
		echo "\n";
	}
}

?>
</textarea>
</fieldset>
</div>
<div id="actionContainer">
<fieldset id="fieldsetSetNotRequired">
<legend>Set Not Required</legend>
<div class="instructions">For selected variables, enter a reason they are not required,<br />and click the "Set" button to remove them from the list.</div>
<label for="reason_empty">Reason Not Required: </label>
<input type="text" value="Not Required" name="reason_empty" id="reason_empty" />
<input type="submit" value="Set" name="submitNotRequired" />
</fieldset>
</div>
</form>
</div>
</body>
</html>