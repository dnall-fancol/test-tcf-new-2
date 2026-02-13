<?php

class CropsterImageRecordsLayout extends Zend_Db_Table_Abstract
{
    protected $_name = 'cudbm_lay_assetrecords';
	
	public function __construct($dbname, $config = array())
	{
		$this->_name = $dbname . '.' . $this->_name;
		
		parent::__construct($config);
	}

	public function fetchByName($name)
	{
		return $this->fetchRow($this->select()->where('NAME = ?', $name));
	}
}

?>