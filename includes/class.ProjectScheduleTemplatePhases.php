<?php
require_once('class.ProjectScheduleTemplatePhase.php');
require_once('class.ProjectScheduleTemplates.php');
require_once('class.ProjectScheduleTemplateCategories.php');

class ProjectScheduleTemplatePhases extends TableBaseAbstract {
    protected $_name = 'project_schedule_template_phases';
    protected $_rowClass = 'ProjectScheduleTemplatePhase';

    /**
     * @param int $id
     * @return ProjectScheduleTemplatePhase
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $templateId
     * @param string|null|array $order
     * @return ProjectScheduleTemplatePhase[]
     */
    public function fetchAllByTemplateId($templateId, $order = null) {
        $sel = $this->select()->where('template_id = ?', $templateId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    public function getMaxSequence($phase) {
        $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_template_phases where template_id=".$phase['template_id']);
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
