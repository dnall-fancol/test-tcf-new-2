<?php

require_once('class.UserSession.php');

class UserSessions extends TableBaseAbstract
{
    protected $_name = 'user_sessions';
	protected $_rowClass = 'UserSession';
	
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
