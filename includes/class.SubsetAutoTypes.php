<?php
require_once('class.SubsetAutoType.php');

class SubsetAutoTypes extends TableBaseAbstract {
    protected $_name = 'subset_auto_types';
    protected $_rowClass = 'SubsetAutoType';

    /**
     * @param int $id
     * @return SubsetAutoType
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param array $order
     * @return SubsetAutoType[]
     */
    public function all($order = array('name ASC')) {
        return $this->fetchAll($this->select()->order($order));
    }
}
