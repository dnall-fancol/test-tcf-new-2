<?php
require_once('class.ImpositionShipContact.php');

class ImpositionShipContacts extends TableBaseAbstract
{
    protected $_name = 'imposition_ship_contacts';
    protected $_rowClass = 'ImpositionShipContact';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByEmail($email)
    {
        return $this->fetchRow($this->select()->where('email = ?', $email));
    }

    public function find($email)
    {
        $sel = $this->select()->order(array('email'));
        if($email)
        {
            $sel->where('email LIKE ?', '%'.$email.'%');
        }
        return $this->fetchAll($sel);
    }
}
