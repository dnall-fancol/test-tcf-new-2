select p.code              as             project,
       jj.name_description as             group_name,
       jj.card_panel_side  as             side,
       jjt.name            as             jj_type,
       u_jja_by.username   as             moved_by,
       jja.created_at      as             moved_at,
       jja.note,
       jja.note_vds_qc,
       jja.highest_proof_set_page_version proof_ver
from job_jacket_activities jja
         inner join job_jackets jj on jja.job_jacket_id = jj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on pjp.pace_job_id = pj.id
         inner join projects p on pj.project_id = p.id
         LEFT JOIN users u_jja_by ON jja.created_by = u_jja_by.id
         LEFT JOIN job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
where jja.operation = 'move'
  and jja.department_id = 3
  and jja.previous_value = 4
  and p.is_test_project = 0
order by jja.id desc