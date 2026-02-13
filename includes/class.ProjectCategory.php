<?php
class ProjectCategory extends Zend_Db_Table_Row_Abstract {
    private $_projectScheduleTemplates = null;

    /**
     * @return ProjectScheduleTemplate[]
     */
    public function fetchAllProjectScheduleTemplates() {
        if($this->_projectScheduleTemplates === null) {
            $pstT = new ProjectScheduleTemplates();
            $this->_projectScheduleTemplates = $pstT->fetchAllByProjectCategoryId($this->id);
        }

        return $this->_projectScheduleTemplates;
    }

    /**
     * @return ProjectCategory[]
     */
    public function getRelatedProjectCategories()
    {
        $categories = array();

        $categories[] = $this;
        $curCategory = $this;

        while($curCategory && $parentProjectCategory = $curCategory->getParentProjectCategory()) {
            if($parentProjectCategory) {
                $categories[] = $parentProjectCategory;
            }

            $curCategory = $parentProjectCategory;
        }

        return $categories;
    }

    /**
     * @return null|ProjectCategory
     */
    public function getParentProjectCategory()
    {
        if($this->parent_project_category_id) {
            $projectCategoriesT = new ProjectCategories();
            return $projectCategoriesT->fetchById($this->parent_project_category_id);
        } else {
            return null;
        }
    }

    /**
     * @return null|DesignMilestoneInterval
     */
    public function getDesignMilestoneInterval()
    {
        $dmiT = new DesignMilestoneIntervals();

        return $dmiT->fetchById($this->design_milestone_interval_id);
    }
}
