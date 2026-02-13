<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Roles.php');
	if(isset($_POST) && !empty($_POST) && isset($_POST["btnAddRole"]) && $_POST["btnAddRole"]=="Add New Role")
	{
		$rolesClass = new Roles();
		$role_id = $rolesClass->addNewRole($_POST);
		if(isset($role_id) && is_numeric($role_id))
		{
			header("Location: roleResources.php?role_id=".$role_id);
		}
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Add New Role</title>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
	</head>
	<body>
    
    <!-- START CONTAINER -->    
 <div id="contatiner"> 
    
    <?php include('../includes/header.php'); ?>
    
    <?php include('../includes/menu.php'); ?>
  
<!-- START CONTENT --> 
    <div id="content"> 
        
<!-- START MAIN CONTEMT --> 
    <div id="main_content" class="fullwidth"> 
    
    <h1>Topps Card Factory :: Add New Role</h1>
    

					<form name="frmAddNewRole" method="post" action="">
						<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
						<table cellpadding="5" cellspacing="0" border="0" align="center">
							<?php
								if(isset($role_id) && is_string($role_id))
								{
									echo "<tr>";
										echo "<td colspan=\"3\" align=\"center\"><font color=\"#FF0000\"><strong>".$role_id."</strong></font></td>";
									echo "</tr>";
								}
							?>
							<tr>
								<td><strong>Role Name</strong></td>
								<td><input type="text" name="role_name" id="role_name"></td>
							</tr>
							<tr align="center" bgcolor="#354B8F">
								<td colspan="3"><input type="submit" name="btnAddRole" value="Add New Role" onclick="return validateFrmAddNewRole();"></td>
							</tr>
						</table>
					</form>


</div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT --> 

<?php include('../includes/footer.php'); ?>