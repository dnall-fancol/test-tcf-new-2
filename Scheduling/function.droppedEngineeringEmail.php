<?php

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

function droppedEngineeringEmail(Project $project, Subset $subset, $designPacketsCompleteDate = 'N/A')
{
    if ($masteredBy = $project->get_manager('production_assistant')) {
        $masteredByName = $masteredBy->getFullName();
    } else {
        $masteredByName = '';
    }

    if (empty($designPacketsCompleteDate)) {
        $designPacketsCompleteDate = 'N/A';
    }

    $sub = "{$project->code} {$subset->name} Dropped for Engineering Notification";
    $body = "Designs have been HANDED OFF TO ENGINEERING for {$project->code} {$subset->name}.
                The Lead Engineer is {$masteredByName} and are due on {$designPacketsCompleteDate}.";

    if (TCF_APP_ENV === 'PROD') {
        $recipients = array(
            'Bryan Adams' => 'badams@collectfanatics.com',
            'Frankie Baez' => 'fbaez@collectfanatics.com',
            'JT Wanner' => 'jwanner@collectfanatics.com',
        );
    } else {
        $recipients = array('Kevin Rio' => 'krio@collectfanatics.com');
    }

    $managerTypes = array(
        'art_director',
        'lead_designer',
        'designer',
        'production_coordinator_topps',
        'project_manager_topps',
        'associate_project_manager',
        'production_assistant',
    );

    foreach ($managerTypes as $managerType) {
        if ($u = $project->get_manager($managerType)) {
            $fn = $u->getFullName();

            if ($fn !== 'Not Assigned') {
                $recipients[$fn] = $u->email;
            }
        }
    }

    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);
    $mail = new Zend_Mail();

    $message = "<html><head></head><body>";
    $message .= $body;
    $message .= "</body></html>";

    foreach ($recipients as $name => $email) {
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
