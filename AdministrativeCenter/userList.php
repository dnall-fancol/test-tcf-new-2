<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
	$usersClass = new Users();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: User List</title>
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
					<h1>Topps Card Factory :: User Management</h1>
					<form name="frmUserList" method="post" action="">
						<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
						<input type="checkbox" name="showAll" value="showAll" <?php if(!empty($_POST["showAll"])) echo "checked"; ?> onclick="submitForm();">&nbsp;Show All Users
						<table cellpadding="5" cellspacing="0" border="0" style="width: 600px;">
							<tr align="left">
								<td class="ntd" colspan="2"><b>Edit</b></td>
								<td class="ntd"><b>Name</b></td>
								<td class="ntd"><b>Email</b></td>
								<td class="ntd"><b>Company</b></td>
								<td class="ntd"><b>Status</b></td>
							</tr>
							<?php
								$sr_no = 1;
								if(empty($_POST["showAll"]))
								{
									$users_array = $usersClass->fetchAllActiveUsers();
								}
								else
								{
									$users_array = $usersClass->fetchAllUsers();	
								}
								foreach($users_array as $user)
								{
									$bgcolor = (($sr_no%2)==0)?"#FFF7DF":"#EFEFEF";
									echo "<tr>";
										echo "<td class=\"btd\"><a href=\"#\" onclick=\"viewUserDetails('".$user->id."')\">Details</a></td>";
										echo "<td class=\"btd\"><a href=\"#\" onclick=\"manageUserRoles('".$user->id."')\">Roles</a></td>";
										echo "<td class=\"btd\">".ucfirst($user->first_name)." ".ucfirst($user->last_name)."</td>";
										echo "<td class=\"btd\">".$user->email."</td>";
										echo "<td class=\"btd\">".$user->company."</td>";
										if($user->active == "1")
										{
											echo "<td class=\"btd\">Active</td>";
										}
										else
										{
											echo "<td class=\"btd\">Inactive</td>";
										}
									echo "</tr>";
									$sr_no++;	
								}
							?>
							<tr align="center">
								<td colspan="6" class="btd"><input type="button" name="btnCreateUser" value="Create New User" onclick="createNewUser();"></td>
							</tr>
						</table>
					</form>
				</div>
				<!-- END MAIN CONTENT --> 
			</div> 
			<!-- END CONTENT --> 
			<?php include('../includes/footer.php'); ?>
		</div>
	</body>
</html>