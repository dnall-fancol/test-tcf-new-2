<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
	$usersClass = new Users();
	if(isset($_POST) && !empty($_POST) && isset($_POST["btnCreateUser"]) && $_POST["btnCreateUser"]=="Create User")
	{
		$result = $usersClass->createNewUser($_POST);
		if(isset($result) && is_numeric($result))
		{
			//header("Location: manageUserRoles.php?user_id=".$result);
		}
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Create New User</title>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/script.js"></script>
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
    
    <h1>Topps Card Factory :: Create New User</h1>
    
		<form name="frmCreateNewUser" method="post" action="">
			<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
				<?php 
					if(isset($result) && is_string($result))
					{
						echo "<tr>";
							echo "<td align=\"center\" colspan=\"2\"><font color=\"#FF0000\"><strong>".$result."</strong></font></td>";
						echo "</tr>";
					}
				?>

						<table cellpadding="5" cellspacing="0" border="0" style="width: 270px;">
							<tr>
								<td align="left" bgcolor="#354B8F"><strong>First Name</strong></td>
								<td align="left"><input type="text" name="first_name" id="first_name" value="<?php if(isset($_POST["first_name"])) {echo $_POST["first_name"];} ?>"></td>
							</tr>
							<tr>
								<td align="left" bgcolor="#354B8F"><strong>Last Name</strong></td>
								<td align="left"><input type="text" name="last_name" id="last_name" value="<?php if(isset($_POST["last_name"])) {echo $_POST["last_name"];} ?>"></td>
							</tr>
							<tr>
								<td align="left" bgcolor="#354B8F"><strong>Username</strong></td>
								<td align="left"><input type="text" name="username" id="username" value="<?php if(isset($_POST["username"])) {echo $_POST["username"];} ?>"></td>
							</tr>
							<tr>
								<td align="left" bgcolor="#354B8F"><strong>Company</strong></td>
								<td align="left"><input type="text" name="company" id="company" value="<?php if(isset($_POST["company"])) {echo $_POST["company"];} ?>"></td>
							</tr>
							<tr>
								<td align="left" bgcolor="#354B8F" class="btd"><strong>Email</strong></td>
								<td align="left" class="btd"><input type="text" name="email" id="email" value="<?php if(isset($_POST["email"])) {echo $_POST["email"];} ?>"></td>
							</tr>
							<tr bgcolor="#354B8F" align="center">
								<td colspan="2"><font color="#FFFFFF"><input type="submit" name="btnCreateUser" value="Create User" onclick="return validateFrmEditUserDetails();"></font></td>
							</tr>
						</table>

		</form>


</div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT --> 

<?php include('../includes/footer.php'); ?>