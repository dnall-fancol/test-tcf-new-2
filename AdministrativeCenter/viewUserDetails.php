<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
	require_once('../includes/class.Roles.php');
	require_once('../includes/class.UserRoles.php');
	$usersClass = new Users();
	$userRolesClass = new UserRoles();
	$rolesClass = new Roles();
	$result = "";
	if(!empty($_POST["hiddenDeactivate"]))
	{
		$result = $usersClass->deactivateUser($_POST['user_id']);
	}
	if(!empty($_POST["btnActivate"]))
	{
		$result = $usersClass->activateUser($_POST["user_id"]);
	}
	$user_info = $usersClass->fetchById($_REQUEST["user_id"]);
	$user_roles = $userRolesClass->getUserRolesByUserId($_REQUEST["user_id"]);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: User Details</title>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
		<script type="text/javascript" src="../script/script.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>		
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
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
					<h1>Topps Card Factory :: User Management</h1>
					<?php 
						if(!empty($result))
						{
							echo "<center>".$result."</center>";
						}
					?>
					<form name="frmUserDetails" method="post" action="">
						<input type="hidden" name="user_id" value="<?php echo $_REQUEST["user_id"]; ?>">
						<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
						<input type="hidden" name="hiddenDeactivate" id="hiddenDeactivate" value="">
						<table cellpadding="5" cellspacing="0" border="0"  style="width: 600px;">
							<tr bgcolor="#354B8F" align="center">
								<td colspan="5" class="btd"><b>Details of <?php echo ucfirst($user_info["first_name"])." ".ucfirst($user_info["last_name"]); ?></b></td>
							</tr>
							<tr bgcolor="#354B8F" align="left">
								<td class="ntd"><b>Name</b></td>
								<td class="ntd"><b>Username</b></td>
								<td class="ntd"><b>Email</b></td>
								<td class="ntd"><b>Company</b></td>
								<td class="btd"><b>&nbsp;</b></td>
							</tr>
							<?php
								$sr_no = 1;
								$bgcolor = (($sr_no%2)==0)?"#FFF7DF":"#EFEFEF";
								echo "<tr bgcolor=\"".$bgcolor."\">";
									echo "<td class=\"ntd\">".ucfirst($user_info["first_name"])." ".ucfirst($user_info["last_name"])."</td>";
									echo "<td class=\"ntd\">".$user_info["username"]."</td>";
									echo "<td class=\"ntd\">".$user_info["email"]."</td>";
									echo "<td class=\"ntd\">".$user_info["company"]."</td>";
									echo "<td class=\"btd\"><a href=\"#\" onclick=\"editUserDetails('".$user_info["id"]."')\">Edit Details</a></td>";
								echo "</tr>";
								$sr_no++;
							?>
							<tr bgcolor="#354B8F" align="center">
								<td colspan="4" class="btd"><b>Assigned Roles</b></td>
								<td align="right" class="btd"><a href="#" onclick="manageUserRoles('<?php echo $user_info["id"]; ?>')">Manage Roles</a></td>
							</tr>
							<?php
								$sr_no = 1;
								if(count($user_roles) > 0)
								{
									foreach($user_roles as $role)
									{
										$bgcolor = (($sr_no%2)==0)?"#FFF7DF":"#EFEFEF";
										$role_name = $rolesClass->fetchById($role->role_id);
										echo "<tr bgcolor=\"".$bgcolor."\">";
											echo "<td class=\"btd\">&nbsp;</td>";
											echo "<td align=\"right\" class=\"btd\">".$sr_no."</td>";
											echo "<td align=\"left\" class=\"btd\" colspan=\"3\">".$role_name["role_name"]."</td>";
										echo "</tr>";
										$sr_no++;
									}	
								}
								else 
								{
									echo "<tr bgcolor=\"".$bgcolor."\">";
										echo "<td colspan=\"5\" align=\"center\"><b>No roles assigned to user</b></td>";
									echo "</tr>";
								}
							?>
							<tr bgcolor="#354B8F">
								<td colspan="5" align="center">
									<input type="button" name="btnBack" value="Back" onclick="gotoUserList();">
									<?php
										if($user_info["active"]==1)
										{
											?>
											<input type="button" name="btnDeactivate" id="btnDeactivate" value="Deactivate User" onclick="return varifyUserDeactivate();">
											<?php
										}
										else
										{
											?>
											<input type="submit" name="btnActivate" id="btnActivate" value="Activate User">
											<?php
										}
									?>
								</td>
							</tr>
						</table>
					</form>
				</div><!-- END MAIN CONTENT --> 
			</div> 
			<!-- END CONTENT --> 
			<?php include('../includes/footer.php'); ?>
		</div>
	</body>
</html>