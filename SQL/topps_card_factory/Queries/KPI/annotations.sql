select ps.id                 as proof_set_id,
       pspa.id               as annotation_id,
       u_created_by.username as annotation_created_by,
       pspa.dt_added         as annotation_created_at,
       pspa.annotation
from proof_sets ps
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id
         inner join users u_created_by on pspa.updated_by = u_created_by.id
where ps.date_published >= '2025-01-01 00:00:00'
  #and ps.date_published != '0000-00-00 00:00:00'
  and (ps.proof_set_type = 1 or ps.proof_set_type = 2 or ps.proof_set_type = 3);