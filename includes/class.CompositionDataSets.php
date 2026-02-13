<?php

require_once('class.CompositionDataSet.php');

class CompositionDataSets extends TableBaseAbstract
{
    protected $_name = 'composition_data_sets';
	protected $_rowClass = 'CompositionDataSet';


	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	
}

?>