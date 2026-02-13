<?php
/**
 * @property int $id
 * @property int $phase_id
 * @property int|null $parent_id
 * @property string $name
 * @property int $is_critical
 * @property int $is_milestone
 * @property int $duration_days
 * @property string $start_date
 * @property string $end_date
 * @property string $notes
 * @property string $created_at
 */
class ProjectScheduleCategory extends Zend_Db_Table_Row_Abstract {
    private $_phase = null;
    private $_parent = null;

    private $_childCategories = null;
    private $_tasks = null;

    /**
     * @return ProjectSchedulePhase
     */
    public function fetchPhase() {
        if($this->_phase === null) {
            $phasesT = new ProjectSchedulePhases();
            $this->_phase = $phasesT->fetchById($this->phase_id);
        }

        return $this->_phase;
    }

    /**
     * @return bool
     */
    public function isParent() {
        return (count($this->fetchAllChildCategories()) > 0) ? true : false;
    }

    /**
     * @return null|ProjectScheduleCategory
     */
    public function fetchParent() {
        if($this->_parent === null && $this->parent_id) {
            $categoriesT = new ProjectScheduleCategories();
            $this->_parent = $categoriesT->fetchById($this->parent_id);
        }

        return $this->_parent;
    }

    /**
     * @return ProjectScheduleCategory[]
     */
    public function fetchAllChildCategories() {
        if($this->_childCategories === null) {
            $categoriesT = new ProjectScheduleCategories();
            $this->_childCategories = $categoriesT->fetchAllByParentId($this->id);
        }

        return $this->_childCategories;
    }

    /**
     * @param string|null|array $order
     * @return ProjectScheduleCategory[]
     */
    public function findChildCategories($order = null) {
        $categoriesT = new ProjectScheduleCategories();
        return $categoriesT->fetchAllByParentId($this->id, $order);
    }

    /**
     * @return ProjectScheduleTask[]
     */
    public function fetchAllTasks() {
        if($this->_tasks === null) {
            $tasksT = new ProjectScheduleTasks();
            $this->_tasks = $tasksT->fetchAllByCategoryId($this->id);
        }

        return $this->_tasks;
    }

    /**
     * @param string|null|array $order
     * @return ProjectScheduleTask[]
     */
    public function findTasks($order = null) {
        $tasksT = new ProjectScheduleTasks();
        return $tasksT->fetchAllByCategoryId($this->id, $order);
    }

    public function isComplete() {
        if($this->isSatisfied()) {
            return true;
        }
        return false;
    }

    public function isPastDue() {
        if($this->isComplete()) return false;
        if(strtotime($this->end_date) < strtotime('now')) {
            return true;
        }
        return false;
    }

    public function getName() {
        return $this->name;
    }

    public function calculateDurationDaysFromDates($save = true) {
        if(!PSDate::exists($this->start_date) || !PSDate::exists($this->end_date)) {
            $this->duration_days = 0;
        }

        $this->duration_days = PSDate::calculateNumDaysBetweenDates($this->start_date, $this->end_date);

        if($save) {
            $this->save();
        }
    }

    public function isSatisfied() {
        foreach($this->fetchAllTasks() as $task) {
            if(!$task->is_satisfied) {
                return false;
            }
        }

        foreach($this->fetchAllChildCategories() as $category) {
            if(!$category->isSatisfied()) {
                return false;
            }
        }

        return true;
    }

    public function hasDates() {
        if(PSDate::exists($this->start_date) && PSDate::exists($this->end_date)) {
            return true;
        }
        return false;
    }

    public function isBottomLevel() {
        if(count($this->fetchAllChildCategories()) === 0) {
            return true;
        }
        return false;
    }

    public function emptyDatesAndDuration($save = true) {
        $this->start_date = '0000-00-00 00:00:00';
        $this->end_date = '0000-00-00 00:00:00';
        $this->duration_days = 0;

        if($save) {
            $this->save();
        }
    }

    public function delete() {
        $this->_childCategories = null;
        $this->_tasks = null;

        foreach($this->fetchAllChildCategories() as $childCategory) {
            $childCategory->delete();
        }

        foreach($this->fetchAllTasks() as $task) {
            $task->refresh();

            $task->delete();
        }

        parent::delete();
    }
}
