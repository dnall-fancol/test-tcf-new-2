<?php

require_once('../login/loginChecker.php');

/**
 * @var User $User
 */

header('Content-Type: application/json; charset=utf-8');

$userCanDeactivate = false;
$userCanEdit = false;

if ($User->hasRole('Priority Manager')) {
    $userCanDeactivate = true;
    $userCanEdit = true;
}

$data = array();

$resPriorityList = mysql_query("
                SELECT pp.id,
                   pp.priority_order,
                   pp.notes,
                   pp.updated_at,
                   pr.code             AS project_code,
                   pr.id               AS project_id,
                   jj.name_description AS group_name,
                   pp.group_side,
                   pp.group_id,
                   pp.group_type,
                   jj.id               AS job_jacket_id,
                   dep.name            AS department_name,
                   u_ass.username      AS assignment_username,
                   loc.name            AS location_name,
                   jj.correction_quantity,
                   case when jj.is_on_hold then trim(concat_ws(' ', (select group_concat(ht.name separator ' ') hold_reasons
                                                                     from job_jacket_hold_reasons hr
                                                                              inner join job_jacket_hold_types ht
                                                                                 on hr.job_jacket_hold_type_id = ht.id
                                                             where hr.job_jacket_id = jj.id
                                                             group by jj.id),
                                                       jj.custom_hold_reason)) end as hold_reasons,
                   tdsr.id             as tds_row_id
            FROM prepress_priorities pp
                     INNER JOIN projects pr ON pp.project_id = pr.id
                     INNER JOIN pace_jobs pj ON pr.id = pj.project_id
                     INNER JOIN pace_job_parts pjp
                                ON pj.id = pjp.pace_job_id
                                    AND pjp.subset_id = pp.group_id
                     LEFT JOIN job_jackets jj
                                ON pj.id = jj.pace_job_id
                                    AND jj.pace_job_part_id = pjp.id
                                    AND jj.card_panel_side = pp.group_side
                     LEFT JOIN topps_daily_schedule_rows tdsr ON pr.id = tdsr.project_id AND tdsr.subset_id = pp.group_id
                     LEFT JOIN departments dep ON jj.department_id = dep.id
                     LEFT JOIN users u_ass ON jj.assigned_user_id = u_ass.id
                     LEFT JOIN locations loc ON jj.location_id = loc.id
            WHERE pp.active = 1
              AND pp.group_type = 'subset'
            UNION
            SELECT pp.id,
                   pp.priority_order,
                   pp.notes,
                   pp.updated_at,
                   pr.code                               AS project_code,
                   pr.id                                 AS project_id,
                   concat('Board ', jj.name_description) AS group_name,
                   pp.group_side,
                   pp.group_id,
                   pp.group_type,
                   jj.id                                 AS job_jacket_id,
                   dep.name                              AS department_name,
                   u_ass.username                        AS assignment_username,
                   loc.name                              AS location_name,
                   jj.correction_quantity,
                   case when jj.is_on_hold then trim(concat_ws(' ', (select group_concat(ht.name separator ' ') hold_reasons
                                                                     from job_jacket_hold_reasons hr
                                                                              inner join job_jacket_hold_types ht
                                                                                 on hr.job_jacket_hold_type_id = ht.id
                                                             where hr.job_jacket_id = jj.id
                                                             group by jj.id),
                                                       jj.custom_hold_reason)) end as hold_reasons,
                   tdsr.id                               as tds_row_id
            FROM prepress_priorities pp
                     INNER JOIN projects pr ON pp.project_id = pr.id
                     INNER JOIN pace_jobs pj ON pr.id = pj.project_id
                     INNER JOIN pace_job_parts pjp
                                ON pj.id = pjp.pace_job_id
                                    AND pjp.board_number = pp.group_id
                     LEFT JOIN job_jackets jj
                                ON pj.id = jj.pace_job_id
                                    AND jj.pace_job_part_id = pjp.id
                                    AND jj.card_panel_side = pp.group_side
                     LEFT JOIN topps_daily_schedule_rows tdsr ON pr.id = tdsr.project_id AND tdsr.board = pp.group_id
                     LEFT JOIN departments dep ON jj.department_id = dep.id
                     LEFT JOIN users u_ass ON jj.assigned_user_id = u_ass.id
                     LEFT JOIN locations loc ON jj.location_id = loc.id
            WHERE pp.active = 1
              AND pp.group_type = 'board'
            ORDER BY priority_order, updated_at DESC
        ");

$rows = array();
$tdsIds = array();
$tdsNotes = array();

while ($row_ = mysql_fetch_assoc($resPriorityList)) {
    if (!empty($row_['tds_row_id'])) {
        $tdsIds[] = $row_['tds_row_id'];
    }

    $rows[] = $row_;
}

/*if (count($tdsIds)) {
    $resTdsNotes = mysql_query("SELECT cell.row_id, col.name as column_name, part.raw_value
            FROM topps_daily_schedule_cells cell 
            INNER JOIN topps_daily_schedule_columns col ON cell.column_id = col.id and (col.name = 'front' or col.name = 'back')
            INNER JOIN topps_daily_schedule_cell_parts part ON cell.id = part.cell_id AND part.is_hidden = 0
            WHERE cell.row_id IN (" . implode(',', $tdsIds) . ") AND part.raw_value like '%: CSR action required'
                ");

    while ($rowTdsNotes = mysql_fetch_assoc($resTdsNotes)) {
        $tdsNotes[(int)$rowTdsNotes['row_id']][($rowTdsNotes['column_name'] === 'front') ? 'F' : 'B'] = $rowTdsNotes['raw_value'];
    }
}*/

$tableRowNum = 0;

foreach ($rows as $rowPriorityList) {
    $rowPriorityList['table_row_num'] = "<input type='text' class='update-priority-input' value='" . ++$tableRowNum . "' onchange='updatePriorityInput({$rowPriorityList['id']}, this.value, {$rowPriorityList['priority_order']})'/>";
    $rowPriorityList['actions'] = "";
    $rowPriorityList['job_jacket_department'] = "Unassigned";
    $rowPriorityList['job_jacket_assignment'] = "Unassigned";
    $rowPriorityList['job_jacket_location'] = "";
    $rowPriorityList['job_jacket_hold'] = "";
    $rowPriorityList['CQ'] = "";
    $rowPriorityList['job_jacket_link'] = "<span class='jj-unassigned'>N/A</span>";

    if ($userCanDeactivate) {
        $rowPriorityList['actions'] .= "<button onclick='deactivateGroup({$rowPriorityList['id']})'>❌</button>";
        //$rowPriorityList['actions'] .= "<button onclick='showHistory({$rowPriorityList['id']})'>🗃️</button>";
    }

    $rowPriorityList['updated_at'] = date('n/j g:i A', strtotime($rowPriorityList['updated_at']));
    $numNoteInputRows = 1;

    if ($userCanEdit) {
        if ($rowPriorityList['notes'] !== null && strlen($rowPriorityList['notes'])) {
            $numBRs = substr_count($rowPriorityList['notes'], "\n");

            if ($numBRs) {
                $numNoteInputRows = $numBRs + 1;
            }

            $rowPriorityList['notes'] = "<textarea rows='{$numNoteInputRows}' class='inline-note-input' data-id='{$rowPriorityList['id']}'>{$rowPriorityList['notes']}</textarea>";
        } else {
            $rowPriorityList['notes'] = "<textarea rows='{$numNoteInputRows}' class='inline-note-input' data-id='{$rowPriorityList['id']}'></textarea>";
        }
    } else {
        if ($rowPriorityList['notes'] === null) {
            $rowPriorityList['notes'] = '';
        } else {
            $rowPriorityList['notes'] = nl2br($rowPriorityList['notes']);
        }
    }

    if (!empty($rowPriorityList['job_jacket_id'])) {
        if ($rowPriorityList['department_name']) {
            $rowPriorityList['job_jacket_department'] = $rowPriorityList['department_name'];
        }

        if ($rowPriorityList['location_name']) {
            $rowPriorityList['job_jacket_location'] = $rowPriorityList['location_name'];
        }

        if ($rowPriorityList['hold_reasons']) {
            $rowPriorityList['job_jacket_hold'] = $rowPriorityList['hold_reasons'];
        }

        if ($rowPriorityList['assignment_username']) {
            $rowPriorityList['job_jacket_assignment'] = $rowPriorityList['assignment_username'];
        }

        if ($rowPriorityList['correction_quantity']) {
            $rowPriorityList['CQ'] = (int)$rowPriorityList['correction_quantity'];
        }

        $rowPriorityList['job_jacket_link'] = "<a href='../JobJackets/show.php?id={$rowPriorityList['job_jacket_id']}' title='View Job Jacket' target='_blank'>🔗</a>";
    }

    if ($rowPriorityList['group_type'] === 'subset') {
        $rowPriorityList['group_name'] = "<a href='../Dashboard/DashSubsetDetails.php?subsetId={$rowPriorityList['group_id']}' title='View Dashboard' target='_blank'>{$rowPriorityList['group_name']}</a>";
    } else if ($rowPriorityList['group_type'] === 'board') {
        $rowPriorityList['group_name'] = "<a href='../Dashboard/DashSubsetDetails.php?boardId={$rowPriorityList['group_id']}&projectId={$rowPriorityList['project_id']}&showByBoard=1' title='View Dashboard' target='_blank'>{$rowPriorityList['group_name']}</a>";
    }

    $rowPriorityList['tds_row_id'] = (int)$rowPriorityList['tds_row_id'];

    if (!empty($tdsNotes[$rowPriorityList['tds_row_id']])
        && !empty($tdsNotes[$rowPriorityList['tds_row_id']][$rowPriorityList['group_side']])) {
        $rowPriorityList['job_jacket_assignment'] .= "<br/>" . $tdsNotes[$rowPriorityList['tds_row_id']][$rowPriorityList['group_side']];
    }

    $data[] = $rowPriorityList;
}

echo json_encode(array(
    'data' => $data,
));
