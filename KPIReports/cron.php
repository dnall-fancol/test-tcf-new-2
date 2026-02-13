<?php
exit();
require_once('../includes/config.inc.php');
require_once('KPIReportGenerator.php');

$repT = new KPIReports();
$nextReport = $repT->fetchNextCron();

if ($nextReport) {
    $nextReport->started_at = date('Y-m-d H:i:s');
    $nextReport->save();

    try {
        $generator = new KPIReportExportGenerator($nextReport);
        $generator->generate();
        $nextReport->completed_at = date('Y-m-d H:i:s');
        $nextReport->file_name = $generator->getSaveFileName();
    } catch (Exception $e) {
        error_log($e);
        $nextReport->has_errors = 1;
        $nextReport->errors = $e->getMessage();
    }

    $nextReport->save();
    sendCompleteEmail($nextReport);
}

function sendCompleteEmail(KPIReport $kpiReport)
{
    $message = "<html><head></head><body>";

    $message .= "<p>Your TCF KPI Report is ready for download.<br/>
                 Please download the file here: {$kpiReport->httpDownloadLink()}</p>";

    $message .= "<br/><br/>Thank you, <br/><br/>";
    $message .= "Topps Card Factory";

    $message .= "</body></html>";
    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);

    $mail = new Zend_Mail();

    $user = $kpiReport->user();

    if ($user) {
        $mail->addTo("$user->email", $user->getFullName());
    } else {
        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
    }

    $mail->setFrom("noreply@rex3.com", "TCF KPI Reports");
    $mail->setSubject("TCF KPI Report Generated");

    $mail->setBodyHtml($message);

    /*$at = new Zend_Mime_Part(file_get_contents($new_file_name_excel));
    $at->type        = 'application/csv';
    $at->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
    $at->encoding    = Zend_Mime::ENCODING_BASE64;
    $e = explode("/", $new_file_name_excel);
    array_shift($e);
    $at->filename = implode("", $e);
    $mail->addAttachment($at);*/

    try {
        $mail->send();
    } catch (Exception $e) {
        error_log($e);
        $notT = new Notifications();
        $notT->createFromZendMail($mail);
    }
}
