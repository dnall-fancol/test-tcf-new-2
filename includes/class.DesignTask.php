<?php

require_once('../Scheduling/function.finalApprovalEmail.php');
require_once('../Scheduling/function.droppedEngineeringEmail.php');
require_once('../Scheduling/function.engineeringMeetingCompleteEmail.php');
require_once('../Scheduling/function.designMasterApprovedUploadedEmail.php');

class DesignTask
{
    public $id;

    /**
     * @var Subset $subset
     */
    protected $subset;

    protected $estimated_col;
    protected $satisfied_col;
    protected $assign_to_project_roles;
    protected $assign_to_project_roles_only = false;
    protected $restrict_mark_completed_to_roles = array();

    public static $design_milestones = array(
        'design_R1_due_at' => array(
            'estimated_date' => 'design_R1_due_at',
            'actual_date' => 'design_R1_satisfied_at',
            'name' => 'Start On', // This was originally named Design R1
            'assign_to_project_roles' => array('art_director', 'lead_designer', 'designer'),
            'assign_to_project_roles_only' => false,
            'default_num_days' => 10,
        ),
        /*'design_R2_due_at' => array(
            'estimated_date' => 'design_R2_due_at',
            'actual_date' => 'design_R2_satisfied_at',
            'name' => 'Design R2',
            'assign_to_project_roles' => array('art_director', 'lead_designer', 'designer'),
            'assign_to_project_roles_only' => false,
            'default_num_days' => 10,
        ),*/
        'design_final_approval_due_at' => array(
            'estimated_date' => 'design_final_approval_due_at',
            'actual_date' => 'design_final_approval_satisfied_at',
            'name' => 'Design Final Approval',
            'assign_to_project_roles' => array('art_director', 'lead_designer', 'designer'),
            'assign_to_project_roles_only' => false,
            'restrict_mark_completed_to_roles' => array('art_director'),
            'default_num_days' => 5,
            'set_on_manage_page' => true,
        ),
        'design_licensor_due_at' => array(
            'estimated_date' => 'design_licensor_due_at',
            'actual_date' => 'design_licensor_satisfied_at',
            'name' => 'Design Licensor',
            'assign_to_project_roles' => array('lead_designer', 'art_director', 'designer'),
            'assign_to_project_roles_only' => false,
            'default_num_days' => 30,
        ),
        'design_dropped_for_eng_due_at' => array(
            'estimated_date' => 'design_dropped_for_eng_due_at',
            'actual_date' => 'design_dropped_for_eng_satisfied_at',
            'name' => 'Designs Handoff to Engineering',
            'assign_to_project_roles' => array('art_director', 'lead_designer', 'designer'),
            'assign_to_project_roles_only' => true,
            'restrict_mark_completed_to_roles' => array('art_director', 'lead_designer', 'designer'),
            'default_num_days' => 7,
            'set_on_manage_page' => true,
        ),
        'engineering_meeting_due_at' => array(
            'estimated_date' => 'engineering_meeting_due_at',
            'actual_date' => 'engineering_meeting_satisfied_at',
            'name' => 'Design Packets Complete', // This was originally named "Engineering Meeting"
            'assign_to_project_roles' => array('production_assistant'),
            'assign_to_project_roles_only' => true,
            'restrict_mark_completed_to_roles' => array('production_assistant'),
            'default_num_days' => 3,
            'set_on_manage_page' => false,
        ),
        'engineering_meeting_complete_due_at' => array(
            'estimated_date' => 'engineering_meeting_complete_due_at',
            'actual_date' => 'engineering_meeting_complete_satisfied_at',
            'name' => 'Engineering Meeting Complete',
            'assign_to_project_roles' => array('production_assistant', 'art_director', 'lead_designer', 'designer'),
            'assign_to_project_roles_only' => true,
            'restrict_mark_completed_to_roles' => array('art_director', 'production_assistant'),
            'default_num_days' => 7,
            'set_on_manage_page' => true,
        ),
        'design_dropped_for_mastering_due_at' => array(
            'estimated_date' => 'design_dropped_for_mastering_due_at',
            'actual_date' => 'design_dropped_for_mastering_satisfied_at',
            'name' => 'Actual Dropped for Mastering',
            'assign_to_project_roles' => array('production_assistant'),
            'assign_to_project_roles_only' => true,
            'restrict_mark_completed_to_roles' => array('production_assistant'),
            'default_num_days' => 7,
            'set_on_manage_page' => true,
        ),
        'design_master_approved_uploaded_due_at' => array(
            'estimated_date' => 'design_master_approved_uploaded_due_at',
            'actual_date' => 'design_master_approved_uploaded_satisfied_at',
            'name' => 'Design Master Approved and Uploaded',
            'assign_to_project_roles' => array('art_director', 'lead_designer', 'designer', 'production_assistant'),
            'assign_to_project_roles_only' => true,
            'restrict_mark_completed_to_roles' => array('art_director', 'lead_designer', 'designer', 'production_assistant'),
            'default_num_days' => 7,
            'set_on_manage_page' => true,
        ),
    );

    public static $prepress_manage_settings = array(
        'Design Master Upload' => array(
            'engineering_meeting_due_at' => array(
                'days' => 3,
            ),
            'design_dropped_for_mastering_due_at' => array(
                'days' => 7,
            ),
        ),
    );

    public function __construct($subset, $estimated_col)
    {
        if (!isset(self::$design_milestones[$estimated_col])) {
            throw new Exception('Design milestone does not exist.');
        }

        $this->subset = $subset;
        $this->estimated_col = $estimated_col;
        $this->satisfied_col = self::$design_milestones[$estimated_col]['actual_date'];
        $this->id = $this->subset->id . '_' . $this->estimated_col;

        if (isset(self::$design_milestones[$estimated_col]['assign_to_project_roles'])) {
            $this->assign_to_project_roles = self::$design_milestones[$estimated_col]['assign_to_project_roles'];

            if (isset(self::$design_milestones[$estimated_col]['assign_to_project_role_only'])) {
                $this->assign_to_project_roles_only = self::$design_milestones[$estimated_col]['assign_to_project_roles_only'];
            }
        }

        if (isset(self::$design_milestones[$estimated_col]['restrict_mark_completed_to_roles'])) {
            $this->restrict_mark_completed_to_roles = self::$design_milestones[$estimated_col]['restrict_mark_completed_to_roles'];
        }
    }

    public function can_mark_completed($user_id)
    {
        if ($this->user_can_mark_complete_any_role($user_id)) {
            return true;
        }

        if (count($this->restrict_mark_completed_to_roles)) {
            foreach ($this->restrict_mark_completed_to_roles as $project_role) {
                $project_role_user_id = self::get_project_role_user($this->get_subset()->id, $project_role);

                if ($user_id == $project_role_user_id) {
                    return true;
                }
            }
        } else {
            return true;
        }

        return false;
    }

    public function user_can_mark_complete_any_role($user_id)
    {
        $usersT = new Users();
        $user = $usersT->fetchById($user_id);

        if ($user) {
            $users = array('jazachowski');

            foreach ($users as $userName) {
                if ($user->username === $userName) {
                    return true;
                }
            }
        }

        return false;
    }

    public function get_estimated_col()
    {
        return $this->estimated_col;
    }

    public function is_satisfied()
    {
        if (self::date_is_set($this->subset->{$this->satisfied_col})) {
            return true;
        }

        return false;
    }

    public function is_estimated()
    {
        if (self::date_is_set($this->subset->{$this->estimated_col})) {
            return true;
        }

        return false;
    }

    public function satisfy_up_to_current($save = false)
    {
        foreach (self::$design_milestones as $design_milestone) {
            if ($this->get_name() === $design_milestone['name']) {
                break;
            }

            $ms = new DesignTask($this->subset, $design_milestone['estimated_date']);
            $ms->satisfy($save, true);
        }
    }

    public function satisfy($save = false, $triggeredByUpToCurrent = false)
    {
        if (!$this->is_satisfied()) {
            $this->subset->{$this->satisfied_col} = date('Y-m-d H:i:s');

            if ($save) {
                $this->subset->save();
            }

            if (!$triggeredByUpToCurrent) {
                $this->satisfy_up_to_current($save);
            }

            if ($this->estimated_col === 'design_dropped_for_mastering_due_at') {
                finalApprovalEmail($this->subset->getComponent()->getProject(), $this->subset);
            } else if ($this->estimated_col === 'design_dropped_for_eng_due_at') {
                // Design Packets Complete Date // engineering_meeting_due_at
                $engMeetingDueAtTask = new DesignTask($this->subset, 'engineering_meeting_due_at');

                droppedEngineeringEmail($this->subset->getComponent()->getProject(), $this->subset, $engMeetingDueAtTask->get_estimated_date('m/d/Y'));
            } else if ($this->estimated_col === 'engineering_meeting_complete_due_at') {
                engineeringMeetingCompleteEmail($this->subset->getComponent()->getProject(), $this->subset);
            } else if ($this->estimated_col === 'design_master_approved_uploaded_due_at') {
                designMasterApprovedUploadedEmail($this->subset->getComponent()->getProject(), $this->subset);
            }
        }
    }

    public function unsatisfy($save = false)
    {
        $this->subset->{$this->satisfied_col} = '0000-00-00 00:00:00';

        if ($save) {
            $this->subset->save();
        }
    }

    /**
     * @return Project
     */
    public function get_project()
    {
        return $this->get_subset()->getComponent()->getProject();
    }

    /**
     * @return Subset
     */
    public function get_subset()
    {
        return $this->subset;
    }

    public function get_name()
    {
        return self::$design_milestones[$this->estimated_col]['name'];
    }

    public function get_satisfied_date($format = 'n/j/y')
    {
        return self::formatDesignDateDisplay($this->subset->{$this->satisfied_col}, $format);
    }

    public function get_estimated_date($format = 'n/j/y')
    {
        return self::formatDesignDateDisplay($this->subset->{$this->estimated_col}, $format);
    }

    public function get_display_date_HTML()
    {
        if ($this->is_satisfied()) {
            return '<span class="achieved">' . self::formatDesignDateDisplay($this->subset->{$this->satisfied_col}) . '</span>';
        }

        if (self::date_is_set($this->subset->{$this->estimated_col})) {
            if (strtotime('now') > strtotime($this->subset->{$this->estimated_col})) {
                return '<span class="past_due">' . self::formatDesignDateDisplay($this->subset->{$this->estimated_col}) . '</span>';
            } else {
                return '<span class="default_text">' . self::formatDesignDateDisplay($this->subset->{$this->estimated_col}) . '</span>';
            }
        } else {
            return '<span></span>';
        }
    }

    /**
     * @param int|array $user_id
     * @return bool
     */
    public function is_assigned_to_user($user_id)
    {
        if (!is_array($user_id)) {
            $user_id = (array)$user_id;
        }

        foreach ($this->get_assigned_flat() as $assigned) {
            if (in_array($assigned->id, $user_id)) {
                return true;
            }
        }

        return false;
    }

    public function get_users_assigned_str()
    {
        $user_names = array();

        foreach ($this->get_assigned_flat() as $user) {
            if ($user->username !== 'not_assigned') {
                $user_names[] = $user->getFirstInitialLastName();
            }
        }

        return implode(', ', $user_names);
    }

    public function get_assigned_flat()
    {
        $assigned_users = array();
        $assigned_user_ids = array();

        if ($this->assign_to_project_roles
            && count($this->assign_to_project_roles)) {
            $usersT = new Users();

            foreach ($this->assign_to_project_roles as $assign_to_project_role) {
                $project_role_user_id = self::get_project_role_user($this->get_subset()->id, $assign_to_project_role);

                if ($project_role_user_id
                    && !in_array($project_role_user_id, $assigned_user_ids)
                    && $project_role_user = $usersT->fetchById($project_role_user_id, true)) {
                    $assigned_users[] = $project_role_user;
                    $assigned_user_ids[] = $project_role_user_id;
                }
            }
        }

        if (!$this->assign_to_project_roles_only) {
            $subset_panel_designers = $this->get_subset()->get_assigned_subset_panel_designers_flat();

            foreach ($subset_panel_designers as $subset_panel_designer) {
                if (!in_array($subset_panel_designer->id, $assigned_user_ids)) {
                    $assigned_users[] = $subset_panel_designer;
                    $assigned_user_ids[] = $subset_panel_designer->id;
                }
            }
        }

        return $assigned_users;
    }

    public static function get_project_role_user($subset_id, $project_role_name)
    {
        static $users = array();

        if (!isset($users[$subset_id][$project_role_name])) {
            $select = Zend_Registry::get('dbCardFactory')->select()
                ->from('projects', array($project_role_name))
                ->join('components', 'components.project_id = projects.id', array())
                ->join('subsets', 'subsets.component_id = components.id', array())
                ->where('subsets.id = ?', $subset_id);

            $stmt = Zend_Registry::get('dbCardFactory')->query($select);
            $project = $stmt->fetchAll();

            $users[$subset_id][$project_role_name] = @$project[0][$project_role_name];
        }

        return $users[$subset_id][$project_role_name];
    }

    /**
     * @param Subsets $subsetsT
     * @param int|array $user_id
     * @param bool|null $satisfied
     * @param int $project_id
     * @return DesignTask[]
     */
    public static function fetch_all_by_user($subsetsT, $user_id, $satisfied = null, $project_id = null)
    {
        if (!is_array($user_id)) {
            $user_id = (array)$user_id;
        }

        $sel = self::fetch_all_by_user_default_query($subsetsT, $user_id);

        if ($project_id !== null) {
            $sel->where('pr.id = ?', $project_id);
        }

        $est_where = array();

        foreach (self::$design_milestones as $design_milestone) {
            $est_where[] = 'su.' . $design_milestone['estimated_date'] . " != '0000-00-00 00:00:00'";
        }

        if (count($est_where)) {
            $sel->where('(' . implode(' OR ', $est_where) . ')');
        }

        if ($satisfied !== null) {
            $sat_wheres = array();
            if ($satisfied) {
                $operator = '!=';
            } else {
                $operator = '=';
            }
            foreach (self::$design_milestones as $design_milestone) {
                $sat_wheres[] = 'su.' . $design_milestone['actual_date'] . ' ' . $operator . " '0000-00-00 00:00:00'";
            }
            if (count($sat_wheres)) {
                $sel->where('(' . implode(' OR ', $sat_wheres) . ')');
            }
        }

        $subsets = $subsetsT->fetchAll($sel);
        $tasks = array();

        foreach ($subsets as $subset) {
            foreach (self::$design_milestones as $design_milestone) {
                $task = new DesignTask($subset, $design_milestone['estimated_date']);

                if (!$task->is_assigned_to_user($user_id)) {
                    continue;
                }

                if ($task->is_estimated()) {
                    if ($satisfied !== null) {
                        $task_is_satisfied = $task->is_satisfied();
                        if (($satisfied && $task_is_satisfied) || (!$satisfied && !$task_is_satisfied)) {
                            $tasks[] = $task;
                        }
                    } else {
                        $tasks[] = $task;
                    }
                }
            }
        }

        return $tasks;
    }

    public static function date_is_set($date)
    {
        return !(empty($date) || $date === '0000-00-00 00:00:00' || $date === '0000-00-00');
    }

    public static function formatDesignDateDisplay($date, $format = 'n/j/y')
    {
        if (!self::date_is_set($date)) {
            return '';
        }

        return date($format, strtotime($date));
    }

    public static function getTextColorClassForDate($dueAt, $satisfiedAt)
    {
        if (self::date_is_set($satisfiedAt)) {
            return 'design-task-completed';
        }

        $designTime = strtotime($dueAt);

        if ($designTime) {
            $currentTime = strtotime('now');

            if ($designTime < $currentTime) {
                return 'design-task-incomplete-late';
            } else {
                return 'design-task-incomplete-not-late';
            }
        }

        return '';
    }

    public static function fetch_all_by_user_default_query($subsetsT, $user_id = null)
    {
        if ($user_id && !is_array($user_id)) {
            $user_id = (array)$user_id;
        }

        $sel = $subsetsT->select()->setIntegrityCheck(false)
            ->from(array('su' => 'subsets'))
            ->join(array('co' => 'components'), 'su.component_id = co.id', array())
            ->join(array('pr' => 'projects'), 'co.project_id = pr.id', array())
            ->joinLeft(array('sp' => 'subset_panels'), 'sp.subset_id = su.id', array())
            ->joinLeft(array('spd' => 'subset_panel_designers'), 'spd.subset_panel_id = sp.id', array())
            ->where('(su.design_not_required = ?)', 0)
            ->where('pr.active')
            ->group('su.id')
            ->order(array('su.name ASC'));

        if (!empty($user_id)) {
            $sel->where('(pr.art_director IN (?) OR pr.lead_designer IN (?) OR pr.designer IN (?) OR spd.role_designer IN (?))', $user_id);
        }

        return $sel;
    }

    public function getVariance()
    {
        $estTime = strtotime($this->get_estimated_date());
        $actualTime = strtotime($this->get_satisfied_date());
        $datediff = $actualTime - $estTime;

        return floor($datediff / (60 * 60 * 24));
    }

    /**
     * @param array $designTaskInfo
     * @param string $colName
     * @param $start
     * @param $end
     * @param User|null $user
     * @return DesignTask[]
     */
    public static function fetchColDateBetween($designTaskInfo, $colName, $start, $end, $user)
    {
        $dtCol = $designTaskInfo[$colName];
        $subsetsT = new Subsets();
        $userId = null;
        if ($user) {
            $userId = $user->id;
        }

        $sel = self::fetch_all_by_user_default_query($subsetsT, $userId);

        $sel->where("su.{$dtCol} != '0000-00-00 00:00:00'")
            ->where("NOT pr.is_test_project")
            ->where("pr.active")
            ->where("NOT pr.shipped_product")
            ->where("DATE(su.{$dtCol}) >= ?", date('Y-m-d', strtotime($start)))
            ->where("DATE(su.{$dtCol}) <= ?", date('Y-m-d', strtotime($end)));

        $subsets = $subsetsT->fetchAll($sel);
        $designTasks = array();

        foreach ($subsets as $subset) {
            $designTask = new DesignTask($subset, $designTaskInfo['estimated_date']);
            $designTasks[] = $designTask;
        }

        return $designTasks;
    }

    /**
     * @param array $designTaskInfo
     * @param User|null $user
     * @return DesignTask[]
     */
    public static function fetchPastDue($designTaskInfo, $user)
    {
        $subsetsT = new Subsets();
        $userId = null;
        if ($user) {
            $userId = $user->id;
        }

        $sel = self::fetch_all_by_user_default_query($subsetsT, $userId);

        $sel->where("su.{$designTaskInfo['estimated_date']} != '0000-00-00 00:00:00'")
            ->where("NOT pr.is_test_project")
            ->where("pr.active")
            ->where("NOT pr.shipped_product")
            ->where("su.{$designTaskInfo['actual_date']} = '0000-00-00 00:00:00'")
            ->where("DATE(su.{$designTaskInfo['estimated_date']}) < ?", date('Y-m-d'));

        $subsets = $subsetsT->fetchAll($sel);
        $designTasks = array();

        foreach ($subsets as $subset) {
            $designTask = new DesignTask($subset, $designTaskInfo['estimated_date']);
            $designTasks[] = $designTask;
        }

        return $designTasks;
    }
}
