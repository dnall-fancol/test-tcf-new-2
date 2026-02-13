<?php

require_once('../includes/class.DesignTask.php');

// this script searches for all satisfied files to printer proofgroup milestones
// then it satisfies all unsatisfied proofgroup milestones in the same group

// find all proofgroup milestones where files to printer is complete
$f2pCompletePGMRes = mysql_query("SELECT pgm.id, pm.project_id, pgm.subset_id, pgm.board_number, pgm.actual_date
        FROM proofgroup_milestones pgm
        INNER JOIN project_milestones pm ON pgm.project_milestone_id = pm.id
        INNER JOIN milestones m ON pm.milestone_id = m.id
        WHERE 
            m.system_name = 'files_print'
            AND pgm.actual_date IS NOT NULL
        ");

while ($f2pCompletePGMRow = mysql_fetch_assoc($f2pCompletePGMRes)) {
    if ($f2pCompletePGMRow['subset_id']) {
        $subsetWhere = " AND pgm.subset_id = {$f2pCompletePGMRow['subset_id']} ";
    } else {
        $subsetWhere = " AND pgm.subset_id IS NULL ";
    }

    if ($f2pCompletePGMRow['board_number']) {
        $boardWhere = " AND pgm.board_number = {$f2pCompletePGMRow['board_number']} ";
    } else {
        $boardWhere = " AND pgm.board_number IS NULL ";
    }

    // update all proof group milestones for groups where files to printer is complete, but other milestones are incomplete
    // mark them as complete
    mysql_query("UPDATE
        proofgroup_milestones pgm
        INNER JOIN project_milestones pm ON pgm.project_milestone_id = pm.id
        INNER JOIN milestones m ON pm.milestone_id = m.id
        set 
            pgm.actual_date = '{$f2pCompletePGMRow['actual_date']}',
            pgm.actual_date_set_at = now(),
            actual_date_set_dt = now(),
            notes              = 'Satisfied by F2P',
            system_set_message = 'Front - 100% | Back - 100% - Files to printer satisfies milestone:100'
        WHERE 
            m.system_name <> 'files_print'
            AND pgm.actual_date IS NULL
            AND pm.project_id = {$f2pCompletePGMRow['project_id']}
            {$subsetWhere}
            {$boardWhere}
        ");

    if ($f2pCompletePGMRow['subset_id'] && !$f2pCompletePGMRow['board_number']) {
        foreach (DesignTask::$design_milestones as $designMilestone) {
            mysql_query("UPDATE subsets 
                    SET {$designMilestone['actual_date']} = '{$f2pCompletePGMRow['actual_date']} 01:01:01'
                   WHERE 
                       id = {$f2pCompletePGMRow['subset_id']}
                       AND {$designMilestone['estimated_date']} <> '0000-00-00 00:00:00'
                       AND {$designMilestone['actual_date']} = '0000-00-00 00:00:00'");
        }
    }
}
