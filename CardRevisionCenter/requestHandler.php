<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Components.php');
	require_once('../includes/class.Subsets.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.CardImages.php');
	switch($_REQUEST["fetch"])
	{
		//this case is the AJAX request to fetch all the components of selected project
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
		//this case is the AJAX request to fetch all the subset of selcted component
		case "subset":
			$subsets = new Subsets();
			$result = $subsets->fetchByComponent($_REQUEST["id"]);
			$response_string = trim($_REQUEST["fetch"]).",";
			foreach($result as $subset)
			{
				$response_string .= $subset->id."~".$subset->name.",";
			}
			$response_string = substr($response_string, 0, -1);
			echo rawurlencode($response_string);
		break;
		case "notsourced":
			if(empty($_REQUEST["subPanelID"]))
			{
				echo "<center><font color=\"#FF0000\">Subset Panel ID is not supplied</font></center>";
			}
			else if(empty($_REQUEST["cardPanelID"]))
			{
				echo "<center><font color=\"#FF0000\">Card Panel ID is not supplied</font></center>";
			}
			else
			{
				$subsetVariablesClass = new SubsetVariables();
				$cardVariablesClass = new CardVariables();
				$response_string = "";
				$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($_REQUEST["subPanelID"]);
				if(count($subsetVariables)==0)
				{
					$response_string .= "<center><font color=\"#FF0000\"><b>There are no non-sourced variables for this card</b></font></center>";
				}
				else
				{
					$response_string .= "<table style='width: auto; height: auto;'><thead></thead><tbody>";
					foreach($subsetVariables as $subsetVariable)
					{
						$response_string .= "<tr>";
							$response_string .= "<td><b>".$subsetVariable->name."</b></td>";
							$cardVariable = $cardVariablesClass->fetchByPanelId($_REQUEST["cardPanelID"], $subsetVariable->id);
							$response_string .= "<td>".($cardVariable["variable_value"]==""?"<b><font color=\"#FF0000\">MISSING</font></b>":$cardVariable["variable_value"])."</td>";
						$response_string .= "</tr>";
					}
					$response_string .= "</tbody></table>";
				}
				echo $response_string;
			}
		break;
		case "sourced":
			if(empty($_REQUEST["subPanelID"]))
			{
				echo "<center><font color=\"#FF0000\">Subset Panel ID is not supplied</font></center>";
			}
			else if(empty($_REQUEST["cardPanelID"]))
			{
				echo "<center><font color=\"#FF0000\">Card Panel ID is not supplied</font></center>";
			}
			else
			{
				$subsetVariablesClass = new SubsetVariables();
				$cardVariablesClass = new CardVariables();
				$response_string = "";
				$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNotNull($_REQUEST["subPanelID"]);
				if(count($subsetVariables)==0)
				{
					$response_string .= "<center><font color=\"#FF0000\"><b>There are no sourced variables for this card</b></font></center>";
				}
				else
				{
					$response_string .= "<table style='width: auto; height: auto;'><thead></thead><tbody>";
					foreach($subsetVariables as $subsetVariable)
					{
						$response_string .= "<tr>";
							$response_string .= "<td><b>".$subsetVariable->name."</b></td>";
							$response_string .= "<td><b>".$subsetVariable->formatSourceFieldForUser()."</b></td>";
							$cardVariable = $cardVariablesClass->fetchByPanelId($_REQUEST["cardPanelID"], $subsetVariable->id);
							$response_string .= "<td>".($cardVariable["variable_value"]==""?"<b><font color=\"#FF0000\">MISSING</font></b>":$cardVariable["variable_value"])."</td>";
						$response_string .= "</tr>";
					}
					$response_string .= "</tbody></table>";
				}
				echo $response_string;
			}
		break;
		case "images":
			if(empty($_REQUEST["cardID"]))
			{
				echo "<center><font color=\"#FF0000\">Card ID is not supplied</font></center>";
			}
			else
			{
				$cardImagesClass = new CardImages();
				$response_string = "";
				$cardImages = $cardImagesClass->fetchByCard($_REQUEST["cardID"]);
				if(count($cardImages)==0)
				{
					$response_string .= "<center><font color=\"#FF0000\"><b>No Image(s) found for this card</b></font></center>";
				}
				else
				{
					$response_string .= "<table style='width: auto; height: auto;'><thead></thead><tbody>";
					foreach($cardImages as $cardImage)
					{
						$response_string .= "<tr>";
							$response_string .= "<td nowrap><b>Side - </b>".$cardImage->card_panel_side."</td>";
							$response_string .= "<td nowrap><b>Position - </b>".$cardImage->image_position."</td>";
						$response_string .= "</tr>";
					}
					$response_string .= "</tbody></table>";
				}
				echo $response_string;
			}
		break;
		case "images_card_panel":
			if(empty($_REQUEST["cardPanelID"]))
			{
				echo "<center><font color=\"#FF0000\">Card Panel ID is not supplied</font></center>";
			}
			else
			{
				require_once('../Dashboard/class.CardImagesNoZ.php');
				$response_string = "";
				$cardImages = CardImagesNoZ::fetchByCardPanelId($_REQUEST["cardPanelID"]);
				$cardImages = CardImagesNoZ::load_res_full_info($cardImages, array('code'=>$_REQUEST['project_code']), false, false, true);

				if(count($cardImages)==0)
				{
					$response_string .= "<center><font color=\"#FF0000\"><b>No Image(s) found for this card panel</b></font></center>";
				}
				else
				{
					$response_string .= "<table style='width: auto; height: auto;'><thead><tr><th>Name</th><th>Status</th><th>Pickup Source</th><th></th></tr></thead><tbody>";
					foreach($cardImages as $cardImage)
					{
						$response_string .= "<tr>";
							$response_string .= "<td nowrap>".$cardImage->image_name."</td>";
							$response_string .= "<td nowrap>".$cardImage->rex_status."</td>";
							$response_string .= "<td nowrap>".$cardImage->pickup_image."</td>";
							$response_string .= "<td nowrap><img class='image_thumb_disp' src='../api/getCropsterImage.php?imageName=".str_replace('*', '', $cardImage->image_name)."'/></td>";
						$response_string .= "</tr>";
					}
					$response_string .= "</tbody></table>";
				}
				echo $response_string;
			}
		break;
	}
?>