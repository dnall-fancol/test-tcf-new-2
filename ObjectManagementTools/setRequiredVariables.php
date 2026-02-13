<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.VariableTypes.php');
	require_once('../includes/class.SubsetPanelVariableTypes.php');

	if (isset($_REQUEST['panelID']))
		$panelId = $_REQUEST['panelID'];
	else   
		throw new Exception('Missing parameter: panelid');  

	if (isset($_REQUEST['projectId']))
		$projectId = $_REQUEST['projectId'];
	else
		throw new Exception('Missing parameter: projectId');
		
	$variableTypesClass = new VariableTypes();
	$subsetPanelVariableTypesClass = new SubsetPanelVariableTypes();
	$existing_variables = array();
	if(isset($_POST["save"]) && !empty($_POST["save"]))
	{
		$result = $subsetPanelVariableTypesClass->insertIntoDatabase($_POST);
		$close_window = "<button id=\"close_window\" class=\"button2\">Close Window</button>";
	}
	else
	{
		$close_window = '';
	}
	$existing = $subsetPanelVariableTypesClass->fetchBySubsetPanelId($panelId);
	foreach($existing as $existing_variable)
	{
		array_push($existing_variables, $existing_variable->variable_type_id);
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<title>Update Card Variables</title>
		<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
		<link rel='stylesheet' href='../css/styles.css' type='text/css' media='all' />
		<link rel='stylesheet' href='../css/login.css' type='text/css' media='all' />
		<link rel='stylesheet' href='../css/form.css' type='text/css' media='all' />
	</head>
	<body>
		<div id="contatiner" style="width: 550px;">
			<?php include('../login/loginChecker.php'); ?>
			<div id="header"> 
				<div id="logo"> 
					<img src="../images/logo.png" title="Topps Card Factory" width="450" height="75" />        
				</div>
			</div> 
			<div id="content" style="width: 550px;">
				<div id="main_content" class="fullwidth"> 
					<h5>Set Required Variables</h5>
					<?php if(isset($result)) { echo "<p style='color: red'>{$result}</p>"; } ?>
							<?php echo $close_window; ?>
					<form id="form1" name="form1" method="post" action="" enctype="multipart/form-data">
						<input type="hidden" name="panelId" value="<?php echo htmlentities($panelId); ?>" />
						<input type="hidden" name="projectId" value="<?php echo htmlentities($projectId); ?>" />
						<input type="hidden" name="userId" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
						<div>
							<label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Set Required Variables</label>
							<table>
								<?php
									$variableTypes = $variableTypesClass->fetchAllVariableTypes();
									$i = 1;
									foreach($variableTypes as $variableType)
									{
										echo "<tr><td><input type=\"checkbox\" name=\"variable_".$i."\" value=\"".$variableType->id."\" ";
										if(in_array($variableType->id, $existing_variables))
										{
											echo "checked";
										}
										echo "> ".$variableType->name."</td></tr>";
										$i++;
									}
									//echo "I is - ".$i;
								?>
							</table>
						</div>  
						<p>
							<input type="hidden" name="rows" value="<?php echo ($i-1); ?>">
							<input type="submit" name="save" id="upload_button" class="button2" value="Submit" />
						</p>
						<br />
						
					</form>
				</div>
			</div>
		</div>
		<div id="footer" style="width: 550px;"></div> 
		<script type="text/javascript">
			$(document).ready(function() {
				
				$("#close_window").live("click", function() {
					window.close();
					return false;
				});
			});
		</script>
	</body>
</html>