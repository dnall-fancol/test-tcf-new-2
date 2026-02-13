<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Components.php');
	require_once('../includes/class.Subsets.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.CardImages.php');
	switch($_REQUEST["fetch"])
	{
		case "subsetMultiSelect":
			$componentsClass = new Components();
			$subsetsClass = new Subsets();
			$response_string = "";
			$components = $componentsClass->fetchByProject($_REQUEST["id"]);
			foreach($components as $component)
			{
				$subsets = $subsetsClass->fetchByComponent($component->id);
				foreach($subsets as $subset)
				{
					$response_string .= $subset["id"]."~".$component->name." - ".$subset["name"]."|";
				}
			}
			$response_string = substr($response_string, 0, -1);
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
        case "component_with_boards":
            $projects = new Projects();
            $components = new Components();
            $subsetsClass = new Subsets();
            $project = $projects->fetchById((int)$_REQUEST['id']);
            $response_string = "";

            if ($project) {
                $result = $components->fetchByProject($project->id);
                $values_array = array();

                foreach ($result as $component) {
                    $subsets = $subsetsClass->fetchByComponent($component->id);

                    foreach ($subsets as $subset) {
                        $key_value = $component->id . "-" . $subset->id;
                        $values_array[$key_value] = $component->name . " - " . $subset->name;
                    }
                }

                asort($values_array);


                foreach ($values_array as $key => $value) {
                    $response_string .= $key . "~" . $value . "|";
                }

                foreach ($project->getBoardNumbers(1) as $boardNumber) {
                    $response_string .= "board_{$boardNumber}~Board {$boardNumber}|";
                }

                $response_string = substr($response_string, 0, -1);
            }

            echo rawurlencode($response_string);
            break;
	}
?>