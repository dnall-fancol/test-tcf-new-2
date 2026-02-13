<?php
/**
 * @property int $task_id
 * @property int $predecessor_task_id
 */
class ProjectScheduleTemplateTaskPredecessor extends Zend_Db_Table_Row_Abstract {
    private $_task = null;
    private $_predecessorTask = null;

    public function fetchTask() {
        if($this->_task !== null) return $this->_task;
        $templateTasksT = new ProjectScheduleTemplateTasks();
        $this->_task = $templateTasksT->fetchById($this->task_id);
        return $this->_task;
    }

    public function fetchPredecessorTask() {
        if($this->_predecessorTask !== null) return $this->_predecessorTask;
        $templateTasksT = new ProjectScheduleTemplateTasks();
        $this->_predecessorTask = $templateTasksT->fetchById($this->predecessor_task_id);
        return $this->_predecessorTask;
    }
}
