<?php
require_once('class.Subsets.php');
require_once('class.SubsetDesigner.php');

class SubsetDesigners extends TableBaseAbstract
{
    protected $_name = 'subset_designers';
    protected $_rowClass = 'SubsetDesigner';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchBySubsetId($subsetId)
    {
        return $this->fetchAll($this->select()->where('subset_id = ?', $subsetId));
    }

    public function fetchBySubsetIdAndUserId($subsetId, $userId)
    {
        return $this->fetchRow($this->select()->where('subset_id = ?', $subsetId)->where('user_id = ?', $userId));
    }
}
