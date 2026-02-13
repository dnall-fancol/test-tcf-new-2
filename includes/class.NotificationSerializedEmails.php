<?php

require_once('class.NotificationSerializedEmail.php');

class NotificationSerializedEmails
    extends TableBaseAbstract
    implements NotificationFetcherInterface
{
    protected $_name = 'notification_serialized_emails';
    protected $_rowClass = 'NotificationSerializedEmail';

    /**
     * @param int $id
     * @return NotificationSerializedEmail|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $notificationId
     * @return NotificationSerializedEmail
     */
    public function fetchByNotificationId($notificationId)
    {
        return $this->fetchRow($this->select()->where('notification_id = ?', $notificationId));
    }
}
