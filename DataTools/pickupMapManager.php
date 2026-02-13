<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.PickupVariableMaps.php');
	require_once('../includes/class.Cards.php');
	require_once('../includes/class.Subsets.php');
	if($_REQUEST["subPanelID"]=="")
	{
		throw new Exception('Missing required parameter: subPanelID');
		exit;
	}
	$result = "";
	$pickupVariableMapsClass = new PickupVariableMaps();
	if(isset($_POST) && !empty($_POST["submit"]))
	{
		$result = $pickupVariableMapsClass->insertVariableMaps($_POST);
	}
	else
	{
		$subsetsClass = new Subsets();
		$componentsClass = new Components();
		$projectsClass = new Projects();
		$cardsClass = new Cards();
		$cardSubjectsClass = new CardSubjects();
		$subsetPanelsClass = new SubsetPanels();
		$cardPanelsClass = new CardPanels();
		$subsetVariablesClass = new SubsetVariables();
		$cardSubject_array = array();
		$targetVariables = array();
		$sourcePanelArray = array();
		$subsetPanelDetails = $subsetPanelsClass->fetchById($_REQUEST["subPanelID"]);
		$subsetDetails = $subsetsClass->fetchById($subsetPanelDetails["subset_id"]);
		$componentDetails = $componentsClass->fetchById($subsetDetails["component_id"]);
		$projectDetails = $projectsClass->fetchById($componentDetails["project_id"]);
		$defaultProjectId = $projectDetails["code"];
		$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($_REQUEST["subPanelID"]);
		foreach($subsetVariables as $subsetVariable)
		{
			$targetVariables[$subsetVariable->id] = $subsetVariable->name;
		}
		$cardPanels = $cardPanelsClass->fetchBySubsetPanelId($_REQUEST["subPanelID"]);
		foreach($cardPanels as $cardPanel)
		{
			$cardSubjects = $cardSubjectsClass->fetchByCardPanelId($cardPanel->id);
			foreach($cardSubjects as $cardSubject)
			{
				if($cardSubject->pickup_variable_back != "")
				{
					switch(strlen($cardSubject->pickup_variable_back))
					{
						case 4:
							$string_val = $cardSubject->pickup_variable_back."-A-".$defaultProjectId;
							break;
						case 5:
							$string_val = substr(trim($cardSubject->pickup_variable_back), 0, -1)."-".substr(trim($cardSubject->pickup_variable_back), -1)."-".$defaultProjectId;
							break;
						case 11:
							$string_val = substr(trim($cardSubject->pickup_variable_back), 7, 4)."-A-".substr(trim($cardSubject->pickup_variable_back),0,6);
							break;
						case 12:
							$string_val = substr(trim($cardSubject->pickup_variable_back), 7, 4)."-".substr(trim($cardSubject->pickup_variable_back), -1)."-".substr(trim($cardSubject->pickup_variable_back),0,6);
							break;
						default:
							$string_val = FALSE;
					}
					if($string_val)
					{
						array_push($sourcePanelArray, $string_val);
					}
				}
			}
		}
		$sourcePanelArray = array_unique($sourcePanelArray);
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>		
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<title>Pickup Map Manager</title>
	</head>
	<body>
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>    
	    	<?php include('../includes/menu.php');?>
			<div id="content">
			<?php
				if(empty($result))
				{
					$html_content = "";
					//$existing_pairs = "";
					?>
					<form name="frmPickupMapManager" id="frmPickupMapManager" method="post" action="">
						<input type="hidden" name="subPanelID" id="subPanelID" value="<?php echo $_REQUEST["subPanelID"]; ?>">
						<?php
							$row_no = 1;
							if(count($sourcePanelArray)==0)
							{
								echo "<center><font color=\"#FF0000\"><strong>No pickup information available for this panel</strong></font></center>";
							}
							else
							{
								$proccessed_panels = array();
								foreach($sourcePanelArray as $key=>$card_string)
								{
									$exploded_string = explode("-",$card_string);
									$project_details = $projectsClass->fetchByCode($exploded_string[2]);
									$projectId = $project_details["id"];
									$card_details = $cardsClass->fetchByToppsCardId($projectId,$exploded_string[0]);
									$sourcePanelDetails = $subsetPanelsClass->fetchByCodeAndSubset($exploded_string[1], $card_details["subset_id"]);
									$sourceVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($sourcePanelDetails["id"]);
									if(!in_array($sourcePanelDetails["id"],$proccessed_panels))
									{
										$html_content .= "<div class=\"onecolumn\">";
											$html_content .= "<div class=\"header\"><span class=\"header_name\">Source Panel - ".$sourcePanelDetails["id"]." ".$exploded_string[1]."</span></div>";
											$html_content .= "<br class=\"clear\"/>";
											$html_content .= "<div class=\"content\">";
												$html_content .= "<table cellpadding=\"0\" cellspacing=\"0\">";
													$html_content .= "<tbody>";
														foreach($targetVariables as $targetVariableId=>$targetVariableName)
														{
															$html_content .= "<tr>";
																$html_content .= "<td>".$targetVariableName."</td>";
																$html_content .= "<td>";
																	$html_content .= "<select name=\"row_".$row_no."\" id=\"row_".$row_no."\">";
																		$html_content .= "<option value=\"\">Select Variable</option>";
																		foreach($sourceVariables as $sourceVariable)
																		{
																			$html_content .= "<option value=\"".$sourceVariable->id."\" ";
																			if($pickupVariableMapsClass->isPairExists($sourceVariable->id,$targetVariableId))
																			{
																				//$existing_pairs .= $sourceVariable->id."-".$targetVariableId."|";
																				$html_content .= " selected";
																			}
																			$html_content .= ">".$sourceVariable->name."</option>";
																		}
																	$html_content .= "</select>";
																$html_content .= "</td>";
															$html_content .= "</tr>";
															$html_content .= "<input type=\"hidden\" name=\"target_id_".$row_no."\" value=\"".$targetVariableId."\">";
															$row_no++;
														}
													$html_content .= "</tbody>";
												$html_content .= "</table>";
											$html_content .= "</div>";
										$html_content .= "</div>";
										array_push($proccessed_panels, $sourcePanelDetails["id"]);	
									}
								}
								echo $html_content;
								?>
								<div align="center">
									<input type="hidden" name="rows" id="rows" value="<?php echo $row_no; ?>">
									<!--<input type="hidden" name="existing_pairs" id="existing_pair" value="<?php echo substr($existing_pairs, 0, -1);?>">-->
									<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
									<input type="submit" name="submit" value="Submit" onclick="return validateFrmPickupMapManager();">
								</div>
								<?php
							}
						?>
					</form>	
					<?php
				}
				else
				{
					echo "<center>".$result."</center>";
				}
			?> 
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
</html>