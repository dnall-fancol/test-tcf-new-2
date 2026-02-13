<?php

/**
 * @property int $id
 * @property int $notification_type_id
 * @property string $created_at
 * @property string $last_send_attempt_at
 * @property string $completed_by_attempt_id
 * @property string $cancelled_at
 */
class Notification extends Zend_Db_Table_Row_Abstract
{
    private $_notification_type;

    /**
     * @return NotificationType|null
     */
    public function notificationType()
    {
        if ($this->_notification_type === null) {
            $noTypesT = new NotificationTypes();
            $this->_notification_type = $noTypesT->fetchById($this->notification_type_id);
        }

        return $this->_notification_type;
    }

    public function send(NotificationAttempt $attempt)
    {
        $this->last_send_attempt_at = date('Y-m-d H:i:s');
        $notiType = $this->notificationType();
        $typeFetchClass = $notiType->fetch_class;

        if (!class_exists($typeFetchClass)) {
            throw new Exception("Unable to find fetch class for: {$this->id} {$notiType->name}");
        }

        /**
         * @var NotificationFetcherInterface $fetchT
         * @var NotificationSenderInterface $sender
         */
        $fetchT = new $typeFetchClass();
        $sender = $fetchT->fetchByNotificationId($this->id);

        if (!$sender
            || !$sender instanceof NotificationSenderInterface) {
            throw new Exception("Notification fetcher runner not found for notification: {$this->id} {$notiType->name}");
        }

        $sender->send();

        if ($notiType->auto_complete_after_send) {
            $this->completed_by_attempt_id = $attempt->id;
        }
    }
}
