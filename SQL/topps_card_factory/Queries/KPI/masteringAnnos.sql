select sup.subset_id,
       pspa.id                     as annotation_id,
       u_created_by.username       as annotation_created_by,
       pspa.dt_added               as annotation_created_at,
       pspa.annotation,
       ps.`dt_updated`             AS `proof_set_updated_at`,
       psp.`dt_updated`            AS `proof_set_page_updated_at`,
       pspa.`dt_updated`           AS `proof_set_page_annotation_updated_at`,
       greatest(ps.`dt_updated`, psp.`dt_updated`,
                pspa.`dt_updated`) AS `updated_at`
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join proof_set_page_annotations pspa
                    on psp.id = pspa.proof_set_page_id and pspa.category_id = 29 # mastering category ... trying to save joins
         inner join users u_created_by on pspa.updated_by = u_created_by.id
         inner join card_panels cap on psp.card_panel_id = cap.id
         inner join subset_panels sup on cap.subset_panel_id = sup.id
where ps.date_published >= '2025-01-01 00:00:00'
  #and ps.date_published != '0000-00-00 00:00:00'
  and (ps.proof_set_type = 1 or ps.proof_set_type = 2 or ps.proof_set_type = 3) # subset, board or imposed .. saving joins
  and ps.date_checked_in != '0000-00-00 00:00:00';