<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.ProjectMilestones.php');
	$projectsClass = new Projects();
	$projectMilestonesClass = new ProjectMilestones();
	$projects = $projectsClass->fetchActiveAndNotShipped();
	$project_array = array();
	$result = "";
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	if(!empty($_POST["btnSubmit"]))
	{
		$result = $projectMilestonesClass->fetchProjectMilestones($_POST);
	}
	if(!empty($_POST["btnUpdate"]))
	{
		$result = $projectMilestonesClass->updateProjectMilestones($_POST);
	}
?>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
		<script type="text/javascript" src="../script/schedulingScript.js?v3=3"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<script type="text/javascript" src="../script/date_calculator.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" href="../css/page_full_width_flow.css"/>
		<title>Manage Project Milestones</title>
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
			.one_week{
				text-transform: none !important;
				font-size:1.5em;
				text-decoration:none;
				color:#0000FF;
			}
			.default_text{
				text-transform: none !important;
				text-decoration:none;
				font-weight:bold;
				color:#000000;
				font-size:0.9em;
			}
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body>
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content" style="overflow:auto;">
				<form name="frmManageProjectMilestones" method="post" action="" class="basic_filter">
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
					<label>Project</label>
					<select name="projectID" id="project">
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
					<input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Milestones" name="btnSubmit" id="btnSubmit" class="button2" onClick="return validateFrmManageProjectMilestones();"/>
				</form>
				<?php
					if(!empty($_POST["btnSubmit"]))
					{
						echo "<br/><br/><center>".$result."</center>";
					}
					if(!empty($_POST["btnUpdate"]))
					{
						echo "<br/><br/><center>".$result."</center>";
					}
				?>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
</html>