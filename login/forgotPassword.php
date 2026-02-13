<?php
	require_once('../includes/config.inc.php');
    require_once('../includes/class.Login.php');
	$login = new Login();
	$message="";
	if (!empty($_POST['sendResetLink']))
	{
		$message = $login->sendPasswordResetLink($_POST);
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Forgot Password</title>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styleSheet.css"/>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
        <link rel='stylesheet' href='../css/login.css' type='text/css' media='all' />
        <link rel='stylesheet' href='../css/form.css' type='text/css' media='all' />
	</head>
	<body>
    
    <div id="login">

    <h1><a href="#"><img src="../images/logo.png" alt="Topps Card Factory" /></a></h1>
    
    <form action="" method="post" name="frmLogin" class="round">
    <?php if(!empty($message)) { ?><div class="error_message round"><?php print_r($message); ?></div><?php } ?>
    <ul>
    	<li>
    		<label>Username</label>
    		<div><input type="text" name="username" id="username" class="text max" value="" /></div>
    		<label class="note">An email will be sent to your email address.</label>
    	</li>
    	<li>
    		<input type="submit" name="sendResetLink" id="sendResetLink" class="button" value="Send" onclick="return validateFrmLogin('forgot');" /> or <a href="login.php">Return to Login</a>
    	</li>
    </ul>
    </form>
    
    </div>
	</body>
</html>