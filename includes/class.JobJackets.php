<?php

require_once("class.JobJacket.php");
require_once("class.JobJacketTypes.php");
require_once("class.JobJacketHoldTypes.php");
require_once("class.JobJacketHoldReasons.php");
require_once("class.Departments.php");
require_once("class.Locations.php");
require_once("class.JobJacketActivities.php");
require_once("class.Users.php");
require_once("class.PaceJobs.php");
require_once("class.Projects.php");
require_once("class.Subsets.php");
require_once("class.Impositions.php");
require_once('class.DashCronAPI.php');
require_once('../JobJackets/assignmentChoices.php');

class JobJackets extends TableBaseAbstract
{
    protected $_name = 'job_jackets';
    protected $_rowClass = 'JobJacket';

    protected static $_fetchByIdCache = array();

    /**
     * @param int $id
     * @return JobJacket
     */
    public function fetchById($id, $useCache = false)
    {
        if ($useCache & array_key_exists($id, self::$_fetchByIdCache)) {
            return self::$_fetchByIdCache[$id];
        }

        $row = $this->fetchRow($this->select()->where('id = ?', $id));

        if ($useCache) {
            self::$_fetchByIdCache[$id] = $row;
        }

        return $row;
    }

    public static $fetchByPaceJobIdAndCardPanelSideCache = array();

    /**
     * @param int $paceJobPartId
     * @param string $cardPanelSide
     * @return JobJacket
     */
    public function fetchByPaceJobIdAndCardPanelSide($paceJobPartId, $cardPanelSide, $useCache = false)
    {
        $cardPanelSide = strtoupper(trim($cardPanelSide));
        $cardPanelSide = (!strlen($cardPanelSide) || $cardPanelSide[0] === 'F') ? 'F' : 'B';
        $cKey = "{$paceJobPartId}_{$cardPanelSide}";

        if ($useCache & array_key_exists($cKey, self::$fetchByPaceJobIdAndCardPanelSideCache)) {
            return self::$fetchByPaceJobIdAndCardPanelSideCache[$cKey];
        }

        $row = $this->fetchRow(
            $this->select()
                ->where('pace_job_part_id = ?', $paceJobPartId)
                ->where('card_panel_side = ?', $cardPanelSide)
        );

        if ($useCache) {
            self::$fetchByPaceJobIdAndCardPanelSideCache[$cKey] = $row;
        }

        return $row;
    }

    /**
     * @param int $paceJobPartId
     * @return JobJacket[]
     */
    public function fetchAllByPaceJobPartId($paceJobPartId)
    {
        return $this->fetchAll(
            $this->select()
                ->where('pace_job_part_id = ?', $paceJobPartId)
        );
    }

    /**
     * @param int $departmentId
     * @return JobJacket[]
     */
    public function fetchAllByDepartmentId($departmentId)
    {
        return $this->fetchAll($this->select()->where('department_id = ?', $departmentId));
    }

    /**
     * @param int $assignedUserId
     * @return JobJacket[]
     */
    public function fetchAllByAssignedUserId($assignedUserId)
    {
        return $this->fetchAll($this->select()->where('assigned_user_id = ?', (int)$assignedUserId));
    }

    /**
     * @param int $jobJacketTypeId
     * @return JobJacket[]
     */
    public function fetchAllByJobJacketTypeId($jobJacketTypeId)
    {
        return $this->fetchAll($this->select()->where('job_jacket_type_id = ?', $jobJacketTypeId));
    }

    protected static function getDescriptionSearchWhere($description, $sel)
    {
        if ($description != '') {
            if (strpos($description, ',') !== false) {
                $descriptions = explode(',', $description);
                $filteredDescriptions = array();

                foreach ($descriptions as $description_) {
                    $description_ = trim($description_);

                    if (!empty($description_)) {
                        $filteredDescriptions[] = "jj.name_description LIKE '%{$description_}%'";
                    }
                }

                $descOrWhere = implode(" OR ", $filteredDescriptions);
                $sel->where("({$descOrWhere})");
            } else {
                $sel->where("jj.name_description LIKE '%{$description}%'");
            }
        }
    }

    public function listSearch($job_jacket_type_id, $department_id, $location_id, $jacketStatus, $jacketHold, $jacketRush, $jacketOca,
                               $project_id, $assigneeUserId,
                               $description, $jobPartName, $partialProof, $pod, $tier, $compositionComplexity,
                               $productionCoordinator,
                               $orders,
                               $start = null, $length = null, $getTotalOnly = false)
    {

        $sel = $this->select()->setIntegrityCheck(false);

        if ($getTotalOnly) {
            $sel->from(array('jj' => 'job_jackets'), array('total' => 'COUNT(*)'));
        } else {
            $sel->from(array('jj' => 'job_jackets'), array('jj.*'));
        }

        $sel->join('departments', 'jj.department_id = departments.id', array('department_name' => 'departments.name'));
        $sel->join('job_jacket_types', 'jj.job_jacket_type_id = job_jacket_types.id', array('job_jacket_type_name' => 'job_jacket_types.name'));
        $sel->join('pace_jobs', 'jj.pace_job_id = pace_jobs.id', array('pace_job_job_number' => 'pace_jobs.job_number'));
        $sel->join('pace_job_parts', 'jj.pace_job_part_id = pace_job_parts.id', array('pace_job_part_job_part' => 'pace_job_parts.job_part'));
        $sel->join('projects', 'pace_jobs.project_id = projects.id', array('project_code' => 'projects.code', 'project_id' => 'projects.id', 'composition_system' => 'projects.composition_system', 'tier' => 'projects.tier', 'clean_proofing' => 'projects.clean_proofing'));
        $sel->joinLeft(array('users_assign' => 'users'), 'jj.assigned_user_id = users_assign.id', array('assigned_user_name' => 'users_assign.username'));
        $sel->joinLeft(array('users_csr' => 'users'), 'projects.production_coordinator = users_csr.id', array('csr' => 'users_csr.username'));
        $sel->joinLeft('locations', 'jj.location_id = locations.id', array('location_name' => 'locations.name'));
        $sel->joinLeft('subsets', 'pace_job_parts.subset_id = subsets.id', array('subsets.composition_complexity_front', 'subsets.composition_complexity_back'));
        $sel->joinLeft('components', 'subsets.component_id = components.id', array());
        $sel->joinLeft('imposition', 'pace_job_parts.imposition_id = imposition.id', array());

        if (!empty($job_jacket_type_id)) {
            $sel->where("job_jacket_types.id = ?", $job_jacket_type_id);
        }

        if (!empty($department_id)) {
            if ($department_id === 'routing') {
                $department_names = array(
                    'Retouching',
                    'VDS',
                    'QC',
                    'CTP',
                    'Image Librarian',
                    'Data',
                    'Assembly',
                    'Preflight',
                );

                $sel->where("departments.name IN (?)", $department_names);
            } else {
                $department_id = (int)$department_id;

                if (!empty($department_id)) {
                    $sel->where("departments.id = ?", $department_id);
                }
            }
        }

        if (!empty($location_id)) {
            $sel->where("locations.id = ?", $location_id);
        }

        if (!empty($project_id)) {
            if ($project_id === 'active') {
                $sel->where("projects.active = 1");
            } else if ($project_id === 'inactive') {
                $sel->where("projects.active = 0");
            } else if (is_numeric($project_id) && (int)$project_id) {
                $sel->where("projects.id = ?", $project_id);
            }
        }

        if (!empty($productionCoordinator)) {
            $sel->where("projects.production_coordinator = ?", $productionCoordinator);
        }

        if ($assigneeUserId === 'unassigned') {
            $sel->where("jj.assigned_user_id IS NULL");
            $sel->where("jj.secondary_department IS NULL");
        } else if (!empty($assigneeUserId) && SecondaryDepartmentHelper::secondaryExists($assigneeUserId)) {
            $sel->where("jj.assigned_user_id IS NULL");
            $sel->where("jj.secondary_department = ?", $assigneeUserId);
        } else if (!empty($assigneeUserId) && $assigneeUserId !== 'all') {
            $sel->where("jj.assigned_user_id = ?", (int)$assigneeUserId);
        }

        if ($jacketStatus != '') {
            if (strpos($jacketStatus, 'active') === 0) {
                $sel->where('jj.is_archived = 0');
            } else if ($jacketStatus === 'archived') {
                $sel->where('jj.is_archived = 1');
            }

            if ($jacketStatus === 'active_rejected') {
                $sel->where('jj.proof_status = ' . JobJacketProofStatusEnum::Rejected);
            } else if ($jacketStatus === 'active_approved') {
                $sel->where('jj.proof_status = ' . JobJacketProofStatusEnum::Approved);
            } else if ($jacketStatus === 'active_out_for_proof') {
                $sel->where('jj.proof_status = ' . JobJacketProofStatusEnum::OutForProof);
            } else if ($jacketStatus === 'active_never_proofed') {
                $sel->where('jj.proof_status = ' . JobJacketProofStatusEnum::NeverProofed);
            }
        }

        if ($jacketHold != '') {
            if ($jacketHold === 'none') {
                $sel->where('jj.is_on_hold = 0');
            } else if ($jacketHold === 'with') {
                $sel->where('jj.is_on_hold = 1');
            }
        }

        if ($pod !== '') {
            $sel->where('jj.pod = ?', $pod);
        }

        if ($tier !== '') {
            if ($tier === 'unassigned') {
                $sel->where("projects.tier IS NULL");
            } else {
                $sel->where('projects.tier = ?', $tier);
            }
        }

        if ($compositionComplexity !== '') {
            if ($compositionComplexity === 'unassigned') {
                $sel->where('IF(jj.card_panel_side = "F", subsets.composition_complexity_front, subsets.composition_complexity_back) is null');
            } else {
                $sel->where('IF(jj.card_panel_side = "F", subsets.composition_complexity_front, subsets.composition_complexity_back) = ?', $compositionComplexity);
            }
        }

        if ($jacketRush !== '' && $jacketRush !== 'all') {
            $jacketRushExp = explode('_', $jacketRush);

            if (strpos($jacketRush, 'match_') === 0) {
                $matchEnum = (int)array_pop($jacketRushExp);

                if (JobJacketRushEnum::isValidStatus($matchEnum)) {
                    $sel->where('jj.is_rush = ' . $matchEnum);
                }
            } else if (strpos($jacketRush, 'any_') === 0) {
                array_shift($jacketRushExp);
                $matchEnums = array();

                foreach ($jacketRushExp as $matchEnum) {
                    $matchEnum = (int)$matchEnum;

                    if (JobJacketRushEnum::isValidStatus($matchEnum)) {
                        $matchEnums[] = $matchEnum;
                    }
                }

                if (count($matchEnums)) {
                    $sel->where('jj.is_rush IN (?)', $matchEnums);
                }
            }
        }

        if ($jacketOca !== '') {
            if ($jacketOca === 'none') {
                $sel->where('jj.is_oca = 0');
            } else if ($jacketOca === 'only') {
                $sel->where('jj.is_oca = 1');
            }
        }

        if ($partialProof !== '') {
            if ($partialProof === 'none') {
                $sel->where("jj.partial_proof_subsets = ''");
            } else if ($partialProof === 'only') {
                $sel->where("jj.partial_proof_subsets != ''");
            }
        }

        self::getDescriptionSearchWhere($description, $sel);

        if ($jobPartName != '') {
            $sel->where("pace_job_parts.job_part IN (?)", array($jobPartName, 'x' . $jobPartName));
        }

        if ($getTotalOnly) {
            // this is for the datatable to grab statistics for pagination and stats
            $fetched = $this->fetchRow($sel);
            return (int)$fetched['total'];
        } else {
            $orderA = array();
            $sideSortAdded = false;
            $projectSortAdded = false;
            $descSortAdded = false;

            // this is for filling the actual data in the table
            foreach ($orders as $orderInfo) {
                $sort_col = $orderInfo['sort_col'];
                $sort_direction = $orderInfo['sort_direction'];

                if ($sort_col === 'created_at') {
                    $orderA[] = 'jj.created_at ' . $sort_direction;
                } else if ($sort_col === 'department') {
                    $orderA[] = 'departments.name ' . $sort_direction;
                } else if ($sort_col === 'location') {
                    $orderA[] = 'locations.name ' . $sort_direction;
                } else if ($sort_col === 'assignee') {
                    $orderA[] = 'users_assign.username ' . $sort_direction;
                } else if ($sort_col === 'csr') {
                    $orderA[] = 'users_csr.username ' . $sort_direction;
                } else if ($sort_col === 'type') {
                    $orderA[] = 'job_jacket_types.name ' . $sort_direction;
                } else if ($sort_col === 'sides') {
                    $orderA[] = 'jj.card_panel_side ' . $sort_direction;
                    $sideSortAdded = true;
                } else if ($sort_col === 'job') {
                    $orderA[] = 'pace_jobs.job_number ' . $sort_direction;
                } else if ($sort_col === 'part') {
                    $orderA[] = 'pace_job_parts.job_part ' . $sort_direction;
                } else if ($sort_col === 'epace') {
                    $orderA[] = "pace_jobs.job_number " . $sort_direction;
                    $orderA[] = 'pace_job_parts.job_part ' . $sort_direction;
                } else if ($sort_col === 'project') {
                    $orderA[] = 'projects.code ' . $sort_direction;
                    $projectSortAdded = true;
                } else if ($sort_col === 'r1_proofs') {
                    $orderA[] = 'jj.r1_proofs ' . $sort_direction;
                } else if ($sort_col === 'r2_proofs') {
                    $orderA[] = 'jj.r2_proofs ' . $sort_direction;
                } else if ($sort_col === 'files_print') {
                    $orderA[] = 'jj.files_print ' . $sort_direction;
                } else if ($sort_col === 'description') {
                    $orderA[] = 'jj.name_description ' . $sort_direction;
                    $descSortAdded = true;
                } else if ($sort_col === 'rt_due') {
                    $orderA[] = 'jj.rt_due ' . $sort_direction;
                } else if ($sort_col === 'proof_due') {
                    $orderA[] = 'jj.proof_due ' . $sort_direction;
                } else if ($sort_col === 'image_librarian_due') {
                    $orderA[] = 'jj.image_librarian_due ' . $sort_direction;
                } else if ($sort_col === 'data_due') {
                    $orderA[] = 'jj.data_due ' . $sort_direction;
                } else if ($sort_col === 'vds_due') {
                    $orderA[] = 'jj.vds_due ' . $sort_direction;
                } else if ($sort_col === 'rush') {
                    $rushOrder = "
                    CASE jj.is_rush
                        WHEN 3 THEN 99 
                        ELSE jj.is_rush
                    END
                    ";

                    $orderA[] = new Zend_Db_Expr($rushOrder . ' ' . $sort_direction);
                } else if ($sort_col === 'oca') {
                    $orderA[] = 'jj.is_oca ' . $sort_direction;
                } else if ($sort_col === 'correction_quantity') {
                    $orderA[] = 'jj.correction_quantity ' . $sort_direction;
                } else if ($sort_col === 'pod') {
                    $orderA[] = 'jj.pod ' . $sort_direction;
                } else if ($sort_col === 'tier') {
                    $orderA[] = 'projects.tier ' . $sort_direction;
                } else if ($sort_col === 'composition_complexity') {
                    $complexityOrder = "
                    CASE jj.card_panel_side
                        WHEN 'F' THEN subsets.composition_complexity_front
                        ELSE subsets.composition_complexity_back
                    END
                    ";

                    $orderA[] = new Zend_Db_Expr($complexityOrder . ' ' . $sort_direction);
                }
            }

            if (!$sideSortAdded) {
                if (!$projectSortAdded) {
                    $orderA[] = 'projects.code asc';
                }

                if (!$descSortAdded) {
                    $orderA[] = 'jj.name_description asc';
                }

                //$orderA[] = "jj.id asc";
                $orderA[] = "jj.card_panel_side asc";
            }

            if (count($orderA)) {
                $sel->order($orderA);
            }

            if ($start !== null && $length !== null) {
                if ($length != -1) {
                    $sel->limit((int)$length, (int)$start);
                }
            }

            return $this->fetchAll($sel);
        }
    }

    /**
     * @param User $user
     * @return bool
     */
    public function canViewInternalHold(User $user)
    {
        return false;
        $can = false;

        if ($user->is_rex_user()
            && $user->active
            && ($this->isOnAssignmentChoicesList($user)
                || $user->hasRole('System Administrator'))) {
            $can = true;
        }

        return $can;
    }

    public function listJobJacketById($id)
    {

        $sel = $this->select()->setIntegrityCheck(false);

        $sel->from(array('jj' => 'job_jackets'), array('jj.*'));

        $sel->join('departments', 'jj.department_id = departments.id', array('department_name' => 'departments.name'));
        $sel->join('job_jacket_types', 'jj.job_jacket_type_id = job_jacket_types.id', array('job_jacket_type_name' => 'job_jacket_types.name'));
        $sel->join('pace_jobs', 'jj.pace_job_id = pace_jobs.id', array('pace_job_job_number' => 'pace_jobs.job_number'));
        $sel->join('pace_job_parts', 'jj.pace_job_part_id = pace_job_parts.id', array('pace_job_part_job_part' => 'pace_job_parts.job_part'));
        $sel->join('projects', 'pace_jobs.project_id = projects.id', array('project_code' => 'projects.code', 'project_id' => 'projects.id'));
        $sel->joinLeft('users', 'jj.assigned_user_id = users.id', array('assigned_user_name' => 'users.username'));
        $sel->joinLeft('subsets', 'pace_job_parts.subset_id = subsets.id', array());
        $sel->joinLeft('components', 'subsets.component_id = components.id', array());
        $sel->joinLeft('imposition', 'pace_job_parts.imposition_id = imposition.id', array());

        $sel->where("jj.id = ?", $id);

        return $this->fetchAll($sel);
    }

    public function fetchByProjectBoardSide($proyect_id, $board, $side)
    {
        $sel = $this->select()->setIntegrityCheck(false);

        $sel->from(array('jj' => 'job_jackets'), array('jj.*'));

        $sel->join('pace_job_parts', 'jj.pace_job_part_id = pace_job_parts.id', array());
        $sel->join('pace_jobs', 'jj.pace_job_id = pace_jobs.id', array('pace_job_job_number' => 'pace_jobs.job_number'));

        $sel->where("pace_jobs.project_id = ?", $proyect_id);
        $sel->where("board_number = ?", $board);
        $sel->where("card_panel_side = ?", $side);

        return $this->fetchRow($sel);
    }


    /**
     * @return JobJacket[]
     */
    public function fetchAllByUnAssignedByDep($dep_id)
    {
        return $this->fetchAll($this->select()->where('assigned_user_id is null')->where('department_id = ?', $dep_id));
    }

    /**
     * @return JobJacket[]
     */
    public function fetchAllByUnAssignedImpoByDepImpo($dep_id)
    {
        return $this->fetchAll($this->select()->where('assigned_user_id is null')->where('job_jacket_type_id = 3')->where('department_id = ?', $dep_id));
    }

    /**
     * @param array $ids
     * @return JobJacket[]
     */
    public function fetchAllByIds($ids)
    {
        return $this->fetchAll($this->select()->where('id IN (?)', $ids));
    }

    /**
     * @param int $rush
     * @return JobJacket[]
     */
    public function fetchAllByRush($rush)
    {
        $sel = $this->select()->setIntegrityCheck(false);
        $sel->from(array('jj' => 'job_jackets'), array('jj.*'));
        $sel->join('pace_job_parts', 'jj.pace_job_part_id = pace_job_parts.id', array());
        $sel->join('pace_jobs', 'jj.pace_job_id = pace_jobs.id', array());
        $sel->join('projects', 'projects.id = pace_jobs.project_id', array());
        $sel->where("projects.active = 1");
        $sel->where("jj.is_rush = ?", $rush);
        return $this->fetchAll($sel);
    }

    // DEV

    /**
     * @param int $assignedUserId
     * @return JobJacket[]
     */
    public function fetchAllByAssignedUserIdProjectActive($assignedUserId, $billed = null)
    {
        $jjSel = array(
            'jj.id',
            'jj.rt_due',
            'jj.note',
            'jj.is_on_hold',
            'jj.is_rush',
            'jj.correction_quantity',
        );

        $sel = $this->select()->setIntegrityCheck(false);
        $sel->from(array('jj' => 'job_jackets'), $jjSel);
        $sel->join('pace_job_parts', 'jj.pace_job_part_id = pace_job_parts.id', array('pace_job_parts.subset_id', 'pace_job_parts.board_number'));
        $sel->join('pace_jobs', 'jj.pace_job_id = pace_jobs.id', array());
        $sel->join('projects', 'projects.id = pace_jobs.project_id', array('project_code' => 'projects.code'));
        $sel->where("projects.active = 1");
        $sel->where("projects.shipped_product = 0");
        $sel->where("projects.is_test_project = 0");

        if ($billed !== null) {
            $sel->where("projects.billed = ?", (int)$billed);
        }

        $sel->where('jj.assigned_user_id = ?', (int)$assignedUserId);
        return $this->fetchAll($sel);
    }

    /**
     * @return JobJacket[]
     */
    public function fetchAllByUnAssignedByDepProjectActive($dep_id)
    {
        $sel = $this->select()->setIntegrityCheck(false);
        $sel->from(array('jj' => 'job_jackets'), array('jj.*'));
        $sel->join('pace_job_parts', 'jj.pace_job_part_id = pace_job_parts.id', array());
        $sel->join('pace_jobs', 'jj.pace_job_id = pace_jobs.id', array());
        $sel->join('projects', 'projects.id = pace_jobs.project_id', array());
        $sel->where("projects.active = 1");
        $sel->where('assigned_user_id is null');
        $sel->where('department_id = ?', $dep_id);
        return $this->fetchAll($sel);
    }

    /**
     * @return JobJacket[]
     */
    public function fetchAllByUnAssignedImpoByDepImpoProjectActive($dep_id)
    {
        $sel = $this->select()->setIntegrityCheck(false);
        $sel->from(array('jj' => 'job_jackets'), array('jj.*'));
        $sel->join('pace_job_parts', 'jj.pace_job_part_id = pace_job_parts.id', array());
        $sel->join('pace_jobs', 'jj.pace_job_id = pace_jobs.id', array());
        $sel->join('projects', 'projects.id = pace_jobs.project_id', array());
        $sel->where("projects.active = 1");
        $sel->where('assigned_user_id is null');
        $sel->where('job_jacket_type_id = 3');
        $sel->where('department_id = ?', $dep_id);
        return $this->fetchAll($sel);
    }
}
