<?php
		
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.Subsets.php');
require_once('../login/loginChecker.php');
		
switch($_REQUEST["fetch"])
{
	case "generate_tools":
		$SubsetPanelOptions = "";
		
		function getpanelTable($subID)
		{
				$SubsetpanelCode_request = mysql_query("SELECT panel_code, id  FROM subset_panels WHERE subset_id=". $subID);
				return $SubsetpanelCode_request;
		}

		function getEditCardVariableTable($subID)
		{
				$cardsClass = new Cards();
				$cards = $cardsClass->fetchBySubset($subID, TRUE);
				$subsetPanelsClass = new SubsetPanels();
				$subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subID, 'panel_code');
				$cardOptions = "";
				$panelCodeOptions = "";
				
				foreach($cards as $card)
				{
					$cardOptions .= "<option value=\"".$card->id."\">".$card->topps_card_id."</option>";
				}
				foreach($subsetPanels as $subsetPanel)
				{
					$panelCodeOptions .= "<option value=\"".$subsetPanel->id."\">".$subsetPanel->panel_code."</option>";
				}

				$editVariableTable = '<div id="editCardVariableTable" style="margin-top:-10px;margin-bottom:-10px">
							<table style="width:auto;height:auto;" align="center" cellpadding="0" cellspacing="0" border="0">
								<tr valign="middle"> 
									<td><b>Card ID</b></td>
									<td>
										<select name="cardId" id="cardId">
											'.$cardOptions.'
										</select>
									</td>
									<td><b>Panel Code</b></td>
									<td>
										<select name="subsetPanelId" id="subsetPanelId">
											'.$panelCodeOptions.'
										</select>
									</td>
									<td style="valign:middle"><input style="margin-top:-2px" type="button" class="button2" value="Edit Card Data" onclick="editCardVariables()"></td>
								</tr></table></div>';
				return $editVariableTable;
		}
		
		function advancedDataTools($subID)
		{
				$subsetsClass = new Subsets();
				$comp_id_temp = $subsetsClass->fetchById($subID);
				$comp_id = $comp_id_temp->component_id;
				$dataRepo_shorcut = '<input style="margin-top:-2px;" type="button" class="button2" value="Data Distributor"';
				$dataRepo_shorcut .= ' onclick="window.open(\'/DataRepository/dataRepositoryDistributor.php?component='.$comp_id.'-'.$subID.'\',\'Data Repository Distributor|_blank\')">';
				$puBackVar_shortcut = '<input style="margin-top:-2px;" type="button" class="button2" value="PU Bk Var"';
				$puBackVar_shortcut .= ' onclick="window.open(\'/DataTools/pickupPerformerBack.php?component='.$comp_id.'-'.$subID.'\',\'Pickup Performer|_blank\')">';
				return $dataRepo_shorcut."</td><td>".$puBackVar_shortcut;
		}
		
		
		function multiPanelSubInks($subID)
		{
				$subsetsClass = new Subsets();
				$comp_id_temp = $subsetsClass->fetchById($subID);
				$comp_id = $comp_id_temp->component_id;
				
				$SubInk = "<a target='Subset Panels|Subset Inks|_blank' ";
				$SubInk .= "href='http://toppslicensor.rex3.com/ink/subsets_list.asp?ctlSearchFor=&simpleSrchTypeComboNot=&a=integrated&id=1&criteria=and&type1=&value11=".$subID."&field1=id&option1=Equals&not1='>
								<img class='subInks_open' src='../images/SubInks.png' alt='INKS' title='Subset Inks'></a>";
				return $SubInk;
		}
		
		function isRampageNameSet($subID){
				$isSet = true;
				$subsetsClass = new Subsets();
				$subset = $subsetsClass->fetchById($subID);
				if($subset->rampage_name == ""
				||$subset->rampage_name == NULL)$isSet = false;
				return $isSet;
		}
		
		if($_REQUEST)
		{
			$editVarsPath = "\"/ObjectManagementTools/manageSubsetPanelVariables.php?subpanelID=";
			if(!empty($_REQUEST["subsetIds"]))
			{
				$panelcount=0;
				$table = getpanelTable($_REQUEST["subsetIds"]);
				while($row = mysql_fetch_assoc($table))
				{
					  $panelcount++;
  					  $SubsetPanelOptions .= "<option value=" . $editVarsPath . $row['id'] . "&userID=" . $UserID . "\">Panel - " . $row['panel_code'] . " Variables</option>";
					  $singlepanelref = $row['id'];
				}
				$staticOptions = "Subset Panels";
			}
			else
			{
				$SubsetPanelOptions = "";
				$staticOptions = "No Subset Selected";
			}

			//$subsetvarsSelect = "<form><p align='center'><b>Select Panel Variables: </b><select id='subsetpanelvars' name='subsetpanelvars'><option value=''>".$staticOptions."</option>". $SubsetPanelOptions ."</select><input type=\"button\" style=\"padding: 1px 1px;\" value=\"Edit\" name=\"btnEdit\" id=\"btnEdit\" class=\"button\" onclick='return validateVariableEdit();')\"/></p></form>";
			$subsetvarsSelect = "<form><p align='center'><b>Select Panel Variables: </b><select id='subsetpanelvars' name='subsetpanelvars'>". $SubsetPanelOptions ."</select><input type=\"button\" style=\"padding: 1px 1px;margin-left:5px;\" value=\"Edit\" name=\"btnEdit\" id=\"btnEdit\" class=\"button\" onclick='return validateVariableEdit();')\"/></p></form>";
			$SubsetOSLE = "<a target='TCF :: Subject List View|_blank' href=\"/Dashboard/SubjectListView.php?subsetId=" .$_REQUEST["subsetIds"] . "\">
							<img class='osle_open' src='../images/SL.png' alt='OSLE' title='OSLE'></a>";
			$SubsetInks ="";
			if(isRampageNameSet($_REQUEST["subsetIds"])){
				if($panelcount>1){
					//$SubsetInks = "<a target='Subset Panels|Subset Inks|_blank' href=http://toppslicensor.rex3.com/ink/subset_panels_list.asp?mastertable=subsets&masterkey1=" .$_REQUEST["subsetIds"] . ">
					//<img class='subInks_open' src='../images/SubInks.png' alt='INKS' title='Subset Inks'></a>";
					$SubsetInks = multiPanelSubInks($_REQUEST["subsetIds"]);
				}else{	
					$SubsetInks = "<a target='Subset Panels|Subset Inks|_blank' href=http://toppslicensor.rex3.com/ink/subset_inks_list.asp?mastertable=subset_panels&masterkey1=" .$singlepanelref . ">
					<img class='subInks_open' src='../images/SubInks.png' alt='INKS' title='Subset Inks'></a>";
				}
			}else{
				$SubsetInks = 	"<a target='Subset Panels|Subset Inks|_blank' href='http://toppslicensor.rex3.com/ink/changerampagename.asp?subsetid=".$_REQUEST["subsetIds"]."'>
								<img class='subInks_open' src='../images/SubInks.png' alt='INKS' title='Subset Inks'></a>";
			}

			//DEV
			$SubsetInks .= "<img id='show_EDR' class='' style='width: 25px;' title='Show EDR' onclick='showEDR(".$_REQUEST["subsetIds"].")' src='../images/edr.png'/>";

			//DEV
			$SubsetInks .= "<img id='show_LS' class='show_LS' style='width: 25px;' title='Licensor Separations' onclick='Licensor_Separations(".$_REQUEST["subsetIds"].")' src='../images/LS.png'/>";

			$projectIdContactsLink = (isset($_REQUEST['projectId'])) ? $_REQUEST["projectId"] : "";

			$contactLists = '<a target="_blank" href="../ContactLists/index.php?projectId='. $projectIdContactsLink .'" title="Contact Lists">
            <img src="../images/icons/email_32.png" title="Contact Lists"></a>';

			$Subsetlinks = $SubsetOSLE."    ".$SubsetInks."    ".$contactLists;
			//$response_string = $subsetvarsSelect.$Subsetlinks;
			$response_string = $subsetvarsSelect.getEditCardVariableTable($_REQUEST["subsetIds"]).$Subsetlinks;
			
			
			if($UserID=='74'
				||$UserID=='25'
				||$UserID=='233'){
				$response_string = $subsetvarsSelect.
									str_replace("</tr></table></div>","<td>".advancedDataTools($_REQUEST["subsetIds"])."</td></tr></table></div>",getEditCardVariableTable($_REQUEST["subsetIds"])).
									$Subsetlinks;
			}
			
			echo rawurlencode($response_string);
		}
	break;
		case "subsetPanelsMultiSelect":
		
		$reqSubVars = $_REQUEST["reqSubVars"];
		$onchangeAttr = '';
		if($reqSubVars==='true'){
			$onchangeAttr = 'onchange="fetchPanelVariables();"';
		}		
		
		$SubsetPanelOptions = "";
		function getpanelTable($subID)
		{
				$SubsetpanelCode_request = mysql_query("SELECT panel_code, id  FROM subset_panels WHERE subset_id=". $subID);
				return $SubsetpanelCode_request;
		}

		if($_REQUEST)
		{
			$editVarsPath = "\"/ObjectManagementTools/manageSubsetPanelVariables.php?subpanelID=";
			if(!empty($_REQUEST["subsetIds"]))
			{
				$panelcount=0;
				$table = getpanelTable($_REQUEST["subsetIds"]);
				while($row = mysql_fetch_assoc($table))
				{
					  $panelcount++;
  					  $SubsetPanelOptions .= "<option value=" ."'". $row['id'] ."'". ">Panel - " . $row['panel_code'] . " Variables</option>";
					  $singlepanelref = $row['id'];
				}
			}

			if($panelcount==1)
							{
								$Subsetpanelselect = "<select ".$onchangeAttr." id='subsetpan" .strtoupper($_REQUEST["SRC_DES"])."' name='subsetpan" .strtoupper($_REQUEST["SRC_DES"]). "'>". $SubsetPanelOptions ."</select><input type=\"button\" style=\"padding: 1px 1px;margin-left:5px;\" value=\"Edit\" name=\"btnEdit\" id=\"btnEdit\" class=\"button\" onclick='return validateVariableEditDUPE(\"".$_REQUEST["SRC_DES"]."\");'/>";
							}
							else
							{	
								$Subsetpanelselect = "<select ".$onchangeAttr." id='subsetpan" .strtoupper($_REQUEST["SRC_DES"])."' name='subsetpan" .strtoupper($_REQUEST["SRC_DES"]). "'><option value=''>Subset Panels</option>". $SubsetPanelOptions ."</select><input type=\"button\" style=\"padding: 1px 1px;margin-left:5px;\" value=\"Edit\" name=\"btnEdit\" id=\"btnEdit\" class=\"button\" onclick='return validateVariableEditDUPE(\"".$_REQUEST["SRC_DES"]."\");'/>";
							}



			echo rawurlencode(strtoupper($_REQUEST["SRC_DES"]) ."|".$Subsetpanelselect);
		}
	break;
		case "getPanelVariables":

				$subsetsVarClass = new SubsetVariables();
				$subVariables = $subsetsVarClass->fetchBySubsetPanelId($_REQUEST["panelId"]);

				$subVarSelect= '';//'<select name="subvarsel" id="subvarsel">';

				foreach ($subVariables as $variable) {
					$name = $variable->name;
					if(preg_match('/vitals|vital/i',$name)){
						$subVarSelect .= '<option value="'.$variable->id.'">'.$variable->name."</option>";
					}

				}
				
				//$subVarSelect .= '</select>';
				if($subVarSelect=='')$subVarSelect = '<option value="">No Variables Found</option>';
				
				echo rawurlencode($subVarSelect);

	break;
}
?>

			