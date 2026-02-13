<?php
require_once('class.DataRepositorySet.php');

class DataRepositorySets extends Zend_DB_Table_Abstract {
    protected $_name = 'data_repository_sets';
    protected $_rowClass = 'DataRepositorySet';

    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
