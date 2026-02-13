<?php
require_once('class.SubsetDesignerFlagType.php');

class SubsetDesignerFlagTypes extends TableBaseAbstract
{
    protected $_name = 'subset_designer_flag_types';
    protected $_rowClass = 'SubsetDesignerFlagType';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
