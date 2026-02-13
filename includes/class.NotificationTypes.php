<?php

require_once('class.NotificationType.php');

class NotificationTypes extends TableBaseAbstract
{
    protected $_name = 'notification_types';
    protected $_rowClass = 'NotificationType';

    /**
     * @param int $id
     * @return NotificationType|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return NotificationType|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
