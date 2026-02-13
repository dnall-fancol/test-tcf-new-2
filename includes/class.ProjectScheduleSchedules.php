<?php
require_once('class.ProjectScheduleSchedule.php');
require_once('class.Projects.php');
require_once('class.ProjectSchedulePhases.php');
require_once('class.ProjectScheduleTasks.php');
require_once('../ProjectSchedule/helper-Date.php');
require_once('../ProjectSchedule/helper-CalculateSchedule.php');
require_once('../ProjectSchedule/helper-ScheduleHealthBar.php');

class ProjectScheduleSchedules extends TableBaseAbstract {
    protected $_name = 'project_schedule_schedules';
    protected $_rowClass = 'ProjectScheduleSchedule';

    /**
     * @param int $id
     * @return ProjectScheduleSchedule
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @return ProjectScheduleSchedule[]
     */
    public function fetchToUpdateCompletionPercent() {
        return $this->fetchAll(
            $this->select()
                ->where('calculated = 1')
                ->where("street_date != '0000-00-00'")
                ->where('street_date + interval 3 month >= CURDATE()')
                ->order(array('completion_percent_set_at ASC', 'last_recalculate_required_at DESC', 'is_being_recalculated ASC'))
        );
    }

    /**
     * @param int $projectId
     * @return ProjectScheduleSchedule[]
     */
    public function fetchAllByProjectId($projectId) {
        return $this->fetchAll($this->select()->where('project_id = ?', $projectId));
    }

    /**
     * @param int|null $projectId
     * @param string|array $order
     * @param int|null $limit
     * @return ProjectScheduleSchedule[]
     */
    public function find($projectId = null, $order = array('pr.code ASC', 'sched.created_at DESC'), $limit = null) {
        $s = $this->select()->setIntegrityCheck(false)
            ->from(array('sched' => 'project_schedule_schedules'))
            ->join(array('pr' => 'projects'), 'pr.id = sched.project_id', array());

        if($projectId !== null) {
            $s->where('pr.id = ?', $projectId);
        }

        if($order !== null) {
            $s->order($order);
        }

        if($limit !== null) {
            $s->limit($limit);
        }

        return $this->fetchAll($s);
    }
}
