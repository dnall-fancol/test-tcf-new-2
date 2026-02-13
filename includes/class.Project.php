<?php

require_once('class.Components.php');
require_once('class.Subsets.php');
require_once('class.Forms.php');
require_once('class.CardImages.php');
require_once('class.ProjectVariables.php');
require_once('class.Vendors.php');
require_once('class.Users.php');
require_once('class.ProjectContentDocuments.php');
require_once('class.EPaceObject.php');
require_once('class.PaceJobs.php');
require_once('class.ProjectCategories.php');

/**
 * Class Project
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int $subject_list_editor
 * @property int $lead_designer
 * @property int $designer
 * @property int $art_director
 * @property int $brand_manager
 * @property int $assistant_brand_manager
 * @property int $active
 * @property int $shipped_product
 * @property int $retouch_vendor
 * @property int $print_vendor
 * @property int $confirm_vendor_sched
 * @property int $num_rex_vars
 * @property int $num_quantity_parallels
 * @property int $impo_delivery_location_id
 * @property string|null $confirm_vendor_sched_at
 * @property int|null $confirm_vendor_sched_by
 * @property string|null $coa_code
 * @property string $composition_system
 */
class Project extends Zend_Db_Table_Row_Abstract
{
    public $category_name = null;
    protected $artDirector = null;
    protected static $usersClass = null;
    public static $projectAssigner = 'lmicali';

    public function getArtDirector()
    {
        if ($this->artDirector !== null) return $this->artDirector;
        if (!$this->art_director) return null;
        if (!self::$usersClass) self::$usersClass = new Users();
        $this->artDirector = self::$usersClass->fetchById($this->art_director);
        return $this->artDirector;
    }

    /**
     * @param $orderBy
     * @return Component[]
     */
    public function getComponents($orderBy = null)
    {
        $componentsTable = new Components();

        return $componentsTable->fetchByProject($this, $orderBy);
    }

    public function getComponentNames()
    {
        $components = new Components();

        return $components->fetchNamesByProject($this->id);
    }

    public function fetchLastSubjectListUpload($osleDownload = null)
    {
        $slT = new SubjectLists();
        return $slT->fetchCurrentByProjectId($this->id, $osleDownload);
    }

    public function getSubsetsWithStickers()
    {
        $subsetsTable = new Subsets();
        return $subsetsTable->getSubsetsWithStickers($this->id);
    }

    public function getForms()
    {
        $formsT = new Forms();
        return $formsT->fetchByProjectId($this->id);
    }

    public function getCardImages()
    {
        $cardImages = new CardImages();

        return $cardImages->fetchByProject($this->id);
    }


    public function getVariables()
    {
        $projectVariables = new ProjectVariables();

        return $projectVariables->fetchByProject($this->id);
    }

    /**
     * @param null|string $order_by
     * @return Subset[]
     */
    public function getSubsets($order_by = null)
    {
        $subsets = new Subsets();

        return $subsets->fetchByProject($this->id, $order_by);
    }

    public function getNameShort($cutLen = 27)
    {
        if (strlen($this->name) > $cutLen + 3) {
            return substr($this->name, 0, $cutLen) . '...';
        } else {
            return $this->name;
        }
    }

    public function getYear()
    {
        return substr($this->code, 0, 2);
    }

    public function getBoardNumbers($activeStatus = 1)
    {
        if ($activeStatus === null) {
            $activeStatusSql = "";
        } else {
            $activeStatusSql = " AND ca.active = {$activeStatus} ";
        }

        $res = mysql_query(
            "SELECT distinct(cp.board) AS board
            FROM components co
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            WHERE
                co.project_id = {$this->id}
                AND cp.board <> 0
                {$activeStatusSql}");

        $boardNumbers = array();

        while ($row = mysql_fetch_assoc($res)) {
            $boardNumbers[] = (int)$row['board'];
        }

        $boardNumbers = array_unique($boardNumbers);
        sort($boardNumbers, SORT_NUMERIC);

        return $boardNumbers;
    }

    public function getCropsterImages()
    {
        $cardImagesTable = new CardImages();

        return $cardImagesTable->getCropsterImagesByProject($this);
    }

    private $_projectScheduleSchedules = null;

    /**
     * @return ProjectScheduleSchedule[]
     */
    public function fetchAllProjectScheduleSchedules()
    {
        if ($this->_projectScheduleSchedules === null) {
            $pssT = new ProjectScheduleSchedules();
            $this->_projectScheduleSchedules = $pssT->fetchAllByProjectId($this->id);
        }

        return $this->_projectScheduleSchedules;
    }

    public function get_retouch_vendor()
    {
        if (empty($this->retouch_vendor)) return null;

        $vendorsTable = new Vendors();
        return $vendorsTable->fetchById($this->retouch_vendor);
    }

    public function get_print_vendor()
    {
        if (empty($this->print_vendor)) return null;

        $vendorsTable = new Vendors();
        return $vendorsTable->fetchById($this->print_vendor);
    }

    public function get_status_array()
    {
        $res = mysql_query("SELECT * FROM project_status WHERE project_code='{$this->code}'");
        return mysql_fetch_assoc($res);
    }

    /**
     * @return ProjectCategory[]
     */
    public function getRelatedProjectCategories()
    {
        $projectCategoriesT = new ProjectCategories();
        $projectCategory = $projectCategoriesT->fetchById($this->project_category_id);

        if ($projectCategory) {
            return $projectCategory->getRelatedProjectCategories();
        } else {
            return array();
        }
    }

    /**
     * @param string $name
     * @return bool
     */
    public function hasRelatedProjectCategoryName($name)
    {
        foreach ($this->getRelatedProjectCategories() as $relatedProjectCategory) {
            if ($name === $relatedProjectCategory->name) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return null|ProjectCategory
     */
    public function getProjectCategory($useCache = true)
    {
        $projectCategoriesT = new ProjectCategories();

        return $projectCategoriesT->fetchById($this->project_category_id, $useCache);
    }

    /**
     * @return null|ProjectDivision
     */
    public function getProjectDivision()
    {
        $projectDivisionsT = new ProjectDivisions();

        return $projectDivisionsT->fetchById($this->project_division_id);
    }

    /**
     * @return null|DesignMilestoneInterval
     */
    public function getDesignMilestoneInterval()
    {
        $dmiT = new DesignMilestoneIntervals();

        return $dmiT->fetchById($this->design_milestone_interval_id);
    }

    public function get_category_name()
    {
        if ($this->category_name !== null)
            return $this->category_name;

        $res = mysql_query("SELECT `name` FROM project_categories WHERE id={$this->project_category_id}");
        $row = mysql_fetch_assoc($res);
        $this->category_name = $row['name'];
        return $row['name'];
    }

    public function isStarWarsProject()
    {
        $categoryName = $this->get_category_name();

        if (strtolower($categoryName) === 'star wars' || stripos(strtolower($this->name), 'star wars') !== false) {
            return true;
        }

        return false;
    }

    public function get_coordinator($type = 'rex')
    {
        $type = ($type == 'rex') ? 'production_coordinator' : 'production_coordinator_topps';
        return $this->get_manager($type);
    }

    public function get_manager($type)
    {
        if (empty($type) || empty($this->{$type})) {
            return null;
        }

        $usersClass = new Users();
        return $usersClass->fetchById($this->{$type}, true);
    }

    public function hasStreetDate()
    {
        if ($this->street_date == '0000-00-00') {
            return false;
        }
        return true;
    }

    public function getEffectsDisplayStr()
    {
        if ($this->effects === 'N') {
            return 'No';
        } else if ($this->effects === 'Y') {
            return 'Yes';
        } else {
            return 'Unknown';
        }
    }

    /**
     * @param Users $userClass
     * @param null|array $managers_with_project_role
     * @return array
     */
    public function fetchManagers($userClass, $managers_with_project_role = null)
    {
        $managers = array();

        if ($this->mastered_by
            && (!$managers_with_project_role || in_array('Master Due', $managers_with_project_role))) {
            $managers['mastered_by'] = $userClass->fetchById($this->mastered_by);
            $managers['mastered_by']->user_role_context = 'Master Due';
        }

        if ($this->production_coordinator
            && (!$managers_with_project_role || in_array('Rex Coordinator', $managers_with_project_role))) {
            $managers['production_coordinator'] = $userClass->fetchById($this->production_coordinator);
            $managers['production_coordinator']->user_role_context = 'Rex Coordinator';
        }

        if ($this->production_coordinator_topps
            && (!$managers_with_project_role || in_array('Topps Coordinator', $managers_with_project_role))) {
            $managers['production_coordinator_topps'] = $userClass->fetchById($this->production_coordinator_topps);
            $managers['production_coordinator_topps']->user_role_context = 'Topps Coordinator';
        }

        if ($this->assistant_brand_manager
            && (!$managers_with_project_role || in_array('Assistant Brand Manager', $managers_with_project_role))) {
            $managers['assistant_brand_manager'] = $userClass->fetchById($this->assistant_brand_manager);
            $managers['assistant_brand_manager']->user_role_context = 'Assistant Brand Manager';
        }

        if ($this->associate_project_manager
            && (!$managers_with_project_role || in_array('Associate Project Manager', $managers_with_project_role))) {
            $managers['associate_project_manager'] = $userClass->fetchById($this->associate_project_manager);
            $managers['associate_project_manager']->user_role_context = 'Associate Project Manager';
        }

        if ($this->brand_manager
            && (!$managers_with_project_role || in_array('Brand Manager', $managers_with_project_role))) {
            $managers['brand_manager'] = $userClass->fetchById($this->brand_manager);
            $managers['brand_manager']->user_role_context = 'Brand Manager';
        }

        if ($this->art_director
            && (!$managers_with_project_role || in_array('Art Director', $managers_with_project_role))) {
            $managers['art_director'] = $userClass->fetchById($this->art_director);
            $managers['art_director']->user_role_context = 'Art Director';
        }

        if ($this->lead_designer
            && (!$managers_with_project_role || in_array('Designer', $managers_with_project_role))) {
            $managers['lead_designer'] = $userClass->fetchById($this->lead_designer);
            $managers['lead_designer']->user_role_context = 'Designer';
        }

        if ($this->designer
            && (!$managers_with_project_role || in_array('Designer', $managers_with_project_role))) {
            $managers['designer'] = $userClass->fetchById($this->designer);
            $managers['designer']->user_role_context = 'Designer';
        }

        if ($this->subject_list_editor
            && (!$managers_with_project_role || in_array('Editor', $managers_with_project_role))) {
            $managers['subject_list_editor'] = $userClass->fetchById($this->subject_list_editor);
            $managers['subject_list_editor']->user_role_context = 'Editor';
        }

        if ($this->production_assistant
            && (!$managers_with_project_role || in_array('Production Assistant', $managers_with_project_role))) {
            $managers['production_assistant'] = $userClass->fetchById($this->production_assistant);
            $managers['production_assistant']->user_role_context = 'Production Assistant';
        }

        if ($this->project_manager_topps
            && (!$managers_with_project_role || in_array('Project Manager', $managers_with_project_role))) {
            $managers['project_manager_topps'] = $userClass->fetchById($this->project_manager_topps);
            $managers['project_manager_topps']->user_role_context = 'Project Manager';
        }

        return $managers;
    }

    public function requiresToppsSubjectIdOnSLUpload()
    {
        return (defined('ENABLE_TSID_REQUIREMENTS') && (bool)ENABLE_TSID_REQUIREMENTS);
        /*
        $category = $this->getProjectCategory();
        return ($category && $category->name === 'Baseball');
        */
    }

    public function get_subset_panels()
    {
        $res = mysql_query("SELECT sp.id subset_panel_id, sp.panel_code, su.name subset_name, pr.code project_code
                            FROM projects pr
                            INNER JOIN components co ON co.project_id = pr.id
                            INNER JOIN subsets su ON su.component_id = co.id
                            INNER JOIN subset_panels sp ON sp.subset_id = su.id
                            WHERE
                                pr.id = {$this->id}
                            ORDER BY pr.code, su.name, sp.panel_code");

        $subset_panels = array();
        while ($row = mysql_fetch_assoc($res)) {
            $subset_panels[] = $row;
        }
        return $subset_panels;
    }

    public function getAllContentDocuments()
    {
        $documentTable = new ProjectContentDocuments();
        $select = $documentTable->select()->order('dt_created DESC');
        return $this->findDependentRowset('ProjectContentDocuments', 'Project', $select);
    }

    public function getLastContentDocument()
    {
        $documentTable = new ProjectContentDocuments();
        $select = $documentTable->select()->order('dt_created DESC')->limit(1);
        return $this->findDependentRowset('ProjectContentDocuments', 'Project', $select)->current();
    }

    public function getFrameStatus()
    {
        $res = mysql_query("
            SELECT ss.frame
            FROM subset_status ss
            INNER JOIN subsets su on ss.subset_id = su.id
            INNER JOIN components co ON co.id = su.component_id
            WHERE co.project_id = {$this->id}");

        $frame_total_panels = 0;
        $frame_some_present = 0;
        $frame_all_present = 0;
        $frame_none_required = 0;
        $frame_none_present = 0;

        while ($row = mysql_fetch_assoc($res)) {
            $panel_info = json_decode($row['frame'], true);
            if ($panel_info) {
                if ($panel_info['status'] == 'none_required')
                    $frame_none_required++;
                else if ($panel_info['status'] == 'all_present')
                    $frame_all_present++;
                else if ($panel_info['status'] == 'none_present')
                    $frame_none_present++;
                else if ($panel_info['status'] == 'some_present')
                    $frame_some_present++;

                $frame_total_panels++;
            }
        }

        if (!$frame_total_panels || $frame_total_panels === $frame_none_required)
            return 'none_required';
        else if ($frame_none_present == $frame_total_panels)
            return 'none_present';
        else if (($frame_all_present == $frame_total_panels) || ($frame_all_present == $frame_total_panels - $frame_none_required))
            return 'all_present';
        else
            return 'some_present';
    }

    public function getDesignMasterStatus()
    {
        $subsets = $this->getSubsets();
        $not_routing = 0;
        $approved = 0;
        $rejected = 0;
        $out_for_proof = 0;
        $total = 0;

        foreach ($subsets as $subset) {
            $total++;
            if (!$subset->has_design_master()) {
                $not_routing++;
                continue;
            }
            $latestDM = $subset->get_latest_design_master(null);
            if (!$latestDM) return '';
            if ($latestDM->is_complete()) {
                $approved++;
                continue;
            }
            if ($latestDM->is_returned) {
                $rejected++;
                continue;
            } else {
                $out_for_proof++;
                continue;
            }
        }

        if (!$total || $total == $not_routing)
            return 'not_routing';
        else if ($total == $approved)
            return 'approved';
        else if ($total == $rejected)
            return 'rejected';
        else if ($total == $out_for_proof)
            return 'out_for_proof';
        else
            return 'mixed';
    }

    public function getBilledBy()
    {
        if (!$this->billed_by) return null;
        $usersClass = new Users();
        return $usersClass->fetchById($this->billed_by);
    }

    public function formatBilledDate()
    {
        return date("m/d/Y", strtotime($this->billed_date));
    }

    public function setBilled($billed, $user)
    {
        if ($billed) {
            $this->billed_date = new Zend_Db_Expr('NOW()');
            $this->billed = 1;

            if ($user) {
                $this->billed_by = $user->id;
            } else {
                $this->billed_by = new Zend_Db_Expr('NULL');
            }
        } else {
            $this->billed_by = new Zend_Db_Expr('NULL');
            $this->billed_date = new Zend_Db_Expr('NULL');
            $this->billed = 0;
        }
    }

    public function getNumSubsets()
    {
        $res = mysql_query("
            SELECT COUNT(*) numSubs
            FROM components co
            INNER JOIN subsets su ON co.id = su.component_id
            WHERE
                co.project_id = {$this->id}
            GROUP BY
                co.project_id");
        if ($row = mysql_fetch_assoc($res)) {
            return $row['numSubs'];
        }
        return 0;
    }

    public function getNumDNCCardFronts()
    {
        $num = 0;

        foreach ($this->getSubsets() as $subset) {
            $dncStatus = Subset::get_dnc_status($subset->id);
            if ($dncStatus != DNCStatus::NoDNC) {
                foreach ($subset->getCards(true, false) as $card) {
                    if ($card->do_not_compose != '') {
                        foreach ($card->getCardPanels() as $cardPanel) {
                            $num++;
                        }
                    }
                }
            }
        }

        return $num;
    }

    public function getNumCardPanelSidesFront()
    {
        $res = mysql_query("
            SELECT COUNT(*) numPanels
            FROM components co
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca on su.id = ca.subset_id
            INNER JOIN card_panels cp on ca.id = cp.card_id
            WHERE
                co.project_id = {$this->id}
                AND ca.active = 1
            GROUP BY
                co.project_id");

        if ($row = mysql_fetch_assoc($res)) {
            return $row['numPanels'];
        }

        return 0;
    }

    public function getNumDNCSubsets()
    {
        $num = 0;

        foreach ($this->getSubsets() as $subset) {
            if ($subset->all_dnc()) {
                $num++;
            }
        }

        return $num;
    }

    public function getNumDesignMasterUploads()
    {
        $res = mysql_query("
            SELECT COUNT(*) num
            FROM documents dm
            WHERE
                dm.project_id = {$this->id}
                AND dm.published = 1
            GROUP BY
                dm.project_id");

        if ($row = mysql_fetch_assoc($res)) {
            return $row['num'];
        }

        return 0;
    }

    protected $_pace_job = null;

    public function getPaceJob()
    {
        if ($this->_pace_job === null) {
            $paceJobsT = new PaceJobs();
            $this->_pace_job = $paceJobsT->fetchByProjectId($this->id);
        }

        return $this->_pace_job;
    }

    public function boardNumbersWithPaceJobPartsAssigned()
    {
        $boardNumbers = array();

        $q = "select distinct pjp.board_number AS board
                from pace_jobs pj
                inner join pace_job_parts pjp on pj.id = pjp.pace_job_id
                where
                    pj.project_id = {$this->id}
                    and pjp.board_number != 0
                    and pjp.job_part != ''";

        $res = mysql_query($q);

        while ($row = mysql_fetch_assoc($res)) {
            $boardNum = (int)$row['board'];

            if ($boardNum && !in_array($boardNum, $boardNumbers, true)) {
                $boardNumbers[] = $boardNum;
            }
        }

        sort($boardNumbers, SORT_NUMERIC);

        return $boardNumbers;
    }

    public function createEPaceJob($user_id)
    {
        $paceJobsClass = new PaceJobs();
        $paceJob = $paceJobsClass->fetchByProjectId($this->id);

        if ($paceJob)
            throw new Exception('A Job cannot be created because a Job is already associated with this batch. (' . $paceJob->job_number . ')');

        //set the EPace environment
        $is_staging = (TCF_APP_ENV === 'PROD') ? false : true;
        //$is_staging = false;
        //read the template job
        $job = new EPaceObject('Job', $is_staging);
        if ($job->read(EPACE_TEMPLATE_JOB) === false)
            throw new Exception($job->getError());
        //get the properties of the template job as the source properties
        $sourceJob = $job->getProperties();

        //set the source and override the target's jobType and description
        $cloneJob['Job'] = $sourceJob;
        $cloneJob['newPrimaryKey'] = NULL;
        $cloneJob['newParent'] = NULL;
        $cloneJob['JobAttributesToOverride']['jobType'] = 2;
        $cloneJob['JobAttributesToOverride']['description'] = substr($this->code . ' - ' . $this->name, 0, 49);

        //cloning can only be done with the EPaceAPI object at this time
        $epace = new EPaceAPI('clone', $is_staging);

        //clone the job
        if ($epace->cloneJob($cloneJob) === false)
            error_log('Clone job error - ' . $epace->getError());

        //get the details of the newly created target job
        $newJob = $epace->getData();

        //delete parts 4 & 5 if exists.
        //will not be deleted if more parts have been added to template job
        //must specify the parts to delete in descending order as only last part can be deleted
        $deleteParts = array('05', '04');
        $jobPart = new EPaceObject('JobPart', $is_staging);

        foreach ($deleteParts as $deletePart) {
            if ($jobPart->read(array('job' => $newJob->job, 'jobPart' => $deletePart))) {
                $this->_deleteJobPartCommissionDistributions($newJob->job, $deletePart);

                if ($jobPart->delete($newJob->job . ':' . $deletePart) === false) {
                    error_log('Delete job part error - ' . $jobPart->getError());
                }
            }
        }

        $paceJobsClass->insert(array(
            'project_id' => $this->id,
            'job_number' => $newJob->job,
            'updated_by' => $user_id
        ));

        return $newJob->job;
    }

    private function _deleteJobPartCommissionDistributions($job, $jobPart)
    {
        //set the EPace environment
        $is_staging = (TCF_APP_ENV === 'PROD') ? false : true;

        $jpcd = new EPaceObject('JobPartCommissionDistribution', $is_staging);

        $query = "SELECT id
                    FROM JobPartCommissionDistribution
                    WHERE job = '" . addslashes($job) . "'
                    AND jobpart = '" . addslashes($jobPart) . "'";

        $rows = $jpcd->getEPace()->query($query);

        foreach ($rows as $row) {
            $jpcd->delete($row->id);
        }

    }

    public function toArray()
    {
        $arr = parent::toArray();
        $arr['street_date_formatted'] = $this->street_date;
        if ($arr['street_date_formatted'] != '0000-00-00') {
            $arr['street_date_formatted'] = date('n/j/y', strtotime($arr['street_date_formatted']));
        }
        return $arr;
    }

    public function parseCY()
    {
        $cy = 0;
        $two = substr($this->code, 0, 2);

        if (ctype_digit($two)) {
            $cy = (int)$two;
        }

        return $cy;
    }

    public static function maxTier()
    {
        return 5;
    }

    public static function maxCompositionComplexity()
    {
        return 4;
    }
}
