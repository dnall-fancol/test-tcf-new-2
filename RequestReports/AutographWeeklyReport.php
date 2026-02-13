<?php

require_once '../includes/config.inc.php';
require_once '../includes/AutographWeeklyReport.php';

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');


/*
 * Generate files
 */
$slUp = new AutographWeeklyReportSLUp();
$slUp->invoke();
$linkSL = URL_APPLICATION_BASE . 'RequestReports/misc-files/' . $slUp->getFileName();
//echo "<a target='_blank' href='{$linkSL}'>Download SL Up</a>";

//echo "<br/>";
//echo "<br/>";

$fp = new AutographWeeklyReportFilesPrint();
$fp->invoke();
$linkFp = URL_APPLICATION_BASE . 'RequestReports/misc-files/' . $fp->getFileName();
//echo "<a target='_blank' href='{$linkFp}'>Download Files Print</a>";

/*
 * Send emails
 */
$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
Zend_Mail::setDefaultTransport($transport);
$mail = new Zend_Mail();

if (TCF_APP_ENV === 'PROD') {
    $mail->addTo('BRoss@collectfanatics.com', 'Brad Ross');
    $mail->addTo('KEger@collectfanatics.com', 'Kevin Eger');
    $mail->addTo('zbezdeka@fanatics.com', 'Zak Bezdeka');
    $mail->addTo('MLobay@collectfanatics.com', 'Mike Lobay');
    $mail->addTo('DDAltilia@collectfanatics.com', 'D\'Altilia, Domenico');
    $mail->addTo('aaugustus@collectfanatics.com', 'Angela Augustus');
} else {
    $mail->addTo('krio@collectfanatics.com', 'Kevin Rio');
}

$mail->setFrom("noreply@rex3.com", "TCF");
$mail->setSubject("Autograph Weekly Report");

$generatedDT = date("Y-m-d g:i A");

$message = "<html><head></head><body>";
$message .= "<p>This autograph weekly report email was generated at {$generatedDT}</p><br/><br/>";
$message .= "</body></html>";

$mail->setBodyHtml($message);

$at = new Zend_Mime_Part(file_get_contents($slUp->getFileLocation()));
$at->type = 'application/vnd.ms-excel';
$at->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
$at->encoding = Zend_Mime::ENCODING_BASE64;
$at->filename = "SLUploads.xls";
$mail->addAttachment($at);

$at2 = new Zend_Mime_Part(file_get_contents($fp->getFileLocation()));
$at2->type = 'application/vnd.ms-excel';
$at2->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
$at2->encoding = Zend_Mime::ENCODING_BASE64;
$at2->filename = "FilesToPrinter.xls";
$mail->addAttachment($at2);

try {
    $mail->send();
} catch (Exception $e) {
    error_log($e);
    /*$notT = new Notifications();
    $notT->createFromZendMail($mail);*/
}
