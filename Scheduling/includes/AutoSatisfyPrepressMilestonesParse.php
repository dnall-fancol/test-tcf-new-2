<?php

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

require_once(PATH_APPLICATION_BASE . 'includes/quickCSVToAssoc.php');
require_once(PATH_APPLICATION_BASE . 'includes/class.Milestones.php');

class AutoSatisfyPrepressMilestonesParse
{
    private $csvTable;
    private $errors = array();
    private $results = array();
    public static $requiredCols = array('Project', 'Group', 'Milestone', 'Completed?');
    private $allMilestoneNames = array();
    private $user;

    public function __construct($csvTable, User $user)
    {
        $this->csvTable = $csvTable;
        $this->user = $user;
        $milestonesT = new Milestones();

        foreach ($milestonesT->fetchAllMilestones() as $allMilestone) {
            $this->allMilestoneNames[] = $allMilestone->name;
        }
    }

    public function verify()
    {
        if (count($this->csvTable)) {
            foreach ($this->csvTable as $csvRowKey => $reportRow) {
                $rowNum = $csvRowKey + 1;

                if (empty($reportRow['Project'])
                    || empty($reportRow['Group'])
                    || empty($reportRow['Milestone'])
                    || (!empty($reportRow['Completed?'])
                        && (stripos($reportRow['Completed?'], 'move') !== false
                            || stripos($reportRow['Completed?'], 'change') !== false))) {
                    continue;
                }

                foreach (self::$requiredCols as $requiredCol) {
                    if (!isset($reportRow[$requiredCol])) {
                        $this->errors[] = "Column not found: {$requiredCol}";
                        continue;
                    }

                    $reqColVal = trim($reportRow[$requiredCol]);

                    if (empty($reqColVal)) {
                        $this->errors[] = "Row column is empty: {$rowNum} - {$requiredCol}";
                    }
                }

                if (!in_array(trim($reportRow['Milestone']), $this->allMilestoneNames)) {
                    $this->errors[] = "Milestone name not found in CF: {$rowNum} - {$reportRow['Milestone']}";
                }
            }
        } else {
            $this->errors[] = "No rows found in upload.";
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function qetResults()
    {
        return $this->results;
    }

    public function update()
    {
        $curDate = date("Y-m-d H:i:s");

        foreach ($this->csvTable as $reportRow) {
            $projectCode = trim($reportRow['Project']);
            $subsetName = trim($reportRow['Group']);
            $milestoneName = trim($reportRow['Milestone']);
            $completedQ = trim($reportRow['Completed?']);
            $updateQ = null;

            if ($projectCode && $subsetName && $milestoneName) {
                if (!empty($completedQ)
                    && (stripos($completedQ, 'move') !== false
                        || stripos($completedQ, 'change') !== false)) {
                    $this->addResult(
                        $projectCode,
                        $subsetName,
                        $milestoneName,
                        "Ignored move/change"
                    );

                    continue;
                }

                $completeType = 'complete';
                $completeSql = ', applicable = 1';
                $whereApplicableSql = '';

                if (stripos($completedQ, 'cancel') !== false) {
                    $completeType = 'cancel';
                    $completeSql = ", applicable = 0";
                    $whereApplicableSql = " and proofgroup_milestones.applicable = 1 ";
                }

                if (stripos($subsetName, 'Board ') === 0) {
                    $groupSplit = explode(" ", $subsetName);

                    if (count($groupSplit) === 2) {
                        $boardNum = (int)$groupSplit[1];

                        if ($boardNum) {
                            $updateQ = "update proofgroup_milestones
                                inner join project_milestones on proofgroup_milestones.project_milestone_id = project_milestones.id  
                                inner join milestones on project_milestones.milestone_id = milestones.id
                                inner join projects on project_milestones.project_id = projects.id
                                set notes              = 'Auto up sat {$curDate}',
                                    actual_date        = proofgroup_milestones.estimated_date,
                                    actual_date_set_at = now(),
                                    manual_set         = 1,
                                    manual_set_by      = {$this->user->id},
                                    actual_date_set_dt = now(){$completeSql}
                                where 
                                  proofgroup_milestones.estimated_date is not null
                                  {$whereApplicableSql}
                                  and (proofgroup_milestones.actual_date is null OR (proofgroup_milestones.applicable = 0 AND '{$completeType}' = 'complete'))
                                  and projects.code = '{$projectCode}'
                                  and proofgroup_milestones.board_number = {$boardNum}
                                  and milestones.name = '{$milestoneName}'";
                        }
                    }
                } else {
                    $updateQ = "update proofgroup_milestones
                        inner join subsets on proofgroup_milestones.subset_id = subsets.id
                        inner join components on subsets.component_id = components.id
                        inner join projects on components.project_id = projects.id
                        inner join project_milestones on proofgroup_milestones.project_milestone_id = project_milestones.id  
                                                             and projects.id = project_milestones.project_id
                        inner join milestones on project_milestones.milestone_id = milestones.id
                        set notes              = 'Auto up sat {$curDate}',
                            actual_date        = proofgroup_milestones.estimated_date,
                            actual_date_set_at = now(),
                            manual_set         = 1,
                            manual_set_by      = {$this->user->id},
                            actual_date_set_dt = now(){$completeSql}
                        where 
                          proofgroup_milestones.estimated_date is not null
                          {$whereApplicableSql}
                          and (proofgroup_milestones.actual_date is null OR (proofgroup_milestones.applicable = 0 AND '{$completeType}' = 'complete'))
                          and projects.code = '{$projectCode}'
                          and subsets.name = '{$subsetName}'
                          and milestones.name = '{$milestoneName}'";
                }

                if ($updateQ) {
                    mysql_query($updateQ);

                    if (mysql_error()) {
                        $this->addResult(
                            $projectCode,
                            $subsetName,
                            $milestoneName,
                            "Database error: " . mysql_error()
                        );
                    } else {
                        $this->addResult(
                            $projectCode,
                            $subsetName,
                            $milestoneName,
                            "Rows to {$completeType}: " . mysql_affected_rows()
                        );
                    }
                } else {
                    $this->addResult(
                        $projectCode,
                        $subsetName,
                        $milestoneName,
                        "Error parsing row for update query"
                    );
                }
            }
        }
    }

    private function addResult($project, $group, $milestone, $result)
    {
        $this->results[] = array(
            'Project' => $project,
            'Group' => $group,
            'Milestone' => $milestone,
            'Result' => $result,
        );
    }
}
