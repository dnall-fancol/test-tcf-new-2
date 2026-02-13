<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.SubsetVariables.php');
	$subsetVariablesClass = new SubsetVariables();
	$result = "";
	$subpanelID = $_REQUEST["subpanelID"];
	if($subpanelID=="")
	{
		throw new Exception('Missing required parameter: subpanelID');
		exit;
	}
	if(!empty($_POST["uploadFile"]))
	{
		$result = $subsetVariablesClass->uploadSubsetVariables($_POST);
	}
	if(!empty($_POST["updateValues"]))
	{
		$result = $subsetVariablesClass->insertSubsetVariables($_POST);
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Upload ADOR</title>
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<style type="text/css">
			a:link {
				COLOR: #000000;
			}
			a:visited {
				COLOR: #FF0000;
				font-weight:bold;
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
	<body>
		<form name="frmUploadADOR" method="post" action="" enctype="multipart/form-data">
		<input type="hidden" name="subpanelID" id="subpanelID" value="<?php echo $subpanelID; ?>">
		<div align="center">
			<fieldset style="border: 2px solid #781351;width: 50em;align:center;">
				<legend style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"><strong>Upload ADOR File</strong></legend>
				<table align="center" cellpadding="3" cellspacing="3" border="0">
					<tr>
						<td><b>File</b></td>
						<td><input type="file" name="ADOR_file" id="ADOR_file" style="background: #ffa20c;border: 2px solid #781351;padding: 2px 6px"></td>
					</tr>
					<tr>
						<td align="center" colspan="2"><input type="submit" name="uploadFile" value="Upload File" onclick="return valiadeFrmUploadADOR();"></td>
					</tr>
				</table>
			</fieldset>
		</div>
		</form>
		<br><br>
		<?php echo $result; ?>
	</body>
</html>