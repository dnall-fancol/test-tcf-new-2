<?php
require_once('class.Subsets.php');
require_once('class.SubsetDesignerFlag.php');
require_once('class.SubsetDesignerFlagTypes.php');

class SubsetDesignerFlags extends TableBaseAbstract
{
    protected $_name = 'subset_designer_flags';
    protected $_rowClass = 'SubsetDesignerFlag';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchBySubsetIdAndTypeIdLatest($subsetId, $typeId)
    {
        return $this->fetchRow($this->select()->where('subset_id = ?', $subsetId)->where('flag_type_id = ?', $typeId)->order(array('created_at DESC'))->limit(1));
    }
}
