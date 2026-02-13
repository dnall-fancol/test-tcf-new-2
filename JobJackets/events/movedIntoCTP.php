<?php

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

function movedIntoCTP(JobJacket $jobJacket)
{
    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);
    $mail = new Zend_Mail();

    if (TCF_APP_ENV === 'PROD') {
        $mail->addTo('TOPPSCTP@Rex3.com', 'DG_ToppsCTP');
    } else {
        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
    }

    $projectCode = $jobJacket->paceJob()->project()->code;
    $groupName = $jobJacket->paceJobPart()->getGroupName();
    $message = "<html><head></head><body>";
    $jjLink = URL_APPLICATION_BASE . "JobJackets/show.php?id={$jobJacket->id}";
    $message .= "<div><h3><a href='{$jjLink}' target='_blank'>Job Jacket Link</a></h3></div><br/>";

    $message .= "<div>
                <table style='border: 1px solid #ccc; width: 100%;' width='100%' border='1' cellpadding='0' cellspacing='0'>
                    <thead>
                    <tr>
                        <th align='center'>Project</th>
                        <th align='center'>Group</th>
                        <th align='center'>Side</th>
                    </tr>
                    </thead>
                    <tbody>";

    $message .= "<tr>
            <td align='center'>{$projectCode}</td>
            <td align='center'>{$groupName}</td>
            <td align='center'>{$jobJacket->card_panel_side}</td>
        </tr>";

    $message .= "</tbody>
                </table>
            </div>";

    $message .= "</body></html>";

    $mail->setFrom("noreply@rex3.com", "TCF Job Jackets");
    $mail->setSubject("Moved To CTP: {$projectCode} - {$groupName}");
    $mail->setBodyHtml($message);

    try {
        $mail->send();
    } catch (Exception $e) {
        error_log($e);
        $notT = new Notifications();
        $notT->createFromZendMail($mail);
    }
}
