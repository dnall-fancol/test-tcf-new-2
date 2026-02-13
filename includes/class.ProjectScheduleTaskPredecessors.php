<?php
require_once('class.ProjectScheduleTaskPredecessor.php');

class ProjectScheduleTaskPredecessors extends TableBaseAbstract {
    protected $_name = 'project_schedule_task_predecessors';
    protected $_rowClass = 'ProjectScheduleTaskPredecessor';

    /**
     * @param int $taskId
     * @param int $predecessorTaskId
     * @return ProjectScheduleTaskPredecessor
     */
    public function fetchByTaskIdAndPredecessorTaskId($taskId, $predecessorTaskId) {
        return $this->fetchRow(
            $this->select()
                ->where('task_id = ?', $taskId)
                ->where('predecessor_task_id = ?', $predecessorTaskId)
        );
    }

    /**
     * @param int $taskId
     * @return ProjectScheduleTaskPredecessor[]
     */
    public function fetchAllByTaskId($taskId) {
        return $this->fetchAll(
            $this->select()->where('task_id = ?', $taskId)
        );
    }

    /**
     * @param int $predecessorTaskId
     * @return ProjectScheduleTaskPredecessor[]
     */
    public function fetchAllByPredecessorTaskId($predecessorTaskId) {
        return $this->fetchAll(
            $this->select()->where('predecessor_task_id = ?', $predecessorTaskId)
        );
    }
}
