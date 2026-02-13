<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Roles.php');
	require_once('../includes/class.Resources.php');
	require_once('../includes/class.RolePermissions.php');
	$rolePermissionsClass = new RolePermissions();
	$resourceClass = new Resources();
	$rolesClass = new Roles();
	$resource_array = array();
	$role_resources = array();
	if(isset($_POST) && !empty($_POST) && isset($_POST["btnSubmit"]) && $_POST["btnSubmit"]=="Delete")
	{
		$role_id = $rolesClass->deleteRole($_POST);
		if($role_id === TRUE)
		{
			header("Location: roleList.php"); 
		}
	}
	if(isset($_POST) && !empty($_POST) && isset($_POST["btnSubmit"]) && $_POST["btnSubmit"]=="Update")
	{
		$role_id = $rolesClass->updateRoleName($_POST);
		if($role_id === TRUE)
		{
			header("Location: roleList.php"); 
		}
	}
	$permissions = $rolePermissionsClass->getPemissionsByRoleId($_REQUEST["role_id"]);
	foreach($permissions as $permission)
	{
		$role_resources[$permission->resource_id]["create"] = $permission->create;
		$role_resources[$permission->resource_id]["read"] = $permission->read;
		$role_resources[$permission->resource_id]["update"] = $permission->update;
		$role_resources[$permission->resource_id]["delete"] = $permission->delete;
	}
	$role_detail = $rolesClass->fetchById($_REQUEST["role_id"]);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Manage Role Permissions</title>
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
    
    <h1>Topps Card Factory :: Edit Role</h1>
    
					<table cellpadding="5" cellspacing="0" border="0" align="center" style="width: 500px;">
						<tr>
							<td colspan="7" class="btd" align="center"><strong>Edit <?php echo $role_detail["role_name"]; ?></strong></td>
						</tr>
						<?php
							if(isset($role_id) && is_string($role_id))
							{
								echo "<tr>";
									echo "<td colspan=\"7\" align=\"center\"><font color=\"#FF0000\"><strong>".$role_id."</strong></font></td>";
								echo "</tr>";
							}
						?>
						<form name="frmEditRole" method="post" action="">
							<tr>
								<input type="hidden" name="role_id" value="<?php echo $_REQUEST["role_id"]; ?>">
								<input type="hidden" name="old_name" value="<?php echo $role_detail["role_name"]; ?>">
								<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
								<td align="right" colspan="4"><strong>Name</strong></td>
								
								<td align="left" colspan="3"><input type="text" name="role_name" id="role_name" value="<?php echo $role_detail["role_name"]; ?>"></td>
							</tr>
							<tr>
								<td colspan="7" align="center" class="btd">
									<input type="submit" name="btnSubmit" value="Update" onclick="return validateFrmAddNewRole();">
									<input type="submit" name="btnSubmit" value="Delete">
								</td>
							</tr>
						</form>
						<tr bgcolor="#354B8F">
							<td colspan="4" class="btd" align="left"><strong>Assigned Resources</strong></td>
							<td colspan="3" align="right" class="btd"><a href="#" onclick="viewRoleResources('<?php echo $_REQUEST["role_id"]; ?>')">Manage Resources</a></td>
						</tr>
						<tr>
							<td colspan="3" align="center" class="ntd"><strong>Resource Name</strong></td>
							<td align="center" class="ntd"><strong>Create</strong></td>
							<td align="center" class="ntd"><strong>Read</strong></td>
							<td align="center" class="ntd"><strong>Update</strong></td>
							<td align="center" class="btd"><strong>Delete</strong></td>
						</tr>
						<tr>
							<?php
								$sr_no = 1;
								if(count($role_resources) > 0)
								{
									foreach($role_resources as $resource_id => $resource_permissions)
									{
										$bgcolor = (($sr_no%2)==0)?"#FFF7DF":"#EFEFEF";
										$resource_name = $resourceClass->fetchById($resource_id);
										echo "<tr bgcolor=\"".$bgcolor."\" align=\"center\">";
											echo "<td colspan=\"3\" class=\"btd\" align=\"center\">".$resource_name["resource_name"]."</td>";
											echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_C\"";
											if($role_resources[$resource_id]["create"]=="1")
											{
												echo " checked";
											}
											echo " disabled></td>";
											echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_R\"";
											if($role_resources[$resource_id]["read"]=="1")
											{
												echo " checked";
											}
											echo " disabled></td>";
											echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_U\"";
											if($role_resources[$resource_id]["update"]=="1")
											{
												echo " checked";
											}
											echo " disabled></td>";
											echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_D\"";
											if($role_resources[$resource_id]["delete"]=="1")
											{
												echo " checked";
											}
											echo " disabled></td>";
										echo "</tr>";
										$sr_no++;
									}	
								}
								else
								{
									echo "<tr>";
										echo "<td colspan=\"7\" align=\"center\"><strong>No resource is assigned to this role</strong></td>";
									echo "</tr>";
								}
							?>
						</tr>
					</table>

</div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT --> 

<?php include('../includes/footer.php'); ?>