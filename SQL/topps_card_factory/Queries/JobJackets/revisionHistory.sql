select p.code                             as project,
       jj.name_description                as group_name,
       jj.card_panel_side                 as side,
       jjt.name                           as jj_type,
       jja.operation                      as activity_operation,
       u_jja_by.username                  as activity_user,
       jja.created_at                     as activity_at,
       u_jja_assigned_to.username         as jj_assigned_to,
       loc.name                           as location,
       dep.name                           as department,
       jja.highest_proof_set_page_version as proof_ver,
       jja.correction_quantity,
       jja.note,
       jja.note_vds_qc
from job_jacket_activities jja
         inner join job_jackets jj on jja.job_jacket_id = jj.id
         inner join pace_job_parts pjp on jj.pace_job_part_id = pjp.id
         inner join pace_jobs pj on pjp.pace_job_id = pj.id
         inner join projects p on pj.project_id = p.id and p.is_test_project = 0
         inner join subsets su on pjp.subset_id = su.id
         inner join composition_methods cm_f on su.composition_method_id = cm_f.id
         inner join composition_methods cm_b on su.back_composition_method_id = cm_b.id
         left join users u_jja_by ON jja.created_by = u_jja_by.id
         left join users u_jja_assigned_to on jja.assigned_user_id = u_jja_assigned_to.id
         left join job_jacket_types jjt ON jj.job_jacket_type_id = jjt.id
         left join locations loc on jja.location_id = loc.id
         left join departments dep on jja.department_id = dep.id
where u_jja_assigned_to.username in ('jortiz',
                                     'aterry',
                                     'KLewis',
                                     'jruizdecastilla',
                                     'sjablonoski',
                                     'kfulton',
                                     'cchatman')
order by jja.id;