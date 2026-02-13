<?php

require_once('../../includes/config.inc.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$notT = new Notifications();
$numNotificationsWaiting = $notT->numNotificationsWaiting();

if ($numNotificationsWaiting) {
    require_once('Zend/Mail.php');
    require_once('Zend/Mail/Transport/Smtp.php');

    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);

    $mail = new Zend_Mail();
    $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
    $mail->setFrom("noreply@rex3.com", "TCF Notifications");
    $mail->setSubject('There are TCF cron notifications waiting to be sent.');
    $mail->setBodyHtml("{$numNotificationsWaiting} notification(s) waiting");

    try {
        $mail->send();
    } catch (Exception $e) {
        error_log($e);
    }
}
