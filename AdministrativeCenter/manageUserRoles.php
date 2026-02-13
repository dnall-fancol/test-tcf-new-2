<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
	require_once('../includes/class.Roles.php');
	require_once('../includes/class.UserRoles.php');
	$usersClass = new Users();
	$rolesClass = new Roles();
	$userRolesClass = new UserRoles();
	if(isset($_POST) && !empty($_POST) && $_POST["btnSubmit"]=="Assign Role")
	{
		$result = $usersClass->addUserRole($_POST);
	}
	if(isset($_POST) && !empty($_POST) && $_POST["btnSubmit"]=="Delete Selected Role")
	{
		$result = $usersClass->deleteUserRole($_POST);
	}
	//echo "user ID is - ".$_REQUEST["user_id"];
	$user_info = $usersClass->fetchById($_REQUEST["user_id"]);
	$user_roles = $userRolesClass->getUserRolesByUserId($_REQUEST["user_id"]);
	$all_roles = $rolesClass->getRoles();
	$all_roles_array = array();
	foreach($all_roles as $role)
	{
		$all_roles_array[$role->id] = $role->role_name;
	}
	$user_role_array = array();
	foreach($user_roles as $user_role)
	{
		$role_name = $rolesClass->fetchById($user_role->role_id);
		$user_role_array[$user_role->role_id] = $role_name["role_name"];
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
		<script type="text/javascript" src="../script/script.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<title>Topps Card Factory :: Add User Role</title>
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
    
    <h1>Topps Card Factory :: User Management</h1>
    
					<table cellpadding="5" cellspacing="0" border="0" style="width: 450px;">
						<tr bgcolor="#354B8F" align="center">
							<td colspan="3" class="btd"><b>Manage roles for <?php echo ucfirst($user_info["first_name"])." ".ucfirst($user_info["last_name"]); ?></b></td>
						</tr>
						<form name="frmAddUserRole" method="post" action="">
							<input type="hidden" name="user_id" value="<?php echo $_REQUEST["user_id"]; ?>">
							<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
							<tr align="center">
								<td><b>New Role:</b></td>
								<td>
									<select name="new_role">
										<option>Select Role</option>
										<?php 
											foreach($all_roles_array as $key=>$value)
											{
												if(!array_key_exists($key,$user_role_array))
												{
													echo "<option value=\"".$key."\">".$value."</option>";
												}
											}
										?>
									</select>
								</td>
								<td><input type="submit" name="btnSubmit" value="Assign Role"></td>
							</tr>
						</form>
						<tr bgcolor="#354B8F" align="center">
							<td colspan="3" class="btd"><b>Assigned Role(s)</b></td>
						</tr>
						<form name="frmDeleteUserRecord" method="post" action="">
							<input type="hidden" name="user_id" value="<?php echo $_REQUEST["user_id"]; ?>">
							<?php
								$sr_no = 1;
								foreach($user_role_array as $role_key => $role_name)
								{
									$bgcolor = (($sr_no%2)==0)?"#FFF7DF":"#EFEFEF";
									echo "<tr bgcolor=\"".$bgcolor."\">";
										echo "<td align=\"right\" class=\"btd\"><input type=\"checkbox\" name=\"".$role_key."\"></td>";
										echo "<td align=\"left\" class=\"btd\" colspan=\"2\"><b>".$role_name."</b></td>";
									echo "</tr>";
									$sr_no++;
								}
							?>
							<tr bgcolor="#354B8F">
								<td align="center" colspan="3">
									<input type="submit" name="btnSubmit" value="Delete Selected Role">
									<input type="button" name="btnBack" value="Done" onclick="viewUserDetails('<?php echo $_REQUEST["user_id"]; ?>')">
								</td>
							</tr>
						</form>
					</table>

</div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT --> 

<?php include('../includes/footer.php'); ?>