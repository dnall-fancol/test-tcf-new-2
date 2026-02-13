<?php

class TWSRBoardInfo extends TWSRGroupInfo
{
    private $boardGroupNameFormatted;

    public function groupIdDisplay()
    {
        return '';
    }

    protected function fetchProofGroupMilestone($milestoneSysName)
    {
        return ScheduleQuickDateFuncs::dateForMilestoneAndBoard($milestoneSysName, $this->projectId, $this->groupId);
    }

    protected function fetchProofGroupMilestoneEstimate($milestoneSysName)
    {
        return ScheduleQuickDateFuncs::dateForMilestoneAndBoard($milestoneSysName, $this->projectId, $this->groupId, null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);
    }

    protected function fetchPaceJobPart($paceJobId)
    {
        $jpT = new PaceJobParts();
        return $jpT->fetchByPaceJobAndBoardNo($paceJobId, $this->groupId);
    }

    public function displayGroupName()
    {
        if ($this->boardGroupNameFormatted === null) {
            $this->boardGroupNameFormatted = $this->groupName;

            $resCardSubjectInGroup = mysql_query("SELECT cs.team
                            FROM subsets su
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                su.proof_by_board = 1
                                AND co.project_id = {$this->projectId}
                                AND cp.board = {$this->groupId}
                                AND ca.active = 1
                                AND LENGTH(cs.team) > 0
                            ORDER BY cs.id
                            LIMIT 1");

            $rowCardSubjectInGroup = mysql_fetch_assoc($resCardSubjectInGroup);

            if ($rowCardSubjectInGroup) {
                $this->boardGroupNameFormatted .= "\n{$rowCardSubjectInGroup['team']}";
            }
        }

        return $this->boardGroupNameFormatted;
    }

    public function fillStickerType()
    {
        $res = mysql_query("SELECT GROUP_CONCAT(DISTINCT at.name SEPARATOR ',') AS auto_types
                FROM components co
                INNER JOIN subsets su ON co.id = su.component_id
                INNER JOIN cards ca ON su.id = ca.subset_id
                INNER JOIN card_panels cap ON ca.id = cap.card_id
                INNER JOIN card_subjects cs ON cap.id = cs.card_panel_id
                INNER JOIN card_subject_auto_types at ON cs.auto_type_id = at.id
                WHERE 
                    co.project_id = {$this->projectId}
                    AND su.proof_by_board = 1
                    AND cap.board = {$this->groupId}
                    AND ca.active = 1
                GROUP BY ca.subset_id");

        $row = mysql_fetch_assoc($res);

        $this->stickerType = $row['auto_types'];
    }

    public function fillPrePro()
    {
        $schedPrep = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('prepro_meet', $this->projectId, $this->groupId, null, ScheduleQuickDateFuncs::DATE_TYPE_ACTUAL, true, true);

        if ($schedPrep) {
            $this->prePro = date('m/d/y', strtotime($schedPrep));
        }
    }
}
