<?php

require_once('../login/loginChecker.php');

$whereTestSql = " AND pr.is_test_project = 0 ";

if ($User->username === 'krio') {
    $whereTestSql = '';
}

$pbRes = mysql_query("
            SELECT 
                pr.code AS project_code,
                'Subset' AS group_type,
                sup.name AS group_name,
                CONCAT('Subset', '_', pr.code, '_', sup.id) AS group_id,
                UPPER(TRIM(CONCAT(LEFT(u_rcsr.first_name, 1), LEFT(u_rcsr.last_name, 1)))) AS csr,
                UPPER(TRIM(CONCAT(LEFT(u_abm.first_name, 1), LEFT(u_abm.last_name, 1)))) AS abm,
                UPPER(TRIM(CONCAT(LEFT(u_ed.first_name, 1), LEFT(u_ed.last_name, 1)))) AS editor,
                (SELECT note FROM scp_notes note_cr WHERE pr.id = note_cr.project_id AND note_cr.subset_id = sup.id AND note_cr.type = 'cr' ORDER BY id DESC LIMIT 1) AS note_current_round,
                (SELECT note FROM scp_notes note_nr WHERE pr.id = note_nr.project_id AND note_nr.subset_id = sup.id AND note_nr.type = 'nr' ORDER BY id DESC LIMIT 1) AS note_next_round,
                (SELECT note FROM scp_notes note_gen WHERE pr.id = note_gen.project_id AND note_gen.subset_id = sup.id AND note_gen.type = 'gen' ORDER BY id DESC LIMIT 1) AS note_general,
                job_jackets_f.r1_proofs AS sched_r1_proofs,
                job_jackets_f.files_print AS sched_files_printer,
                ss.tds_date_due AS eta_f,
                ss.tds_date_due_back AS eta_b,
               job_jackets_f.note_vds_qc AS note_vds_f,
                job_jackets_b.note_vds_qc AS note_vds_b,
                job_jackets_f.note AS note_csr_f,
                job_jackets_b.note AS note_csr_b,
                CASE WHEN dep_f.name = 'VDS' THEN u_jj_f.username END AS vds_operators_f,
                CASE WHEN dep_b.name = 'VDS' THEN u_jj_b.username END AS vds_operators_b
            FROM projects pr
            INNER JOIN components co ON pr.id = co.project_id 
            INNER JOIN subsets sup ON co.id = sup.component_id 
                                   AND sup.proof_by_board = 0
            INNER JOIN subset_status ss ON sup.id = ss.subset_id
            INNER JOIN pace_jobs pj ON pr.id = pj.project_id
            INNER JOIN pace_job_parts pjp ON pj.id = pjp.pace_job_id 
                                        AND pjp.subset_id = sup.id
            INNER JOIN topps_daily_schedule_rows tdsr ON tdsr.project_id = pr.id     
                                                        AND tdsr.subset_id = sup.id
                                                        AND tdsr.manually_hidden = 0
                                                        AND tdsr.front_back_impo_complete = 0
            LEFT JOIN job_jackets AS job_jackets_f ON pj.id = job_jackets_f.pace_job_id  
                                            AND pjp.id = job_jackets_f.pace_job_part_id
                                            AND job_jackets_f.is_archived = 0
                                            AND job_jackets_f.card_panel_side = 'F'
            LEFT JOIN job_jackets AS job_jackets_b ON pj.id = job_jackets_b.pace_job_id  
                                            AND pjp.id = job_jackets_b.pace_job_part_id
                                            AND job_jackets_b.is_archived = 0
                                            AND job_jackets_b.card_panel_side = 'B'
            LEFT JOIN users u_rcsr ON pr.production_coordinator = u_rcsr.id
            LEFT JOIN users u_abm ON pr.assistant_brand_manager = u_abm.id
            LEFT JOIN users u_ed ON pr.subject_list_editor = u_ed.id
            LEFT JOIN departments dep_f ON job_jackets_f.department_id = dep_f.id
            LEFT JOIN departments dep_b ON job_jackets_b.department_id = dep_b.id
            LEFT JOIN users u_jj_f ON job_jackets_f.assigned_user_id = u_jj_f.id
            LEFT JOIN users u_jj_b ON job_jackets_b.assigned_user_id = u_jj_b.id
            WHERE 
                pr.active = 1
                AND pr.shipped_product = 0
                {$whereTestSql}
                AND ss.dash_total_cards > 0
                AND (job_jackets_f.id IS NOT NULL OR job_jackets_b.id IS NOT NULL)
                AND sup.name not like 'zzz_%'
            GROUP BY sup.id

            UNION ALL

            SELECT 
                pr.code AS project_code,
                'Board' AS group_type,
                pb.board_num AS group_name,
                CONCAT('Board', '_', pr.code, '_', pb.board_num) AS group_id,
                UPPER(TRIM(CONCAT(LEFT(u_rcsr.first_name, 1), LEFT(u_rcsr.last_name, 1)))) AS csr,
                UPPER(TRIM(CONCAT(LEFT(u_abm.first_name, 1), LEFT(u_abm.last_name, 1)))) AS abm,
                UPPER(TRIM(CONCAT(LEFT(u_ed.first_name, 1), LEFT(u_ed.last_name, 1)))) AS editor,
                (SELECT note FROM scp_notes note_cr WHERE pr.id = note_cr.project_id AND note_cr.board = pb.board_num AND note_cr.type = 'cr' ORDER BY id DESC LIMIT 1) AS note_current_round,
                (SELECT note FROM scp_notes note_nr WHERE pr.id = note_nr.project_id AND note_nr.board = pb.board_num AND note_nr.type = 'nr' ORDER BY id DESC LIMIT 1) AS note_next_round,
                (SELECT note FROM scp_notes note_gen WHERE pr.id = note_gen.project_id AND note_gen.board = pb.board_num AND note_gen.type = 'gen' ORDER BY id DESC LIMIT 1) AS note_general,
                job_jackets_f.r1_proofs AS sched_r1_proofs,
                job_jackets_f.files_print AS sched_files_printer,
                bs.tds_date_due AS eta_f,
                bs.tds_date_due_back AS eta_b,
                job_jackets_f.note_vds_qc AS note_vds_f,
                job_jackets_b.note_vds_qc AS note_vds_b,
                job_jackets_f.note AS note_csr_f,
                job_jackets_b.note AS note_csr_b,
                CASE WHEN dep_f.name = 'VDS' THEN u_jj_f.username END AS vds_operators_f,
                CASE WHEN dep_b.name = 'VDS' THEN u_jj_b.username END AS vds_operators_b
            FROM projects pr
            INNER JOIN project_boards pb ON pr.id = pb.project_id AND pb.board_num != 0
            INNER JOIN board_status bs ON pb.project_id = bs.project_id 
                                        AND pb.board_num = bs.board
            INNER JOIN pace_jobs pj ON pr.id = pj.project_id
            INNER JOIN pace_job_parts pjp ON pj.id = pjp.pace_job_id 
                                        AND pjp.board_number = pb.board_num
            INNER JOIN topps_daily_schedule_rows tdsr ON tdsr.project_id = pr.id     
                                                        AND tdsr.board = pb.board_num
                                                        AND tdsr.manually_hidden = 0
                                                        AND tdsr.front_back_impo_complete = 0
            INNER JOIN components co ON pr.id = co.project_id 
                                        AND co.default_proof_by_board = 1
            INNER JOIN subsets sup ON co.id = sup.component_id 
                                        AND sup.proof_by_board = 1
            LEFT JOIN job_jackets AS job_jackets_f ON pj.id = job_jackets_f.pace_job_id  
                                            AND pjp.id = job_jackets_f.pace_job_part_id
                                            AND job_jackets_f.is_archived = 0
                                            AND job_jackets_f.card_panel_side = 'F'
            LEFT JOIN job_jackets AS job_jackets_b ON pj.id = job_jackets_b.pace_job_id  
                                            AND pjp.id = job_jackets_b.pace_job_part_id
                                            AND job_jackets_b.is_archived = 0
                                            AND job_jackets_b.card_panel_side = 'B'
            LEFT JOIN users u_rcsr ON pr.production_coordinator = u_rcsr.id
            LEFT JOIN users u_abm ON pr.assistant_brand_manager = u_abm.id
            LEFT JOIN users u_ed ON pr.subject_list_editor = u_ed.id
            LEFT JOIN departments dep_f ON job_jackets_f.department_id = dep_f.id
            LEFT JOIN departments dep_b ON job_jackets_b.department_id = dep_b.id
            LEFT JOIN users u_jj_f ON job_jackets_f.assigned_user_id = u_jj_f.id
            LEFT JOIN users u_jj_b ON job_jackets_b.assigned_user_id = u_jj_b.id
            WHERE 
                pr.active = 1
                AND pr.shipped_product = 0
                {$whereTestSql}
                AND bs.dash_total_cards > 0
                AND (job_jackets_f.id IS NOT NULL OR job_jackets_b.id IS NOT NULL)
                AND sup.name not like 'zzz_%'
            GROUP BY pb.id
            
            ORDER BY project_code, group_name");

$oData = array();

while ($pbRow = mysql_fetch_assoc($pbRes)) {
    $oRow = array(
        'ID' => $pbRow['group_id'],
        'Product' => $pbRow['project_code'],
        'CSR' => $pbRow['csr'],
        'ABM' => $pbRow['abm'],
        'EDT' => $pbRow['editor'],
        'Type' => $pbRow['group_type'],
        'Name' => $pbRow['group_name'],
        'Current Round Notes' => $pbRow['note_current_round'],
        'Next Round Notes' => $pbRow['note_next_round'],
        'General Notes' => $pbRow['note_general'],
        'VDS FR Notes' => $pbRow['note_vds_f'],
        'VDS BK Notes' => $pbRow['note_vds_b'],
        'CSR FR Notes' => $pbRow['note_csr_f'],
        'CSR BK Notes' => $pbRow['note_csr_b'],
        'FR' => $pbRow['vds_operators_f'],
        'BK' => $pbRow['vds_operators_b'],
        'FR ETA' => $pbRow['eta_f'],
        'BK ETA' => $pbRow['eta_b'],
        'R1 Date' => $pbRow['sched_r1_proofs'],
        'File Date' => $pbRow['sched_files_printer'],
    );

    $oData[] = $oRow;
}

echo json_encode($oData);
