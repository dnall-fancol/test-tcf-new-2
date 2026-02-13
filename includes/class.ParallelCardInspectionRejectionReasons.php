<?php
require_once('class.ParallelCardInspectionRejectionReason.php');

class ParallelCardInspectionRejectionReasons extends TableBaseAbstract
{
    protected $_name = 'parallel_card_inspection_rejection_reasons';
    protected $_rowClass = 'ParallelCardInspectionRejectionReason';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchAllOrdered()
    {
        return $this->fetchAll(null, 'name ASC');
    }

    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
