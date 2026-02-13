<?php

require_once('KPIRepGenSchedule.php');
require_once('../includes/class.DesignTask.php');

class KPIRepGenDesign extends KPIRepGenSchedule
{
    public function search()
    {
        $table = array();

        foreach ($this->milestoneIds as $designTaskKey) {
            $estColName = DesignTask::$design_milestones[$designTaskKey]['estimated_date'];
            $actColName = DesignTask::$design_milestones[$designTaskKey]['actual_date'];

            if ($this->start && $this->end) {
                $dateRangeWhere = "
                    AND (
                            (s.{$estColName} >= '{$this->start}' AND s.{$estColName} <= '{$this->end}')
                            OR
                            (s.{$actColName} != '0000-00-00 00:00:00'
                                 AND s.{$actColName} >= '{$this->start}' 
                                 AND s.{$actColName} <= '{$this->end}')
                        )
                ";
            } else {
                $dateRangeWhere = "";
            }

            $query = "SELECT
                s.name groupName,
                pr.code projectCode,
                DATE(s.{$estColName}) AS estimate,
                IF(s.{$actColName} != '0000-00-00 00:00:00', DATE(s.{$actColName}), '') AS actual
            FROM projects pr
            INNER JOIN components c ON c.project_id = pr.id
            INNER JOIN subsets s ON c.id = s.component_id
            WHERE
                pr.id IN (" . implode(',', $this->projectIds) . ")
                AND s.design_not_required = 0
                AND s.{$estColName} != '0000-00-00 00:00:00'
                {$dateRangeWhere}
            ORDER BY pr.code, s.name";

            $resPgm = mysql_query($query);

            while ($rowPgm = mysql_fetch_assoc($resPgm)) {
                $table[] = array(
                    'projectCode' => $rowPgm['projectCode'],
                    'groupName' => $rowPgm['groupName'],
                    'milestone' => DesignTask::$design_milestones[$designTaskKey]['name'],
                    'estimate' => $rowPgm['estimate'],
                    'actual' => $rowPgm['actual'],
                );
            }

        }

        return $table;
    }
}