SELECT pro.code                                AS project_code,
       jj.name_description,
       jj.card_panel_side,
       jjt.name                                AS job_jacket_type,
       dep.name                                AS department,
       jj.secondary_department,
       jj.is_rush,
       jj.is_oca,
       jj.is_on_hold,
       DATE_FORMAT(jj.created_at, '%m/%d/%y')  AS jj_created_at,
       DATE_FORMAT(jj.rt_due, '%m/%d/%y')      AS rt_due,
       DATE_FORMAT(jj.proof_due, '%m/%d/%y')     AS proof_due,
       DATE_FORMAT(jj.r1_proofs, '%m/%d/%y')   AS r1_proofs,
       DATE_FORMAT(jj.r2_proofs, '%m/%d/%y')   AS r2_proofs,
       DATE_FORMAT(jj.files_print, '%m/%d/%y') AS files_print,
       jj.note,
       jj.note_vds_qc
FROM job_jackets jj
         INNER JOIN departments dep ON jj.department_id = dep.id
         INNER JOIN job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
         INNER JOIN pace_jobs pace ON jj.pace_job_id = pace.id
         INNER JOIN pace_job_parts pace_part
                    ON jj.pace_job_part_id = pace_part.id AND pace.id = pace_part.pace_job_id
         INNER JOIN projects pro ON pace.project_id = pro.id
WHERE pro.active = 1
  AND dep.name = 'VDS'
  AND jj.assigned_user_id IS NULL
  AND jj.is_archived = 0
GROUP BY jj.id
ORDER BY pro.code, jj.name_description, jj.card_panel_side;



(SELECT pro.code                                AS project_code,
        jj.name_description,
        jj.card_panel_side,
        jjt.name                                AS job_jacket_type,
        pace.job_number,
        pace_part.job_part,
        co.name                                 AS component_name,
        dep.name                                AS department,
        assigned_user.username                  AS assigned_user_username,
        jj.secondary_department,
        count(distinct ca.id)                   AS card_count,
        jj.is_rush,
        jj.is_oca,
        jj.is_on_hold,
        DATE_FORMAT(jj.created_at, '%m/%d/%y')  AS jj_created_at,
        DATE_FORMAT(jj.rt_due, '%m/%d/%y')      AS rt_due,
        DATE_FORMAT(jj.proof_due, '%m/%d/%y')     AS proof_due,
        DATE_FORMAT(jj.r1_proofs, '%m/%d/%y')   AS r1_proofs,
        DATE_FORMAT(jj.r2_proofs, '%m/%d/%y')   AS r2_proofs,
        DATE_FORMAT(jj.files_print, '%m/%d/%y') AS files_print,
        jj.note,
        jj.note_vds_qc
 FROM job_jackets jj
          INNER JOIN departments dep ON jj.department_id = dep.id
          INNER JOIN job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
          INNER JOIN pace_jobs pace ON jj.pace_job_id = pace.id
          INNER JOIN pace_job_parts pace_part
                     ON jj.pace_job_part_id = pace_part.id AND pace.id = pace_part.pace_job_id AND
                        pace_part.board_number = 0
          INNER JOIN projects pro ON pace.project_id = pro.id
          INNER JOIN subsets sub ON pace_part.subset_id = sub.id
          INNER JOIN cards ca ON sub.id = ca.subset_id AND ca.active = 1
          INNER JOIN components co ON sub.component_id = co.id AND pro.id = co.project_id
          LEFT JOIN users assigned_user ON assigned_user.id = jj.assigned_user_id
 WHERE pro.active = 1
   AND dep.name = 'Assembly'
   AND jj.assigned_user_id IS NULL
   AND jj.is_archived = 0
 GROUP BY jj.id
 ORDER BY pro.code, jj.name_description, jj.card_panel_side)

UNION ALL

(SELECT pro.code                                AS project_code,
        jj.name_description,
        jj.card_panel_side,
        jjt.name                                AS job_jacket_type,
        pace.job_number,
        pace_part.job_part,
        GROUP_CONCAT(DISTINCT co.name)          AS component_name,
        dep.name                                AS department,
        assigned_user.username                  AS assigned_user_username,
        jj.secondary_department,
        count(distinct ca.id)                   AS card_count,
        jj.is_rush,
        jj.is_oca,
        jj.is_on_hold,
        DATE_FORMAT(jj.created_at, '%m/%d/%y')  AS jj_created_at,
        DATE_FORMAT(jj.rt_due, '%m/%d/%y')      AS rt_due,
        DATE_FORMAT(jj.proof_due, '%m/%d/%y')     AS proof_due,
        DATE_FORMAT(jj.r1_proofs, '%m/%d/%y')   AS r1_proofs,
        DATE_FORMAT(jj.r2_proofs, '%m/%d/%y')   AS r2_proofs,
        DATE_FORMAT(jj.files_print, '%m/%d/%y') AS files_print,
        jj.note,
        jj.note_vds_qc
 FROM job_jackets jj
          INNER JOIN departments dep ON jj.department_id = dep.id
          INNER JOIN job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
          INNER JOIN pace_jobs pace ON jj.pace_job_id = pace.id
          INNER JOIN pace_job_parts pace_part
                     ON jj.pace_job_part_id = pace_part.id AND pace.id = pace_part.pace_job_id AND
                        pace_part.board_number != 0
          INNER JOIN projects pro ON pace.project_id = pro.id
          INNER JOIN components co ON pro.id = co.project_id
          INNER JOIN subsets sub ON co.id = sub.component_id
          INNER JOIN cards ca ON sub.id = ca.subset_id AND ca.active = 1
          INNER JOIN card_panels cp ON ca.id = cp.card_id AND pace_part.board_number = cp.board
          LEFT JOIN users assigned_user ON assigned_user.id = jj.assigned_user_id
 WHERE pro.active = 1
   AND dep.name = 'Assembly'
   AND jj.assigned_user_id IS NULL
   AND jj.is_archived = 0
 GROUP BY jj.id
 ORDER BY pro.code, jj.name_description, jj.card_panel_side)

ORDER BY project_code, name_description, card_panel_side;