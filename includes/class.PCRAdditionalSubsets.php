<?php
require_once('class.PCRAdditionalSubset.php');

class PCRAdditionalSubsets extends TableBaseAbstract
{
	protected $_name = 'pcr_additional_subsets';
	protected $_rowClass = 'PCRAdditionalSubset';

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
