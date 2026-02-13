<?php
	
require_once '../login/loginChecker.php';

	$usersT = new Users();

	$user_id = $User["id"];
	$loginUser = $usersT->fetchById($user_id);

	$message_post = $_POST['message'];
	$cc = $_POST['cc'];
	$pathArray = str_replace('*', '&', $_POST['pathArray']);	
	$pc = $_POST['pc'];
	$parts = json_decode($_POST['parts']);
	
	

	foreach($parts as $i => $part){
		$message_post = str_replace($i, "https://".$part, $message_post);
	}

    @session_start();

	$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
	Zend_Mail::setDefaultTransport($transport);
	$mail = new Zend_Mail();

	$today = date('m/d/Y');
	
	if($pc != ''){
		$lpcUser = $usersT->fetchById($pc);
		$mail->addTo($lpcUser->username."@collectfanatics.com", $loginUser->first_name." ".$loginUser->last_name);
	}else{
		$mail->addTo("ydelsol@collectfanatics.com", "Yadanys Ruiz Del Sol");
		$mail->addTo("fcisneros@collectfanatics.com", "Francisco Cisneros");
		$mail->addTo("rteachout@collectfanatics.com", "Robert Teachout");
		$mail->addTo($loginUser->email, $loginUser->first_name." ".$loginUser->last_name); 
		
	}

	$ccs = explode(',', $cc);
	foreach($ccs as $c){
		$mail->addTo($c, $c); 
	}

	$mail->setFrom("Tcf.messaging@rex3.com", "TCF");
	$mail->setSubject(" (** Job(s) Over Due **) RT:DUE:".$today." RT:".$loginUser->first_name." ".$loginUser->last_name);

	$message = 'Job(s) did not meet their due date <br><br>';
	$mail->setBodyHtml($message.$message_post."<br> <a href='".$pathArray."' > + Assign/Edit</a>");

	try {
		$mail->send();
	} catch (Exception $e) {
		error_log($e);
	}
		
	echo 'Sending';die;
?>