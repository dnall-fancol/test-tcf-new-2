<?php

require_once("class.Location.php");

class Locations extends TableBaseAbstract
{
    protected $_name = 'locations';
    protected $_rowClass = 'Location';

    private static $idCache = array();

    /**
     * @param int $id
     * @return Location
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
     * @return Location
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
