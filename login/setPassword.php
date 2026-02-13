<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
	$token = $_REQUEST["token"];
	if(isset($_POST) && !empty($_POST) && $_POST["submit"]=="Set Password")
	{
		$usersClass = new Users();
		$response = $usersClass->setNewPassword($_POST);
		$token = $_POST["token"];
	}
	if(isset($_POST) && !empty($_POST) && $_POST["submit"]=="Resend Email")
	{
		$usersClass = new Users();
		$response = $usersClass->resendToken($_POST);
		$token = $_POST["token"];
	}
	$token = base64_decode($token);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
        <link rel='stylesheet' href='../css/login.css' type='text/css' media='all' />
        <link rel='stylesheet' href='../css/form.css' type='text/css' media='all' />
		<title>Topps Card Factory :: Set Password</title>
	</head>
	<body>
    
    <div id="login">
    <h1><a href="#"><img src="../images/logo.png" alt="Topps Card Factory" /></a></h1>        
        
      <form action="" method="post" class="round" name="frmSetPassword">
      <input type="hidden" name="token" value="<?php echo $token;?>"/>
      
      <?php 
					if(isset($response) && $response!="") {
						$response_array = explode("|", $response);
						switch($response_array[0])
						{
							case "1":
								echo '<div class="error_message round">';
									echo "<strong>".$response_array[1]."</strong>";
								echo "</div>";
								break;
							case "2":
								echo '<div class="error_message round">';
									echo "<strong>".$response_array[1]."</strong><br>";
									echo "<input type=\"submit\" name=\"submit\" value=\"Resend Email\">";
								echo "</div>";
								break;
							case "3":
								header("Location: login.php?passChanged=1");
                                exit();
								break;
							default:
								break;
						}
					}
				?>
      
        <ul>
        	<li>
        		<label>New Password</label>
        		<div><input type="password" id="new_password" name="new_password" class="text max" value="" /></div>
        	</li>
        	<li>
        		<label>Retype Password</label>
        		<div><input type="password" name="retype_password" id="retype_password" class="text max" value="" /></div>
        	</li>
        	<li>
        		<input type="submit" id="submit" class="button" name="submit" value="Set Password" onclick="return validateFrmSetPassword();"/>
        	</li>
        </ul>
        </form>
    			
				
        </div>
        
	</body>
</html>