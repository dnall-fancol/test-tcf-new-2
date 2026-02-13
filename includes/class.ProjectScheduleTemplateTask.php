<?php
/**
 * @property int $id
 * @property int $template_category_id
 * @property string $name
 * @property int $duration_days
 * @property int $is_milestone
 * @property string $created_at
 * @property string $description
 * @property string $resource
 */
class ProjectScheduleTemplateTask extends Zend_Db_Table_Row_Abstract {
    private $_templateCategory = null;
    private $_predecessors = null;

    private $_ancestors = null;

    /**
     * @return ProjectScheduleTemplateCategory
     */
    public function fetchTemplateCategory() {
        if($this->_templateCategory === null) {
            $templateCategoriesT = new ProjectScheduleTemplateCategories();
            $this->_templateCategory = $templateCategoriesT->fetchById($this->template_category_id);
        }

        return $this->_templateCategory;
    }

    public function getDurationDays() {
        return $this->duration_days;
    }

    /**
     * @return ProjectScheduleTemplateTask[]
     */
    public function fetchPredecessors() {
        if($this->_predecessors === null) {
            $templateTasksT = new ProjectScheduleTemplateTasks();
            $this->_predecessors = $templateTasksT->fetchAllPredecessorsByTaskId($this->id);
        }

        return $this->_predecessors;
    }

    public function hasDescription() {
        if(!empty($this->description)) {
            return true;
        }
        return false;
    }

    /**
     * @return bool
     */
    public function isPredecessor() {
        return (count($this->fetchAllAncestors()) > 0) ? true : false;
    }

    /**
     * @return ProjectScheduleTemplateTask[]
     */
    public function fetchAllAncestors() {
        if($this->_ancestors === null) {
            $tasksT = new ProjectScheduleTemplateTasks();
            $this->_ancestors = $tasksT->fetchAllByPredecessorId($this->id);
        }

        return $this->_ancestors;
    }

    public function getName() {
        return $this->name;
    }

    public function delete() {
        $this->_ancestors = null;

        $predecessorsT = new ProjectScheduleTemplateTaskPredecessors();

        foreach($predecessorsT->fetchAllByTaskId($this->id) as $predecessor) {
            $predecessor->delete();
        }

        foreach($predecessorsT->fetchAllByPredecessorTaskId($this->id) as $predecessor) {
            $predecessor->delete();
        }

        parent::delete();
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

    public function fetchResourceDisplay() {
        if(empty($this->resource)) return '';

        if($this->isResourceTypeUser()) {
            $userT = new Users();
            if($user = $userT->fetchById($this->resource)) {
                return $user->getFirstInitialLastName();
            }
        } else if(isset(ProjectScheduleTemplateTask::$resourceTypes[$this->resource])) {
            return ProjectScheduleTemplateTask::$resourceTypes[$this->resource];
        }

        return '';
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
