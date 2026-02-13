<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.SubsetPanels.php');
	switch($_REQUEST["fetch"])
	{
		case "card_subjects":
			$cardSubjectClass = new CardSubjects();
			$response_string = "";
			$cardSubjects = $cardSubjectClass->getCols();
			$response_string .= "<select name=\"source_field\" id=\"source_field\" style=\"color: #781351;background: #fee3ad;border: 1px solid #781351\">";
				$response_string .= "<option value=\"\">Select Source Field</option>";
				foreach($cardSubjects as $cardSubject)
				{
					$response_string .= "<option value=\"".$cardSubject["COLUMN_NAME"]."\">".ucwords(str_replace("_"," ", $cardSubject["COLUMN_NAME"]))."</option>";
				}
			$response_string .= "</select>|".$_REQUEST["row"];
			echo rawurlencode($response_string);
		break;
		case "card_images":
			$cardImageClass = new CardImages();
			$response_string = "";
			$cardImages = $cardImageClass->getCols();
			$response_string .= "<select name=\"source_field\" id=\"source_field\" style=\"color: #781351;background: #fee3ad;border: 1px solid #781351\">";
				$response_string .= "<option value=\"\">Select Source Field</option>";
				$response_string .= "<option value=\"image_name\">Image Name</option>";
				foreach($cardImages as $cardImage)
				{
					$response_string .= "<option value=\"".$cardImage["COLUMN_NAME"]."\">".ucwords(str_replace("_"," ", $cardImage["COLUMN_NAME"]))."</option>";
				}
			$response_string .= "</select>|".$_REQUEST["row"];
			echo rawurlencode($response_string);
		break;
		case "variable_values":
			$subsetVariablesClass = new SubsetVariables();
			$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelId($_REQUEST["id"]);
			$response_string = "";
			if(count($subsetVariables) > 0)
			{
				$response_string .= "<select name=\"source_field\" id=\"source_field\" style=\"color: #781351;background: #fee3ad;border: 1px solid #781351\">";
					$response_string .= "<option value=\"\">Select Source Field</option>";
					foreach($subsetVariables as $subsetVariable)
					{
						$response_string .= "<option value=\"".$subsetVariable->name."\">".$subsetVariable->name."</option>";
					}
				$response_string .= "</select>";
			}
			$response_string .= "|".$_REQUEST["row"];
			echo rawurlencode($response_string);
		break;
		case "card_panels":
			$cardPanelCols["frame_override_front"] = "Frame Front (Custom)";
			$cardPanelCols["frame_override_back"] = "Frame Back (Custom)";
			
			$response_string = "";
			$response_string .= "<select name=\"source_field\" id=\"source_field\" style=\"color: #781351;background: #fee3ad;border: 1px solid #781351\">";
			$response_string .= "<option value=\"\">Select Source Field</option>";
			foreach($cardPanelCols as $colName => $colLabel)
			{
				$response_string .= "<option value=\"".htmlentities($colName)."\">".htmlentities($colLabel)."</option>";
			}
			$response_string .= "</select>|".$_REQUEST["row"];
			echo rawurlencode($response_string);
		break;
		case "component":
			$components = new Components();
			$subsetsClass = new Subsets();
			$result = $components->fetchByProject($_REQUEST["id"]);
			$values_array = array();
			foreach($result as $component)
			{
				$subsets = $subsetsClass->fetchByComponent($component->id);
				foreach($subsets as $subset)
				{
					$key_value = $component->id."-".$subset->id;
					//echo $key_value."     ".$component->name." - ".$subset->name."<br>";
					$values_array[$key_value] = $component->name." - ".$subset->name;
				}
			}
			asort($values_array);
			//print_r($values_array);
			$response_string = "";
			foreach($values_array as $key => $value)
			{
				$response_string .= $key."~".$value."|";
			}
			$response_string = substr($response_string, 0, -1);
			//echo "<br>".$response_string;
			echo rawurlencode($response_string);
		break;
		case "updateParserDefinition":
			$subsetVariablesClass = new SubsetVariables();
			$is_exists = $subsetVariablesClass->fetchById($_REQUEST["id"]);
			if(count($is_exists) == 0)
			{
				echo rawurlencode('No Subset Variable exists with supplied ID');
			}
			else
			{
				$data_array = array(
										"data_parser_definition" 	=> rawurldecode($_REQUEST["definition"]),
										"updated_by"				=> $_REQUEST["userID"]
									);
				$is_exists->setFromArray($data_array);
				$return_result = $is_exists->save();
				echo rawurlencode('Definition has been updated successfully');
			}
		break;
		case "front":
			$subsetPanelsClass = new SubsetPanels();
			$is_exists = $subsetPanelsClass->fetchById($_REQUEST['id']);
			if(count($is_exists) == 0)
			{
				echo rawurlencode('panel ID does not exists');
			}
			else
			{
				$data_array = array(
										"variables_not_required_front" 	=> 1,
										"updated_by" 					=> $_REQUEST["userID"]
									);
				$is_exists->setFromArray($data_array);
				$return_result = $is_exists->save();
				echo rawurlencode('updated successfully');
			}
		break;
		case "back":
			$subsetPanelsClass = new SubsetPanels();
			$is_exists = $subsetPanelsClass->fetchById($_REQUEST['id']);
			if(count($is_exists) == 0)
			{
				echo rawurlencode('panel ID does not exists');
			}
			else
			{
				$data_array = array(
										"variables_not_required_back" 	=> 1,
										"updated_by" 					=> $_REQUEST["userID"]
									);
				$is_exists->setFromArray($data_array);
				$return_result = $is_exists->save();
				echo rawurlencode('updated successfully');
			}
		break;
	}
?>