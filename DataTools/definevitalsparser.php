<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Projects.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.SubsetPanels.php');
	require_once('../login/loginChecker.php');
		
	$projectClass = new Projects();
	$projects = $projectClass->fetchActiveAndNotShipped();
	$project_array = array();

	$cps = "";	//init cps
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	$response = "";
	$selected_component = "";
	$selected_subset = "";
	$selected_panel = "";
	$vitalsToUpper = "false";
	$vitalsCase = "";
	$design_vitals = "";
	$allVitals = "false";
	$allVitalsMessage = "";
	$vitalsVarId = '';
	
	if(!empty($_POST["component"]))
	{
		$selected_component = $_POST["component"];
	}
	if(!empty($_POST["subsetIds"]))
	{
		$selected_subset = $_POST["subsetIds"];
	}
	if(!empty($_POST["subsetpan"]))
	{
		$selected_panel = $_POST["subsetpan"];
	}
	if(!empty($_POST["subvarsel"]))
	{
		$vitalsVarId = $_POST["subvarsel"];
	}
	if(!empty($_POST["allVitalsVariables"]))
	{
		if($_POST["allVitalsVariables"]=="on"){
			$allVitals = "true";
			$allVitalsMessage = "<br/>All Variables that begin with \"VITALS\" have been updated";
		}	
	}
	if(!empty($_POST["vitalsToUpper"]))
	{
		if($_POST["vitalsToUpper"]=="on"){
			$vitalsToUpper = "true";
			$vitalsCase = "<br/>Vitals output was set to UPPERCASE";
		}	
	}
	if(!empty($_POST["designvitals"]))
	{
		$design_vitals = $_POST["designvitals"];
		$design_vitals = str_replace("\x92", "", $design_vitals);
		$design_vitals = str_replace("\x94", "", $design_vitals);
		$design_vitals = str_replace("\x96", "-", $design_vitals);
		$design_vitals = str_replace("\x95", "\xE2\x80\xA2", $design_vitals);
		$design_vitals = str_replace("\r\n", "\\n", $design_vitals);
		$design_vitals = str_replace("\r", "\\n", $design_vitals);
		$design_vitals = str_replace("\t", "\\t", $design_vitals);
	}
	if(!empty($_POST) && $_POST["btnSubmit"]=="Submit")
	{




$new_parser='$return = "";
$upper = '.$vitalsToUpper.';
include "../includes/function.VitalsKeys.php";
include "../DataTools/parseDesignVitals.php";
$isPitcher = false;
$vitals = current(DataParsersSupport::parseCSV2Array($data));
$cardSubject = DataParsersSupport::getCardSubjectFromCardVariable($cardVariableId);
if (strtoupper(trim($cardSubject["position"])) == "P")$isPitcher = true;

$design="'.$design_vitals.'";

$return = parse_design($design,$isPitcher);

$return = str_replace("value_height", Vitals("HT",$vitals), $return);
$return = str_replace("value_weight", Vitals("WT",$vitals), $return);
$return = str_replace("value_bats", Vitals("BT",$vitals), $return);
$return = str_replace("value_throws", Vitals("TH",$vitals), $return);
$return = str_replace("value_acquired", Vitals("ACQ",$vitals), $return);
$return = str_replace("value_born", Vitals("BORN",$vitals), $return);
$return = str_replace("value_home", Vitals("HOME",$vitals), $return);
$return = str_replace("value_college", Vitals("COL",$vitals), $return);
$return = str_replace("value_yrspro", Vitals("YRSPRO",$vitals), $return);
$return = str_replace("value_twitter", Vitals("TW",$vitals), $return);
$return = str_replace("value_age", Vitals("AGE",$vitals), $return);
$return = str_replace("value_highschool", Vitals("HS",$vitals), $return);

if(Trim(Vitals("TW",$vitals))=="")$return =  preg_replace("/[^A-Z0-9]{1,}(\r\n|\r|\n|\t)?TWITTER: /i", "", $return);

/********************************************

		Start Drafted Manipulation

*********************************************/
if(preg_match("/OVERALL|DRAFTED/i",$cardSubject["rex_var_1"])){
	$return = str_replace("value_drafted",	$cardSubject["rex_var_1"] , $return);
	}else
if(preg_match("/OVERALL|DRAFTED/i",$cardSubject["rex_var_2"])){
	$return = str_replace("value_drafted",	$cardSubject["rex_var_2"] , $return);
	}else
if(preg_match("/OVERALL|DRAFTED/i",$cardSubject["rex_var_3"])){
	$return = str_replace("value_drafted",	$cardSubject["rex_var_3"] , $return);
	}else
if(preg_match("/OVERALL|DRAFTED/i",$cardSubject["rex_var_4"])){
	$return = str_replace("value_drafted",	$cardSubject["rex_var_4"] , $return);
	}else
if(Trim(Vitals("DR",$vitals))==""){
	$return = str_replace("value_drafted", "Info To Come" , $return);
	}else{
	$return = str_replace("value_drafted", Vitals("DR",$vitals) , $return);
	}
$DRsearches = array(
	"draf"			=> "/(?<=DRAFT: )(DRAFTED: )/i",
	"drafsigned"		=> "/(DRAFT: )(?=SIGNED)/i",
	"drafted"		=> "/(DRAFTED: )(?=DRAFTED)/i",
	"signed"		=> "/(DRAFTED: )(?=SIGNED)/i",
);

$return = preg_replace($DRsearches, "", $return);
/********************************************

		End Drafted Manipulation

*********************************************/

if($data=="")$return = "";
if($upper)$return =  mb_strtoupper($return,"UTF-8");
return $return;';

//$vitals_var_id = mysql_query("SELECT id FROM subset_variables WHERE subset_panel_id = ".$selected_panel." AND Name = 'Vitals'")OR die(mysql_error());
//$vitals_var_id = mysql_fetch_assoc($vitals_var_id);


		if($allVitals=='true'){
				$subsetsVarClass = new SubsetVariables();
				$subVariables = $subsetsVarClass->fetchBySubsetPanelId($selected_panel);

				foreach ($subVariables as $variable) {
					$name = $variable->name;
					
					if(preg_match('/vitals|vital/i',$name)){
						$is_exists = $subsetsVarClass->fetchById($variable->id);
						if(count($is_exists) == 0)
						{
							echo rawurlencode('No Subset Variable exists with supplied ID');
						}
						else
						{
							$data_array = array(
													"data_parser_definition" 	=> $new_parser,
													"updated_by"				=> $UserID
												);
							$is_exists->setFromArray($data_array);
							$return_result = $is_exists->save();
						}					
					}
				}
					
				$response = "<font color=\"#FF0000\"><b>Vitals Parser has been updated for this subset, based on the design submitted.".$vitalsCase.$allVitalsMessage."</b></font>";
		}else{
				$subsetsVarClass = new SubsetVariables();
				$is_exists = $subsetsVarClass->fetchById($vitalsVarId);
				if(count($is_exists) == 0)
				{
					echo rawurlencode('No Subset Variable exists with supplied ID');
				}
				else
				{
					$data_array = array(
											"data_parser_definition" 	=> $new_parser,
											"updated_by"				=> $UserID
										);
					$is_exists->setFromArray($data_array);
					$return_result = $is_exists->save();
				}
					
				$response = "<font color=\"#FF0000\"><b>Vitals Parser has been updated for this subset, based on the design submitted.".$vitalsCase.$allVitalsMessage."</b></font>";
		}
			
		
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
			var user_id = "<?php echo $UserID;?>";
			
			function setVariableOptions(){
				var allVitalsOption = document.getElementById('allVitalsVariables').checked;
				if(allVitalsOption==true){
					$('subvarsel').setStyle('display', 'none');
					$('or').setStyle('display', 'none');
				}else{
					$('subvarsel').setStyle('display', 'inline');
					$('or').setStyle('display', 'inline');
				}
			}
			
			
			
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
		<title>Define Subset Vitals Design</title>
	</head>
	<body onload="fetchSubsetMultiSelectListnoTools();	setVariableOptions();">
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
	    	<?php include('../includes/menu.php'); ?>
			<div id="content">
				<form name="frmDataSetDriver" id="frmDataSetDriver" method="post" action="">
					<table align="center" cellpadding="0" cellspacing="0" width="auto">
						<div id='responseMessage'>
							<td id='responseMessage' colspan='2' align='center'>
								<?php
									if($response!="")
									{
										echo $response;
									}
								?>
							</td>
						</div>
						<tr>
							<td width="20%"><b>Project</b></td>
							<td>
								<select name="projectId" id="project" onchange="return fetchSubsetMultiSelectListnoTools();">
									<option value="" selected>Select Project</option>
									<?php
										foreach ($project_array as $project_id => $project_name)
										{
											echo "<option value=\"".$project_id."\"";
											if(isset($_POST) && !empty($_POST) && $_POST["projectId"]==$project_id)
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
							<td width="20%"><b>Select Subset</b></td>
							<td>
								<div id="divSubsetMultiSelect">
									<select name="subset" id="subset">
										<option value="">Select Subset</option>
									</select>
								</div>
							</td>
						</tr>
						<tr>
							<td width="20%"><b>Subset Panel</b></td>	
							<td>
								<div id="divSubsetPanelSelect" name="divSubsetPanelSelect">
									<select name="subsetpan" id="subsetpan">
										<option value="">Select Subset Panel</option>
									</select><input type="button" style="padding: 1px 1px;margin-left:5px;" value="Edit" name="btnEdit" id="btnEdit" class="button" onclick='return validateVariableEditDUPE("");'/>
								</div>
							</td>
						</tr>
						<tr>
							<td width="20%"><b>Subset Variables</b></td>	
							<td>
								<div id="divVariableSelect" name="divVariableSelect">
									<select name="subvarsel" id="subvarsel">
										<option value="">Select Subset Variable</option>
									</select>
									<span id='or'><b> - OR - </b></span>
									<input onchange="setVariableOptions();" style="display:inline" type="checkbox" name="allVitalsVariables" id="allVitalsVariables" <?php if($allVitals== "true")echo "checked='checked'";?> >
									<label for="allVitalsVariables" style="display: inline"><b>All Variables that begin with <span style="color:blue">"Vitals"</span></b></label>
								</div>
							</td>
						</tr>
						<tr>
							<td width="20%"><b>Design Vitals</b></td>
							<td>
								<div id="vitalsdiv">
									<textarea name="designvitals" id="designvitals" cols="100" rows="10"><?php if(!empty($_POST["designvitals"]))echo $_POST["designvitals"];?></textarea>
								</div>
							</td>
						</tr>
						<tr>
                        	<td>&nbsp;</td>
							<td align="left">
                                <input type="checkbox" name="vitalsToUpper" id="vitalsToUpper" <?php if($vitalsToUpper== "true")echo "checked='checked'";?> >
                                <label for="vitalsToUpper" style="display: inline"><b>UCASE OUTPUT</b></label>
                            </td>
						</tr>
						<tr>
							<td colspan="2" align="center"><input type="submit" value="Submit" name="btnSubmit" id="btnSubmit" class="button"/></td>
						</tr>
					</table>
				</form>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
	<script type="text/javascript">
		HTMLTextAreaElement.prototype.getCaretPosition=function(){return this.selectionStart};HTMLTextAreaElement.prototype.setCaretPosition=function(position){this.selectionStart=position;this.selectionEnd=position;this.focus()};HTMLTextAreaElement.prototype.hasSelection=function(){if(this.selectionStart==this.selectionEnd){return false}else{return true}};HTMLTextAreaElement.prototype.getSelectedText=function(){return this.value.substring(this.selectionStart,this.selectionEnd)};HTMLTextAreaElement.prototype.setSelection=function(start,end){this.selectionStart=start;this.selectionEnd=end;this.focus()};
		    
		    var textarea = document.getElementsByTagName('textarea')[0]; 
		    
		    textarea.onkeydown = function(event) {
			
		        if (event.keyCode == 9) { //tab was pressed
		            var newCaretPosition;
		            newCaretPosition = textarea.getCaretPosition() + "	".length;
		            textarea.value = textarea.value.substring(0, textarea.getCaretPosition()) + "	" + textarea.value.substring(textarea.getCaretPosition(), textarea.value.length);
		            textarea.setCaretPosition(newCaretPosition);
		            return false;
		        }
		        if(event.keyCode == 8){ //backspace
		            if (textarea.value.substring(textarea.getCaretPosition() - 4, textarea.getCaretPosition()) == "    ") { //it's a tab space
		                var newCaretPosition;
		                newCaretPosition = textarea.getCaretPosition() - 3;
		                textarea.value = textarea.value.substring(0, textarea.getCaretPosition() - 3) + textarea.value.substring(textarea.getCaretPosition(), textarea.value.length);
		                textarea.setCaretPosition(newCaretPosition);
		            }
		        }
		        if(event.keyCode == 37){ //left arrow
		            var newCaretPosition;
		            if (textarea.value.substring(textarea.getCaretPosition() - 4, textarea.getCaretPosition()) == "    ") { //it's a tab space
		                newCaretPosition = textarea.getCaretPosition() - 3;
		                textarea.setCaretPosition(newCaretPosition);
		            }    
		        }
		        if(event.keyCode == 39){ //right arrow
		            var newCaretPosition;
		            if (textarea.value.substring(textarea.getCaretPosition() + 4, textarea.getCaretPosition()) == "    ") { //it's a tab space
		                newCaretPosition = textarea.getCaretPosition() + 3;
		                textarea.setCaretPosition(newCaretPosition);
		            }
		        } 
		    }
	</script>
</html>