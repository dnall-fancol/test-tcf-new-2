<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.DataRepository.php');
	$projectsClass = new Projects();
	$dataRepositoryClass = new DataRepository();
	$projects = $projectsClass->fetchActive();
	$project_array = array();
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	$selected_component = "";
	$selected_subset = "";
	if(!empty($_POST["component"]))
	{
		$selected_component = $_POST["component"];
	}
	if(!empty($_POST["subset"]))
	{
		$selected_subset = $_POST["subset"];
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>		
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<title>Data Repository Report</title>
	</head>
	<body onload="fetchDataCardVariable('component');">
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content">
				<form name="frmVariableRepositoryReport" method="post" action="" class="basic_filter">
					
						
							
						
								<select name="project" id="project" onchange="fetchDataCardVariable('component');" style="display: inline; margin-left: 10px;">
									<option value="">Select Project</option>
									<?php
										foreach($project_array as $project_id => $project_name)
										{
											echo "<option value=\"".$project_id."\"";
											if(isset($_POST) && !empty($_POST) && $_POST["project"]==$project_id)
											{
												echo " selected";
											}
											echo ">".$project_name."</option>";
										}
									?>
								</select>
							
								<div id="component_div" style="display: inline; margin-left: 10px;">
									<select name="component" id="component">
										<option value="">Select Component</option>
									</select>
								</div>
							
								<select name="type" id="type" style="display: inline; margin-left: 10px;">
									<option value="">Select Type</option>
									<?php
										$temp_class = new DataRepository();
										$variableTypes = $temp_class->fetchVariableTypes();
										foreach($variableTypes as $variableType)
										{
											echo "<option value=\"".$variableType->id."\"";
											if(isset($_POST) && $_POST["type"]==$variableType->id)
											{
												echo " selected";
											}
											echo ">".$variableType->name."</option>";
										}
									?>
								</select>
							
								<select name="sort_by" style="display: inline; margin-left: 10px;">
									<option value="">Sorting Criteria</option>
									<option value="type" <?php if(isset($_POST) && $_POST["sort_by"]=="type") echo "selected"; ?>>Type</option>
									<option value="cardid" <?php if(isset($_POST) && $_POST["sort_by"]=="cardid") echo "selected"; ?>>Card ID</option>
								</select>
							
								<input type="submit" style="display: inline; margin-left: 10px;" value="Show Status" name="btnSubmit" id="btnSubmit" class="button2" onclick="return validateFrmVariableRepositoryReport();"/>
						
						
				</form>
				<?php
					if(!empty($_POST["btnSubmit"]))
					{
						$exploded_string = explode("-", $_POST["component"]);
						$component_id = $exploded_string[0];
						$subset_id = $exploded_string[1];
						$project_id = $_POST["project"];
						$variable_type = $_POST["type"];
						$cardsClass = new Cards();
						$dataRepositoryClass = new DataRepository();
						$variableTypesClass = new VariableTypes();
						$cards = $cardsClass->fetchBySubset($subset_id, TRUE);
						$query_string ="";
						$html_string = "<table>";
						$html_string .= "<tr><th>Card ID</th><th>Type</th><th>Value</th><th>Note</th><th>Date Uploaded</th></tr>";
						$card_ids = "";
						foreach($cards as $card)
						{
							$card_ids .= $card->topps_card_id.",";
						}
						$card_ids = substr($card_ids, 0, -1);
						$sql_string  = "SELECT topps_card_id, variable_type_id, variable_value, note, DATE_FORMAT(dt_updated, '%m-%d-%Y') as date ";
						$sql_string .= "FROM data_repository ";
						$sql_string .= "WHERE project_id=".$project_id;
						$sql_string .= "  AND topps_card_id IN (".$card_ids.")";
						if($variable_type!="")
						{
							$sql_string .= " AND variable_type_id=".$variable_type;
						}
						if(empty($_POST["sort_by"]) || $_POST["sort_by"]=="type")
						{
							$sql_string .= " ORDER BY variable_type_id";
						}
						else
						{
							$sql_string .= " ORDER BY topps_card_id";
						}
						$resultSet = mysql_query($sql_string);
						//echo "Count is - ".count($resultSet)."<br>";
						//var_dump($resultSet);
						if(mysql_num_rows($resultSet) > 0)
						{
							while($row = mysql_fetch_assoc($resultSet))
							{
								$html_string .= "<tr>";
									$html_string .= "<td>".$row["topps_card_id"]."</td>";
									$variableType = $variableTypesClass->fetchById($row["variable_type_id"]);
									$html_string .= "<td>".$variableType["name"]."</td>";
									$html_string .= "<td>".$row["variable_value"]."</td>";
									$html_string .= "<td>".$row["note"]."</td>";
									$html_string .= "<td>".$row["date"]."</td>";
								$html_string .= "</tr>";
							}
						}
						else
						{
							$html_string .= "<tr><td align=\"center\" colspan=\"5\"><font color=\"#FF0000\"><strong>No result matching search criteria</strong></font></td></tr>";
						}
						$html_string .= "</table>";
						echo $html_string;
					}
				?>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
</html>