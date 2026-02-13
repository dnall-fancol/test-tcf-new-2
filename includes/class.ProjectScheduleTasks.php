<?php
require_once('class.ProjectScheduleTask.php');
require_once('class.Users.php');
require_once('class.ProjectScheduleCategories.php');
require_once('class.ProjectScheduleTaskPredecessors.php');
require_once('../ProjectSchedule/helper-Date.php');

class ProjectScheduleTasks extends TableBaseAbstract {
    protected $_name = 'project_schedule_tasks';
    protected $_rowClass = 'ProjectScheduleTask';

    /**
     * @param int $id
     * @return ProjectScheduleTask
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $categoryId
     * @param string|null|array $order
     * @return ProjectScheduleTask[]
     */
    public function fetchAllByCategoryId($categoryId, $order = null) {
        $sel = $this->select()->where('category_id = ?', $categoryId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    /**
     * @param int $predecessorId
     * @return ProjectScheduleTask[]
     */
    public function fetchAllByPredecessorId($predecessorId) {
        return $this->fetchAll(
            $this->select()
                ->from(array('ttp' => 'project_schedule_task_predecessors'), array())
                ->join(array('tt' => 'project_schedule_tasks'), 'tt.id = ttp.task_id')
                ->where('ttp.predecessor_task_id = ?', $predecessorId)
        );
    }

    /**
     * @param int $taskId
     * @return ProjectScheduleTask[]
     */
    public function fetchAllPredecessorsByTaskId($taskId) {
        return $this->fetchAll(
            $this->select()
                ->from(array('ttp' => 'project_schedule_task_predecessors'), array())
                ->join(array('tt' => 'project_schedule_tasks'), 'tt.id = ttp.predecessor_task_id')
                ->where('ttp.task_id = ?', $taskId)
        );
    }

    public function setupSelectFromSchedule($scheduleId, $isCritical = null) {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('sched' => 'project_schedule_schedules'), array())
            ->join(array('phase' => 'project_schedule_phases'), 'sched.id = phase.project_schedule_id', array())
            ->join(array('cat' => 'project_schedule_categories'), 'phase.id = cat.phase_id', array())
            ->join(array('task' => 'project_schedule_tasks'), 'cat.id = task.category_id')
            ->where('sched.id = ?', $scheduleId);

        if($isCritical !== null) {
            $sel->where('task.is_critical = ?', $isCritical);
        }

        return $sel;
    }

    /**
     * @param int $scheduleId
     * @param int|null $isCritical
     * @param string|array $order
     * @return ProjectScheduleTask[]
     */
    public function fetchAllBySchedule($scheduleId, $isCritical = null, $order = 'task.name') {
        $s = $this->setupSelectFromSchedule($scheduleId, $isCritical)->order($order);
        return $this->fetchAll($s);
    }

    /**
     * @param int $scheduleId
     * @return ProjectScheduleTask
     */
    public function fetchFirstStartDateInSchedule($scheduleId) {
        $s = $this->setupSelectFromSchedule($scheduleId)
            ->order('task.start_date ASC')
            ->limit(1);

        return $this->fetchRow($s);
    }

    /**
     * @param int $scheduleId
     * @return ProjectScheduleTask
     */
    public function fetchLastEndDateInSchedule($scheduleId) {
        $s = $this->setupSelectFromSchedule($scheduleId)
            ->order('task.end_date DESC')
            ->limit(1);

        return $this->fetchRow($s);
    }

    /**
     * @param int $scheduleId
     * @return ProjectScheduleTask[]
     */
    public function fetchAllStreetDatesBySchedule($scheduleId) {
        $s = $this->setupSelectFromSchedule($scheduleId)
            ->where('task.id NOT IN (SELECT predecessor_task_id FROM project_schedule_task_predecessors)')
            ->order('task.name');

        return $this->fetchAll($s);
    }

    public function getMaxSequence($task) {
        $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_tasks where category_id=".$task['category_id']);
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
