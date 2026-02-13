<?php
	require_once('../includes/config.inc.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script type="text/javascript">
			var selected_component = "<?php if(isset($selected_component)) echo $selected_component;?>";
			var selected_subset = "<?php if(isset($selected_subset)) echo $selected_subset;?>";
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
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
		</style>
		<style type="text/css"> .border_none, .no_border { border: none !important; padding:2px !important; } </style>
	</head>
	<body onload="fetchDataCardVariable('component');">
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
	    	<?php include('../includes/menu.php');?>
			<div id="content">
            	<p><a href="pickupPerformerFront.php">Pick up FRONT variables.</a></p>
            	<p><a href="pickupPerformerBack.php">Pick up BACK variables.</a></p>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
</html>