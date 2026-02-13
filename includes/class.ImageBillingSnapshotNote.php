<?php
require_once('class.Users.php');

class ImageBillingSnapshotNote extends Zend_Db_Table_Row_Abstract {
    public $created_at_disp = '';
    public $user = null;

    protected static $usersClass = null;

    public function init() {
        if(self::$usersClass === null)
            self::$usersClass = new Users();

        $this->user = self::$usersClass->fetchById($this->user_id);
        $this->created_at_disp = date("m/d/Y g:iA", strtotime($this->created_at));
    }
}
