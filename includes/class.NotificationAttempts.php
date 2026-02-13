<?php

require_once('class.NotificationAttempt.php');

class NotificationAttempts
    extends TableBaseAbstract
{
    protected $_name = 'notification_attempts';
    protected $_rowClass = 'NotificationAttempt';

    /**
     * @param int $id
     * @return NotificationAttempt|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $notificationId
     * @return NotificationAttempt|null
     */
    public function fetchAllByNotificationId($notificationId)
    {
        return $this->fetchAll($this->select()->where('notification_id = ?', $notificationId));
    }
}
