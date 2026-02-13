<?php
require_once('class.PCRLog.php');

class PCRLogs extends TableBaseAbstract
{
	protected $_name = 'pcr_logs';
	protected $_rowClass = 'PCRLog';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchAllByRequestId($request_id)
	{
		return $this->fetchAll($this->select()->where('request_id = ?', $request_id)->order('created_at'));
	}

	public function createLog($request_id, $created_by_user_id, $description) {
		return $this->insert(array(
			'request_id' => $request_id,
			'created_by_user_id' => $created_by_user_id,
			'description' => $description
		));
	}
}
