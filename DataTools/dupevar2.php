<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Projects.php');
	require_once('../login/loginChecker.php');
	require_once("../includes/class.SubsetPanels.php");
	require_once("../includes/class.SubsetVariables.php");
	require_once("../includes/class.CardPanels.php");
	require_once("../includes/class.CardVariables.php");
	
	
	
		
	$projectClass = new Projects();
	$projectsSource = $projectClass->fetchAllProjects();
	$projects = $projectClass->fetchActive();
	$project_array = array();

	$cps = "";	//init cps
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	
	foreach($projectsSource as $project)
	{
		$project_array_source[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array_source);
	
	
	
	$response = "";
	$selected_component = "";
	$selected_subset = "";
	$sourceSUB = "";
	$targetSUB = "";
	$sourcePanelId = "";
	$targetPanelId = "";
	$overwriteDES = "";
	$owResponse = NULL;
	$NEWMESSAGE = NULL;
	
	
	
	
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
if (!empty($_POST["SRCsubset"]))
{
	$sourceSUB = $_POST["SRCsubset"];
	
	/*
	$src_subsetsClass = new Subsets();
	$srcSubset = $src_subsetsClass->fetchById($sourceSUB);
	$srcName = $srcSubset->name;
	$srcId = $srcSubset->id;
	*/
}

//set target panel id from post if exists
if (!empty($_POST["DESsubset"]))
{
	$targetSUB = $_POST["DESsubset"];
	
	/*
	$des_subsetsClass = new Subsets();
	$desSubset = $des_subsetsClass->fetchById($targetSUB);
	$desName = $desSubset->name;
	$desId = $desSubset->id;
	*/
}

if(!empty($_POST["group1"]))$sourcePanelId = $_POST["group1"];
if(!empty($_POST["subsetpanSRC"]))$sourcePanelId = $_POST["subsetpanSRC"];	




//set target panel id from post if exists
if (!empty($_POST["subsetpanDES"]))
{
	$targetPanelId = $_POST["subsetpanDES"];
}


if(!empty($_POST["overwriteDES"]))
{
	if($_POST["overwriteDES"]=="on"){
		$overwriteDES = true;
	}else{
		$overwriteDES = false;
	}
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
	if ($sourceVariables)
	{
	//	throw new Exception("Source Variables not found for Source Panel ID: " . $sourcePanelId);
	//}
	
		if($overwriteDES==true){
			$destroy_sub_vars = mysql_query("DELETE FROM subset_variables
											WHERE subset_panel_id = '".$targetPanelId."'")OR die(mysql_error());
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
			
			$NEWMESSAGE = "DUPLICATION COMPLETE!";
			if($overwriteDES!="")
			$owResponse = "OVERWRITE COMPLETE!<br/>ALL VARIABLES IN THE DESTINATION SUBSET HAVE BEEN DELETED ALONG WITH THEIR DATA<br/>";
		}
		catch (Exception $e)
		{
			//rollback transaction before throwing exception
			$subsetVariables->getAdapter()->rollback();
			throw $e;
		}
	}else{
		$NEWMESSAGE = "No Source Variables Found.";
	}
}
?>






<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
			var selsrc_subset = "<?php echo $sourceSUB;?>";
			
		
			var seldes_subset = "<?php echo $targetSUB;?>";
			var src_panel = "<?php echo $sourcePanelId;?>";
			var des_panel = "<?php echo $targetPanelId;?>";
			var user_id = "<?php echo $UserID;?>";
			
		
			function alertOverwrite(){
				var overwrite = document.getElementById('overwriteDES');
    			if (overwrite.checked){
					var confirmation = confirm("Are you sure you want to OVERWRITE the variables in the destination Subset?\n\nThis will delete all data associated with those variables and can't be undone.")
					return confirmation;
    			}else{
        			return true;
    			}
			}
			
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=latin1" />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles_dupe.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
	
		<title>Duplicate Panel Variables</title>
	</head>
	<style type="text/css">
		#btnEdit {
			margin-left:5px;
		}
	</style>
	
	<body onload='fetchSubsetListDUPE_VARS("SRC");fetchSubsetListDUPE_VARS("DES");'>
	
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
	    	<?php include('../includes/menu.php'); ?>
			<div id="content">
				<form name="frmDataSetDriver" id="frmDataSetDriver" method="post" action="">
					<table align="center" cellpadding="0" cellspacing="0" width="175px important">
					<?php if($NEWMESSAGE!="" && $NEWMESSAGE!=NULL)echo "<tr><td colspan='2' align='center'><font color='#FF0000'>".$owResponse.$NEWMESSAGE."</font></td></tr>";?>
						<tr>
							<td width='10px important'>
							<b>Source Project</b><br>
								<select name="projectIdSRC" id="SRCproject" onchange='fetchSubsetListDUPE_VARS("SRC");'>
									<option value="" selected>Select Project</option>
									<?php
										foreach ($project_array_source as $project_id => $project_name)
										{
											echo "<option value=\"".$project_id."\"";
											if(isset($_POST) && !empty($_POST) && $_POST["projectIdSRC"]==$project_id)
											{
												echo " selected";
											}
											echo ">".$project_name."</option>";
										}
									?>
								</select>
							</td>
							<td width='100px important'>
								<b>Destination Project</b><br>
								<select name="projectIdDES" id="DESproject" onchange='fetchSubsetListDUPE_VARS("DES");'>
									<option value="" selected>Select Project</option>
									<?php
										foreach ($project_array as $project_id => $project_name)
										{
											echo "<option value=\"".$project_id."\"";
											if(isset($_POST) && !empty($_POST) && $_POST["projectIdDES"]==$project_id)
											{
												echo " selected";
											}
											echo ">".$project_name."</option>";
										}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<td>
								<b>Source Subset</b><br>
								<div id="divSubsetMultiSelectSRC" name="SRCsubsetdiv">
									<select name="subset" id="SRCsubset">
										<option value="">Select Subset</option>
									</select>
								</div>
							</td>
							<td>
								<b>Destination Subset</b><br>
								<div id="divSubsetMultiSelectDES" name="DESsubsetdiv">
									<select name="subset" id="DESsubset">
										<option value="">Select Subset</option>
									</select>
								</div>
							</td>
						</tr>
						<tr>
							<td>
								<b>Source Subset Panels</b><br>							
								<div id="divSubsetPanelSelectSRC" name="SRCsubsetPANdiv">
									<select name="subsetpanSRC" id="subsetpanSRC">
										<option value="">Select Subset Panel</option>
									</select><input type="button" style="padding: 1px 1px;" value="Edit" name="btnEdit" id="btnEdit" class="button" onclick='return validateVariableEditDUPE("SRC");'/>
								</div>
							</td>
							<td>
								<b>Destination Subset Panels</b><br>
								<div id="divSubsetPanelSelectDES" name="DESsubsetPANdiv">
									<select name="subsetpanDES" id="subsetpanDES">
										<option value="">Select Subset Panel</option>
									</select><input type="button" style="padding: 1px 1px;" value="Edit" name="btnEdit" id="btnEdit" class="button" onclick='return validateVariableEditDUPE("DES");'/>
								</div>
							</td>
						</tr>
						<tr>
									<td colspan="2" align="center">
										
										<b>Generic Source Variables</b><br>
										
										<input type="radio" id="bodycopy" name="group1" value="4038"><label for="bodycopy" style="display: inline;padding-right:20px"><b>Body Copy</b></label>

										<input type="radio" id="stats" name="group1" value="4037"><label for="stats" style="display: inline;padding-right:20px"><b>Stats</b></label>

										<input type="radio" id="vitals" name="group1" value="4039"><label for="vitals" style="display: inline;padding-right:20px"><b>Vitals</b></label>

										<input type="radio" id="rexvar" name="group1" value="4040"><label for="rexvar" style="display: inline;padding-right:20px"><b>RexVar 1-3</b></label>
										
										<input type="radio" id="bullets" name="group1" value="4041"><label for="bullets" style="display: inline;padding-right:20px"><b>4 Bullets</b></label>

										<input type="radio" id="cardtitle" name="group1" value="4042"><label for="cardtitle" style="display: inline;padding-right:20px"><b>Card Title</b></label>

										<input type="radio" id="basicstatsbk" name="group1" value="4615"><label for="basicstatsbk" style="display: inline;padding-right:20px"><b>Basic Stats Back</b></label>
										


									</td>
									
						</tr>
						<!--
						<tr>
							<td colspan="2" align="center">
                                <input type="checkbox" name="overwriteDES" id="overwriteDES"  >
                                <label for="overwriteDES" style="display: inline"><font color="#FF0000"><b>OVERWRITE DESTINATION VARIABLES</b></font></label>
                            </td>
						</tr>
						-->
						<tr>
							<td colspan="4" align="center"><input type="submit" value="Submit" name="submitDuplicateVariables" id="submitDuplicateVariables" class="button" onclick="return alertOverwrite();"/></td>
						</tr>
					</table>
				</form>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
</html>