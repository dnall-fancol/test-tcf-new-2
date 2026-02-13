<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.Roles.php');
	require_once('../includes/class.Resources.php');
	require_once('../includes/class.RolePermissions.php');
	$rolePermissionsClass = new RolePermissions();
	$resourceClass = new Resources();
	$rolesClass = new Roles();
	$resource_array = array();
	$role_resources = array();
	if(isset($_POST) && !empty($_POST) && isset($_POST["btnSubmit"]) && $_POST["btnSubmit"]=="Assign")
	{
        if(!isset($_POST['userID']))
            $_POST['userID'] = $User->id;

		$role_id = $rolesClass->assignNewResource($_POST);
	}
	if(isset($_POST) && !empty($_POST) && isset($_POST["btnSubmit"]) && $_POST["btnSubmit"]=="Update")
	{
        if(!isset($_POST['userID']))
            $_POST['userID'] = $User->id;

		$role_id = $rolesClass->updateRole($_POST);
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
	$resources = $resourceClass->getResources();
	foreach($resources as $resource)
	{
		$resource_array[$resource->id] = $resource->resource_name;
	}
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
    
    <h1>Topps Card Factory :: Manage Role Permissions</h1>

					<table cellpadding="5" cellspacing="0" border="0" align="center">
						<tr align="center" bgcolor="#354B8F">
							<td colspan="7" class="btd"><font color="#000000"><strong>Manage Permissions for <?php echo $role_detail["role_name"]; ?></strong></font></td>
						</tr>
						<tr bgcolor="#354B8F">
							<td colspan="2" class="ntd">&nbsp;</td>
							<td class="btd"><font color="#000000"><strong>Create</strong></font></td>
							<td class="btd"><font color="#000000"><strong>Read</strong></font></td>
							<td class="btd"><font color="#000000"><strong>Update</strong></font></td>
							<td class="btd"><font color="#000000"><strong>Delete</strong></font></td>
							<td class="btd">&nbsp;</td>
						</tr>
						<tr>
							<form name="frmAddNewResource" method="post" action="">
								<input type="hidden" name="role_id" value="<?php echo $_REQUEST["role_id"]; ?>">
								<td><strong>New Resource:</strong></td>
								<td>
									<select name="new_resource" id="new_resource">
										<option value="">Select Resource</option>
										<?php
											foreach($resource_array as $resource_id => $resource_name)
											if(!array_key_exists($resource_id, $role_resources))
											{
												echo "<option value=\"".$resource_id."\">".$resource_name."</option>";
											}
										?>
									</select>
								</td>
								<td align="center"><input type="checkbox" name="new_create" id="new_create"></td>
								<td align="center"><input type="checkbox" name="new_read" id="new_read"></td>
								<td align="center"><input type="checkbox" name="new_update" id="new_update"></td>
								<td align="center"><input type="checkbox" name="new_delete" id="new_delete"></td>
								<td><input type="submit" name="btnSubmit" value="Assign" onclick="return validateFrmAddNewResource();"></td>
							</form>
						</tr>
						<tr bgcolor="#354B8F">
							<td colspan="7" class="btd" align="left"><font color="#000000"><strong>Assigned Resources</strong></font></td>
						</tr>
						<tr bgcolor="#354B8F">
							<td align="center" class="ntd"><font color="#000000"><strong>Delete</strong></font></td>
							<td colspan="2" align="center" class="ntd"><font color="#000000"><strong>Resource Name</strong></font></td>
							<td align="center" class="ntd"><font color="#000000"><strong>Create</strong></font></td>
							<td align="center" class="ntd"><font color="#000000"><strong>Read</strong></font></td>
							<td align="center" class="ntd"><font color="#000000"><strong>Update</strong></font></td>
							<td align="center" class="btd"><font color="#000000"><strong>Delete</strong></font></td>
						</tr>
						<form name="frmUpdateRoleResources" method="post" action="">
							<input type="hidden" name="role_id" value="<?php echo $_REQUEST["role_id"]; ?>">
							<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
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
												echo "<td class=\"btd\"><input type=\"checkbox\" name=\"delete_".$resource_id."\"></td>";
												echo "<td colspan=\"2\" class=\"btd\">".$resource_name["resource_name"]."</td>";
												echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_C\"";
												if($role_resources[$resource_id]["create"]=="1")
												{
													echo " checked";
												}
												echo "></td>";
												echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_R\"";
												if($role_resources[$resource_id]["read"]=="1")
												{
													echo " checked";
												}
												echo "></td>";
												echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_U\"";
												if($role_resources[$resource_id]["update"]=="1")
												{
													echo " checked";
												}
												echo "></td>";
												echo "<td class=\"btd\"><input type=\"checkbox\" name=\"".$_REQUEST["role_id"]."_".$resource_id."_D\"";
												if($role_resources[$resource_id]["delete"]=="1")
												{
													echo " checked";
												}
												echo "></td>";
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
							<tr bgcolor="#354B8F">
								<td colspan="7" align="center">
									<input type="submit" name="btnSubmit" value="Update" onclick="return validateFrmUpdateRoleResources();">
									<input type="button" name="btnBack" value="Done" onclick="loadRoleList()">
								</td>
							</tr>
						</form>
					</table>

</div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT --> 

<?php include('../includes/footer.php'); ?>