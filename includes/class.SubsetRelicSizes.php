<?php
require_once('class.SubsetRelicSize.php');

class SubsetRelicSizes extends TableBaseAbstract {
    protected $_name = 'subset_relic_sizes';
    protected $_rowClass = 'SubsetRelicSize';

    /**
     * @param int $id
     * @return SubsetRelicSize
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param array $order
     * @return SubsetRelicSize[]
     */
    public function all($order = array('width', 'height')) {
        return $this->fetchAll($this->select()->order($order));
    }
}
