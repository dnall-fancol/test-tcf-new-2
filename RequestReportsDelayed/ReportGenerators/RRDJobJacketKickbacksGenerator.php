<?php

require_once('RRDReportGeneratorAbstract.php');

require_once(PATH_APPLICATION_BASE . 'includes/class.JobJackets.php');

class RRDJobJacketKickbacksGenerator extends RRDReportGeneratorAbstract
{
    public function generate()
    {
        $settings = $this->getSettings();

        $estimateStartTime = strtotime($settings['estimate_start']);
        $estimateEndTime = strtotime($settings['estimate_end']);

        if (!$estimateStartTime) {
            $estimateStartTime = strtotime('first day of this week');
        }

        if (!$estimateEndTime) {
            $estimateEndTime = strtotime('last day of this week');
        }

        $estimateStartDate = date('Y-m-d', $estimateStartTime);
        $estimateEndDate = date('Y-m-d', $estimateEndTime);

        $fromDepartmentName = $settings['from_department'];
        $toDepartmentName = $settings['to_department'];

        $departmentsT = new Departments();
        $fromDepartment = $departmentsT->fetchByName($fromDepartmentName);
        $toDepartment = $departmentsT->fetchByName($toDepartmentName);

        $fp = $this->outputCsvBegin();
        
        fputcsv($fp, array(
            'project',
            'group_name',
            'side',
            'jj_type',
            'moved_to',
            'moved_by',
            'moved_at',
            'note',
            'note_vds_qc',
            'proof_ver',
        ));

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
              and (jja.created_at >= '{$estimateStartDate} 00:00:00'
                    AND jja.created_at <= '{$estimateEndDate} 23:59:59')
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

            fputcsv($fp, array(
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

        $this->outputCsvEnd($fp);
    }
}