<?php
require_once('class.ProjectScheduleTemplateTaskPredecessor.php');

class ProjectScheduleTemplateTaskPredecessors extends TableBaseAbstract {
    protected $_name = 'project_schedule_template_task_predecessors';
    protected $_rowClass = 'ProjectScheduleTemplateTaskPredecessor';

    /**
     * @param int $taskId
     * @param int $predecessorTaskId
     * @return ProjectScheduleTemplateTaskPredecessor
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
     * @return ProjectScheduleTemplateTaskPredecessor[]
     */
    public function fetchAllByTaskId($taskId) {
        return $this->fetchAll(
            $this->select()->where('task_id = ?', $taskId)
        );
    }

    /**
     * @param int $predecessorTaskId
     * @return ProjectScheduleTemplateTaskPredecessor[]
     */
    public function fetchAllByPredecessorTaskId($predecessorTaskId) {
        return $this->fetchAll(
            $this->select()->where('predecessor_task_id = ?', $predecessorTaskId)
        );
    }
}
