<?php

require_once('class.ToppsDailyScheduleCell.php');

class ToppsDailyScheduleCells extends TableBaseAbstract
{
    protected $_name = 'topps_daily_schedule_cells';
    protected $_rowClass = 'ToppsDailyScheduleCell';

    /**
     * @param int $id
     * @return ToppsDailyScheduleCell
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByRowId($row_id)
    {
        $sel = $this->select()
            ->from(array('cell' => 'topps_daily_schedule_cells'))
            ->join(array('cols' => 'topps_daily_schedule_columns'),
                'cell.column_id = cols.id',
                array())
            ->where('row_id = ?', $row_id)
            ->order('cols.table_column_order ASC');
        return $this->fetchAll($sel);
    }

    /**
     * @param int $row_id
     * @param int $column_id
     * @return ToppsDailyScheduleCell
     */
    public function fetchByRowIdAndColumnId($row_id, $column_id)
    {
        $sel = $this->select();
        $sel->where('row_id = ?', $row_id);
        $sel->where('column_id = ?', $column_id);
        return $this->fetchRow($sel);
    }

    public function fetchByProjectAndColumn($project_id, $column_id)
    {
        $sel = $this->select()
            ->from(array('pr' => 'projects'), array())
            ->join(array('row' => 'topps_daily_schedule_rows'), 'pr.id = row.project_id', array())
            ->join(array('cells' => 'topps_daily_schedule_cells'), 'row.id = cells.row_id')
            ->where('pr.id = ?', $project_id)
            ->where('cells.column_id = ?', $column_id);

        return $this->fetchAll($sel);
    }

    public function insert($arr)
    {
        $newId = parent::insert($arr);
        $newCell = $this->fetchById($newId);
        $newCell->generate_html();
        return $newId;
    }
}