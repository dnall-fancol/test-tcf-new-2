<?php
require_once('class.Project.php');
require_once('class.Components.php');
require_once('class.ProjectDivisions.php');
require_once('class.ProjectScheduleSchedules.php');
require_once('class.DesignMilestoneIntervals.php');
require_once('class.ImpoDeliveryLocations.php');

class Projects extends HistoryTableAbstract
{
    protected $_name = 'projects';
    protected $_rowClass = 'Project';
    protected $_historyTable = '_his_projects';
    protected $_historyKey = 'project_id';
    protected $_dependentTables = array('ProjectContentDocuments');

    protected static $_fetchByIdCache = array();

    /**
     * @param int $id
     * @return Project
     */
    public function fetchById($id, $useCache = false)
    {
        try {
            $id = (int)$id;

            if ($useCache && array_key_exists($id, self::$_fetchByIdCache)) {
                return self::$_fetchByIdCache[$id];
            }

            $row = $this->fetchRow($this->select()->where('id = ?', $id));

            if ($useCache) {
                self::$_fetchByIdCache[$id] = $row;
            }

            return $row;
        } catch (Exception $e) {
            error_log($e->getTraceAsString());
            return null;
        }
    }

    /**
     * @param string $code
     * @return Project
     */
    public function fetchByCode($code)
    {
        return $this->fetchRow($this->select()->where('code = ?', $code));
    }

    public function fetchSpecificProjectsById($idArr)
    {
        return $this->fetchAll($this->select()->where('id IN (?)', $idArr));
    }

    public function fetchActive($orderBy = null, $include_shipped = true, $projectDivisionId = null, $excludeTestProjects = false)
    {
        $sel = $this->select()->where('active = 1');
        if (!$include_shipped) $sel->where('shipped_product = 0');
        if ($projectDivisionId) $sel->where('project_division_id = ?', $projectDivisionId);
        if ($excludeTestProjects) $sel->where('is_test_project = 0');
        if ($orderBy) $sel->order($orderBy);
        return $this->fetchAll($sel);
    }

    public function fetchAllProjects($orderBy = null)
    {
        $sel = $this->select();
        if ($orderBy) $sel->order($orderBy);
        return $this->fetchAll($sel);
    }

    public function fetchActiveAndNotShipped($orderBy = null, $projectDivisionId = null, $excludeTestProjects = false)
    {
        return $this->fetchActive($orderBy, false, $projectDivisionId, $excludeTestProjects);
    }

    public function fetchByComponentId($component_id)
    {
        $sel = $this->select()
            ->from('components', array())
            ->join('projects', 'components.project_id = projects.id')
            ->where('components.id = ?', $component_id);
        return $this->fetchRow($sel);
    }

    public function fetchBySubsetId($subset_id)
    {
        $sel = $this->select()
            ->from('subsets', array())
            ->join('components', 'subsets.component_id = components.id', array())
            ->join('projects', 'components.project_id = projects.id')
            ->where('subsets.id = ?', $subset_id);
        return $this->fetchRow($sel);
    }

    public function fetchWithGlobalProjectSchedule()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('ps' => 'project_schedule_schedules'), array())
            ->join(array('pr' => 'projects'), 'pr.id = ps.project_id')
            ->where('pr.active')
            ->where('NOT pr.shipped_product')
            ->order(array('pr.code'));

        return $this->fetchAll($sel);
    }

    public function fetchInPCR()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pcr' => 'pcr_requests'), array())
            ->join(array('stat' => 'pcr_statuses'), 'pcr.status_id = stat.id', array())
            ->join(array('pr' => 'projects'), 'pr.id = pcr.project_id', array('id', 'code', 'name', 'project_division_id'))
            ->where("pcr.archived = 0")
            ->where("(pr.active AND NOT pr.shipped_product) OR (stat.name = 'Pending' OR stat.name = 'Approved')")
            ->group(array('pr.id'))
            ->order(array('pr.code'));

        return $this->fetchAll($sel);
    }

    public function fetchHasBoards()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->join(array('cap' => 'card_panels'), 'cap.id = lgs.card_panel_id', array())
            ->join(array('ca' => 'cards'), 'ca.id = cap.card_id', array())
            ->join(array('sub' => 'subsets'), 'sub.id = ca.subset_id', array())
            ->join(array('com' => 'components'), 'com.id = sub.component_id', array())
            ->join(array('pr' => 'projects'), 'pr.id = com.project_id', array('id', 'code'))
            ->where("pr.active AND NOT pr.shipped_product")
            ->where('ca.active = 1')
            ->where('cap.board != 0')
            ->where('sub.proof_by_board = 1')
            ->group(array('pr.id'))
            ->order(array('pr.code'));

        return $this->fetchAll($sel);
    }

    public function fetchHasTeamMode()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'), array('pr.id', 'pr.code'))
            ->where("pr.active AND NOT pr.shipped_product AND pr.team_mode")
            ->group(array('pr.id'))
            ->order(array('pr.code'));

        return $this->fetchAll($sel);
    }

    public function fetchInLicensorQueue()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('lgs' => 'licensor_generation_sides'), array())
            ->join(array('cap' => 'card_panels'), 'cap.id = lgs.card_panel_id', array())
            ->join(array('ca' => 'cards'), 'ca.id = cap.card_id', array())
            ->join(array('sub' => 'subsets'), 'sub.id = ca.subset_id', array())
            ->join(array('com' => 'components'), 'com.id = sub.component_id', array())
            ->join(array('pr' => 'projects'), 'pr.id = com.project_id', array('id', 'code'))
            ->where("pr.active AND NOT pr.shipped_product")
            ->group(array('pr.id'))
            ->order(array('pr.code'));

        return $this->fetchAll($sel);
    }

    public function fetchInProofset()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'))
            ->join(array('comp' => 'components'), 'pr.id = comp.project_id', array())
            ->join(array('sub' => 'subsets'), 'comp.id = sub.component_id', array())
            ->join(array('ca' => 'cards'), 'sub.id = ca.subset_id', array())
            ->join(array('cap' => 'card_panels'), 'ca.id = cap.card_id', array())
            ->join(array('psp' => 'proof_set_pages'), 'cap.id = psp.card_panel_id', array())
            ->where("pr.active")
            ->where("NOT pr.shipped_product")
            ->where("ca.active")
            ->where("psp.is_blank = 0")
            ->group(array('pr.id'))
            ->order(array('pr.code'));

        return $this->fetchAll($sel);
    }

    public function fetchWithDocuments($documentTypeId = null)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('doc' => 'documents'), array())
            ->join(array('pr' => 'projects'), 'pr.id = doc.project_id')
            ->where('pr.active')
            ->where('NOT pr.shipped_product')
            ->group(array('pr.id'))
            ->order(array('pr.code'));

        if ($documentTypeId) {
            $sel->where('doc.document_type_id = ?', $documentTypeId);
        }

        return $this->fetchAll($sel);
    }

    public function fetchWithParallelSubsets()
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('ps' => 'parallel_subsets'), array())
            ->join(array('su' => 'subsets'), 'ps.subset_id = su.id', array())
            ->join(array('co' => 'components'), 'su.component_id = co.id', array())
            ->join(array('pr' => 'projects'), 'co.project_id = pr.id')
            ->where('pr.active')
            ->where('NOT pr.shipped_product')
            ->order(array('pr.code'))
            ->group(array('pr.id'));

        return $this->fetchAll($sel);
    }

    public function fetchBoards($projectId, $excludeInactive = true)
    {
        $excludeInactive = ($excludeInactive) ? " AND ca.active=1 " : '';

        return mysql_query("SELECT cp.board AS id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                pr.id={$projectId}
                                {$excludeInactive}
                            GROUP BY cp.board");
    }

    public function fetchActiveWithSchedule()
    {
        return mysql_query("SELECT pr.*
                            FROM projects pr
                            INNER JOIN project_milestones pm ON pr.id = pm.project_id
                            INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                                                                    AND pgm.estimated_date IS NOT NULL
                                                                    AND pgm.applicable
                            WHERE 
                                pr.active=1
                                AND pr.shipped_product=0
                            GROUP BY pr.id
                            ORDER BY pr.code");
    }

    public function fetchActiveWithScheduleZ($projectCategoryId = null)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'))
            ->join(array('pm' => 'project_milestones'), 'pr.id = pm.project_id', array())
            ->join(array('pgm' => 'proofgroup_milestones'), 'pm.id = pgm.project_milestone_id', array())
            ->where('pr.active')
            ->where('NOT pr.shipped_product')
            ->where('pgm.estimated_date IS NOT NULL')
            ->where('pgm.applicable')
            ->order(array('pr.code'))
            ->group(array('pr.id'));

        if ($projectCategoryId) {
            $sel->where('pr.project_category_id = ?', $projectCategoryId);
        }

        return $this->fetchAll($sel);
    }

    public function fetchActiveWithoutSchedule()
    {
        return mysql_query("SELECT pr.*, COUNT(NULLIF(pgm.estimated_date, '0000-00-00')) count_with_date
                            FROM projects pr
                            LEFT JOIN project_milestones pm ON pr.id = pm.project_id
                            LEFT JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
                            WHERE
                                pr.active=1
                                AND pr.shipped_product=0
                            GROUP BY pr.id
                            HAVING count_with_date = 0
                            ORDER BY pr.code");
    }

    public function fetchAllRelatedUserProjects($user)
    {
        $userProjects = array_unique(array_merge($this->getUsersMyProjects($user->id), $this->getUserProjects($user->id)));
        return $this->fetchAll(
            $this
                ->select()
                ->where('active = 1')
                ->where('shipped_product = 0')
                ->where('id IN(?)', $userProjects)
                ->order('code')
        );
    }

    /**
     * @param int $userId
     * @return Project[]
     */
    public function getProjectsFromSubscriptionsByUserId($userId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('ps' => 'project_subscriptions'), array())
            ->join(array('pr' => 'projects'), 'pr.id = ps.project_id')
            ->where('ps.user_id = ?', $userId)
            ->order(array('pr.code'));

        return $this->fetchAll($sel);
    }

    /**
     * @return Project[]
     */
    public function getProjectsFromJobJackets($projectActive)
    {
        if ($projectActive === 'active') {
            $sel = $this->select()->setIntegrityCheck(false)
                ->from(array('pr' => 'projects'), array('id', 'code'))
                ->join(array('pj' => 'pace_jobs'), 'pr.id = pj.project_id', array())
                ->join(array('jj' => 'job_jackets'), 'jj.pace_job_id = pj.id', array())
                ->order(array('pr.code'))
                ->group('pr.id');
        } else {
            $sel = $this->select()
                ->from(array('pr' => 'projects'), array('id', 'code'))
                ->order(array('pr.code'));
        }

        if ($projectActive === 'inactive') {
            $sel->where('pr.active = 0');
        } else if ($projectActive === 'active') {
            $sel->where('pr.active = 1');
        }

        return $this->fetchAll($sel);
    }

    public function getUsersMyProjects($userId, $return_array = false)
    {
        $usersProjects = array();
        if ($return_array)
            $sel_str = "pr.*";
        else
            $sel_str = "DISTINCT pr.id";

        $res = mysql_query("SELECT {$sel_str}
							FROM projects pr
							INNER JOIN project_subscriptions sub ON pr.id = sub.project_id
							WHERE sub.user_id='{$userId}'");

        while ($row = mysql_fetch_assoc($res)) {
            if ($return_array)
                $usersProjects[$row['id']] = $row;
            else
                $usersProjects[] = $row['id'];
        }

        return $usersProjects;
    }

    public static $userRoleProjectPropMap = array(
        'production_coordinator' => 'Rex Coordinator',
        'production_coordinator_topps' => 'Topps Coordinator',
        //'associate_project_manager' => 'Associate Project Manager',
        'assistant_brand_manager' => 'Assistant Brand Manager',
        'brand_manager' => 'Brand Manager',
        'art_director' => 'Art Director',
        'lead_designer' => 'Designer',
        'designer' => 'Designer',
        'mastered_by' => 'Master Due',
        'production_assistant' => 'Production Assistant',
        'subject_list_editor' => 'Editor',
    );

    public function getUserProjects($userId, $arr = false, $specific_where = null, $only_with_schedule = false)
    {
        $usersProjects = array();

        $where = "(pr.production_coordinator='{$userId}'
                  OR pr.production_coordinator_topps='{$userId}'
                  OR pr.associate_project_manager='{$userId}'
                  OR pr.assistant_brand_manager='{$userId}'
                  OR pr.brand_manager='{$userId}'
                  OR pr.art_director='{$userId}'
                  OR pr.lead_designer='{$userId}'
                  OR pr.designer='{$userId}'
                  OR pr.mastered_by='{$userId}'
                  OR pr.production_assistant='{$userId}'
                  OR pr.subject_list_editor='{$userId}')";

        $join = '';

        if ($only_with_schedule) {
            $join = "INNER JOIN project_milestones pm ON pr.id = pm.project_id
                     INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id";

            $where .= "AND pgm.estimated_date IS NOT NULL
                       AND pgm.estimated_date!='0000-00-00'
                       AND pgm.applicable = 1";
        }

        if ($specific_where)
            $where = "({$specific_where})";

        $res = mysql_query("SELECT pr.*
							FROM projects pr
							{$join}
							WHERE
							  {$where}
							  AND pr.active=1
							  AND pr.shipped_product=0
							  GROUP BY pr.id
							  ORDER BY pr.code
							");

        while ($row = mysql_fetch_assoc($res)) {
            if ($arr)
                $usersProjects[] = $row;
            else
                $usersProjects[] = $row['id'];
        }

        return $usersProjects;
    }

    public function fetchManagersBySubset($subsetId)
    {
        $managers = array();

        $res = mysql_query("SELECT
				projects.production_coordinator,
                                projects.production_coordinator_topps,
                                projects.associate_project_manager,
                                projects.assistant_brand_manager,
                                projects.art_director,
                                projects.brand_manager,
                                projects.lead_designer,
                                projects.designer,
                                projects.subject_list_editor,
                                projects.mastered_by,
                                projects.code,
                                projects.id
                           FROM
                                subsets
                           INNER JOIN
                                components ON subsets.component_id = components.id
                           INNER JOIN
                                projects ON components.project_id = projects.id
                           WHERE
                                subsets.id='{$subsetId}'
                           LIMIT 1");

        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            $managers['production_coordinator_rex'] = $obj->production_coordinator;
            $managers['production_coordinator_topps'] = $obj->production_coordinator_topps;
            $managers['associate_project_manager'] = $obj->associate_project_manager;
            $managers['assistant_brand_manager'] = $obj->assistant_brand_manager;
            $managers['brand_manager'] = $obj->brand_manager;
            $managers['art_director'] = $obj->art_director;
            $managers['lead_designer'] = $obj->lead_designer;
            $managers['designer'] = $obj->designer;
            $managers['subject_list_editor'] = $obj->subject_list_editor;
            $managers['mastered_by'] = $obj->mastered_by;
            $managers['code'] = $obj->code;
            $managers['id'] = $obj->id;
        }

        return $managers;
    }

    public function fetchManagersBySubsetPanel($subsetPanelId)
    {
        $managers = array();

        $res = mysql_query("SELECT
				projects.production_coordinator,
                                projects.production_coordinator_topps,
                                projects.associate_project_manager,
                                projects.assistant_brand_manager,
                                projects.art_director,
                                projects.lead_designer,
                                projects.designer,
                                projects.subject_list_editor,
                                projects.code,
                                projects.id,
                                subsets.name AS subset_name,
                                subsets.id AS subset_id
                           FROM
                                subset_panels
                           INNER JOIN
                                subsets ON subset_panels.subset_id = subsets.id
                           INNER JOIN
                                components ON subsets.component_id = components.id
                           INNER JOIN
                                projects ON components.project_id = projects.id
                           WHERE
                                subset_panels.id='{$subsetPanelId}'
                           LIMIT 1");

        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            $managers['production_coordinator_rex'] = $obj->production_coordinator;
            $managers['production_coordinator_topps'] = $obj->production_coordinator_topps;
            $managers['associate_project_manager'] = $obj->associate_project_manager;
            $managers['assistant_brand_manager'] = $obj->assistant_brand_manager;
            $managers['art_director'] = $obj->art_director;
            $managers['lead_designer'] = $obj->lead_designer;
            $managers['designer'] = $obj->designer;
            $managers['subject_list_editor'] = $obj->subject_list_editor;
            $managers['code'] = $obj->code;
            $managers['id'] = $obj->id;
            $managers['subset_name'] = $obj->subset_name;
            $managers['subset_id'] = $obj->subset_id;
        }

        return $managers;
    }

    public function getProjectStatus($project_id)
    {
        $componentClass = new Components();
        $component_status_array = array();
        $all_components = $componentClass->fetchByProject($project_id);
        if (count($all_components) == 0) {
            return "This project has no components defined";
        }
        foreach ($all_components as $component) {
            $component_status = $componentClass->getComponentStatus($component->id);
            array_push($component_status_array, $component_status);
        }
        $project_status = round(array_sum($component_status_array) / count($component_status_array));
        return $project_status;
    }

    public function getProjectIdBySubsetid($subsetId, $get = 'id')
    {
        $res = mysql_query("SELECT projects.{$get}
                            FROM subsets
                            INNER JOIN components ON subsets.component_id = components.id
                            INNER JOIN projects ON components.project_id = projects.id
                            WHERE subsets.id={$subsetId}
                            LIMIT 1");

        $obj = mysql_fetch_object($res);
        return $obj->$get;
    }

    public function getProjectStatusDetails($project_id)
    {
        $componentClass = new Components();
        $all_components = $componentClass->fetchByProject($project_id);
        if (count($all_components) == 0) {
            return "This project has no components defined";
        }
        $response_string = "<table border=\"1\" align=\"center\">";
        $response_string .= "<tr><td align=\"center\"><b>Component Name</b></td><td><b>Completion</b></td><td></td><td>&nbsp</td></tr>";
        foreach ($all_components as $component) {
            $component_details = $componentClass->fetchById($component->id);
            $component_status = $componentClass->getComponentStatus($component->id);
            $response_string .= "<tr>";
            $response_string .= "<td>" . $component_details->name . "</td>";
            $response_string .= "<td align=\"center\">" . $component_status . "%</td>";
            if ($component_status == 100) {
                $response_string .= "<td><img src=\"../images/right.png\" border=\"0\" height=\"15%\" width=\"15%\"></td>";
            } else {
                $response_string .= "<td><img src=\"../images/wrong.png\" border=\"0\" height=\"15%\" width=\"15%\"></td>";
            }
            $response_string .= "<td><a href=\"#\" onclick=\"getStatusDetails('componentStatus','" . $component->id . "')\">Details</a></td>";
            $response_string .= "</tr>";
        }
        $response_string .= "</table>";
        return $response_string;
    }
}
