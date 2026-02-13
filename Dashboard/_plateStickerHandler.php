<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.SubsetPlateStickerNotifications.php');
require_once('../includes/class.SubsetPlateStickerAttachments.php');

$usersTable = new Users();
$subsetsTable = new Subsets();
$sStickerNotificationsTable = new SubsetPlateStickerNotifications();
$sStickerAttachmentsTable = new SubsetPlateStickerAttachments();

if (isset($_REQUEST['addAttachment'])) {
    $newAttachment = array();
    $newAttachment['subset_id'] = $_REQUEST['subset_id'];
    $newAttachment['name_uploaded'] = $_REQUEST['name_uploaded'];
    $newAttachment['name_saved'] = $_REQUEST['name_saved'];
    $newAttachment['created_by_user_id'] = $_REQUEST['created_by_user_id'];
    $sStickerAttachmentsTable->insert($newAttachment);
} else if (isset($_REQUEST['addNotification'])) {
    $newNotification = json_decode($_REQUEST['addNotification'], true);
    $newNotificationAdd = array();
    $newNotificationAdd['subset_id'] = $newNotification['subset_id'];
    $newNotificationAdd['hours'] = $newNotification['hours'];
    $newNotificationAdd['note'] = $newNotification['note'];
    $newNotificationAdd['created_by_user_id'] = $newNotification['created_by_user_id'];
    $sStickerNotificationsTable->insert($newNotificationAdd);

    $attachments = array();
    foreach ($newNotification['attachments'] as $attachmentId) {
        $attachment = $sStickerAttachmentsTable->fetchById($attachmentId);
        if ($attachment) {
            $attachments[$attachmentId] = $attachment;
        }
    }

    $users = array();
    foreach ($newNotification['users'] as $userId) {
        if (is_numeric($userId)) {
            $user = $usersTable->fetchById($userId);
            if ($user) {
                $users[$userId] = $user;
            }
        } else {
            $user = $usersTable->fetchByEmail($userId);
            if ($user) {
                $users[$user->id] = $user;
            } else {
                $users[$userId] = $userId;
            }
        }
    }

    $userCreating = $usersTable->fetchById($newNotificationAdd['created_by_user_id']);
    $subset = $subsetsTable->fetchById($newNotificationAdd['subset_id']);
    $project = $subset->getComponent()->getProject();

    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);
    $mail = new Zend_Mail();

    $message = "<html><head></head><body>";
    $message .= "<b><u>Printing Plate Stickers - {$project['code']}::{$subset['name']}</u></b> <br/><br/>\n\n";
    $message .= "The printing plate stickers can be downloaded below. This notification was sent by {$userCreating->getFirstInitialLastName()}. <br/><br/>\n\n";

    if (!empty($newNotificationAdd['note'])) {
        $message .= "Operator Note: {$newNotificationAdd['note']} <br/><br/>\n\n";
    }

    foreach ($attachments as $attachmentSend) {
        $message .= "{$attachmentSend->getCreatedDisplay()} -
            {$attachmentSend->findParentRow('Users')->getFirstInitialLastName()} -
            <a target='_blank' href='{$attachmentSend->getFileDownloadHREF()}'>{$attachmentSend->name_uploaded}</a> <br/>\n";
    }

    $message .= "</body></html>";

    if (TCF_APP_ENV == 'PROD') {
        foreach ($users as $userSend) {
            if (is_string($userSend)) {
                $mail->addTo($userSend, $userSend);
            } else {
                $mail->addTo($userSend['email'], $userSend['first_name'] . ' ' . $userSend['last_name']);
            }
        }
    } else {
        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
    }

    $mail->setFrom("noreply@rex3.com", "TCF");
    $mail->setSubject("Printing Plate Stickers - {$project['code']}::{$subset['name']}");

    $mail->setBodyHtml($message);

    try {
        $mail->send();
    } catch (Exception $e) {
        error_log($e);
        $notT = new Notifications();
        $notT->createFromZendMail($mail);
    }
}
