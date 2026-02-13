<?php

require_once('../login/loginChecker.php');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<title>Upload CSV Data</title>
</head>

<body>
<?php


require_once('../includes/class.Projects.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.CardVariables.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.DashCronAPI.php');

$errors = array();
$projectId = NULL;
$project = NULL;
$projectCode = NULL;

$projects = new Projects();
$cardVariables = new CardVariables();
$parsedCsv = array();
$subset_variable_subset_cache = array();
$subset_panel_subset_cache = array();
$parsed_filename = "";

if (!empty($_REQUEST['projectId']))
{
	$projectId = $_REQUEST['projectId'];
	
	$project = $projects->fetchById($projectId);
	$projectCode = $project->code;
	
	if (!$project)
	{
		throw new Exception('Error reading project with ID: ' . $projectId);
	}
}


if(!empty($_POST['filename']))
{
	$parsed_filename = $_POST['filename'];
}


if (!empty($_POST['updateVariables']))
{

	$updatedCardVariables = array();
	
	if (count($_POST['cardVariableIds']))
	{
		foreach ($_POST['cardVariableIds'] as $inputId => $cardVariableId)
		{
			if (strlen($cardVariableId))
			{
				$cardVariable = $cardVariables->fetchById($cardVariableId);
				
				if ($cardVariable)
				{
					if (!empty($_POST['cardVariableValues'][$inputId]))
					{
						$cardVariable['variable_value'] = $_POST['cardVariableValues'][$inputId];
	
						$updatedCardVariables[] = $cardVariable;
					}
				}
				else
				{
					throw new Exception('Card Variable not found with ID: ' . $cardVariableId);
				}

                if(isset($subset_variable_subset_cache[$cardVariable->subset_variable_id])) {
                    $subset_variable = $subset_variable_subset_cache[$cardVariable->subset_variable_id];
                } else {
                    $subset_variable = $cardVariable->getSubsetVariable();
                    $subset_variable_subset_cache[$subset_variable->id] = $subset_variable;
                }

                if(isset($subset_panel_subset_cache[$subset_variable->subset_panel_id])) {
                    $subset_panel = $subset_panel_subset_cache[$subset_variable->subset_panel_id];
                } else {
                    $subset_panel = $subset_variable->getSubsetPanel();
                    $subset_panel_subset_cache[$subset_panel->id] = $subset_panel;
                }

                $subsets_in_request[$subset_panel->subset_id] = true;
			}
		}
	}
	else
	{
		throw new Exception('No card variables submitted');
	}

    $toppsCardIds = array();

	foreach ($updatedCardVariables as $cardVariable)
	{
		try
		{
			$cardVariable->save();
		}
		catch (Exception $e)
		{
			echo '<pre>';
			print_r($cardVariable);
			echo '</pre>';
			echo $e->getMessage();
			die();
		}

        if ($projectCode && $cardVariable) {
            $toppsCardIds[] = $cardVariable->getCard()->topps_card_id;
        }
	}
	
	echo '<span style="font-size:30px">DONE!<br/>'.$parsed_filename."<br/><br/></span>";

    if ($projectCode && count($toppsCardIds)) {
        DashCronAPI::queueRefreshesForProjectCards($projectCode, $toppsCardIds, 151);
    }
}

$activeProjects = $projects->fetchActive("code");

if (!empty($_FILES['parseFile']['tmp_name']))
{
	$trimfile = trim(file_get_contents($_FILES['parseFile']['tmp_name']));
	file_put_contents($_FILES['parseFile']['tmp_name'],$trimfile);
	$parsedCsv = parseCsv($projectCode, $_FILES['parseFile']['tmp_name'], $errors);
}

$availableVariables = array();
	$inputId = 1;
if (count($parsedCsv))
{
	echo '<form action="" method="post" name="form1" id="form1">';
	echo '<input type="hidden" name="projectId" value="' . htmlentities($projectId) . '" />';
?>
<script>
var numInputs = <?php echo count($parsedCsv) ?>;

function selectUnselected(obj)
{
	for (var i = 1; i <= numInputs; i++)
	{
		targetObject = document.getElementById("cardVariableIds_" + i);
		
		if (targetObject.selectedIndex == 0)
		{
			for (var j = 0; j < targetObject.options.length; j++)
			{
				if (targetObject.options[j].text == obj.options[obj.selectedIndex].text)
				{
					targetObject.selectedIndex = j;
				}
			}
		}
	}
}
</script>
<?php
	$inputCount = 1;

	foreach ($parsedCsv as $toppsCardId => $playerData)
	{
		if (!isset($availableVariables[$toppsCardId]))
		{
			$selectAvailable = $dbCardFactory->select()->from("card_variables", "id")
				   ->join("subset_variables", "subset_variables.id = card_variables.subset_variable_id", array("name"))
				   ->join("card_panels", "card_panels.id = card_variables.card_panel_id", array())
				   ->join("subset_panels", "subset_panels.id = card_panels.subset_panel_id", array("panel_code"))
				   ->join("cards", "cards.id = card_panels.card_id", array())
				   ->join("subsets", "subsets.id = cards.subset_id", array())
				   ->join("components", "components.id = subsets.component_id", array())
				   ->join("projects", "projects.id = components.project_id", array())
				   ->where("projects.code = ?", $projectCode)
				   ->where("cards.topps_card_id = ?", $toppsCardId)
				   ->where("cards.active")
				   ->where("subset_variables.is_csv");
	
//echo $selectAvailable->__toString();die();
			
			$availableVariables[$toppsCardId] = $dbCardFactory->fetchAll($selectAvailable);
		}
		
//echo '<pre>';print_r($availableVariables[$toppsCardId]);echo '</pre>';
	
		
		foreach ($playerData as $playerId => $data)
		{	
			echo '<p>';
			echo htmlentities($toppsCardId . ' - ' . $playerId);
	
			echo '<select name="cardVariableIds[' . $inputId . ']" id="cardVariableIds_' . $inputCount++ . '" onchange="selectUnselected(this);">';
			echo '<option value=""></option>';
			foreach ($availableVariables[$toppsCardId] as $variable)
			{
				echo '<option ';
				echo ' value="' . htmlentities($variable['id']) . '">';
				echo htmlentities($variable['panel_code'] . ' : ' . $variable['name']);
				echo '</option>';
			}
			echo '</select>';
			echo '<br>';
	
			echo '<textarea cols="100" rows="5" name="_cardVariableValues[' . $inputId . ']">' . htmlentities($data) . '</textarea>';
			echo '<input type="hidden" name="cardVariableValues[' . $inputId . ']" value="' . htmlentities($data) . '">';
			echo '</p>';
			
			$inputId++;
		}
		
	}
	echo '<input type="hidden" name="filename" id="filename" value="'.$_FILES['parseFile']['name'].'">';
	echo '<input type="submit" name="updateVariables" value="Submit" />';
	echo '</form>';
}

function parseCsv($projectCode, $filePath, & $errors)
{
	//open the file
	if (!$handle = fopen($filePath, 'r'))
	{
		throw new Exception('Error opening file: ' . $filePath);
	}
	
	//read the header
	$csvHeader = fgetcsv($handle);
	
	//make sure the handle was good
	if (is_null($csvHeader))
	{
		throw new Exception('Error: bad file handle for file: ' . $filePath);
	}

	//make sure there is data in the file (not at eof)
	if ($csvHeader === false)
	{
		throw new Exception('No data in file: ' . $filePath);
	}

	//make sure there is csv data in the file
	if (!count($csvHeader))
	{
		throw new Exception('No data in file: ' . $filePath);
	}

//	echo '<pre>';
//	print_r($csvHeader);
	

	$rowNum = 1; //header is row 1
	
	$parsedCsv = array();
	
	while (($csvRow = fgetcsv($handle)) !== false)
	{
		$rowNum++;	//increment to current row number
		
//		echo '<pre>';
//		print_r($csvRow);
		
		if (count($csvRow) != count($csvHeader))
		{
			throw new Exception('Row column count (' . count($csvRow) . ') does not match header column count (' 	
								. count($csvHeader) . ') at row # ' . ($rowNum) . '.');
		}

		$toppsCardId = $csvRow[0];
		$playerId = str_pad($csvRow[1], 4, '0', STR_PAD_LEFT);

		if (!isset($parsedCsv[$toppsCardId][$playerId]))
		{
			//add headers - start value with headers
			$parsedCsv[$toppsCardId][$playerId] = array2csv($csvHeader);
		}

		//add line
		$parsedCsv[$toppsCardId][$playerId] .= "\n" . array2csv($csvRow);
	}
	
	return $parsedCsv;
}

function array2csv(Array $data)
{
	$csvLine = '';
	
	foreach ($data as $val)
	{
		if (stristr($val, '"') === false 
			&& stristr($val, ',') === false)
		{
			$csvLine .= $val . ',';
		}
		else
		{
			$csvLine .= '"' . str_replace('"', '""', $val) . '",';
		}
	}
	
	//right trim the trailing comma - a valid one will be enclosed in a quote anyway
	$csvLine = rtrim($csvLine, ',');
	
	return $csvLine;
}


?>
<form action="" method="post" enctype="multipart/form-data" name="form1" id="form1">
	<label for="projectId">Project</label>
	<select name="projectId" id="projectId">
		<option value=""></option>
		<?php
		foreach ($activeProjects as $project)
		{
			echo '<option ';
			if ($projectId == $project->id)
			{
				echo ' selected="selected" ';
			}
			echo ' value="' . $project->id . '">';
			echo htmlentities($project->code." - ".$project->name);
			echo '</option>';
		}
		?>
	</select>
	<p>
	<label for="parseFile">CSV file: </label>
		<input type="file" name="parseFile" id="stats" />
	</p>
	<p>
		<input type="submit" name="submitFiles" id="submitFiles" value="Submit" />
	</p>
</form>
</body>
</html>