<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.SubsetVariables.php');
	$subsetVariableId = $_REQUEST["subsetVariableId"];
	if($subsetVariableId == "")
	{
		throw new Exception('Missing required parameter: subsetVariableID');
		exit;
	}
	$subsetVariablesClass = new SubsetVariables();
	$output = "";
?>
<html>
	<head>
		<title>Parser Tester</title>
		<script language="javascript" type="text/javascript">
			function validateFrmParserTester()
			{
				
			}
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
	</head>
	<body>
		<form name="frmParserTester" method="post" action="">
			<input type="hidden" name="subsetVariableId" value="<?php echo $subsetVariableId; ?>">
			<table border="0">
				<tr>
					<td colspan="2" align="left"><b>Input : </b></td>
				</tr>
				<tr>
					<td colspan="2" align="center"><textarea cols="65" rows="10" id="input" name="input"><?php if(!empty($_POST["input"])) echo $_POST["input"]; ?></textarea></td>
				</tr>
				<tr>
					<td align="right" width="25%"><b>Card Variable Id :</b></td>
					<td align="left"><input type="text" name="card_variable_id" id="card_variable_id" value="<?php if(!empty($_POST["card_variable_id"])) echo $_POST["card_variable_id"]; ?>"></td>
				</tr>
				<tr>
					<td colspan="2" align="center"><input type="submit" name="btnSubmit" id="btnSubmit" value="Test" onclick="return validateFrmParserTester();"></td>
				</tr>
			</table>
		</form>
		<?php
			if(!empty($_POST["btnSubmit"]))
			{
				$subsetVariable = $subsetVariablesClass->fetchById($_POST["subsetVariableId"]);
				$data = $_POST["input"];
				$cardVariableId = $_POST["card_variable_id"];
				if(trim($subsetVariable['data_parser_definition']) != "")
				{
					$dataParserFunction = create_function('$data, $cardVariableId', $subsetVariable['data_parser_definition']);
					$output = $dataParserFunction($data, $cardVariableId);
				}
				else
				{
					$output = "Data parsing function is not defined";
				}
			}
		?>
		<table>
			<tr>
				<td><b>Output : </b></td>
			</tr>
			<tr>
				<td>
					<textarea cols="65" rows="10" id="output" name="output"><?php echo $output; ?></textarea>
				</td>
			</tr>
		</table>
	</body>
</html>