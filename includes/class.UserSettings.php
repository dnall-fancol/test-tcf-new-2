<?php

require_once('class.UserSetting.php');

class UserSettings extends TableBaseAbstract
{
    protected $_name = 'user_settings';
	protected $_rowClass = 'UserSetting';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
    
    public function fetchByUserId($userId)
	{
		return $this->fetchRow($this->select()->where('user_id = ?', $userId)
                                              ->order('id DESC'));
	}
    
    public function fetchAllByUserId($userId)
	{
		return $this->fetchAll($this->select()->where('user_id = ?', $userId)
                                              ->order('id DESC'));
	}
}
?>
