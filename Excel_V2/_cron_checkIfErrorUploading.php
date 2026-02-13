<?php

require_once('../includes/config.inc.php');

$res = mysql_query("SELECT
						subject_lists.file_name,
						subject_lists.user_id,
						subject_lists.project_id,
						subject_lists.id,
						users.email,
						CONCAT(users.first_name, ' ', users.last_name) AS full_name
					FROM subject_lists
					INNER JOIN users ON subject_lists.user_id = users.id
					WHERE subject_lists.started_upload='1'
					   AND subject_lists.completed_upload='0'
					   AND subject_lists.error_email_sent='0'
					   AND subject_lists.inserted BETWEEN DATE_SUB(NOW(), INTERVAL 30 MINUTE) AND NOW()");
					
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');
// Create transport
$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
Zend_Mail::setDefaultTransport($transport);

while($rowGetUploader = mysql_fetch_assoc($res)) {
    $mail = new Zend_Mail();
    $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
    //$mail->addTo("vsita@rex3.com", "Vince Sita");
    //$mail->addTo("{$rowGetUploader['email']}", "{$rowGetUploader['full_name']}");
    $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
    $mail->setSubject("INCOMPLETE SL UPLOAD - {$rowGetUploader['file_name']}");
    $emailBody = "This is a notification regarding subject list: <b>{$rowGetUploader['file_name']}</b> <br/><br/>
                    The subject list was not fully uploaded.  <br/><br/>
                    For large subject lists, it is possible that the upload is still running. You should receive a confirmation in a few minutes.<br/><br/>
                    <b>Notice #:</b> {$rowGetUploader['id']} <br/><br/><br/>
                    C:\php\php.exe \"C:\ToppsCardFactory\Excel_V2\uploadDoc.php\" {$rowGetUploader['id']}";
    $mail->setBodyHtml($emailBody);

    try {
        $mail->send();
        mysql_query("UPDATE subject_lists SET error_email_sent='1' WHERE id='{$rowGetUploader['id']}'");
    } catch (Exception $e) {
        error_log($e);
        $notT = new Notifications();
        $notT->createFromZendMail($mail);
    }
}

?>