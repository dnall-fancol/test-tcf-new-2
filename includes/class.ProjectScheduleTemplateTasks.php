<?php
require_once('class.ProjectScheduleTemplateTask.php');
require_once('class.ProjectScheduleTemplateTaskPredecessors.php');
require_once('class.ProjectScheduleTemplateCategories.php');

class ProjectScheduleTemplateTasks extends TableBaseAbstract {
    protected $_name = 'project_schedule_template_tasks';
    protected $_rowClass = 'ProjectScheduleTemplateTask';

    /**
     * @param int $id
     * @return ProjectScheduleTemplateTask
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $templateCategoryId
     * @param string|null|array $order
     * @return ProjectScheduleTemplateTask[]
     */
    public function fetchAllByTemplateCategoryId($templateCategoryId, $order = null) {
        $sel = $this->select()->where('template_category_id = ?', $templateCategoryId);
        if($order) {
            $sel->order($order);
        }
        return $this->fetchAll($sel);
    }

    /**
     * @param int $predecessorId
     * @return ProjectScheduleTemplateTask[]
     */
    public function fetchAllByPredecessorId($predecessorId) {
        return $this->fetchAll(
            $this->select()
                ->from(array('ttp' => 'project_schedule_template_task_predecessors'), array())
                ->join(array('tt' => 'project_schedule_template_tasks'), 'tt.id = ttp.task_id')
                ->where('ttp.predecessor_task_id = ?', $predecessorId)
        );
    }

    /**
     * @param int $taskId
     * @return ProjectScheduleTemplateTask[]
     */
    public function fetchAllPredecessorsByTaskId($taskId) {
        return $this->fetchAll(
            $this->select()
                ->from(array('ttp' => 'project_schedule_template_task_predecessors'), array())
                ->join(array('tt' => 'project_schedule_template_tasks'), 'tt.id = ttp.predecessor_task_id')
                ->where('ttp.task_id = ?', $taskId)
        );
    }

    public function setupSelectFromTemplate($templateId) {
        return $this->select()->setIntegrityCheck(false)
            ->from(array('sched' => 'project_schedule_templates'), array())
            ->join(array('phase' => 'project_schedule_template_phases'), 'sched.id = phase.template_id', array())
            ->join(array('cat' => 'project_schedule_template_categories'), 'phase.id = cat.template_phase_id', array())
            ->join(array('task' => 'project_schedule_template_tasks'), 'cat.id = task.template_category_id')
            ->where('sched.id = ?', $templateId);
    }

    /**
     * @param int $templateId
     * @return ProjectScheduleTemplateTask[]
     */
    public function fetchAllByTemplate($templateId) {
        $s = $this->setupSelectFromTemplate($templateId)->order('task.name');
        return $this->fetchAll($s);
    }

    public function getMaxSequence($task) {
        $res = mysql_query("select max(sequence) as highest_sequence from project_schedule_template_tasks where template_category_id=".$task['template_category_id']);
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
