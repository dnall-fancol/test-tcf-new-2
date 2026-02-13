<?php

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$img = '';
if (isset($_GET['img'])) {
    $img = $_GET['img'];
}

$record = '';
if (isset($_GET['record'])) {
    $record = $_GET['record'];
}

if($img != '' && $record != ""){
    sendEmail($img, $record);
}
    
function sendEmail($img, $record){ 
    
    @session_start();

	$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
	Zend_Mail::setDefaultTransport($transport);
	$mail = new Zend_Mail();
	
	$mail->addTo("ydelsol@collectfanatics.com", "Yadanys Ruiz Del Sol");


	$mail->setFrom("Tcf.messaging@rex3.com", "TCF");
	$mail->setSubject("Image need attention");

	$message = 'Image - ' . $img .'<br/> Record - ' . $record;
	$mail->setBodyHtml($message);

	try {
		$mail->send();
        echo 'The email was sent successfully';
	} catch (Exception $e) {
		error_log($e);
        echo 'Error sending email';
	}
}