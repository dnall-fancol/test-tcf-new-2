<?php
class PCRLog extends Zend_Db_Table_Row_Abstract
{
	private $_created_by = null;
	private $_request = null;

	public function created_by() {
		if($this->_created_by === null) {
			$usersT = new Users();
			$this->_created_by = $usersT->fetchById($this->created_by_user_id);
		}
		return $this->_created_by;
	}

	public function request() {
		if($this->_request === null) {
			$pcrRequestsT = new PCRRequests();
			$this->_request = $pcrRequestsT->fetchById($this->request_id);
		}
		return $this->_request;
	}
}
