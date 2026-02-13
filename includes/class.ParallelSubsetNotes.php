<?php
require_once('class.ParallelSubsetNote.php');

class ParallelSubsetNotes extends TableBaseAbstract
{
    protected $_name = 'parallel_subset_notes';
    protected $_rowClass = 'ParallelSubsetNote';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByParallelSubsetId($parallel_subset_id, $is_hidden = 0)
    {
        $sel = $this->select()->where('parallel_subset_id = ?', $parallel_subset_id);
        if($is_hidden !== null)
        {
            $sel->where('is_hidden = ?', $is_hidden);
        }
        return $this->fetchAll($sel);
    }
}
