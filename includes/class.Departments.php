<?php

require_once("class.Department.php");

class Departments extends TableBaseAbstract
{
    protected $_name = 'departments';
    protected $_rowClass = 'Department';

    private static $idCache = array();

    /**
     * @param int $id
     * @return Department
     */
    public function fetchById($id, $useCache = false)
    {
        if ($useCache === true && array_key_exists($id, self::$idCache)) {
            return self::$idCache[$id];
        }

        $row = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache === true) {
            self::$idCache[$id] = $row;
        }

        return $row;
    }

    /**
     * @param string $name
     * @return Department
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    public function fetchAllDepartments($orderBy = null)
    {
        $sel = $this->select();
        if ($orderBy) $sel->order($orderBy);
        return $this->fetchAll($sel);
    }
}
