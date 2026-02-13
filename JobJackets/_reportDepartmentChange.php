<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");
ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$fileName = "JJMove.csv";

header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header('Content-Description: File Transfer');
header("Content-type: text/csv");
header("Content-Disposition: attachment; filename={$fileName}");
header("Expires: 0");
header("Pragma: public");

$csv = fopen('php://output', 'w');

fputcsv($csv, array(
    'project',
    'group_name',
    'side',
    'jj_type',
    'moved_to',
    'moved_by',
    'moved_at',
    'note',
    'note_vds_qc',
    'proof_ver'
));

$departmentsT = new Departments();
$fromDepartment = $departmentsT->fetchByName('QC');
$toDepartment = $departmentsT->fetchByName('VDS');

$qMoves = "select p.code              as             project,
                   jj.name_description as             group_name,
                   jj.card_panel_side  as             side,
                   jjt.name            as             jj_type,
                   u_jja_by.username   as             moved_by,
                   jja.created_at      as             moved_at,
                   jja.note,
                   jja.note_vds_qc,
                   jja.highest_proof_set_page_version proof_ver,
                   jj.id as job_jacket_id,
                   jja.id as activity_id,
                   jja.created_by as activity_created_by
            from job_jacket_activities jja
                     inner join job_jackets jj on jja.job_jacket_id = jj.id
                     inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
                     inner join pace_jobs pj on pjp.pace_job_id = pj.id
                     inner join projects p on pj.project_id = p.id
                     LEFT JOIN users u_jja_by ON jja.created_by = u_jja_by.id
                     LEFT JOIN job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
            where jja.operation = 'move'
              and jja.department_id = {$toDepartment->id}
              and jja.previous_value = {$fromDepartment->id}
              and p.is_test_project = 0
            order by jja.id desc";

$resMoves = mysql_query($qMoves);

while ($rowMove = mysql_fetch_assoc($resMoves)) {
    $qAssigns = "select 
                   u_jja_by.username   as             moved_to
            from job_jacket_activities jja
                     LEFT JOIN users u_jja_by ON jja.assigned_user_id = u_jja_by.id
            where 
              jja.job_jacket_id = {$rowMove['job_jacket_id']}  
              and jja.id > {$rowMove['activity_id']}
              and jja.operation = 'assign'
              and jja.created_by = {$rowMove['activity_created_by']}
              and (jja.created_at >= '{$rowMove['moved_at']}' AND jja.created_at <= DATE_ADD('{$rowMove['moved_at']}', INTERVAL 5 SECOND))
            order by jja.id
            limit 1";

    $resAssigns = mysql_query($qAssigns);
    $rowAssign = mysql_fetch_assoc($resAssigns);

    fputcsv($csv, array(
        $rowMove['project'],
        $rowMove['group_name'],
        $rowMove['side'],
        $rowMove['jj_type'],
        ($rowAssign && $rowAssign['moved_to']) ? $rowAssign['moved_to'] : '',
        $rowMove['moved_by'],
        $rowMove['moved_at'],
        $rowMove['note'],
        $rowMove['note_vds_qc'],
        $rowMove['proof_ver'],
    ));
}

fclose($csv);
exit();
