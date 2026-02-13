<?php
require_once('../includes/config.inc.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
Zend_Mail::setDefaultTransport($transport);

$mail = new Zend_Mail();
$mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
$mail->setFrom("noreply@rex3.com", "TCF TEST");
$mail->setSubject('test subject');
$mail->setBodyHtml('test body');
try {
    $mail->send();
} catch (Exception $e) {
    echo $e->getMessage();
    echo $e->getTraceAsString();
}