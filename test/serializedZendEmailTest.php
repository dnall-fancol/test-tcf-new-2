<?php

require_once('../includes/config.inc.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
Zend_Mail::setDefaultTransport($transport);

$mail = new Zend_Mail();
$mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
$mail->setFrom("noreply@rex3.com", "TCF TEST");
$mail->setSubject('test subject');
$mail->setBodyHtml('test body');

$notT = new Notifications();
$notification = $notT->createFromZendMail($mail);
