create or replace view job_jackets_test_view as
select jj.*,
       departments.name        as department_name,
       job_jacket_types.name   as job_jacket_type_name,
       pace_jobs.job_number    as pace_job_job_number,
       pace_job_parts.job_part as pace_job_part_job_part,
       projects.code           as project_code,
       projects.id             as project_id,
       users.username          as assigned_user_name,
       CAST(CASE
                WHEN subsets.name IS NOT NULL THEN
                    CASE
                        WHEN projects.code IN ('20TCSE', '21TCSE') THEN CONCAT(components.name, ': ', subsets.name)
                        ELSE subsets.name
                        END
                WHEN imposition.name IS NOT NULL THEN imposition.name
                WHEN pace_job_parts.board_number IS NOT NULL THEN pace_job_parts.board_number
                ELSE NULL
           END AS CHAR(255))   AS description,
       CASE
           WHEN pace_job_parts.board_number != 0 THEN
               (
                   select IF(proofgroup_milestones.actual_date IS NOT NULL, proofgroup_milestones.actual_date,
                             proofgroup_milestones.estimated_date)
                   from proofgroup_milestones
                            inner join project_milestones
                                       on project_milestones.id = proofgroup_milestones.project_milestone_id
                            inner join milestones on milestones.id = project_milestones.milestone_id
                   where milestones.system_name = 'r1_proofs'
                     and project_milestones.project_id = projects.id
                     and proofgroup_milestones.board_number = pace_job_parts.board_number
               )
           WHEN pace_job_parts.subset_id != 0 THEN
               (
                   select IF(proofgroup_milestones.actual_date IS NOT NULL, proofgroup_milestones.actual_date,
                             proofgroup_milestones.estimated_date) earliest_date
                   from proofgroup_milestones
                            inner join project_milestones
                                       on project_milestones.id = proofgroup_milestones.project_milestone_id
                            inner join milestones on milestones.id = project_milestones.milestone_id
                   where milestones.system_name = 'r1_proofs'
                     and proofgroup_milestones.subset_id = pace_job_parts.subset_id
               )
           WHEN pace_job_parts.imposition_id != 0 THEN
               NULL
           ELSE NULL
           END                 AS r1_proofs,
       CASE
           WHEN pace_job_parts.board_number != 0 THEN
               (
                   select IF(proofgroup_milestones.actual_date IS NOT NULL, proofgroup_milestones.actual_date,
                             proofgroup_milestones.estimated_date) earliest_date
                   from proofgroup_milestones
                            inner join project_milestones
                                       on project_milestones.id = proofgroup_milestones.project_milestone_id
                            inner join milestones on milestones.id = project_milestones.milestone_id
                   where milestones.system_name = 'r2_proofs'
                     and project_milestones.project_id = projects.id
                     and proofgroup_milestones.board_number = pace_job_parts.board_number
               )
           WHEN pace_job_parts.subset_id != 0 THEN
               (
                   select IF(proofgroup_milestones.actual_date IS NOT NULL, proofgroup_milestones.actual_date,
                             proofgroup_milestones.estimated_date) earliest_date
                   from proofgroup_milestones
                            inner join project_milestones
                                       on project_milestones.id = proofgroup_milestones.project_milestone_id
                            inner join milestones on milestones.id = project_milestones.milestone_id
                   where milestones.system_name = 'r2_proofs'
                     and proofgroup_milestones.subset_id = pace_job_parts.subset_id
               )
           WHEN pace_job_parts.imposition_id != 0 THEN
               NULL
           ELSE NULL
           END                 AS r2_proofs,
       CASE
           WHEN pace_job_parts.board_number != 0 THEN
               (
                   select IF(proofgroup_milestones.actual_date IS NOT NULL, proofgroup_milestones.actual_date,
                             proofgroup_milestones.estimated_date) earliest_date
                   from proofgroup_milestones
                            inner join project_milestones
                                       on project_milestones.id = proofgroup_milestones.project_milestone_id
                            inner join milestones on milestones.id = project_milestones.milestone_id
                   where milestones.system_name = 'files_print'
                     and project_milestones.project_id = projects.id
                     and proofgroup_milestones.board_number = pace_job_parts.board_number
               )
           WHEN pace_job_parts.subset_id != 0 THEN
               (
                   select IF(proofgroup_milestones.actual_date IS NOT NULL, proofgroup_milestones.actual_date,
                             proofgroup_milestones.estimated_date) earliest_date
                   from proofgroup_milestones
                            inner join project_milestones
                                       on project_milestones.id = proofgroup_milestones.project_milestone_id
                            inner join milestones on milestones.id = project_milestones.milestone_id
                   where milestones.system_name = 'files_print'
                     and proofgroup_milestones.subset_id = pace_job_parts.subset_id
               )
           WHEN pace_job_parts.imposition_id != 0 THEN
               NULL
           ELSE NULL
           END                 AS files_print,
       CASE
           WHEN pace_job_parts.board_number != 0 THEN
               (
                   select IF(CASE
                                 WHEN jj.card_panel_side = 'F' THEN bs_in.num_rejected_front
                                 WHEN jj.card_panel_side = 'B' THEN bs_in.num_rejected_back
                                 ELSE 0 END > 0, 1, 0) has_rejected
                   from board_status bs_in
                   where bs_in.project_id = projects.id
                     AND bs_in.board = pace_job_parts.board_number)
           WHEN pace_job_parts.subset_id != 0 THEN
               (
                   select IF(CASE
                                 WHEN jj.card_panel_side = 'F' THEN ss_in.num_rejected_front
                                 WHEN jj.card_panel_side = 'B' THEN ss_in.num_rejected_back
                                 ELSE 0 END > 0, 1, 0) has_rejected
                   from subset_status ss_in
                   where ss_in.subset_id = pace_job_parts.subset_id
               )
           WHEN pace_job_parts.imposition_id != 0 THEN
               NULL
           ELSE NULL
           END                 AS has_rejected
from job_jackets jj
         inner join departments
                    on jj.department_id = departments.id
         inner join job_jacket_types on jj.job_jacket_type_id = job_jacket_types.id
         inner join pace_jobs on jj.pace_job_id = pace_jobs.id
         inner join pace_job_parts on jj.pace_job_part_id = pace_job_parts.id
         inner join projects on pace_jobs.project_id = projects.id
         left join users on jj.assigned_user_id = users.id
         left join subsets on pace_job_parts.subset_id = subsets.id
         left join components on subsets.component_id = components.id
         left join imposition on pace_job_parts.imposition_id = imposition.id
