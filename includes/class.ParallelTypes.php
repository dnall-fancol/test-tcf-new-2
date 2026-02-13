<?php
require_once('class.ParallelType.php');

class ParallelTypes extends TableBaseAbstract
{
    protected $_name = 'parallel_types';
    protected $_rowClass = 'ParallelType';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
