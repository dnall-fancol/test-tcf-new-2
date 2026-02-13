<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.PickupVariableMaps.php');
	require_once('../includes/class.Components.php');

//ini_set('display_startup_errors', 1);
//ini_set('display_errors', 1);
//error_reporting(-1);

	set_time_limit(400);
	$result = null;
	$projectsClass = new Projects();
	$componentsClass = new Components();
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
		$selected_component = $_REQUEST["component"];
	}
	else
	if(!empty($_GET["component"]))	// Enable shortcut link to Pickups
	{
		$_REQUEST["component"] = $_GET["component"];
		$_POST["component"] = $_GET["component"];
		$selected_component = $_GET["component"];
		//ECHO $selected_component;
		
		$compId = explode("-",$selected_component);
		
		$projectID_bycomp = $componentsClass->fetchById($compId[0]);
		$projectId = $projectID_bycomp->project_id;
		
		$_REQUEST["project"]=$projectId;
		$_POST["project"]=$projectId;
		$_REQUEST["btnSubmit"]="submit";
		$_POST["btnSubmit"]="submit";
		
		$_REQUEST["userID"] = $_SESSION["Login"]["UserID"];
		$_POST["userID"] = $_SESSION["Login"]["UserID"];
		
	}
	
	
	
	if(!empty($_REQUEST["subset"]))
	{
		$selected_subset = $_REQUEST["subset"];
	}
	$pickupVariableMapsClass = new PickupVariableMaps();
	if(!empty($_REQUEST["btnSubmit"]))
	{
		$result = $pickupVariableMapsClass->fetchVariablesForPickup($_POST);
	}
	if(!empty($_POST["btnPickup"]))
	{
		$result = $pickupVariableMapsClass->performVariablePickup($_POST);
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
		<title>Pickup Performer</title>
		<style type="text/css">
			select, label, #component_div, #type, #btnSubmit { display: inline !important; }
			label {
				text-transform: none !important;
				font-size: 11px !important;
				margin-right: 5px;
				margin-left: 10px;
			}
            #settings { display: inline; float: right; text-align: right; }
            #settings a { text-decoration: none; color: #067EBD; }
            #settings a:hover { text-decoration: underline; }
            #reset_targets { padding: 1px 3px; margin-top: 5px; }
            <?php if(!$result) echo "#settings { display: none; }"; ?>
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body onload="fetchDataCardVariablePerformer('component_with_boards');">
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
	    	<?php include('../includes/menu.php');?>
			<div id="content">
				<form name="frmPickupPerformer" method="post" action="" class="basic_filter">
					<label>Project</label>
					<select name="project" id="project" onchange="fetchDataCardVariablePerformer('component_with_boards');">
						<option value="">Select Project</option>
						<?php
							foreach($project_array as $project_id => $project_name)
							{
								echo "<option value=\"".$project_id."\"";
								if(isset($_REQUEST) && !empty($_REQUEST["project"]) && $_REQUEST["project"]==$project_id)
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
					<input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Cards" name="btnSubmit" id="btnSubmit" class="button2" onclick="return validateFrmPickupPerformer();"/>
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
				</form>
                <div id="settings">
                    <span>Automap is <a href="javascript:;" title="Click to toggle" id="automap_setting">On</a></span>
                    <a href="javascript:;" class="button2" id="reset_targets" title="Click to reset all target variables to 'Select Variable'">Reset All Targets</a>
                </div>
				<?php
					echo "<br><br><center>";
                    if($result) echo $result;
                    echo "</center>";
				?>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
    <script type="text/javascript" src="../script/pickup_performer_script.js?v=<?php echo strtotime('now'); ?>"></script>
</html>