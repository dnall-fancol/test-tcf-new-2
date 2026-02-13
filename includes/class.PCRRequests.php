<?php
require_once('class.PCRSubsets.php');
require_once('class.PCRAdditionalSubsets.php');
require_once('class.PCRRequestChangeTypes.php');
require_once('class.PCRChangeTypes.php');
require_once('class.PCRStatuses.php');
require_once('class.Projects.php');
require_once('class.PCRRequest.php');
require_once('class.PCRPriorities.php');
require_once('class.PCRLogs.php');
require_once('class.PCRDistributionTypes.php');
require_once('class.PCREmails.php');
require_once('class.PCRDistributionContacts.php');
require_once('class.PCRProjectDistributionOverrides.php');
require_once(PATH_APPLICATION_BASE . 'ProductChangeRequest\\function.detectProjectDistributionType.php');

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class PCRRequests extends TableBaseAbstract
{
    protected $_name = 'pcr_requests';
    protected $_rowClass = 'PCRRequest';

    /**
     * @param int $id
     * @return PCRRequest|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchProjectsForLists()
    {
        $projectsT = new Projects();
        $sel = $projectsT->select()->setIntegrityCheck(false)->from(array('pr' => 'projects'));
        $sel->joinLeft(array('pcr' => 'pcr_requests'), 'pr.id = pcr.project_id', array());
        $sel->joinLeft(array('stat' => 'pcr_statuses'), 'pcr.status_id = stat.id', array());
        //$sel->where("(pcr.archived = 0 OR pcr.archived IS NULL)");
        $sel->where("(pr.active AND NOT pr.shipped_product) OR (stat.name = 'Pending' OR stat.name = 'Approved')");
        $sel->group(array('pr.id'));
        $sel->order(array('pr.code'));
        return $projectsT->fetchAll($sel);
    }

    /**
     * @param $status_id
     * @param $project_id
     * @param $subset_id
     * @param $change_type_id
     * @param $priority_id
     * @param $urgent
     * @param $for_engineering_meeting
     * @param $staged
     * @param $sort_col
     * @param $sort_direction
     * @param null $start
     * @param null $length
     * @param bool $getTotalOnly
     *
     * @return PCRRequest[]
     */
    public function listSearch($status_id, $project_id, $subset_id, $change_type_id, $project_division_id, $priority_id,
                               $urgent, $for_engineering_meeting, $staged, $sort_col, $sort_direction,
                               $start = null, $length = null, $getTotalOnly = false)
    {

        $sel = $this->select();

        if ($getTotalOnly) {
            $sel->from(array('pcr_r' => 'pcr_requests'), array('total' => 'COUNT(DISTINCT pcr_r.id)'));
        } else {
            $sel->from(array('pcr_r' => 'pcr_requests'));
        }

        $sel
            ->join(array('pcr_st' => 'pcr_statuses'),
                'pcr_r.status_id = pcr_st.id',
                array())
            ->join(array('pcr_pri' => 'pcr_priorities'),
                'pcr_r.priority_id = pcr_pri.id',
                array())
            ->join(array('proj' => 'projects'),
                'pcr_r.project_id = proj.id',
                array())
            ->joinLeft(array('pcr_sub' => 'pcr_subsets'),
                'pcr_r.id = pcr_sub.request_id',
                array())
            ->joinLeft(array('pcr_req_ct' => 'pcr_request_change_types'),
                'pcr_r.id = pcr_req_ct.pcr_request_id',
                array())
            ->joinLeft(array('pcr_ct' => 'pcr_change_types'),
                'pcr_req_ct.pcr_change_type_id = pcr_ct.id',
                array());

        $sel->where("pcr_r.archived = 0");

        if (!empty($status_id)) {
            $sel->where("pcr_r.status_id = ?", $status_id);
        }

        if (!empty($project_id)) {
            $sel->where("pcr_r.project_id = ?", $project_id);
        }

        if (!empty($project_division_id)) {
            $sel->where("proj.project_division_id = ?", $project_division_id);
        }

        if ($staged === 'staged') {
            $sel->where("proj.code NOT LIKE 'T%'");
        } else if ($staged === 'unstaged') {
            $sel->where("proj.code LIKE 'T%'");
        }

        if (!empty($change_type_id)) {
            $sel->where("pcr_req_ct.pcr_change_type_id = ?", $change_type_id);
        }

        if (!empty($priority_id)) {
            $sel->where("pcr_r.priority_id = ?", $priority_id);
        }

        if (!empty($urgent)) {
            $sel->where("pcr_r.urgent = ?", $urgent);
        }

        if (!empty($for_engineering_meeting)) {
            $sel->where("pcr_r.for_engineering_meeting = ?", $for_engineering_meeting);
        }

        if (!empty($subset_id)) {
            $split = explode('_', $subset_id);
            $sub_id = array_pop($split);

            if (count($split)) {
                if ($split[0] === 'pcr') {
                    $sel->where("pcr_sub.pcr_subset_id = ?", $sub_id);
                } else {
                    $sel->where("pcr_sub.subset_id = ?", $sub_id);
                }
            }
        }

        if ($getTotalOnly) {
            $fetched = $this->fetchAll($sel);
            return $fetched[0]['total'];
        }

        $sel->group('pcr_r.id');

        if ($sort_col === 'created_at') {
            $sel->order(array('pcr_r.created_at ' . $sort_direction));
        } else if ($sort_col === 'due_on') {
            $sel->order(array('pcr_r.due_on ' . $sort_direction));
        } else if ($sort_col === 'status') {
            $sel->order(array('pcr_st.name ' . $sort_direction));
        } else if ($sort_col === 'priority') {
            $sel->order(array('pcr_pri.name ' . $sort_direction));
        } else if ($sort_col === 'project') {
            $sel->order(array('proj.code ' . $sort_direction));
        } else if ($sort_col === 'change_type') {
            $sel->order(array('pcr_ct.name ' . $sort_direction));
        } else if ($sort_col === 'status_last_updated_at') {
            $sel->order(array('pcr_r.status_last_updated_at ' . $sort_direction));
        }

        if ($start !== null && $length !== null && $length != -1) {
            $sel->limit((int)$length, (int)$start);
        }

        return $this->fetchAll($sel);
    }

    public function runProjectArchival()
    {
        mysql_query("update pcr_requests
                inner join projects on pcr_requests.project_id = projects.id
                set pcr_requests.archived = 1
                where pcr_requests.archived = 0
                  and projects.active = 0
                  and projects.shipped_product = 1");

        mysql_query("update pcr_requests
                inner join projects on pcr_requests.project_id = projects.id
                set pcr_requests.archived = 0
                where pcr_requests.archived = 1
                  and (projects.active = 1
                    or projects.shipped_product = 0)");
    }
}
