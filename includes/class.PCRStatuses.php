<?php
require_once('class.PCRStatus.php');

class PCRStatuses extends TableBaseAbstract
{
	protected $_name = 'pcr_statuses';
	protected $_rowClass = 'PCRStatus';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByName($name)
	{
		return $this->fetchRow($this->select()->where('name = ?', $name));
	}

	public function fetchAll()
	{
		return parent::fetchAll($this->select()->order('name'));
	}
}
