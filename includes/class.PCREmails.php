<?php

require_once('class.PCREmail.php');

class PCREmails extends TableBaseAbstract
{
    protected $_name = 'pcr_emails';
    protected $_rowClass = 'PCREmail';

    /**
     * @param int $id
     * @return PCREmail|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return PCREmail|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
