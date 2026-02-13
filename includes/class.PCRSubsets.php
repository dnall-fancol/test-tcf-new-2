<?php
require_once('class.PCRSubset.php');

class PCRSubsets extends TableBaseAbstract
{
	protected $_name = 'pcr_subsets';
	protected $_rowClass = 'PCRSubset';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchAllByRequestId($request_id)
	{
		return $this->fetchAll($this->select()->where('request_id = ?', $request_id));
	}
}
