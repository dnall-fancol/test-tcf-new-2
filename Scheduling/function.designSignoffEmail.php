<?php

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

function designSignoffEmail(Project $project)
{
    $designLink = URL_APPLICATION_BASE."Scheduling/designScheduleStatus.php?project_id={$project->id}";
    $sub = "{$project->code} Design Schedule Complete";
    $body = "The design schedule for {$project->code} is complete and can be viewed at {$designLink}.";

    if(TCF_APP_ENV === 'PROD') {
        $recipients = array(
            'Jeff Zachowski' => 'jzachowski@collectfanatics.com',
            'Brad Ross' => 'bross@collectfanatics.com',
            'Fatima Harami' => 'fharami@collectfanatics.com',
            'Mike Eggleston' => 'meggleston@collectfanatics.com',
            'Rheannon Loffredo' => 'rloffredo@collectfanatics.com',
        );

        $managerTypes = array(
            'art_director',
            'lead_designer',
            'designer',
            'production_coordinator_topps',
            'project_manager_topps',
            'associate_project_manager',
            'production_assistant',
        );

        foreach($managerTypes as $managerType) {
            if($u = $project->get_manager($managerType)) {
                $recipients[$u->getFullName()] = $u->email;
            }
        }
    } else {
        $recipients = array('Kevin Rio' => 'krio@collectfanatics.com');
    }

    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);
    $mail = new Zend_Mail();

    $message = "<html><head></head><body>";
    $message .= $body;
    $message .= "</body></html>";

    foreach($recipients as $name => $email) {
        $mail->addTo($email, $name);
    }

    $mail->setFrom("noreply@rex3.com", "TCF");
    $mail->setSubject($sub);
    $mail->setBodyHtml($message);

    try {
        $mail->send();
    } catch (Exception $e) {
        error_log($e);
        $notT = new Notifications();
        $notT->createFromZendMail($mail);
    }
}
