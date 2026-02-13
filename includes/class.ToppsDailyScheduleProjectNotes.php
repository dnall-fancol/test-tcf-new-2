<?php
require_once('class.ToppsDailyScheduleProjectNote.php');
require_once('class.Users.php');

class ToppsDailyScheduleProjectNotes extends TableBaseAbstract {
    protected $_name = 'topps_daily_schedule_project_notes';
    protected $_rowClass = 'ToppsDailyScheduleProjectNote';

    /**
     * @param int $id
     * @return ToppsDailyScheduleProjectNote
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $project_id
     * @param int $hidden
     * @return ToppsDailyScheduleProjectNote[]
     */
    public function find($project_id = null, $hidden = null) {
        $sel = $this->select();

        if($project_id !== null) {
            $sel->where('project_id = ?', $project_id);
        }

        if($hidden !== null) {
            $sel->where('hidden = ?', $hidden);
        }

        return $this->fetchAll($sel);
    }
}
