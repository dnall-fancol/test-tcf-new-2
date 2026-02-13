<?php

require_once('KPIRepGenSchedule.php');

class KPIRepGenPrepress extends KPIRepGenSchedule
{
    public function search()
    {
        if ($this->start && $this->end) {
            $dateRangeWhere = "
                AND (
                    (pgm.estimated_date >= '{$this->start}' AND pgm.estimated_date <= '{$this->end}')
                    OR
                    (pgm.actual_date IS NOT NULL 
                         AND pgm.actual_date >= '{$this->start}' 
                         AND pgm.actual_date <= '{$this->end}')
                )
            ";
        } else {
            $dateRangeWhere = "";
        }

        $query = "SELECT
                pgm.estimated_date,
                IF(pgm.actual_date IS NOT NULL, pgm.actual_date, '') AS actual_date,
                s.name subset_name,
                pgm.board_number,
                pr.code project_code,
                m.name milestone_name
            FROM proofgroup_milestones pgm
            INNER JOIN project_milestones pm ON pm.id = pgm.project_milestone_id
            INNER JOIN milestones m ON pm.milestone_id = m.id 
                                        AND m.id IN (" . implode(',', $this->milestoneIds) . ")
            INNER JOIN projects pr ON pm.project_id = pr.id 
                                        AND pr.id IN (" . implode(',', $this->projectIds) . ")
            LEFT JOIN subsets s ON pgm.subset_id = s.id
            WHERE
                pgm.applicable
                AND (pgm.subset_id IS NOT NULL OR pgm.board_number IS NOT NULL)
                AND pgm.estimated_date IS NOT NULL
                {$dateRangeWhere}
            ORDER BY pr.code, s.name, pgm.board_number";

        $resPgm = mysql_query($query);
        $table = array();

        while ($rowPgm = mysql_fetch_assoc($resPgm)) {
            $groupName = "";

            if ($rowPgm['subset_name']) {
                $groupName .= " {$rowPgm['subset_name']}";
            }

            if ($rowPgm['board_number']) {
                $groupName .= " Board: {$rowPgm['board_number']}";
            }

            $table[] = array(
                'projectCode' => $rowPgm['project_code'],
                'groupName' => trim($groupName),
                'milestone' => $rowPgm['milestone_name'],
                'estimate' => $rowPgm['estimated_date'],
                'actual' => $rowPgm['actual_date'],
            );
        }

        return $table;
    }
}
