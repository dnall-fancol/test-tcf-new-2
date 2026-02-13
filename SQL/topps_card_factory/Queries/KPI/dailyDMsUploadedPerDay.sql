select date(d.dt_added)      as upload_date,
       u_uploaded_by.username,
       count(distinct d.id)  as num_design_masters,
       count(distinct dp.id) as num_dm_pages
from documents d
         left join document_pages dp on d.id = dp.document_id
         left join users u_uploaded_by on d.uploaded_by = u_uploaded_by.id
group by date(d.dt_added), u_uploaded_by.username
order by date(d.dt_added) desc, u_uploaded_by.username
limit 1000;

select d.dt_added             as dm_uploaded_at,
       d.dt_returned          as dm_returned_at,
       d.name                 as dm_unique_name,
       d.version              as dm_version,
       u_uploaded_by.username as dm_uploaded_by,
       pr.code                as project_code,
       su.name                as subset_name,
       dp.page_number         as dm_page_number,
       pgm.estimated_date     as sched_dm_up_estimated_date,
       pgm.actual_date        as sched_dm_up_actual_date,
       group_concat(distinct case when dp.status = 'R' then dpa.annotation end separator
                    ' | ')    as dm_page_annotations
from documents d
         inner join projects pr on d.project_id = pr.id
         inner join document_pages dp on d.id = dp.document_id
         left join users u_uploaded_by on d.uploaded_by = u_uploaded_by.id
         left join document_page_annotations dpa on dp.id = dpa.document_page_id
         left join document_page_categories dpc on dp.id = dpc.document_page_id
         left join subsets su on dpc.category_id = su.id
         left join proofgroup_milestones pgm
                   on pgm.subset_id = su.id
                       and pgm.applicable = 1
                       and pgm.estimated_date is not null
                       and pgm.board_number is null
         left join project_milestones pm on pgm.project_milestone_id = pm.id
         left join milestones m on pm.milestone_id = m.id
where d.dt_published >= '2025-01-01 00:00:00'
  and d.published = 1
  and (m.system_name is null OR m.system_name = 'dm_up')
group by dpc.id
order by dpc.id desc
limit 1000;


select d.dt_added             as dm_uploaded_at,
       d.dt_returned          as dm_returned_at,
       d.name                 as dm_unique_name,
       d.uploaded_name        as dm_uploaded_name,
       d.version              as dm_version,
       u_uploaded_by.username as dm_uploaded_by,
       pr.code                as project_code,
       su.name                as subset_name,
       dp.page_number         as dm_page_number,
       d.id                   as dm_id,
       dp.id                  as dm_page_id
from documents d
         inner join projects pr on d.project_id = pr.id
         inner join document_pages dp on d.id = dp.document_id
         left join users u_uploaded_by on d.uploaded_by = u_uploaded_by.id
         left join document_page_categories dpc on dp.id = dpc.document_page_id
         left join subsets su on dpc.category_id = su.id
where d.published = 1
order by d.dt_added desc, d.name, u_uploaded_by.username
limit 1000;