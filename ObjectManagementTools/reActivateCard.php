<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Cards.php');
	$cardsClass = new Cards();
	$projectsClass = new Projects();
	$projects = $projectsClass->fetchActive();
	$project_array = array();
	$result = "";
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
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
	if(!empty($_POST["btnSubmit"]))
	{
		$result = $cardsClass->fetchCards($_POST, "reActivateCards");
	}
	if(!empty($_POST["btnChange"]))
	{
		$result = $cardsClass->reactivateCards($_POST);
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>		
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<title>Reactivate Card(s)</title>
		<style type="text/css"> 
			select, label, #component_div, #type, #btnSubmit { display: inline !important; } 
			label {
				text-transform: none !important; 
				font-size: 11px !important;
				margin-right: 5px;
				margin-left: 10px;
			}
			table tbody td{
				background-color:transparent;
			}
			  .initial { background-color: #FFFFFF; }
			  .normal { background-color: #FFFFFF; }
			  .highlight { background-color: #FFFD7C; }
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body  onload="fetchDataCardVariable('component');">
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content">
				<form name="frmChangeCardSubset" method="post" action="" class="basic_filter">
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
					<label>Project</label>
					<select name="project" id="project" onchange="fetchDataCardVariable('component');">
						<option value="">Select Project</option>
						<?php
							foreach($project_array as $project_id => $project_name)
							{
								echo "<option value=\"".$project_id."\"";
								if(isset($_REQUEST) && !empty($_REQUEST) && $_REQUEST["project"]==$project_id)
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
					<input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Cards" name="btnSubmit" id="btnSubmit" class="button2" onclick="return validateFrmChangeCardSubset();"/>
				</form>
				<?php
					echo $result;
				?>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>	
	</body>
</html>