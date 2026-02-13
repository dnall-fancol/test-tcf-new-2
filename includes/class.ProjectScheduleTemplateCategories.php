<?php
require_once('class.ProjectScheduleTemplateCategory.php');
require_once('class.ProjectScheduleTemplatePhases.php');
require_once('class.ProjectScheduleTemplateTasks.php');

class ProjectScheduleTemplateCategories extends TableBaseAbstract {
    protected $_name = 'project_schedule_template_categories';
    protected $_rowClass = 'ProjectScheduleTemplateCategory';

    /**
     * @param int $id
     * @return ProjectScheduleTemplateCategory
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $templatePhaseId
     * @param string|null|array $order
     * @return ProjectScheduleTemplateCategory[]
     */
    public function fetchAllByTemplatePhaseId($templatePhaseId, $order = null) {
        $sel = $this->select()->where('template_phase_id = ?', $templatePhaseId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    /**
     * @param int $parentId
     * @param string|null|array $order
     * @return ProjectScheduleTemplateCategory[]
     */
    public function fetchAllByParentId($parentId, $order = null) {
        $sel = $this->select()->where('parent_id = ?', $parentId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    public function getMaxSequence($category) {
        if(isset($category['parent_id']) && $category['parent_id']) {
            $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_template_categories where parent_id=".$category['parent_id']);
        } else {
            $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_template_categories where template_phase_id=".$category['template_phase_id']);
        }
        $row = mysql_fetch_assoc($res);
        if($row && $row['highest_sequence']) {
            return $row['highest_sequence'];
        }
        return 0;
    }

    public function insert($arr, $calc_sequence = true) {
        if($calc_sequence) {
            $highestSequence = $this->getMaxSequence($arr);
            $arr['sequence'] = ++$highestSequence;
        }
        return parent::insert($arr);
    }
}
