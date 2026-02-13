<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.Milestones.php');
	$milestonesClass = new Milestones();
	$resolution_methods = $milestonesClass->fetchAllActiveMilestones();
	$result = "";
	if(!empty($_POST["btnSubmit"]))
	{
		$result = $milestonesClass->updateMilestones($_POST);
	}
	if(!empty($_POST["btnCreate"]))
	{
		$result = $milestonesClass->createMilestone($_POST);
	}
	if(!empty($_POST["action"]))
	{
		$result = $milestonesClass->processMilestone($_POST["action"], $_POST["milestone_id"], $_POST["userID"]);
	}
	$milestoneTypesClass = new MilestoneTypes();
	$rolesClass = new Roles();
	$roles = $rolesClass->getRoles();
	$milestone_type_array = array();
	$milestoneTypes = $milestoneTypesClass->fetchAllMilestoneTypes();
	foreach($milestoneTypes as $milestoneType)
	{
		$milestone_type_array[$milestoneType->id] = $milestoneType->name;
	}
?>
<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
		<script type="text/javascript" src="../script/schedulingScript.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<script type="text/javascript" src="../script/date_calculator.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

		<title>Manage Milestones</title>
		<style type="text/css">
			select, label, #component_div, #type, #btnSubmit { display: inline !important; }
			label {
				text-transform: none !important;
				font-size: 11px !important;
				margin-right: 5px;
				margin-left: 10px;
			}
			div fieldset {
			  border-color: #000;
			  border-color: #666666;
			  border-width: 1px;
			  border-style: solid;
			  padding:10px;
			  margin: 0;
			}
			div fieldset legend {
				font-size:1.1em;
			}
			table{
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
            .select_type { width: 65px; }
            .resolution { width: 125px; }
            .threshold { width: 30px; }
            .name_ { width: 120px; }
            .push_latest { color: #2D9AD3; text-decoration: none; float: left; margin-top: 25px; }
            .push_latest:hover { text-decoration: underline; }
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body>
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content" align="center">
				<?php echo $result; ?>
				<div style="overflow:auto;">
				<fieldset>
					<legend>Manage Milestone(s)</legend>
					<?php
						$page = $milestonesClass->fetchMilestones($_SESSION["Login"]["UserID"], $User);
						echo $page;
					?>
				</fieldset>
				</div>
                <a href="updateAllFromDefault.php" target="_blank" class="push_latest">Push latest defaults to estimated project milestone dates</a>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
</html>