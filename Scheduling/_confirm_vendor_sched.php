<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

$projectsT = new Projects();
$usersT = new Users();

function CVSReturnError($message)
{
    echo json_encode(array(
        'message' => $message,
        'error' => 1,
    ));

    exit();
}

if (empty($_POST['projectId'])) {
    CVSReturnError("No project id provided.");
}

$projectId = (int)$_POST['projectId'];

if (!$projectId) {
    CVSReturnError("Invalid project id provided.");
}

$setVal = (int)$_POST['setVal'];

if ($setVal !== 0 && $setVal !== 1) {
    CVSReturnError("Check value is incorrect.");
}

$project = $projectsT->fetchById($projectId);

if (!$project) {
    CVSReturnError("Project id not found.");
}

$project->confirm_vendor_sched = $setVal;
$project->confirm_vendor_sched_by = $User->id;
$project->confirm_vendor_sched_at = date("Y-m-d H:i:s");
$project->save();

if ($project->confirm_vendor_sched) {
    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);
    $mail = new Zend_Mail();

    try {
        $link = URL_APPLICATION_BASE . "Scheduling/projectScheduleStatus.php?projectID={$project->id}&btnSubmit=Show+Status&rows=";

        $message = "<html><head></head><body>";

        $message .= "<div><h3><a href='{$link}'>View {$project->code} Project Schedule</a></h3></div><br/>";

        $vendorSetDt = date('m/d/Y', strtotime($project->confirm_vendor_sched_at));

        $message .= "<div>";
        $message .= "Vendor Schedule has been confirmed for {$project->code} by {$User->username} on {$vendorSetDt}.";
        $message .= "</div>";

        $message .= "</body></html>";

        if (TCF_APP_ENV === 'PROD' && $User->username !== 'krio') {
            $userTypes = array(
                'production_coordinator',
                'production_coordinator_topps',
                'project_manager_topps',
                'brand_manager',
                'assistant_brand_manager',
                'art_director',
                'lead_designer',
                'designer',
                'subject_list_editor',
                'associate_project_manager',
                'production_assistant',
                'mastered_by',
            );

            $sentUserIds = array();

            $msmithU = $usersT->fetchByUserName('msmith');
            $rloffredoU = $usersT->fetchByUserName('rloffredo');

            if ($msmithU) {
                $sentUserIds[] = $msmithU->id;
                $mail->addTo($msmithU->email, $msmithU->getFullName());
            }

            if ($rloffredoU) {
                $sentUserIds[] = $rloffredoU->id;
                $mail->addTo($rloffredoU->email, $rloffredoU->getFullName());
            }

            foreach ($userTypes as $userType) {
                if ($project[$userType] && $pUser = $usersT->fetchById($project[$userType])) {
                    if (!in_array($pUser->id, $sentUserIds, true)) {
                        $mail->addTo($pUser->email, $pUser->getFullName());
                        $sentUserIds[] = $pUser->id;
                    }
                }
            }
        } else {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("{$project->code} Vendor Schedule Confirmed");
        $mail->setBodyHtml($message);
        $mail->send();
    } catch (Exception $e) {
        error_log($e);
        $notT = new Notifications();
        $notT->createFromZendMail($mail);
    }
}

echo json_encode(array(
    'message' => '',
    'by' => $User->username,
    'at' => date('m/d/Y'),
    'error' => 0,
));

exit();
