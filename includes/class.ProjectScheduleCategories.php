<?php
require_once('class.ProjectScheduleCategory.php');
require_once('class.ProjectSchedulePhases.php');
require_once('class.ProjectScheduleTasks.php');

class ProjectScheduleCategories extends TableBaseAbstract {
    protected $_name = 'project_schedule_categories';
    protected $_rowClass = 'ProjectScheduleCategory';

    /**
     * @param int $id
     * @return ProjectScheduleCategory
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $phaseId
     * @param string|null|array $order
     * @return ProjectScheduleCategory[]
     */
    public function fetchAllByPhaseId($phaseId, $order = null) {
        $sel = $this->select()->where('phase_id = ?', $phaseId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    /**
     * @param int $parentId
     * @param string|null|array $order
     * @return ProjectScheduleCategory[]
     */
    public function fetchAllByParentId($parentId, $order = null) {
        $sel = $this->select()->where('parent_id = ?', $parentId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    /**
     * @param int $scheduleId
     * @return ProjectScheduleCategory[]
     */
    public function fetchAllBySchedule($scheduleId) {
        $s = $this->select()->setIntegrityCheck(false)
            ->from(array('sched' => 'project_schedule_schedules'), array())
            ->join(array('phase' => 'project_schedule_phases'), 'sched.id = phase.project_schedule_id', array())
            ->join(array('cat' => 'project_schedule_categories'), 'phase.id = cat.phase_id')
            ->where('sched.id = ?', $scheduleId)
            ->order('cat.name');

        return $this->fetchAll($s);
    }

    /**
     * @param int $scheduleId
     * @return ProjectScheduleCategory[]
     */
    public function fetchAllBottomLevelBySchedule($scheduleId) {
        $s = $this->select()->setIntegrityCheck(false)
            ->from(array('sched' => 'project_schedule_schedules'), array())
            ->join(array('phase' => 'project_schedule_phases'), 'sched.id = phase.project_schedule_id', array())
            ->join(array('cat' => 'project_schedule_categories'), 'phase.id = cat.phase_id')
            ->where('sched.id = ?', $scheduleId)
            ->where('cat.id NOT IN (SELECT parent_id FROM project_schedule_categories WHERE parent_id IS NOT NULL)')
            ->order('cat.name');

        return $this->fetchAll($s);
    }

    public function getMaxSequence($category) {
        if(isset($category['parent_id']) && $category['parent_id']) {
            $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_categories where parent_id=".$category['parent_id']);
        } else {
            $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_categories where phase_id=".$category['phase_id']);
        }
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
