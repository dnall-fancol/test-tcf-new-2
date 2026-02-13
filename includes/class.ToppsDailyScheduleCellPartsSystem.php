<?php

require_once('class.ToppsDailyScheduleCellParts.php');
require_once('class.ToppsDailyScheduleCellPartSystem.php');

class ToppsDailyScheduleCellPartsSystem extends ToppsDailyScheduleCellParts
{
    protected $_rowClass = 'ToppsDailyScheduleCellPartSystem';

    public function fetchByCellId($cell_id, $is_hidden = 0, $showHiddenIfHiddenByUser = false)
    {
        $sel = $this->select();
        $sel->where('cell_id = ?', $cell_id);
        $sel->where('is_system = 1');
        if($is_hidden !== null) {
            if($is_hidden === 0 && $showHiddenIfHiddenByUser === true) {
                $sel->where("is_hidden = ? OR hidden_by_user_id <> 0", $is_hidden);
            } else {
                $sel->where('is_hidden = ?', $is_hidden);
            }
        }
        return $this->fetchAll($sel);
    }

    public function insert($data)
    {
        $data['is_system'] = 1;
        $data['is_user'] = 0;

        // each cell should only have 1 system cell part .. hide others
        foreach($this->fetchByCellId($data['cell_id']) as $cellPart) {
            $cellPart->is_hidden = 1;
            $cellPart->save();
        }

        return parent::insert($data);
    }
}
