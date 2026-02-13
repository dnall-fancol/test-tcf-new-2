<?php


require_once('class.CropsterImageRecord.php');
require_once('class.CropsterImageRecordsLayout.php');

class CropsterImageRecords extends Zend_Db_Table_Abstract
{
    protected $_name = 'cudbm_assetrecords';
	protected $_rowClass = 'CropsterImageRecord';
	protected $_myDBName = '';
	protected $_myConfig = '';
	
	public function __construct($dbname, $config = array())
	{
		$this->_name = $dbname . '.' . $this->_name;
		$this->_myDBName = $dbname;
		$this->_myConfig = $config;
		
		parent::__construct($config);
	}

	public function fetchByImageName($imageName)
	{
		if (!strlen($imageName))
		{
			throw new Exception('Missing parameter: $imageName');
		}
		
		//strip extension
		$imageName = substr($imageName, 0, strrpos($imageName, '.'));
	
/*todo: change this select to use the project code once all images have it prepended*/	
		$select = $this->select()->where($this->getColumnName('AssetName') . ' LIKE ?', '%' . $imageName . '%')
								 ->order($this->getColumnName('HorizontalPixels') . ' DESC');
								 //->where($this->getColumnName('FilePath') . ' NOT LIKE ?', '%\\th');

		return $this->fetchRow($select);
	}
	
	public function fetchActiveImageByName($imageName)
	{
		if (!strlen($imageName))
		{
			throw new Exception('Missing parameter: $imageName');
		}
/*todo: change this select to use the project code once all images have it prepended*/	
		$select = $this->select()->where($this->getColumnName('Active'))
								 ->where($this->getColumnName('AssetName') . ' LIKE ?', '%' . $imageName . '%');
		
		return $this->fetchRow($select);
	}
	
	public function getColumnName($layoutName)
	{
		static $columnNames = array();
		
		if (!isset($columnNames[$this->_myDBName][$layoutName]))
		{
			$tLayout = new CropsterImageRecordsLayout($this->_myDBName, $this->_myConfig);
			$rLayout = $tLayout->fetchByName($layoutName); 

			if (!$rLayout)
			{
				throw new Exception('Layout record not found with name: ' . $layoutName);
			}
			
			$columnNames[$this->_myDBName][$layoutName] = $rLayout->DATA_TABLE_COL;
		}
		
		return $columnNames[$this->_myDBName][$layoutName];
	}
}

?>