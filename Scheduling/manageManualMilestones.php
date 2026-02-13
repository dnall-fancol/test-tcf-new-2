<?php
exit();
	require_once('../includes/config.inc.php');
	require_once('../includes/class.ProofgroupMilestones.php');
	$projectsClass = new Projects();
	$proofgroupMilestonesClass = new Proofgroupmilestones();
	$projects = $projectsClass->fetchActive();
	$project_array = array();
	$selected_component = "";
	$selected_subset = "";
	if(!empty($_REQUEST["component"]))
	{
		$selected_component = $_REQUEST["component"];
	}
	if(!empty($_REQUEST["subset"]))
	{
		$selected_subset = $_REQUEST["subset"];
	}
	$result = "";
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	if(!empty($_POST["btnSubmit"]))
	{
		$result = $proofgroupMilestonesClass->fetchProjectManualMilestones($_POST);
	}
	if(!empty($_POST["btnUpdate"]))
	{
		$result = $proofgroupMilestonesClass->updateManualMilestone($_POST);
	}
?>
<html>
	<head>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
		<script type="text/javascript" src="../script/schedulingScript.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>		
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<title>Manage Manual Milestones</title>
		<style type="text/css"> 
			select, label, #component_div, #type, #btnSubmit { display: inline !important; } 
			label {
				text-transform: none !important; 
				font-size: 11px !important;
				margin-right: 5px;
				margin-left: 10px;
			}
			form fieldset {
			  border-color: #000;
			  border-color: #666666;
			  border-width: 1px;
			  border-style: solid;
			  padding: 10px;
			  margin: 0;
			}
			
			form fieldset legend {
				font-size:1.1em;
			}
			table{
				width:auto;
				height:auto;
			}
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body onload="fetchDataCardVariable('component');">
		<div id="contatiner"style="width:1220px;">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content" style="width:1200px;">
				<form name="frmManageManualMilestones" method="post" action="" class="basic_filter">
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
					<label>Project</label>
					<select name="projectID" id="project" onchange="fetchDataCardVariable('component');">
						<option value="">Select Project</option>
						<?php
							foreach($project_array as $project_id => $project_name)
							{
								echo "<option value=\"".$project_id."\"";
								if(!empty($_POST["projectID"]) && $_POST["projectID"]==$project_id)
								{
									echo " selected";
								}
								echo ">".$project_name."</option>";
							}
						?>
					</select>
					<label>Subset</label>
					<div id="component_div">
						<select name="component" id="component">
							<option value="">Select Component</option>
						</select>
					</div>
					<input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Milestones" name="btnSubmit" id="btnSubmit" class="button2" onClick="return validateFrmManageManualMilestones();"/>
				</form>
				<?php
					echo "<br/><br/><center>".$result."</center>";
				?>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>	
	</body>
</html>