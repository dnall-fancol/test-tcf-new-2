<?php

require_once(PATH_APPLICATION_BASE . 'Notifications/includes/NotificationFetcherInterface.php');
require_once(PATH_APPLICATION_BASE . 'Notifications/includes/NotificationSenderInterface.php');
require_once('class.Notification.php');
require_once('class.NotificationTypes.php');
require_once('class.NotificationSerializedEmails.php');
require_once('class.NotificationAttempts.php');

class Notifications extends TableBaseAbstract
{
    protected $_name = 'notifications';
    protected $_rowClass = 'Notification';

    /**
     * @param int $id
     * @return Notification|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @return Notification[]
     */
    public function fetchAllForCronSend()
    {
        return $this->fetchAll($this->cronSendQueryBuild());
    }

    public function numNotificationsWaiting()
    {
        $info =  $this->fetchRow($this->cronSendQueryBuild(true));
        $num = 0;

        if ($info) {
            $num = $info['num_notifications'];
        }

        return $num;
    }

    public function cronSendQueryBuild($totalsOnly = false)
    {
        $q = $this->select()->setIntegrityCheck(false);

        if ($totalsOnly) {
            $q->from('notifications', array('num_notifications' => 'COUNT(*)'));
        } else {
            $q->from('notifications');
        }

        $q->join("notification_types", "notification_types.id = notifications.notification_type_id", array())
            ->where('notifications.completed_by_attempt_id IS NULL')
            ->where('notifications.cancelled_at IS NULL')
            ->where('notification_types.send_via_cron = 1');

        if (!$totalsOnly) {
            $q->order(array('notifications.last_send_attempt_at', 'notifications.created_at'));
        }

        return $q;
    }

    /**
     * @param Zend_Mail $mail
     * @return Notification|null
     */
    public function createFromZendMail(Zend_Mail $mail)
    {
        $notification = null;

        try {
            $serMail = serialize($mail);
            $notT = new Notifications();
            $notSerEmailsT = new NotificationSerializedEmails();
            $notTypeT = new NotificationTypes();
            $type = $notTypeT->fetchByName('Serialized Email');

            if (!$type) {
                throw new Exception('Serialized Email notification type not found.');
            }

            $notificationId = $notT->insert(array(
                'notification_type_id' => $type->id,
                'created_at' => date('Y-m-d H:i:s'),
            ));

            if (!$notificationId) {
                throw new Exception("Unable to create notification entry.");
            }

            $notificationEmailId = $notSerEmailsT->insert(array(
                'notification_id' => $notificationId,
                'created_at' => date('Y-m-d H:i:s'),
                'serialized_email' => $serMail,
            ));

            if (!$notificationEmailId) {
                throw new Exception("Unable to create notification serialized email entry.");
            }

            $notification = $notT->fetchById($notificationId);
        } catch (Exception $e) {
            echo $e->getMessage();
            echo $e->getTraceAsString();
            error_log('Unable to create a serialized email notification entry.');
            error_log($e);
        }

        return $notification;
    }
}
