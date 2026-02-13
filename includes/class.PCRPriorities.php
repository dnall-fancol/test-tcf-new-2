<?php
require_once('class.PCRPriority.php');

class PCRPriorities extends TableBaseAbstract
{
	protected $_name = 'pcr_priorities';
	protected $_rowClass = 'PCRPriority';

	/**
	 * @param int $id
	 *
	 * @return PCRPriority
	 */
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	/**
	 * @return PCRPriority[]
	 */
	public function fetchAll()
	{
		return parent::fetchAll($this->select()->order('name'));
	}

	public function getDefaultPriority()
	{
		return $this->fetchRow($this->select()->where('name = ?', 'Normal'));
	}
}
