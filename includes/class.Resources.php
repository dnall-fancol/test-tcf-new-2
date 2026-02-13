<?php

require_once('class.Resource.php');

class Resources extends TableBaseAbstract
{
    protected $_name = 'resources';
	protected $_rowClass = 'Resource';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	public function getResources()
	{
		return $this->fetchAll($this->select());	
	}
	public function insert(Array $data)
	{
		$data['id'] = parent::insert($data);
		return $data['id'];
	}
}

?>