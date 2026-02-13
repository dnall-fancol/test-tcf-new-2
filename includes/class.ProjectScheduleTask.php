<?php
/**
 * @property int $id
 * @property int $category_id
 * @property string $name
 * @property int $is_critical
 * @property int $is_milestone
 * @property int $is_satisfied
 * @property int $duration_days
 * @property string $start_date
 * @property string $end_date
 * @property string $notes
 * @property string $created_at
 * @property string $description
 * @property string $satisfied_at
 * @property string $resource
 * @property string $start_date_override
 * @property string $end_date_override
 */
class ProjectScheduleTask extends Zend_Db_Table_Row_Abstract {
    private $_category = null;
    private $_predecessors = null;

    private $_ancestors = null;

    /**
     * @return ProjectScheduleCategory
     */
    public function fetchCategory() {
        if($this->_category === null) {
            $categoriesT = new ProjectScheduleCategories();
            $this->_category = $categoriesT->fetchById($this->category_id);
        }

        return $this->_category;
    }

    public function getStartDateDisplay() {
        if(PSDate::exists($this->start_date_override)) {
            return $this->start_date_override;
        }
        return $this->start_date;
    }

    public function getEndDateDisplay() {
        if(PSDate::exists($this->end_date_override)) {
            return $this->end_date_override;
        }
        return $this->end_date;
    }

    public function isStartDateOverridden() {
        if(PSDate::exists($this->start_date_override)) {
            return true;
        }
        return false;
    }

    public function isEndDateOverridden() {
        if(PSDate::exists($this->end_date_override)) {
            return true;
        }
        return false;
    }

    /**
     * @param bool $cacheRes
     * @return ProjectScheduleTask[]
     */
    public function fetchPredecessors($cacheRes = true) {
        if($cacheRes === false) {
            $tasksT = new ProjectScheduleTasks();
            return $tasksT->fetchAllPredecessorsByTaskId($this->id);
        }
        if($this->_predecessors === null) {
            $tasksT = new ProjectScheduleTasks();
            $this->_predecessors = $tasksT->fetchAllPredecessorsByTaskId($this->id);
        }

        return $this->_predecessors;
    }

    /**
     * @param bool $cacheRes
     * @return ProjectScheduleTask[]
     */
    public function fetchAllAncestors($cacheRes = true) {
        if($cacheRes === false) {
            $tasksT = new ProjectScheduleTasks();
            return $tasksT->fetchAllByPredecessorId($this->id);
        }
        if($this->_ancestors === null) {
            $tasksT = new ProjectScheduleTasks();
            $this->_ancestors = $tasksT->fetchAllByPredecessorId($this->id);
        }

        return $this->_ancestors;
    }

    public function fetchPredecessorNameDisplay() {
        if(count($this->fetchPredecessors())) {
            $predNames = array();
            foreach($this->fetchPredecessors() as $pred) {
                $predNames[] = $pred->getName();
            }
            $predName = implode(' | ', $predNames);
        } else {
            $predName = '';
        }
        return $predName;
    }

    public static $resourceTypes = array(
        'production_coordinator' => 'Rex Coordinator',
        'production_coordinator_topps' => 'Topps Coordinator',
        'brand_manager' => 'Brand Manager',
        'assistant_brand_manager' => 'ABM',
        'art_director' => 'Art Director',
        'lead_designer' => 'Designer',
        'designer' => 'Designer',
        'subject_list_editor' => 'SL Editor',
        'associate_project_manager' => 'Associate Project Manager',
        'mastered_by' => 'Design Master Creator',
        'production_assistant' => 'Production Assistant'
    );

    public function isResourceTypeUser() {
        if(!empty($this->resource) && is_numeric($this->resource) && $userId = intval($this->resource)) {
            return true;
        }

        return false;
    }

    /**
     * @return null|User
     */
    public function fetchResourceUser() {
        if(empty($this->resource)) return null;

        if($this->isResourceTypeUser()) {
            $userT = new Users();
            if($user = $userT->fetchById($this->resource)) {
                return $user;
            }
        } else if(isset(ProjectScheduleTask::$resourceTypes[$this->resource])) {
            $project = $this->fetchCategory()->fetchPhase()->fetchProjectSchedule()->fetchProject();
            $userT = new Users();
            if(!empty($project[$this->resource]) && $user = $userT->fetchById($project[$this->resource])) {
                return $user;
            }
        }

        return null;
    }

    public function fetchResourceDisplay() {
        if(empty($this->resource)) return '';

        if($this->isResourceTypeUser()) {
            $userT = new Users();
            if($user = $userT->fetchById($this->resource)) {
                return $user->getFirstInitialLastName();
            }
        } else if(isset(ProjectScheduleTask::$resourceTypes[$this->resource])) {
            $display = ProjectScheduleTask::$resourceTypes[$this->resource];
            if($user = $this->fetchResourceUser()) {
                $display .= ': '.$user->getFirstInitialLastName();
            }
            return $display;
        }

        return '';
    }

    public function getName() {
        return $this->name;
    }

    public function getDurationDays() {
        return $this->duration_days;
    }

    protected $_isStreetDate = null;

    public function isStreetDate() {
        if($this->_isStreetDate !== null) return $this->_isStreetDate;
        if(count($this->fetchAllAncestors()) === 0) {
            $this->_isStreetDate = true;
        } else {
            $this->_isStreetDate = false;
        }
        return $this->_isStreetDate;
    }

    protected $_isStartingTask = null;

    public function isStartingTask() {
        if($this->_isStartingTask !== null) return $this->_isStartingTask;
        $predecessorsT = new ProjectScheduleTaskPredecessors();

        if(!count($predecessorsT->fetchAllByTaskId($this->id))) {
            $this->_isStartingTask = true;
        } else {
            $this->_isStartingTask = false;
        }

        return $this->_isStartingTask;
    }

    public function hasDates() {
        if(PSDate::exists($this->start_date) && PSDate::exists($this->end_date)) {
            return true;
        }
        return false;
    }

    public function hasDescription() {
        if(!empty($this->description)) {
            return true;
        }
        return false;
    }

    public function emptyDates($save = true) {
        $this->start_date = '0000-00-00 00:00:00';
        $this->end_date = '0000-00-00 00:00:00';

        if($save) {
            $this->save();
        }
    }

    public function getBreadcrumb() {
        $category = $this->fetchCategory();
        $phase = $category->fetchPhase();

        $bc = $phase->name."<br/>";

        $allCategories = array();

        do {
            $allCategories[] = $category;
            $category = $category->fetchParent();
        } while($category);

        foreach(array_reverse($allCategories) as $category_) {
            $bc .= $category_->name."<br/>";
        }

        $bc .= $this->name;

        return $bc;
    }

    public function setStartDateByDurationAndEndDate($save = true) {
        if(!PSDate::exists($this->end_date)) throw new Exception('No end date provided');
        $this->start_date = PSDate::calculateStartDateUsingEndAndDuration($this->end_date, $this->getDurationDays());

        if($save === true) {
            $this->save();
        }
    }

    public function isComplete() {
        if($this->is_satisfied) {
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

    public function delete() {
        $this->_ancestors = null;

        $predecessorsT = new ProjectScheduleTaskPredecessors();

        foreach($predecessorsT->fetchAllByTaskId($this->id) as $predecessor) {
            $predecessor->delete();
        }

        foreach($predecessorsT->fetchAllByPredecessorTaskId($this->id) as $predecessor) {
            $predecessor->delete();
        }

        parent::delete();
    }

    public function isCircularDependency() {
        $task = $this;

        while(count($task->fetchPredecessors())) {
            foreach($task->fetchPredecessors() as $task) {
                if($task->id === $this->id) {
                    return true;
                }
            }
        }

        return false;
    }
}
