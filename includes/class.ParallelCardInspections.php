<?php
require_once('class.ParallelCardInspection.php');

class ParallelCardInspections extends TableBaseAbstract
{
    protected $_name = 'parallel_card_inspections';
    protected $_rowClass = 'ParallelCardInspection';

    /**
     * @param $id
     * @return ParallelCardInspection
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByParallelCardId($parallel_card_id, $order = null)
    {
        if(!$order)
        {
            $order = 'id ASC';
        }
        return $this->fetchAll(
            $this->select()
                ->where('parallel_card_id = ?', $parallel_card_id)
                ->order($order)
        );
    }
}
