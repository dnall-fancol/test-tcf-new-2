<?php
require_once('class.SubsetType.php');

class SubsetTypes extends TableBaseAbstract {
    protected $_name = 'subset_types';
    protected $_rowClass = 'SubsetType';

    protected static $_fetchByIdCache = array();

    /**
     * @param int $id
     * @return SubsetType
     */
    public function fetchById($id, $useCache = false) {
        if ($useCache && array_key_exists($id, self::$_fetchByIdCache)) {
            return self::$_fetchByIdCache[$id];
        }

        $row = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache) {
            self::$_fetchByIdCache[$id] = $row;
        }

        return $row;
    }

    /**
     * @param array $order
     * @return SubsetType[]
     */
    public function all($order = array('name ASC')) {
        return $this->fetchAll($this->select()->order($order));
    }
}
