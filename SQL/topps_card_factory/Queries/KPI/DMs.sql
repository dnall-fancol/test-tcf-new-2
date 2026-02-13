select d.dt_added             as dm_uploaded_at,
       d.dt_returned          as dm_returned_at,
       d.name                 as dm_unique_name,
       d.version              as dm_version,
       u_uploaded_by.username as dm_uploaded_by,
       dpc.category_id        as subset_id,
       dp.page_number         as dm_page_number,
       dp.status              as dm_page_status,
       group_concat(distinct case when dp.status = 'R' then dpa.annotation end separator
                    ' | ')    as dm_page_annotations
from documents d
         inner join document_pages dp on d.id = dp.document_id
         inner join users u_uploaded_by on d.uploaded_by = u_uploaded_by.id
         left join document_page_categories dpc on dp.id = dpc.document_page_id
         left join document_page_annotations dpa on dp.id = dpa.document_page_id
where d.dt_published >= '2025-01-01 00:00:00'
  and d.published = 1
group by dpc.id;



select d.dt_added                                                        as dm_uploaded_at,
       date(d.dt_added)                                                  as dm_uploaded_date,
       date_format(date(d.dt_added), '%m/%d/%Y')                         as dm_uploaded_date_us,
       d.dt_returned                                                     as dm_returned_at,
       pr.code                                                           as project_code,
       d.name                                                            as dm_unique_name,
       d.version                                                         as dm_version,
       u_uploaded_by.username                                            as dm_uploaded_by,
       group_concat(distinct su.name separator
                    ', ')                                                as subsets_in_dm,
       case
           when d.name like '%_crf%' or d.name like '%_fr%' then 'F'
           when d.name like '%_crb%' or d.name like '%_bk%' then 'B' end as side
from documents d
         inner join projects pr on d.project_id = pr.id
         inner join document_pages dp on d.id = dp.document_id
         inner join users u_uploaded_by on d.uploaded_by = u_uploaded_by.id
         left join document_page_categories dpc on dp.id = dpc.document_page_id
         left join subsets su on dpc.category_id = su.id
where d.dt_published >= '2025-01-01 00:00:00'
  and d.published = 1
group by d.id
order by dm_uploaded_at;