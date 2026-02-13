<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.MilestoneTypes.php');
	$milestoneTypesClass = new MilestoneTypes();
	$result = "";
	if(!empty($_POST["btnSubmit"]))
	{
		$result = $milestoneTypesClass->insertNewMilestoneType($_POST);
	}
	if(!empty($_POST["id"]) && !empty($_POST["operation"]))
	{
		$result = $milestoneTypesClass->performOperation($_POST);
	}
?>

<html>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"  />
		<script type="text/javascript" src="../script/schedulingScript.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>		
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<title>Manage Milestone Types</title>
		<style type="text/css"> 
			select, label, #component_div, #type, #btnSubmit { display: inline !important; } 
			label {
				text-transform: none !important; 
				font-size: 11px !important;
				margin-right: 5px;
				margin-left: 10px;
			}
			form fieldset {
			  / * clear: both; note that this clear causes inputs to break to left in ie5.x mac, commented out */
			  border-color: #000;
			  border-color: #666666;
			
			  border-width: 1px;
			  border-style: solid;
			  padding: 10px;        /* padding in fieldset support spotty in IE */
			  margin: 0;
			}
			form fieldset legend {
				font-size:1.1em; /* bump up legend font size, not too large or it'll overwrite border on left */
			                       /* be careful with padding, it'll shift the nice offset on top of border  */
			}
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body>
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content">
				<form name="frmManageMilestoneTypes" method="post" action="" class="basic_filter">
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
					<input type="text" name="name" id="name">
					<input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Create New" name="btnSubmit" id="btnSubmit" class="button2" onClick="return validateFrmManageMilestoneTypes();"/>
				</form>
				<?php
					if(!empty($_POST["btnSubmit"]))
					{
						echo $result;
					}
				?>
				<br/><br/>
				<form name="frmExistingMilestoneTypes" method="post" action="" class="basic_filter">
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
					<input type="hidden" name="id" id="id" value="">
					<input type="hidden" name="operation" id="operation" value="">
					<input type="hidden" name="row_no" id="row_no" value="">
					<fieldset>
						<legend>Existing Milestone Types</legend>
						<?php
							if(!empty($_POST["id"]) && !empty($_POST["operation"]))
							{
								echo $result;
							}
							$existingTypes = $milestoneTypesClass->fetchAllMilestoneTypes();
							if(count($existingTypes) > 0)
							{
								$sr_no = 1;
								echo "<table>";
									echo "<tr><th>Sr. No.</th><th>Name</th></tr>";
									foreach($existingTypes as $existingType)
									{
										echo "<tr><td>".$sr_no."</td><td><input type=\"text\" name=\"type_".$sr_no."\" id=\"type_".$sr_no."\" value=\"".$existingType->name."\">";
										echo "<input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;display: inline !important;\" value=\"Update Name\" name=\"btnUpdate_".$sr_no."\" id=\"btnUpdate_".$sr_no."\" class=\"button2\" onClick=\"return validateEditMilestoneTypes('".$sr_no."', '".$existingType->id."');\"/>";
										echo "<input type=\"button\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;display: inline !important;\" value=\"Delete\" name=\"btnDelete_".$sr_no."\" id=\"btnDelete_".$sr_no."\" class=\"button2\" onClick=\"return validateDeleteMilestoneTypes('".$sr_no."', '".$existingType->id."');\"/>";
										echo "</td></tr>";
										$sr_no++;
									}
								echo "</table>";
							}
							else
							{
								echo "<center><font color=\"#FF0000\"><big><strong>Milestone Type does not exists</strong></big></font></center>";
							}
						?>
					</fieldset>
				</form>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>	
	</body>
</html>