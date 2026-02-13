<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Projects.php');
	require_once('../includes/class.SubsetPanels.php');
	require_once('../includes/class.CardPanels.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.CardImages.php');
	$projectClass = new Projects();
	$projects = $projectClass->fetchActive();
    
    if(isset($_GET['projectId']))
        $vProjectId = $_GET['projectId'];
    else
        $vProjectId = null;
        
    if(isset($_GET['componentId']))
        $vComponentId = $_GET['componentId'];
    else
        $vComponentId = null;
        
    if(isset($_GET['subsetId']))
        $vSubsetId = $_GET['subsetId'];
    else
        $vSubsetId = null;
    
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<title>Card Variable Status</title>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
	</head>
	<body onload="fetchDataCardVariable('component');fetchDataCardVariable('subset');">
	
	 <!-- START CONTAINER -->    
	 <div id="contatiner">     
	    <?php include('../includes/header.php'); ?>    
	    <?php if($vSubsetId == null) include('../includes/menu.php'); ?>
	
		<!-- START CONTENT --> 
	    <div id="content"> 
			<!-- START MAIN CONTEMT --> 
			<form class="basic_filter" id="frmCardVariableStatus" name="frmCardVariableStatus" method="post" action="">
				<table align="center" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td><b>Project</b></td>
						<td>
							<select name="project" id="project" onchange="fetchDataCardVariable('component');">
								<option value="" selected>Select Project</option>
								<?php
									foreach($projects as $project)
									{
										echo "<option value=\"".$project->id."\"";
										if(isset($_POST) && !empty($_POST) && $_POST["project"]==$project->id || $vProjectId == $project->id)
										{
											echo " selected";
										}
										echo ">".$project->name."</option>";
									}
								?>
							</select>
						</td>
						<td><b>Component</b></td>
						<td>
							<div id="component_div">
								<select name="component" id="component" onchange="fetchDataCardVariable('subset');">
									<option value="" selected>Select Component</option>
								</select>
							</div>
						</td>
						<td><b>Subset</b></td>
						<td>
							<div id="subset_div">
								<select name="subset" id="subset">
									<option value="" selected>Select Subset</option>
								</select>
							</div>
						</td>
						<td><input type="submit" value="Show Status" name="btnSubmit" id="btnSubmit" class="button" onclick="return validateFrmCardVariableStatus();"/></td>
					</tr>
				</table>
			</form>
			<?php
				if(!empty($_POST["btnSubmit"]) && $_POST["btnSubmit"]=="Show Status" || $vSubsetId != null)
				{
					$subsetPanelsClass = new SubsetPanels();
					$subsetClass = new Subsets();
					$componentClass = new Components();
					$cardPanelClass = new CardPanels();
					$cardsClass = new Cards();
					$cardVariablesClass = new CardVariables();
					$cardImagesClass = new CardImages();
					$subsetVariablesClass = new SubsetVariables();
					$html_content = "";
                    
                    if($vSubsetId != null)
                    {
                        $subsetDetails = $subsetClass->fetchById($vSubsetId);
                    }
                    else 
                    {
                        $subsetDetails = $subsetClass->fetchById($_POST["subset"]);
                    }
                    
                    if($vComponentId != null)
                    {
                        $componentDetails = $componentClass->fetchById($vComponentId);
                    }
                    else 
                    {
                        $componentDetails = $componentClass->fetchById($_POST["component"]);
                    }
					
					
					$html_content .= "<table align=\"center\" cellpadding=\"0\" cellspacing=\"0\" border=\"0\">";
						$html_content .= "<tr align=\"left\">";
							$html_content .= "<td align=\"left\" colspan=\"3\"><h1>Component - ".$componentDetails["name"]." :: Subset - ".$subsetDetails["name"]."</h1></td>";
						$html_content .= "</tr>";
                        
                        if($vSubsetId != null)
                        {
                            $cards = $cardsClass->fetchBySubset($vSubsetId);
                        }
                        else 
                        {
                            $cards = $cardsClass->fetchBySubset($_POST["subset"]);
                        }
						
						foreach($cards as $card)
						{
							$html_content .= "<tr bgcolor=\"#354B8F\">";
								$html_content .= "<td colspan=\"3\"><font color=\"FFFFFF\"><h3>Card ID - ".$card->topps_card_id."</h3></font></td>";
							$html_content .= "</tr>";
							$cardPanels = $cardPanelClass->fetchByCardId($card->id);
							foreach($cardPanels as $cardPanel)
							{
								$subsetPanelDetail = $subsetPanelsClass->fetchById($cardPanel->subset_panel_id);
                                
                                if($vProjectId != null)
                                {
                                    $html_content .= "<tr><td colspan=\"3\"><a href=\"#\" onclick=\"return editCard('".$vProjectId."','".$card->id."','".$vSubsetId."','".$cardPanel->id."','".$card->topps_card_id."');\" target=\"_blank\"><h6>Panel Code - ".$subsetPanelDetail["panel_code"]."</h6></a></td></tr>";
                                }
                                else 
                                {
                                    $html_content .= "<tr><td colspan=\"3\"><a href=\"#\" onclick=\"return editCard('".$_POST["project"]."','".$card->id."','".$_POST["subset"]."','".$cardPanel->id."','".$card->topps_card_id."');\" target=\"_blank\"><h6>Panel Code - ".$subsetPanelDetail["panel_code"]."</h6></a></td></tr>";
                                }
                                
								//$html_content .= "<tr><td colspan=\"3\"><a href=\"#\" onclick=\"return editCard('".$_POST["project"]."','".$card->id."','".$_POST["subset"]."','".$cardPanel->id."','".$card->topps_card_id."');\" target=\"_blank\"><h6>Panel Code - ".$subsetPanelDetail["panel_code"]."</h6></a></td></tr>";
								$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($cardPanel->subset_panel_id);
								$html_content .= "<tr bgcolor=\"#FFF7DF\"><td colspan=\"3\"><b>Variables -- Not Sourced</b></td></tr>";
								if(count($subsetVariables)==0)
								{
									$html_content .= "<tr><td>&nbsp;</td><td colspan=\"2\" align=\"left\"><font color=\"#FF0000\"><b>There are no non-sourced variables for this card</b></font></tr>";
								}
								else
								{
									foreach($subsetVariables as $subsetVariable)
									{
										$html_content .= "<tr>";
											$html_content .= "<td>&nbsp;</td>";
											$html_content .= "<td nowrap><b>".$subsetVariable->name."</b></td>";
											$cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel->id, $subsetVariable->id);
											$html_content .= "<td>".($cardVariable["variable_value"]==""?"<b><font color=\"#FF0000\">MISSING</font></b>":$cardVariable["variable_value"])."</td>";
										$html_content .= "</tr>";
									}	
								}
								$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNotNull($cardPanel->subset_panel_id);
								$html_content .= "<tr bgcolor=\"#FFF7DF\"><td colspan=\"3\"><b>Variables -- Sourced</b></td></tr>";
								if(count($subsetVariables)==0)
								{
									$html_content .= "<tr><td>&nbsp;</td><td colspan=\"2\" align=\"left\"><font color=\"#FF0000\"><b>There are no sourced variables for this card</b></font></tr>";
								}
								else
								{
									foreach($subsetVariables as $subsetVariable)
									{
										$html_content .= "<tr>";
											$html_content .= "<td>&nbsp;</td>";
											$html_content .= "<td nowrap><b>".$subsetVariable->name."</b></td>";
											$cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel->id, $subsetVariable->id);
											$html_content .= "<td>".($cardVariable["variable_value"]==""?"<b><font color=\"#FF0000\">MISSING</font></b>":$cardVariable["variable_value"])."</td>";
										$html_content .= "</tr>";
									}	
								}
								$html_content .= "<tr bgcolor=\"#FFF7DF\"><td><b>Images</b></td><td colspan=\"2\">&nbsp;</td></tr>";
								$cardImages = $cardImagesClass->fetchByCard($card->id);
								if(count($cardImages)==0)
								{
									$html_content .= "<tr><td>&nbsp;</td><td colspan=\"2\" align=\"left\"><font color=\"#FF0000\"><b>No Image(s) found for this card</b></font></tr>";
								}
								else
								{
									foreach($cardImages as $cardImage)
									{
										$html_content .= "<tr>";
											$html_content .= "<td>&nbsp;</td>";
											$html_content .= "<td nowrap><b>Side - </b>".$cardImage->card_panel_side."</td>";
											$html_content .= "<td nowrap><b>Position - </b>".$cardImage->image_position."</td>";
										$html_content .= "</tr>";
									}
								}								
							}
						}
					$html_content .= "</table>";
					echo $html_content;
				}
			?>
		<!-- END MAIN CONTENT -->
		</div>
	<!-- END CONTENT -->
	</div>
	<?php include('../includes/footer.php'); ?>