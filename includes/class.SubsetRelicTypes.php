<?php
require_once('class.SubsetRelicType.php');

class SubsetRelicTypes extends TableBaseAbstract {
    protected $_name = 'subset_relic_types';
    protected $_rowClass = 'SubsetRelicType';

    /**
     * @param int $id
     * @return SubsetRelicType
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param array $order
     * @return SubsetRelicType[]
     */
    public function all($order = array('name ASC')) {
        return $this->fetchAll($this->select()->order($order));
    }
}
