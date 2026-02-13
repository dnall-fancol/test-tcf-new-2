<?php

require_once('ScheduleQuickDateFuncs.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

function designMasterApprovedUploadedEmail(Project $project, Subset $subset)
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

    $sub = "{$project->code} {$subset->name} Design Master Approved and Uploaded Complete Notification";
    $body = "The Design Master for {$project->code} {$subset->name} have been approved, uploaded and are ready for composition. Masters are assigned to {$masteredByName} and are due on {$dmUploadDate}.";

    if (TCF_APP_ENV === 'PROD') {
        $recipients = array(
            'Frankie Baez' => 'fbaez@collectfanatics.com',
            'JT Wanner' => 'jwanner@collectfanatics.com',
            'Fatima Harami' => 'fharami@collectfanatics.com',
            'Evan Tanelli' => 'etanelli@collectfanatics.com',
        );
    } else {
        $recipients = array('Kevin Rio' => 'krio@collectfanatics.com');
    }

    $managerTypes = array(
        'mastered_by',
        'project_manager_topps',
        'associate_project_manager',
        'subject_list_editor',
        'production_coordinator',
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
