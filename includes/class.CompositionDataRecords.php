<?php

require_once('class.CompositionDataRecord.php');

class CompositionDataRecords extends TableBaseAbstract
{
    protected $_name = 'composition_data_records';
	protected $_rowClass = 'CompositionDataRecord';


	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('Card_ID = ?', $id));
	}
	
	public function fetchByDataSetId($dataSetId)
	{
		return $this->fetchAll($this->select()->where('Data_Set_ID = ?', $dataSetId));
	}
	
	public function getTextCols()
	{
		$cols = array();
		$info = $this->info();
		foreach ($info['metadata'] as $colName => $col)
		{
			if ($col['DATA_TYPE'] == 'text')
			{
				$cols[$colName] = $col;
			}
		}
		
		return $cols;
	}
	
	public function getCols()
	{
		$cols = array();
		$info = $this->info();
		foreach ($info['metadata'] as $colName => $col)
		{
			$cols[$colName] = $col;
		}
		
		return $cols;
	}

}

?>