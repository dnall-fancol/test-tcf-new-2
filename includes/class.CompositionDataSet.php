<?php

require_once('class.CompositionDataRecords.php');

class CompositionDataSet extends Zend_Db_Table_Row_Abstract
{
	public function getRecords()
	{
		$compositionDataRecords = new CompositionDataRecords();
		
		return $compositionDataRecords->fetchByDataSetId($this->id);
	}
}


?>