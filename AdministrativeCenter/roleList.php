<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Roles.php');
	$rolesClass = new Roles();
	$roles_array = array();
	$roles = $rolesClass->getRoles();
	foreach($roles as $role)
	{
		$roles_array[$role->id] = $role->role_name;
 	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Role List</title>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
		<script type="text/javascript" src="../script/script.js"></script>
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
    
<h1>Topps Card Factory :: Role Management</h1>

					<table cellpadding="5" cellspacing="0" border="0" align="center" style="width: 400px;">
						<tr align="center" bgcolor="#354B8F">
							<td colspan="3" class="btd"><strong>Role List</strong></td>
						</tr>
						<tr bgcolor="#354B8F">
							<td colspan="2" class="ntd">&nbsp;</td>
							<td class="btd"><strong>Role Name</strong></td>
						</tr>
						<tr>
							<?php
								$sr_no = 1;
								foreach($roles_array as $role_id => $role_name)
								{
									$bgcolor = (($sr_no%2)==0)?"#FFF7DF":"#EFEFEF";
									echo "<tr bgcolor=\"".$bgcolor."\">";
										echo "<td class=\"btd\"><a href=\"#\" onclick=\"editRoleResources('".$role_id."')\">Edit</a></td>";
										echo "<td class=\"btd\"><a href=\"#\" onclick=\"viewRoleResources('".$role_id."')\">Resources</a></td>";
										echo "<td class=\"btd\">".$role_name."</td>";
									echo "</tr>";
									$sr_no++;
								}
							?>
						</tr>
						<tr align="center" bgcolor="#354B8F">
							<form method="post">
								<td colspan="3"><input type="button" name="btnAddRole" value="Add New Role" onclick="addNewRole()"></td>
								<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
							</form>
						</tr>
					</table>

</div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT --> 

<?php include('../includes/footer.php'); ?>