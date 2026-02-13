<?php
require_once('class.ProjectScheduleTemplate.php');
require_once('class.ProjectCategories.php');
require_once('class.ProjectScheduleTemplatePhases.php');

class ProjectScheduleTemplates extends TableBaseAbstract {
    protected $_name = 'project_schedule_templates';
    protected $_rowClass = 'ProjectScheduleTemplate';

    /**
     * @param int $id
     * @return ProjectScheduleTemplate
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $projectCategoryId
     * @return ProjectScheduleTemplate[]
     */
    public function fetchAllByProjectCategoryId($projectCategoryId) {
        return $this->fetchAll($this->select()->where('project_category_id = ?', $projectCategoryId));
    }

    /**
     * @param string|null $order
     * @param int|null $limit
     * @param int|null $isHobby
     * @param int|null $isChrome
     * @param int|null $isOnCard
     * @param string|null $projectSize
     * @return ProjectScheduleTemplate[]
     */
    public function find($order = null, $limit = null, $isHobby = null, $isChrome = null,
                         $isOnCard = null, $projectSize = null) {
        $s = $this->select();
        if($isHobby !== null) {
            $s->where('is_hobby = ?', $isHobby);
        }
        if($isChrome !== null) {
            $s->where('is_chrome = ?', $isChrome);
        }
        if($isOnCard !== null) {
            $s->where('is_on_card = ?', $isOnCard);
        }
        if($projectSize !== null) {
            $s->where('project_size = ?', $projectSize);
        }
        if($order !== null) {
            $s->order($order);
        }
        if($limit !== null) {
            $s->limit($limit);
        }
        return $this->fetchAll($s);
    }
}
