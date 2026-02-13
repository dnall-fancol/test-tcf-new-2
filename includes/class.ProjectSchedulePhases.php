<?php
require_once('class.ProjectSchedulePhase.php');
require_once('class.ProjectScheduleSchedules.php');
require_once('class.ProjectScheduleCategories.php');
require_once('../ProjectSchedule/helper-Date.php');

class ProjectSchedulePhases extends TableBaseAbstract {
    protected $_name = 'project_schedule_phases';
    protected $_rowClass = 'ProjectSchedulePhase';

    /**
     * @param int $id
     * @return ProjectSchedulePhase
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $projectScheduleId
     * @param null|string|array $order
     * @return ProjectSchedulePhase[]
     */
    public function fetchAllByProjectScheduleId($projectScheduleId, $order = null) {
        $sel = $this->select()->where('project_schedule_id = ?', $projectScheduleId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    public function getMaxSequence($phase) {
        $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_phases where project_schedule_id=".$phase['project_schedule_id']);
        $row = mysql_fetch_assoc($res);
        if($row && $row['highest_sequence']) {
            return $row['highest_sequence'];
        }
        return 0;
    }

    public function insert($arr) {
        $highestSequence = $this->getMaxSequence($arr);
        $arr['sequence'] = ++$highestSequence;
        return parent::insert($arr);
    }
}
