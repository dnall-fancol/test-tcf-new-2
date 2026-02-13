select doc.name                     as doc_name,
       dt.name                      as doc_type,
       doc.version                  as doc_version,
       doc.dt_added                 as doc_added,
       doc.dt_published             as doc_published,
       doc.dt_returned              as doc_returned,
       doc.dt_downloaded            as doc_downloaded,
       users_returned_by.username   as doc_returned_by,
       users_assigned_to.username   as doc_assigned_to,
       users_downloaded_by.username as doc_downloaded_by,
       users_uploaded_by.username   as doc_uploaded_by,
       doc.uploaded_name            as doc_uploaded_name,
       doc.returned_name            as doc_returned_name,
       pr.code                      as project_code,
       co.name                      as page_component_name,
       su.name                      as page_subset_name,
       dop.status                   as page_status,
       dop.page_number,
       dpa.dt_created               as annotation_created,
       users_anno_created.username  as annotation_created_by,
       dpa.annotation
from documents doc
         left join document_types dt on doc.document_type_id = dt.id
         inner join document_pages dop on doc.id = dop.document_id
         inner join document_page_categories dpc on dop.id = dpc.document_page_id
         inner join document_page_annotations dpa on dop.id = dpa.document_page_id
         left join users as users_anno_created on dpa.user_id = users_anno_created.id
         left join users as users_returned_by on doc.returned_by = users_returned_by.id
         left join users as users_assigned_to on doc.assigned_to = users_assigned_to.id
         left join users as users_downloaded_by on doc.assigned_to = users_downloaded_by.id
         left join users as users_uploaded_by on doc.uploaded_by = users_uploaded_by.id
         inner join subsets su on dpc.category_id = su.id
         inner join components co on su.component_id = co.id
         inner join projects pr on co.project_id = pr.id
where doc.published = 1
  and doc.dt_published >= '2022-01-01 00:00:00'
order by doc.dt_published;
