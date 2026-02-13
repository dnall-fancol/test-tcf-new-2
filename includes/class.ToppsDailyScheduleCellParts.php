<?php

require_once('class.ToppsDailyScheduleCellPart.php');

class ToppsDailyScheduleCellParts extends TableBaseAbstract
{
    protected $_name = 'topps_daily_schedule_cell_parts';
    protected $_rowClass = 'ToppsDailyScheduleCellPart';

    /**
     * @param $id
     * @return ToppsDailyScheduleCellPart
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByCellId($cell_id, $is_hidden = 0, $is_system = null)
    {
        $sel = $this->select()
                    ->where('cell_id = ?', $cell_id);

        if($is_hidden !== null)
        {
            $sel->where('is_hidden = ?', $is_hidden);
        }

        if($is_system !== null)
        {
            $sel->where('is_system = ?', $is_system);
        }

        return $this->fetchAll($sel);
    }

    public function insert($arr) {
        $res = parent::insert($arr);
        $cellsT = new ToppsDailyScheduleCells();
        $cell = $cellsT->fetchById($arr['cell_id']);
        $cell->generate_html();
        return $res;
    }
}
