<?php

require_once('class.CumulusAssetRecord.php');
require_once('class.CumulusAssetRecordsLayout.php');

class CumulusAssetRecords extends Zend_Db_Table_Abstract
{
    protected $_name = 'cudbm_assetrecords';
	protected $_rowClass = 'CumulusAssetRecord';
	protected $_myDBName = '';
	protected $_myConfig = '';

	// CumulusDbType Enum
	public $db_type = null;

	public function __construct($dbname, $config = array())
	{
		$this->_name = $dbname . '.' . $this->_name;
		$this->_myDBName = $dbname;
		$this->_myConfig = $config;

		$this->db_type = (stripos($dbname, 'archive') === false)
							? CumulusDbType::Production : CumulusDbType::Archive;

		parent::__construct($config);
	}

    public function getDBName() {
        return $this->_myDBName;
    }

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('RECORD_ID = ?', $id));
	}

	public function fetchByImageName($imageName)
	{
		if (!strlen($imageName))
		{
			throw new Exception('Missing parameter: $imageName');
		}

		$select = $this->select()->where($this->getColumnName('AssetName') . ' LIKE ?', $imageName . '%');

		return $this->fetchRow($select);
	}

	public function fetchActiveImageByName($imageName)
	{
		if (!strlen($imageName))
		{
			throw new Exception('Missing parameter: $imageName');
		}
		$select = $this->select()->where($this->getColumnName('Active'))
								 ->where($this->getColumnName('AssetName') . ' LIKE ?', $imageName . '%');

		return $this->fetchRow($select);
	}

	public function fetchByOriginal($imageName)
	{
		if (!strlen($imageName))
		{
			throw new Exception('Missing parameter: $imageName');
		}

		$select = $this->select()->where($this->getColumnName('originals'))
								 ->where($this->getColumnName('NameNoExt') . ' = ?', $imageName );
							//		 SELECT *
							//			FROM `cudbm_assetrecords`
							///			WHERE `FID_47656e30` = 1
							//			and `FID_47656e49` = '10AGBB_0053F1'
							//			LIMIT 0 , 30




		return $this->fetchRow($select);
	}

	public function getColumnName($layoutName)
	{
		static $columnNames = array();

		if (!isset($columnNames[$this->_myDBName][$layoutName]))
		{
			$tLayout = new CumulusAssetRecordsLayout($this->_myDBName, $this->_myConfig);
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

abstract class CumulusDbType {
    const Archive = 0;
    const Production = 1;
}

?>