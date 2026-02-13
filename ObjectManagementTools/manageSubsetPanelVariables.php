<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.SubsetPanels.php');
	require_once('../includes/class.DataParsers.php');
	require_once('../includes/class.VariableTypes.php');
	require_once('../includes/class.CompositionDataRecords.php');
	$subpanelID = $_REQUEST["subpanelID"];
	$userID = $_REQUEST["userID"];
	if($subpanelID=="")
	{
		throw new Exception('Missing required parameter: subpanelID');
		exit;
	}
	if($userID=="")
	{
		throw new Exception('Missing required parameter: userID');
		exit;
	}
	$subsetVariablesClass = new SubsetVariables();
	$compositionDataRecordsClass = new CompositionDataRecords();
	$subsetPanelsClass = new SubsetPanels();
	$cardVariablesClass = new CardVariables();
	$subsetClass = new Subsets();
	$variableTypesClass = new VariableTypes();
	$add_result = "";
	$update_result = "";
	$not_required_result = "";
	if(!empty($_POST["addVariable"]))
	{
		$add_result = $subsetVariablesClass->insertSubsetVariable($_POST);
	}
	if(!empty($_POST["updateVariable"]))
	{
		$update_result = $subsetVariablesClass->updateSubsetVariable($_POST);
	}
	if(!empty($_POST["addTeamVariable"]))
	{
		$team_result = $subsetVariablesClass->insertTeamVariables($_POST);
	}
	if(!empty($_POST["addSubjectVariable"]))
	{
		$team_result = $subsetVariablesClass->insertSubjectVariables($_POST);
	}
	/*if(!empty($_POST["addStatsBodyVitals"]))
	{
		$team_result = $subsetVariablesClass->insertStatsBodyVitals($_POST);
	}*/
	if(!empty($_POST["btnDelete"]))
	{
		$cardVariablesClass->delete($cardVariablesClass->getAdapter()->quoteInto(" subset_variable_id = ? ", $_POST["row"]));
		$subsetVariablesClass->delete($subsetVariablesClass->getAdapter()->quoteInto(" id = ? ", $_POST["row"]));
		$update_result = "<font color=\"#FF0000\"><b>Variable has been deleted</b></font>";
	}
	if(!empty($_POST["btnNotRequired"]))
	{
		$not_required_result = $subsetPanelsClass->updatePanelVariableRequirements($_POST);
	}
	$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelId($subpanelID);
	$compositionDataRecords = $compositionDataRecordsClass->getCols();
	$subsetPanel = $subsetPanelsClass->fetchById($subpanelID);
	$subset_details = $subsetClass->fetchById($subsetPanel["subset_id"]);
	$data_field = array();
	$no = 1;
	foreach($compositionDataRecords as $record)
	{
		if($no > 19 && $record["COLUMN_NAME"]!="Form")
		{
			array_push($data_field, $record["COLUMN_NAME"]);	
		}
		$no++;
	}
	sort($data_field, SORT_STRING);
	$source_tables = $subsetVariablesClass->fetchSourceTables();
	$data_parse_methods = get_class_methods("DataParsers");
	$variableTypes = $variableTypesClass->fetchAllVariableTypes();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Add/Edit Subset Panel Data</title>
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<script type="text/javascript">
			var is_submit = false;
			function doSubmit()
			{
				is_submit = true;
			}
			function doUnload()
			{
				if(is_submit == false)
				{
					if(document.getElementById('front_variable_count').value == 0 && !document.getElementById('front_not_required').checked)
					{
							var obj = {
									  	method: 'get',
										url: 'requestHandler.php'
									  }
						
							var myRequest = new Request(obj);
							myRequest.send('fetch=front&id='+<?php echo $subpanelID; ?>+'&userID='+<?php echo $userID; ?>);
					}
					if(document.getElementById('back_variable_count').value == 0 && !document.getElementById('back_not_required').checked)
					{
							var obj = {
									  	method: 'get',
										url: 'requestHandler.php'
									  }
						
							var myRequest = new Request(obj);
							myRequest.send('fetch=back&id='+<?php echo $subpanelID; ?>+'&userID='+<?php echo $userID; ?>);
					}
				}
			}
		</script>
		<style type="text/css">
			a:link {
				COLOR: #000000;
			}
			a:visited {
				COLOR: #FF0000;
				font-weight:bolder;
			}
			a:hover {
				COLOR: #0000FF;
			}
			a:active {
				COLOR: #00FF00;
			}
			[disabled] {color:black!important;}
		</style>
	</head>
	<body onbeforeunload="doUnload();">
		<form id="frmVariableRequirements" name="frmVariableRequirements" method="post" action="">
			<input type="hidden" name="userID" value="<?php echo $userID; ?>">
			<input type="hidden" name="subpanelID" id="subpanelID" value="<?php echo $subpanelID; ?>">
			<div align="center">
				<fieldset style="border: 2px solid #781351;width: 50em;align:center;">
				<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Non-Sourced Variable Requirements</strong></legend>
				<table align="center" border="0" cellspacing="3" cellpadding="3">
					<?php
						if(!empty($not_required_result))
						{
							echo "<tr>";
								echo "<td align=\"center\" colspan=\"6\">".$not_required_result."</td>";
							echo "</tr>";
						}
					?>
					<tr>
						<th align="right">Non Sourced Variable(s) Are Not Required For - </th>
						<td align="right"><input type="checkbox" name="front_not_required" id="front_not_required" <?php if($subsetPanel["variables_not_required_front"]) echo "checked"; ?>></td>
						<th align="left">Front</th>
						<td align="right"><input type="checkbox" name="back_not_required" id="back_not_required" <?php if($subsetPanel["variables_not_required_back"]) echo "checked"; ?>></td>
						<th align="left">Back</th>
						<td><input type="submit" name="btnNotRequired" value="Submit" onclick="doSubmit();"></td>
					</tr>
				</table>
			</fieldset>
			</div>
		</form>
		<br/>
		<form id="frmAddSubsetPanelVariable" name="frmAddSubsetPanelVariable" method="post" action="">
		<input type="hidden" name="userID" value="<?php echo $userID; ?>">
		<input type="hidden" name="subpanelID" id="subpanelID" value="<?php echo $subpanelID; ?>">
		<div align="center">
			<fieldset style="border: 2px solid #781351;width: 50em;align:center;">
				<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Add Variable for Subset - <?php echo $subset_details["name"]; ?> :: Panel Code <?php echo $subsetPanel["panel_code"]; if($subsetPanel["panel_name"]!="") echo " : ".$subsetPanel["panel_name"]; ?></strong></legend>
				<table align="center" border="0" cellspacing="3" cellpadding="3">
					<?php
						if(!empty($add_result))
						{
							echo "<tr>";
								echo "<td align=\"center\" colspan=\"4\">".$add_result."</td>";
							echo "</tr>";
						}
					?>
					<tr>
						<td><b>Name:</b></td>
						<td><input type="text" name="name" id="name" style="color: #781351;background: #fee3ad;border: 1px solid #781351"></td>
						<td nowrap><b>Source Table:</b></td>
						<td>
							<select name="source_table" id="source_table" onchange="fetchSourceFieldOptions('0','<?php echo $subpanelID; ?>');" style="color: #781351;background: #fee3ad;border: 1px solid #781351">
								<option value="">Select Source Table</option>
								<?php
									for($i=0, $max=count($source_tables); $i<$max; $i++)
									{
										echo "<option value=\"".$source_tables[$i]."\">".$source_tables[$i]."</option>";
									}
								?>
							</select>	
						</td>
					</tr>
					<tr>
						<td><b>Type:</b></td>
						<td>
							<select name="variable_type" id="variable_type" style="color: #781351;background: #fee3ad;border: 1px solid #781351">
								<option value="">Select Type</option>
								<?php
									foreach($variableTypes as $variableType)
									{
										echo "<option value=\"".$variableType->id."\">".$variableType->name."</option>";
									}
								?>
							</select>
						</td>
						<td colspan="2">&nbsp;</td>
					</tr>
					<tr>
						<td><b>Side:</b></td>
						<td>
							<select name="variable_position" id="variable_position" style="color: #781351;background: #fee3ad;border: 1px solid #781351">
								<option value="">Select Side</option>
								<option value="both">Both</option>
								<option value="front">Front</option>
								<option value="back">Back</option>
							</select>
						</td>
						<td colspan="2">&nbsp;</td>
					</tr>
					<tr>
						<td nowrap><b>Composition Data Target Field:</b></td>
						<td>
							<select name="data_field" id="data_field" style="color: #781351;background: #fee3ad;border: 1px solid #781351">
								<option value="">Select Target Field</option>
								<?php
									for($i=0, $max=count($data_field); $i<$max; $i++)
									{
										echo "<option value=\"".$data_field[$i]."\">".$data_field[$i]."</option>";
									}
								?>
							</select>
						</td>
						<td nowrap><b>Source Field:</b></td>
						<td>
							<div id="divSourceField">
								<select name="source_field" id="source_field" style="color: #781351;background: #fee3ad;border: 1px solid #781351">
									<option value="">Select Source Field</option>
								</select>
							</div>
						</td>
					</tr>
					<tr>
						<td nowrap><b>Data Parser Method:</b></td>
						<td>
							<select name="parse_method" id="parse_method" style="color: #781351;background: #fee3ad;border: 1px solid #781351">
								<option value="">Select Parse Method</option>
								<?php 
									for($i=0, $max=count($data_parse_methods); $i<$max; $i++)
									{
										echo "<option value=\"".$data_parse_methods[$i]."\">".$data_parse_methods[$i]."</option>";
									}
								?>
							</select>
						</td>
						<td nowrap><b>Source Position:</b></td>
						<td><input type="text" name="source_position" id="source_position" value="1" style="color: #781351;background: #fee3ad;border: 1px solid #781351"></td>
					</tr>
					<tr>
						<td nowrap><b>Is CSV :</b></td>
						<td><input type="checkbox" name="is_csv" id="is_csv" style="color: #781351;background: #fee3ad;border: 1px solid #781351"></td>
						<td><b>Plate No:</b></td>
						<td><input type="text" name="plate_no" id="plate_no" style="color: #781351;background: #fee3ad;border: 1px solid #781351" value="1"></td>
					</tr>
					<tr>
						<td colspan="4" align="center"><input type="submit" name="addVariable" id="addVariable" value="Add variable" onclick="doSubmit();return validateFrmAddSubsetPanelVariable();"></td>
					</tr>
				</table>
				<table>
					<tr bgcolor="#354B8F">
						<th><font color="#FFFFFF">Following variables are default and <b>can not be overridden</b></font></th>
					</tr>
					<tr bgcolor="#FFF7DF">
						<td>
							Card_ID, Card_Panel_ID, Card_Panel_Code, Topps_Card_ID, Project_ID, Project_Code, Project_Name, Component_ID, Component_Name,
							Subset_ID, Subset_Code, Subset_Name, Card_Number, Legal, Card_Panel_Orientation, Form
						</td>
					</tr>
				</table>
			</fieldset>
		</div>
		</form>
		<br/>
		<form id="frmAddTeamVariables" name="frmAddTeamVariables" method="post" action="">
		<input type="hidden" name="userID" value="<?php echo $userID; ?>">
		<input type="hidden" name="subpanelID" id="subpanelID" value="<?php echo $subpanelID; ?>">
		<div align="center">
			<fieldset style="border: 2px solid #781351;width: 50em;align:center;">
				<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Add Team Variables for Subset - <?php echo $subset_details["name"]; ?> :: Panel Code <?php echo $subsetPanel["panel_code"]; if($subsetPanel["panel_name"]!="") echo " : ".$subsetPanel["panel_name"]; ?></strong></legend>
				<table align="center" border="0" cellspacing="3" cellpadding="3">
					<?php
						if(!empty($team_result))
						{
							echo "<tr>";
								echo "<td align=\"center\" colspan=\"5\">".$team_result."</td>";
							echo "</tr>";
						}
					?>
					<tr>
						<td><b>Add :</b></td>
						<td>
							<select name="add" id="add">
								<option value="">Select</option>
								<option value="name">Team Name</option>
								<option value="mark">Team Mark</option>
								<option value="city">Team City</option>
								<option value="all">All Three</option>
							</select>
						</td>
						<td><b>For :</b></td>
						<td>
							<select name="no" id="no">
								<option value="">Select</option>
								<option value="1">1</option>
								<option value="2">2</option>
								<option value="3">3</option>
							</select>
						</td>
						<td><b> Teams</b></td>
						<td><input type="submit" name="addTeamVariable" value="Add" onclick="doSubmit();return validateFrmAddTeamVariables();"></td>
					</tr>
				</table>
				<table align="center" cellpadding="3" cellspacing="3" border="0">
					<tr>
						<td><b>Add :</b></td>
						<td><input type="checkbox" name="first_name">First Name</td>
						<td><input type="checkbox" name="last_name">Last Name</td>
						<td><input type="checkbox" name="position">Position</td>
						<td><input type="checkbox" name="team">Team</td>
						<td><b>For :</b></td>
						<td>
							<select name="no_subject" id="no_subject">
								<option value="">Select</option>
								<option value="1">1</option>
								<option value="2">2</option>
								<option value="3">3</option>
							</select>
						</td>
						<td><b> Subject(s)</b></td>
						<td><input type="submit" name="addSubjectVariable" value="Add" onclick="doSubmit();return validateFrmAddSubjectVariables();"></td>
					</tr>
				</table>
				<!--<table align="center" cellpadding="3" cellspacing="3">
					<tr>
						<td><b>Add :</b></td>
						<td><input type="checkbox" name="body">Body Copy</td>
						<td><input type="checkbox" name="stats">Stats</td>
						<td><input type="checkbox" name="vitals">Vitals</td>
						<td><input type="submit" name="addStatsBodyVitals" value="Add" onclick="return validateFrmAddStatsBodyVitals();"></td>
					</tr>
				</table>-->
			</fieldset>
		</div>
		</form>
		<br/>
		<form id="frmEditSubsetPanelVariable" name="frmEditSubsetPanelVariable" method="post" action="">
		<input type="hidden" name="userID" value="<?php echo $userID; ?>">
		<input type="hidden" name="subpanelID" id="subpanelID" value="<?php echo $subpanelID; ?>">
		<input type="hidden" name="row" id="row" value="">
		<input type="hidden" name="btnDelete" id="btnDelete" value="">
		<div align="center"> 
			<fieldset style="border: 2px solid #781351;width: 90em;align:center;">
				<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Edit Variables of Subset - <?php echo $subset_details["name"]; ?> :: Panel Code  <?php echo $subsetPanel["panel_code"]; if($subsetPanel["panel_name"]!="") echo " : ".$subsetPanel["panel_name"]; ?></strong></legend>
				<table align="center" border="0" cellspacing="3" cellpadding="3" width="auto">
					<?php
						if(!empty($update_result))
						{
							echo "<tr>";
								echo "<td align=\"center\" colspan=\"11\">".$update_result."</td>";
							echo "</tr>";
						}
					?>
					<tr bgcolor="#354B8F">
						<!--<th><font color="#FFFFFF">Panel ID</font></th>-->
						<th><font color="#FFFFFF">Name</font></th>
						<th><font color="#FFFFFF">Type</font></th>
						<th><font color="#FFFFFF">Side</font></th>
						<th><font color="#FFFFFF">Source Table</font></th>
						<th><font color="#FFFFFF">Source Field</font></th>
						<th><font color="#FFFFFF">Source Position</font></th>
						<th><font color="#FFFFFF">Plate No</font></th>
						<th><font color="#FFFFFF">Composition Data<br>Target Field</font></th>
						<th><font color="#FFFFFF">Is CSV?</font></th>
						<th><font color="#FFFFFF">Data Parser Method</font></th>
						<th><font color="#FFFFFF">&nbsp;</font></th>
					</tr>
					<?php
						$sr_no = 1;
						$front_variable_count = 0;
						$back_variable_count = 0;
						if(count($subsetVariables)==0)
						{
							echo "<tr><th align=\"center\" colspan=\"8\"><font color=\"#FF0000\">No variable exists</font></th></tr>";
						}
						else
						{
							foreach($subsetVariables as $subsetVariable)
							{
								$bgcolor = (($sr_no%2)==0)?"#FFF7DF":"#EFEFEF";
								echo "<tr bgcolor=\"".$bgcolor."\">";
									//echo "<td align=\"center\"><input type=\"text\" size=\"2\" name=\"panel_id_".$subsetVariable->id."\" id=\"panel_id_".$subsetVariable->id."\" value=\"".$subsetVariable->subset_panel_id."\" disabled></td>";
									echo "<td align=\"center\"><input type=\"text\" name=\"name_".$subsetVariable->id."\" id=\"name_".$subsetVariable->id."\" value=\"".$subsetVariable->name."\" size=\"15\" disabled></td>";
									echo "<td align=\"center\">";
										echo "<select name=\"variable_type_".$subsetVariable->id."\" id=\"variable_type_".$subsetVariable->id."\" disabled>";
											echo "<option value=\"\">Type</option>";
											foreach($variableTypes as $variableType)
											{
												echo "<option value=\"".$variableType->id."\"";
												if($variableType->id == $subsetVariable->variable_type)
												{
													echo " selected";
												}
												echo ">".$variableType->name."</option>";
											}
										echo "</select>";
									echo "</td>";
									echo "<td align=\"center\">";
										echo "<select name=\"variable_position_".$subsetVariable->id."\" id=\"variable_position_".$subsetVariable->id."\" disabled>";
											echo "<option value=\"\">Select</option>";
											echo "<option value=\"both\" ".(($subsetVariable->on_front=="1" && $subsetVariable->on_back=="1")?"selected":"").">Both</option>";
											echo "<option value=\"front\" ".(($subsetVariable->on_front=="1" && $subsetVariable->on_back=="0")?"selected":"").">Front</option>";
											echo "<option value=\" back\" ".(($subsetVariable->on_front=="0" && $subsetVariable->on_back=="1")?"selected":"").">Back</option>";
										echo "</select>";
									echo "</td>";
									echo "<td align=\"center\">";
										echo "<select name=\"source_table_".$subsetVariable->id."\" id=\"source_table_".$subsetVariable->id."\" onchange=\"updateSourceFieldEditForm('".$subsetVariable->id."');\"  disabled>";
											echo "<option value=\"\">Select Source Table</option>";
											for($i=0, $max=count($source_tables); $i<$max; $i++)
											{
												echo "<option value=\"".$source_tables[$i]."\"";
												if($subsetVariable->source_table==$source_tables[$i])
												{
													echo " selected ";
												}
												echo ">".$source_tables[$i]."</option>";
											}
										echo "</select>";
									echo "</td>";
									echo "<td align=\"center\">";
									echo "<input type=\"text\" name=\"source_field_".$subsetVariable->id."\" id=\"source_field_".$subsetVariable->id."\" value=\"".$subsetVariable->source_field."\" size=\"15\" disabled>";
									if(trim($subsetVariable->source_field) == "")
									{
										if($subsetVariable->on_front=="1")
										{
											$front_variable_count++;
										}
										if($subsetVariable->on_back=="1")
										{
											$back_variable_count++;
										}
									}
									echo "</td>";
									echo "<td align=\"center\"><input type=\"text\" size=\"1\" name=\"source_position_".$subsetVariable->id."\" id=\"source_position_".$subsetVariable->id."\" value=\"".$subsetVariable->source_position."\" disabled></td>";
									echo "<td align=\"center\"><input type=\"text\" name=\"plate_no_".$subsetVariable->id."\" id=\"plate_no_".$subsetVariable->id."\" value=\"".$subsetVariable->plate_number."\" size=\"1\" disabled></td>";
									echo "<td align=\"center\">";
										echo "<select name=\"data_field_".$subsetVariable->id."\" id=\"data_field_".$subsetVariable->id."\" disabled>";
											echo "<option value=\"\">Select Target Field</option>";
											for($i=0, $max=count($data_field); $i<$max; $i++)
											{
												echo "<option value=\"".$data_field[$i]."\"";
												if($data_field[$i]==$subsetVariable->composition_data_target_field)
												{
													echo " selected";
												}
												echo ">".$data_field[$i]."</option>";
											}
										echo "</select>";
									echo "</td>";
									echo "<td align=\"center\"><input type=\"checkbox\" name=\"is_csv_".$subsetVariable->id."\" id=\"is_csv_".$subsetVariable->id."\"";
									if($subsetVariable->is_csv)
									{
										echo " checked ";
									}
									echo " disabled></td>";
									echo "<td align=\"center\"><select name=\"parser_method_".$subsetVariable->id."\" id=\"parser_method_".$subsetVariable->id."\" disabled><option value=\"\">Select Parse Method</option>";
										for($i=0, $max=count($data_parse_methods); $i<$max; $i++)
										{
											echo "<option value=\"".$data_parse_methods[$i]."\"";
											if($data_parse_methods[$i]==$subsetVariable->data_parser_method)
											{
												echo " selected";
											}
											echo ">".$data_parse_methods[$i]."</option>";
										}
									echo "</select></td>";
									echo "<td align=\"center\"><div id=\"".$subsetVariable->id."\" style=\"display:inline;\"><a href=\"#\" onclick=\"enableVariableEdit('".$subsetVariable->id."')\">Edit</a></div><div style=\"display:inline;\">&nbsp;&nbsp;<a href=\"editParserFunction.php?subsetVariableID=".$subsetVariable->id."&userID=".$userID."\" target=\"_blank\">Parser</a></div></td>";
								echo "</tr>";
								$sr_no++;
							}	
						}
						echo '<input type="hidden" name="front_variable_count" id="front_variable_count" value="'.$front_variable_count.'">';
						echo '<input type="hidden" name="back_variable_count" id="back_variable_count" value="'.$back_variable_count.'">';
					?>
				</table>
			</fieldset>
		</div>
		</form>
	</body>
</html>