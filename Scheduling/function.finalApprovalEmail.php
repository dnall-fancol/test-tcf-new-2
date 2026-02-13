<?php

require_once('ScheduleQuickDateFuncs.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

function finalApprovalEmail(Project $project, Subset $subset)
{
    if ($masteredBy = $project->get_manager('mastered_by')) {
        $masteredByName = $masteredBy->getFullName();
    } else {
        $masteredByName = '';
    }

    $schedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('dm_up', $subset->id);

    if ($schedDate) {
        $dmUploadDate = date('m/d/Y', strtotime($schedDate));
    } else {
        $dmUploadDate = '';
    }

    $sub = "{$project->code} {$subset->name} Design Approval Notification";
    $body = "Designs have been dropped for {$project->code} {$subset->name}. Masters are assigned to {$masteredByName} and are due on {$dmUploadDate}.";

    if (TCF_APP_ENV === 'PROD') {
        $recipients = array(
            'Michelle Smith' => 'msmith@collectfanatics.com',
            'Jeff Zachowski' => 'jzachowski@collectfanatics.com',
            'Matthew McGowan' => 'mmcgowan@collectfanatics.com',
            'Traci Fessele' => 'tfessele@collectfanatics.com',
            'Christopher Nadeau' => 'cnadeau@collectfanatics.com',
            'Franc Cisneros' => 'FCisneros@collectfanatics.com',
            'Zachary Brooks' => 'zbrooks@collectfanatics.com',
            'Keri Ford' => 'kford@collectfanatics.com',
            'JT Wanner' => 'jwanner@fanatics.com',
            'Brianna Fogarty' => 'bfogarty@collectfanatics.com',
            'Luis VerasLandron' => 'lveraslandron@collectfanatics.com',
            'Kayle Waterhouse' => 'kwaterhouse@collectfanatics.com',
            'Eric Murillo' => 'emurillo@collectfanatics.com',
            'Rheannon Loffredo' => 'rloffredo@collectfanatics.com',
        );
    } else {
        $recipients = array('Kevin Rio' => 'krio@collectfanatics.com');
    }

    $managerTypes = array(
        'art_director',
        'lead_designer',
        'designer',
        'mastered_by',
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
