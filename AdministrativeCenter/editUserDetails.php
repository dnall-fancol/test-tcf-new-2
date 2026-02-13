<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
	$usersClass = new Users();
	$user_info = $usersClass->fetchById($_REQUEST["user_id"]);
	if(isset($_POST) && !empty($_POST) && $_POST["btnSubmit"]=="Update Details")
	{
		$result = $usersClass->updateUserDetails($_POST);
		if($result === TRUE)
		{
      		echo '<SCRIPT language=JavaScript type=text/javascript>window.opener.document.location.reload();self.close();</script>';
		}
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Edit User Details</title>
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
    
    <h1>Topps Card Factory :: User Management</h1><
    
		<form name="frmEditUserDetails" method="post" action="">
			<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
			<input type="hidden" name="user_id" value="<?php echo $_REQUEST["user_id"]; ?>">

						<table cellpadding="5" cellspacing="0" border="0" style="width: 300px;">
							<tr bgcolor="#354B8F" align="center">
								<td colspan="3"><b>Edit details of <?php echo ucfirst($user_info["first_name"])." ".ucfirst($user_info["last_name"]); ?></b></td>
							</tr>
							<tr>
								<td align="right"><b>First Name</b></td>
								
								<td><input type="text" name="first_name" id="first_name" value="<?php echo $user_info["first_name"]; ?>"></td>
							</tr>
							<tr>
								<td align="right"><b>Last Name</b></td>
								
								<td><input type="text" name="last_name" id="last_name" value="<?php echo $user_info["last_name"]; ?>"></td>
							</tr>
							<tr>
								<td align="right"><b>Username</b></td>
							
								<td><input type="text" name="username" id="username" value="<?php echo $user_info["username"]; ?>"></td>
							</tr>
							<tr>
								<td align="right"><b>Email</b></td>
							
								<td><input type="text" name="email" id="email" value="<?php echo $user_info["email"]; ?>"></td>
							</tr>
							<tr>
								<td align="right"><b>Company</b></td>
								
								<td><input type="text" name="company" id="company" value="<?php echo $user_info["company"]; ?>"></td>
							</tr>
							<tr>
								<td align="center" colspan="3">
									<input type="submit" name="btnSubmit" value="Update Details" onclick="return validateFrmEditUserDetails();">
									<input type="button" name="btnBack" value="Cancel" onclick="viewUserDetails('<?php echo $_REQUEST["user_id"]; ?>')">
								</td>
							</tr>
						</table>
		</form>

</div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT --> 

<?php include('../includes/footer.php'); ?>