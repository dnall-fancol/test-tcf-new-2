<?php
/**
 * @property int $id
 * @property int $template_id
 * @property string $name
 * @property string $created_at
 */
class ProjectScheduleTemplatePhase extends Zend_Db_Table_Row_Abstract {
    private $_template = null;

    private $_categories = null;

    /**
     * @return ProjectScheduleTemplate
     */
    public function fetchTemplate() {
        if($this->_template === null) {
            $templatesT = new ProjectScheduleTemplates();
            $this->_template = $templatesT->fetchById($this->template_id);
        }

        return $this->_template;
    }

    /**
     * @return ProjectScheduleTemplateCategory[]
     */
    public function fetchAllCategories() {
        if($this->_categories === null) {
            $categoriesT = new ProjectScheduleTemplateCategories();
            $this->_categories = $categoriesT->fetchAllByTemplatePhaseId($this->id);
        }

        return $this->_categories;
    }

    public function getName() {
        return $this->name;
    }

    /**
     * @param string|null|array $order
     * @return ProjectScheduleTemplateCategory[]
     */
    public function findCategories($order = null) {
        $categoriesT = new ProjectScheduleTemplateCategories();
        return $categoriesT->fetchAllByTemplatePhaseId($this->id, $order);
    }

    public function delete() {
        $this->_categories = null;

        foreach($this->fetchAllCategories() as $category) {
            $category->delete();
        }

        parent::delete();
    }
}
