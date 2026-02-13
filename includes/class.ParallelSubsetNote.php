<?php

class ParallelSubsetNote extends Zend_Db_Table_Row_Abstract
{
    public $created_by_user = null;
    public $created_time_display = '';
    public $created_display = '';

    public static $usersClass = null;

    public function init()
    {
        if(!self::$usersClass) self::$usersClass = new Users();
        $this->created_by_user = self::$usersClass->fetchById($this->created_by_user_id, true);
        $this->created_time_display = date(ParallelSubsetManager::DEFAULT_DATE_FORMAT, strtotime($this->created_time));
        $this->created_display = $this->created_by_user->username . ' ' . $this->created_time_display;
    }
}
