<?php
class SubsetDesigner extends Zend_Db_Table_Row_Abstract
{
    protected $user = null;

    protected static $usersT = null;

    public function getUser()
    {
        if($this->user !== null) return $this->user;
        if(!self::$usersT) self::$usersT = new Users();
        $this->user = self::$usersT->fetchById($this->user_id);
        return $this->user;
    }
}
