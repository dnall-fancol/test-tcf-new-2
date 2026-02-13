select id,
       name,
       keyword,
       active,
       keyword2,
       keyword3,
       keyword4,
       keyword5,
       retouch_required
from proof_set_page_annotation_categories cat;

select id,
       category_id,
       name,
       keyword,
       keyword2,
       keyword3,
       keyword4,
       keyword5,
       active
from proof_set_page_annotation_templates templates;

select sup.subset_id         as subset_id,
       ps.file_name          as proof_file_name,
       ps.version            as proof_round,
       ps.date_published     as proof_published_at,
       ps.date_checked_out   as date_checked_out,
       ps.date_checked_in    as proof_returned_at,
       u_created_by.username as proof_created_by,
       ps.id                 as proof_set_id
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join card_panels cap on psp.card_panel_id = cap.id
         inner join subset_panels sup on cap.subset_panel_id = sup.id
         left join users u_created_by on ps.created_by = u_created_by.id
where ps.date_published >= '2024-07-01 00:00:00'
  and ps.proof_set_type = 1
group by ps.id;

select psp.project_code,
       cap.board             as board,
       ps.file_name          as proof_file_name,
       ps.version            as proof_round,
       ps.date_published     as proof_published_at,
       ps.date_checked_out   as date_checked_out,
       ps.date_checked_in    as proof_returned_at,
       u_created_by.username as proof_created_by,
       ps.id                 as proof_set_id
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join card_panels cap on psp.card_panel_id = cap.id and cap.board != 0
         left join users u_created_by on ps.created_by = u_created_by.id
where ps.date_published >= '2024-07-01 00:00:00'
  and ps.proof_set_type = 2
group by ps.id;

select psp.project_code,
       ps.imposition_id      as imposition_id,
       ps.file_name          as proof_file_name,
       ps.version            as proof_round,
       ps.date_published     as proof_published_at,
       ps.date_checked_out   as date_checked_out,
       ps.date_checked_in    as proof_returned_at,
       u_created_by.username as proof_created_by,
       ps.id                 as proof_set_id,
       ps.imposition_revision,
       ps.imposition_shipped,
       ps.imposition_shipped_date,
       ps.imposition_shipped_note,
       u_shipped_by.username as imposition_shipped_by
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         left join users u_created_by on ps.checked_out_by = u_created_by.id
         left join users u_shipped_by on ps.imposition_shipped_by = u_shipped_by.id
where ps.date_published >= '2024-07-01 00:00:00'
  and ps.proof_set_type = 3
group by ps.id;

select ps.id  as proof_set_id,
       psp.id as proof_set_page_id,
       psp.topps_card_id,
       psp.card_panel_code,
       psp.card_panel_side,
       psp.page_number,
       psp.status,
       psp.version
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join card_panels cap on psp.card_panel_id = cap.id
         inner join subset_panels sup on cap.subset_panel_id = sup.id
where ps.date_published >= '2024-07-01 00:00:00'
  and (ps.proof_set_type = 1 or ps.proof_set_type = 2 or ps.proof_set_type = 3);


select ps.id                   as proof_set_id,
       psp.id                  as proof_set_page_id,
       pspa.id                 as annotation_id,
       u_created_by.username   as annotation_created_by,
       pspa.dt_added           as annotation_created_at,
       pspa.annotation,
       pspa.category_id,
       pspa.template_id,
       pspa.is_addressed,
       pspa.addressed_date,
       pspa.is_stetted,
       u_verified_by.username  as verified_by,
       pspa.verified_note_text,
       pspa.is_corrected,
       u_corrected_by.username as corrected_by,
       pspa.force_close
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id
         left join users u_created_by on pspa.updated_by = u_created_by.id
         left join users u_verified_by on pspa.verified_by = u_verified_by.id
         left join users u_corrected_by on pspa.corrected_by = u_corrected_by.id
where ps.date_published != '0000-00-00 00:00:00'
  and (ps.proof_set_type = 1 or ps.proof_set_type = 2 or ps.proof_set_type = 3 or ps.proof_set_type = 5);

select ps.id                   as proof_set_id,
       psp.id                  as proof_set_page_id,
       pspa.id                 as annotation_id,
       u_created_by.username   as annotation_created_by,
       pspa.dt_added           as annotation_created_at,
       psp.project_code,
       psp.card_panel_code,
       psp.topps_card_id,
       psp.card_panel_side,
       pspa.annotation,
       pspa.category_id,
       pspa.template_id,
       pspa.is_addressed,
       pspa.addressed_date,
       pspa.is_stetted,
       u_verified_by.username  as verified_by,
       pspa.verified_note_text,
       pspa.is_corrected,
       u_corrected_by.username as corrected_by,
       pspa.force_close
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id
         left join users u_created_by on pspa.updated_by = u_created_by.id
         left join users u_verified_by on pspa.verified_by = u_verified_by.id
         left join users u_corrected_by on pspa.corrected_by = u_corrected_by.id
where ps.date_published != '0000-00-00 00:00:00'
  and (ps.proof_set_type = 1 or ps.proof_set_type = 2 or ps.proof_set_type = 3 or ps.proof_set_type = 5);

select comm.*, u_added_by.username as added_by
from proof_set_page_annotation_comments comm
         left join users u_added_by on comm.user_id = u_added_by.id
where date_added >= '2024-07-01 00:00:00';

select note.*, u_added_by.username as added_by
from proof_set_page_annotation_notes note
         left join users u_added_by on note.updated_by = u_added_by.id
where note.dt_updated >= '2024-07-01 00:00:00';

select pr.id   as project_id,
       pr.code as project_code,
       pc.name as project_category_name,
       su.id   as subset_id,
       su.name as subset_name,
       co.id   as component_id,
       co.name as component_name
from projects pr
         left join project_categories pc on pr.project_category_id = pc.id
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id;

select *
from global_annotations
where detected_at >= '2024-07-01 00:00:00';

select jj.created_at,
       jj.name_description,
       pj.project_id,
       pjp.subset_id,
       pjp.board_number,
       pjp.imposition_id,
       departments.name      as department_name,
       u_assigned.username   as assigned_user,
       job_jacket_types.name as job_jacket_type_name,
       jj.card_panel_side,
       jj.note,
       jj.note_vds_qc,
       jj.is_archived,
       jj.is_on_hold,
       jj.is_rush,
       jj.rt_due,
       jj.vds_due,
       jj.r1_proofs,
       jj.r2_proofs,
       jj.files_print,
       jj.is_oca,
       jj.proof_status,
       jj.secondary_department,
       jj.hold_added_at,
       jj.location_id,
       jj.correction_quantity,
       jj.custom_hold_reason,
       jj.proof_due,
       jj.image_librarian_due,
       jj.data_due,
       jj.secondary_description,
       group_concat(distinct jj_hold_t.name separator ', ')
from job_jackets jj
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on pjp.pace_job_id = pj.id
         left join job_jacket_hold_reasons jj_hold_r on jj.id = jj_hold_r.job_jacket_id
         left join job_jacket_hold_types jj_hold_t on jj_hold_r.job_jacket_hold_type_id = jj_hold_t.id
         left join job_jacket_types on jj.job_jacket_type_id = job_jacket_types.id
         left join departments on jj.department_id = departments.id
         left join users u_assigned on jj.assigned_user_id = u_assigned.id
where jj.created_at >= '2024-07-01 00:00:00'
group by jj.id;

select jja.job_jacket_id, jja.id as job_jacket_activity_id, u_assigned.username, jja.created_at
from job_jacket_activities jja
         left join users u_assigned on jja.assigned_user_id = u_assigned.id
where jja.operation = 'assign'
  and jja.created_at >= '2024-07-01 00:00:00';

select m.system_name as milestone_system_name,
       m.name        as milestone_name,
       m.id          as milestone_id,
       pgm.id        as task_id,
       pgm.estimated_date,
       pgm.actual_date,
       pr.id         as project_id,
       pr.code       as project_code,
       pgm.subset_id,
       pgm.board_number
from proofgroup_milestones pgm
         inner join project_milestones pm on pgm.project_milestone_id = pm.id
         inner join milestones m on pm.milestone_id = m.id
         inner join projects pr on pm.project_id = pr.id
where estimated_date >= '2024-07-01'
  and pgm.applicable;

select pgm_hist.*
from proofgroup_milestone_histories as pgm_hist
where pgm_hist.created_at >= '2024-07-01 00:00:00';

select *
from proof_assignment_log
where time_assigned >= '2024-07-01 00:00:00';