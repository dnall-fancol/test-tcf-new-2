<?php

class TWSRSubsetInfo extends TWSRGroupInfo
{
    public function groupIdDisplay()
    {
        return $this->groupId;
    }

    protected function fetchProofGroupMilestone($milestoneSysName)
    {
        return ScheduleQuickDateFuncs::dateForMilestoneAndSubset($milestoneSysName, $this->groupId);
    }

    protected function fetchProofGroupMilestoneEstimate($milestoneSysName)
    {
        return ScheduleQuickDateFuncs::dateForMilestoneAndSubset($milestoneSysName, $this->groupId, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);
    }

    protected function fetchPaceJobPart($paceJobId)
    {
        $jpT = new PaceJobParts();
        return $jpT->fetchByPaceJobAndSubsetID($paceJobId, $this->groupId);
    }

    public function displayGroupName()
    {
        return $this->groupName;
    }

    public function fillStickerType()
    {
        $res = mysql_query("SELECT GROUP_CONCAT(DISTINCT at.name SEPARATOR ',') AS auto_types
                FROM cards ca
                INNER JOIN card_panels cap ON ca.id = cap.card_id
                INNER JOIN card_subjects cs ON cap.id = cs.card_panel_id
                INNER JOIN card_subject_auto_types at ON cs.auto_type_id = at.id
                WHERE 
                    ca.subset_id = {$this->groupId}
                    AND ca.active = 1
                GROUP BY ca.subset_id");

        $row = mysql_fetch_assoc($res);

        $this->stickerType = $row['auto_types'];
    }

    public function fillPrePro()
    {
        $schedPrep = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('prepro_meet', $this->groupId, ScheduleQuickDateFuncs::DATE_TYPE_ACTUAL, true, true);

        if ($schedPrep) {
            $this->prePro = date('m/d/y', strtotime($schedPrep));
        }
    }
}
