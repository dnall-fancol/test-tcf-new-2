<?php
class SubsetDesignerFlag extends Zend_Db_Table_Row_Abstract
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

    public function getCreatedAt()
    {
        return date('m/d/y', strtotime($this->created_at));
    }
}
