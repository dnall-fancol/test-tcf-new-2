<?php
require_once('class.VariableType.php');

class VariableTypes extends TableBaseAbstract
{
    protected $_name = 'variable_types';
	protected $_rowClass = 'VariableType';

    private static $fetchByIdMemoryCache = array();

    public function fetchById($id, $useMemoryCache = false)
    {
        $id = (int)$id;

        if ($useMemoryCache && array_key_exists($id, self::$fetchByIdMemoryCache)) {
            return self::$fetchByIdMemoryCache[$id];
        }

        $row = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useMemoryCache) {
            self::$fetchByIdMemoryCache[$id] = $row;
        }

        return $row;
    }

    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

	public function fetchAllVariableTypes()
	{
		return $this->fetchAll($this->select());
	}
}
