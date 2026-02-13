<?php

require_once('class.ImpoDeliveryLocation.php');

class ImpoDeliveryLocations extends TableBaseAbstract
{
    protected $_name = 'impo_delivery_locations';
    protected $_rowClass = 'ImpoDeliveryLocation';

    private static $fetchByIdCache = array();

    /**
     * @param int $id
     * @param bool $useCache
     * @return ImpoDeliveryLocation|null
     */
    public function fetchById($id, $useCache = false)
    {
        if ($useCache && isset(self::$fetchByIdCache[$id])) {
            return self::$fetchByIdCache[$id];
        }

        $loc = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache) {
            self::$fetchByIdCache[$id] = $loc;
        }

        return $loc;
    }

    /**
     * @param string $name
     * @return ImpoDeliveryLocation
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    /**
     * @return ImpoDeliveryLocation[]
     */
    public function fetchAllImpoDeliveryLocations()
    {
        return $this->fetchAll($this->select()->order(array('name')));
    }
}
