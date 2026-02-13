<?php

require_once('class.CompositionMethod.php');

class CompositionMethods extends TableBaseAbstract
{
    protected $_name = 'composition_methods';
    protected $_rowClass = 'CompositionMethod';

    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}

?>