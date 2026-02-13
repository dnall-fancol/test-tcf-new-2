<?php
/**
 * @property int $task_id
 * @property int $predecessor_task_id
 */
class ProjectScheduleTaskPredecessor extends Zend_Db_Table_Row_Abstract {
    private $_task = null;
    private $_predecessorTask = null;

    public function fetchTask() {
        if($this->_task !== null) return $this->_task;
        $tasksT = new ProjectScheduleTasks();
        $this->_task = $tasksT->fetchById($this->task_id);
        return $this->_task;
    }

    public function fetchPredecessorTask() {
        if($this->_predecessorTask !== null) return $this->_predecessorTask;
        $tasksT = new ProjectScheduleTasks();
        $this->_predecessorTask = $tasksT->fetchById($this->predecessor_task_id);
        return $this->_predecessorTask;
    }
}
