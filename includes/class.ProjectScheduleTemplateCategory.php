<?php
/**
 * @property int $id
 * @property int $template_phase_id
 * @property int|null $parent_id
 * @property string $name
 * @property int $is_milestone
 * @property string $created_at
 */
class ProjectScheduleTemplateCategory extends Zend_Db_Table_Row_Abstract {
    private $_templatePhase = null;
    private $_parent = null;

    private $_childCategories = null;
    private $_tasks = null;
    private $_phase = null;

    /**
     * @return ProjectScheduleTemplatePhase
     */
    public function fetchTemplatePhase() {
        if($this->_templatePhase === null) {
            $templatePhasesT = new ProjectScheduleTemplatePhases();
            $this->_templatePhase = $templatePhasesT->fetchById($this->template_phase_id);
        }

        return $this->_templatePhase;
    }

    /**
     * @return ProjectScheduleTemplateCategory|null
     */
    public function fetchParent() {
        if($this->_parent === null && $this->parent_id) {
            $templateCategoriesT = new ProjectScheduleTemplateCategories();
            $this->_parent = $templateCategoriesT->fetchById($this->parent_id);
        }

        return $this->_parent;
    }

    public function getName() {
        return $this->name;
    }

    /**
     * @return ProjectScheduleTemplatePhase
     */
    public function fetchPhase() {
        if($this->_phase === null) {
            $phasesT = new ProjectScheduleTemplatePhases();
            $this->_phase = $phasesT->fetchById($this->template_phase_id);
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
     * @return ProjectScheduleTemplateCategory[]
     */
    public function fetchAllChildCategories() {
        if($this->_childCategories === null) {
            $categoriesT = new ProjectScheduleTemplateCategories();
            $this->_childCategories = $categoriesT->fetchAllByParentId($this->id);
        }

        return $this->_childCategories;
    }

    /**
     * @param string|null|array $order
     * @return ProjectScheduleTemplateCategory[]
     */
    public function findChildCategories($order = null) {
        $categoriesT = new ProjectScheduleTemplateCategories();
        return $categoriesT->fetchAllByParentId($this->id, $order);
    }

    /**
     * @param string|null|array $order
     * @return ProjectScheduleTemplateTask[]
     */
    public function findTasks($order = null) {
        $tasksT = new ProjectScheduleTemplateTasks();
        return $tasksT->fetchAllByTemplateCategoryId($this->id, $order);
    }

    /**
     * @return ProjectScheduleTemplateTask[]
     */
    public function fetchAllTasks() {
        if($this->_tasks === null) {
            $tasksT = new ProjectScheduleTemplateTasks();
            $this->_tasks = $tasksT->fetchAllByTemplateCategoryId($this->id);
        }

        return $this->_tasks;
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
