<?php

require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DesignTask.php');

class WeeklyTDSReportCSV
{
    protected $startDate;
    protected $endDate;
    protected $startDisplay;
    protected $endDisplay;
    protected $generatedDisplay;
    protected $subjectListEditUserName;
    protected $subjectListEditor;
    protected $messageDescriptionBuilder = array();
    protected $recipients;

    public function __construct($startDate, $endDate)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    /**
     * @param Milestone[] $includeMilestones
     * @param Milestone[] $excludeMilestones
     * @return array
     */
    protected function getDataForMilestones($includeMilestones, $excludeMilestones, ProjectCategory $projectCategory)
    {
        $pgmT = new ProofGroupMilestones();
        $includeIds = array_map(function ($inc) {
            return $inc->id;
        }, $includeMilestones);

        $excludeIds = array_map(function ($inc) {
            return $inc->id;
        }, $excludeMilestones);

        $overallEstimatedDates = $pgmT->fetchColDateBetweenWindow('estimated_date', $this->startDate, $this->endDate, $includeIds, $excludeIds, $projectCategory);
        $overallActualDates = $pgmT->fetchColDateBetweenWindow('actual_date', $this->startDate, $this->endDate, $includeIds, $excludeIds, $projectCategory);
        $overallAllPastDue = $pgmT->fetchPastDueWindow($this->startDate, $this->endDate, $includeIds, $excludeIds, $projectCategory);

        $overallEstimatedLastWeek = array();
        $overallnumOnTimeForWeek = 0;

        foreach ($overallEstimatedDates as $overallEstimatedDate) {
            $overallEstimatedLastWeek[] = $overallEstimatedDate->id;

            if ($overallEstimatedDate->actual_date && $overallEstimatedDate->getVariance() <= 0) {
                $overallnumOnTimeForWeek++;
            }
        }

        $overallEstimatedForWeek = count($overallEstimatedDates);

        $overallCompletedLastWeekNotIncluded = 0;

        foreach ($overallActualDates as $overallActualDate) {
            if ((!in_array($overallActualDate->id, $overallEstimatedLastWeek)) || ($overallActualDate->getVariance() > 0)) {
                $overallCompletedLastWeekNotIncluded++;
            }
        }

        $overallPercentCompletedFromEstimated = ($overallEstimatedForWeek) ? ($overallnumOnTimeForWeek / $overallEstimatedForWeek) * 100 : 100;
        $overallPercentCompletedFromEstimated = round($overallPercentCompletedFromEstimated);

        return array(
            'overallEstimatedForWeek' => $overallEstimatedForWeek,
            'overallnumOnTimeForWeek' => $overallnumOnTimeForWeek,
            'overallPercentCompletedFromEstimated' => $overallPercentCompletedFromEstimated,
            'overallCompletedLastWeekNotIncluded' => $overallCompletedLastWeekNotIncluded,
            'overallAllPastDue' => count($overallAllPastDue)
        );
    }

    protected function getSingleMilestoneDescription($milestoneSystemName, ProjectCategory $projectCategory)
    {
        $milestonesT = new Milestones();
        $exclude = array();
        $include = array(
            $milestonesT->fetchBySystemName($milestoneSystemName)
        );

        $data = $this->getDataForMilestones($include, $exclude, $projectCategory);
        $data['milestone'] = $milestoneSystemName;
        $data['project_category'] = $projectCategory->name;
        return $data;
    }

    protected function getCombinedMilestonesDescription($includeMilestones, $excludeMilestones)
    {
        $milestoneNames = array();

        if (count($includeMilestones)) {
            foreach ($includeMilestones as $milestoneO) {
                $milestoneNames[] = $milestoneO->name;
            }
        } else if (count($excludeMilestones)) {
            $milestonesT = new Milestones();
            $allMilestones = $milestonesT->fetchAllMilestones();
            $excludeMilestoneIds = array();

            foreach ($excludeMilestones as $excludeMilestone) {
                $excludeMilestoneIds[] = $excludeMilestone->id;
            }

            foreach ($allMilestones as $allMilestone) {
                if (!in_array($allMilestone->id, $excludeMilestoneIds)) {
                    $milestoneNames[] = $allMilestone->name;
                }
            }
        }

        $data = $this->getDataForMilestones($includeMilestones, $excludeMilestones);
        $desc = $this->milestoneResultsToText($milestoneNames, $data);

        $scheduleLabel = 'Overall Schedule';

        if ($this->subjectListEditor) {
            $includedMilestoneNames = array_map(function ($milestone) {
                return $milestone->name;
            }, $includeMilestones);

            $scheduleLabel = implode(" / ", $includedMilestoneNames);
        }

        return "<br/><br/><b>{$scheduleLabel}</b><br/>" . $desc;
    }

    /**
     * @param array $milestoneNames
     * @param array $data
     * @param boolean $includePastDueLink
     * @return string
     */
    protected function milestoneResultsToText($milestoneNames, $data, $includePastDueLink = true)
    {
        $milestoneNames = array_unique($milestoneNames);
        $milestoneNamesStr = implode(", ", $milestoneNames);

        $desc = "There were {$data['overallEstimatedForWeek']} {$milestoneNamesStr} milestones estimated to complete last week.";
        $desc .= "<br/>{$data['overallnumOnTimeForWeek']} were completed on time ({$data['overallPercentCompletedFromEstimated']}%).";
        $desc .= "<br/>An additional {$data['overallCompletedLastWeekNotIncluded']} past-due {$milestoneNamesStr} milestones were satisfied.";

        if ($includePastDueLink) {
            $link = URL_APPLICATION_BASE . 'Scheduling/listAllPastDueMilestones.php';
            $desc .= "<br/><a href='{$link}' target='_blank'>" . count($data['overallAllPastDue']) . '</a> milestones remain past due.';
        } else {
            $desc .= "<br/>" . count($data['overallAllPastDue']) . ' milestones remain past due.';
        }

        return $desc;
    }

    public function getCPSDescription()
    {
        $q = "select 
                    project_categories.name as pc_name,
                    proof_sets.version,
                    proof_set_types.name as pst_name, 
                    proof_set_pages.card_panel_id,
                    proof_set_pages.card_panel_side,
                    proof_set_pages.status,
                    proof_set_pages.common
                from proof_sets
                inner join proof_set_types on proof_sets.proof_set_type = proof_set_types.id
                inner join proof_set_pages on proof_sets.id = proof_set_pages.proof_set_id AND proof_set_pages.is_blank = 0
                inner join projects on proof_set_pages.project_code = projects.code
                inner join project_categories on projects.project_category_id = project_categories.id
                left join card_panels on proof_set_pages.card_panel_id = card_panels.id
                left join cards on card_panels.card_id = cards.id
                where 
                    proof_sets.date_published != '0000-00-00 00:00:00'
                    and DATE(proof_sets.date_checked_in) >= '{$this->startDate}'
                    and DATE(proof_sets.date_checked_in) <= '{$this->endDate}'
                    and proof_set_types.name in ('subset', 'board', 'imposed')
                    and (card_panels.id is null or cards.active = 1)
                ";

        $stats = array();
        $res = mysql_query($q);

        while ($row = mysql_fetch_assoc($res)) {
            $key_ = "{$row['pst_name']} R{$row['version']} {$row['card_panel_side']}";
            $keyRej = $key_ . " Rejected";
            $keyRet = $key_ . " Returned";

            if (!array_key_exists($row['pc_name'], $stats) || !array_key_exists($keyRej, $stats[$row['pc_name']])) {
                $stats[$row['pc_name']][$keyRej] = 0;
            }

            if (!array_key_exists($keyRet, $stats[$row['pc_name']])) {
                $stats[$row['pc_name']][$keyRet] = 0;
            }

            if ($row['card_panel_id']) {
                $stats[$row['pc_name']][$keyRet]++;

                if ($row['status'] === 'R') {
                    $stats[$row['pc_name']][$keyRej]++;
                }
            } else if ($row['common']) {
                $stats[$row['pc_name']][$keyRet]++;

                if ($row['status'] === 'R') {
                    $stats[$row['pc_name']][$keyRej]++;
                }
            }
        }

        foreach ($stats as &$pcStats) {
            //ksort($pcStats);
            uksort($pcStats, 'sortGroupStatusCol');
        }

        ksort($stats);

        return $stats;
    }

    public static function breakoutKeyForSorting($key)
    {
        $keySplit = explode(' ', $key);

        return array(
            'group' => $keySplit[0],
            'version' => $keySplit[1],
            'side' => $keySplit[2],
            'status' => $keySplit[3],
        );
    }

    protected function getDataForDesignMilestone($includeMilestone)
    {
        if (!isset(DesignTask::$design_milestones[$includeMilestone])) {
            throw new Exception($includeMilestone . ' not found in task list.');
        }

        $designTaskInfo = DesignTask::$design_milestones[$includeMilestone];

        $overallEstimatedDates = DesignTask::fetchColDateBetween($designTaskInfo, 'estimated_date', $this->startDate, $this->endDate, $this->subjectListEditor);
        $overallActualDates = DesignTask::fetchColDateBetween($designTaskInfo, 'actual_date', $this->startDate, $this->endDate, $this->subjectListEditor);
        $overallAllPastDue = DesignTask::fetchPastDue($designTaskInfo, $this->subjectListEditor);

        $overallEstimatedLastWeek = array();
        $overallnumOnTimeForWeek = 0;

        foreach ($overallEstimatedDates as $overallEstimatedDate) {
            $overallEstimatedLastWeek[] = $overallEstimatedDate->id;

            if ($overallEstimatedDate->is_satisfied() && $overallEstimatedDate->getVariance() <= 0) {
                $overallnumOnTimeForWeek++;
            }
        }

        $overallEstimatedForWeek = count($overallEstimatedDates);

        $overallCompletedLastWeekNotIncluded = 0;

        foreach ($overallActualDates as $overallActualDate) {
            if ((!in_array($overallActualDate->id, $overallEstimatedLastWeek)) || ($overallActualDate->getVariance() > 0)) {
                $overallCompletedLastWeekNotIncluded++;
            }
        }

        $overallPercentCompletedFromEstimated = ($overallEstimatedForWeek) ? ($overallnumOnTimeForWeek / $overallEstimatedForWeek) * 100 : 100;
        $overallPercentCompletedFromEstimated = round($overallPercentCompletedFromEstimated);

        return array(
            'overallEstimatedForWeek' => $overallEstimatedForWeek,
            'overallnumOnTimeForWeek' => $overallnumOnTimeForWeek,
            'overallPercentCompletedFromEstimated' => $overallPercentCompletedFromEstimated,
            'overallCompletedLastWeekNotIncluded' => $overallCompletedLastWeekNotIncluded,
            'overallAllPastDue' => $overallAllPastDue
        );
    }

    protected function getSingleDesignMilestoneDescription($milestoneSystemName)
    {
        $milestoneName = DesignTask::$design_milestones[$milestoneSystemName]['name'];

        $include = array(
            $milestoneName
        );

        $data = $this->getDataForDesignMilestone($milestoneSystemName);
        $desc = $this->milestoneResultsToText($include, $data, false);

        return "<br/><br/><b>{$milestoneName}</b><br/>" . $desc;
    }

    public function addSingleDesignMilestoneEntry($milestoneSystemName)
    {
        $this->messageDescriptionBuilder .= $this->getSingleDesignMilestoneDescription($milestoneSystemName);
    }

    public function addSingleMilestoneEntry($milestoneSystemName, ProjectCategory $projectCategory)
    {
        $this->messageDescriptionBuilder[] = $this->getSingleMilestoneDescription($milestoneSystemName, $projectCategory);
    }

    public function addMultipleMilestoneEntry($includeSystemNames, $excludeSystemNames)
    {
        $milestonesT = new Milestones();
        $excludeMilestones = array();
        $includeMilestones = array();

        foreach ($includeSystemNames as $includeSystemName) {
            $includeMilestones[] = $milestonesT->fetchBySystemName($includeSystemName);
        }

        foreach ($excludeSystemNames as $excludeSystemName) {
            $excludeMilestones[] = $milestonesT->fetchBySystemName($excludeSystemName);
        }

        $this->messageDescriptionBuilder .= $this->getCombinedMilestonesDescription($includeMilestones, $excludeMilestones);
    }


    public function getRows()
    {
        return $this->messageDescriptionBuilder;
    }
}
