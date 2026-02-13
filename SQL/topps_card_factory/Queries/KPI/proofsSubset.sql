select sup.subset_id                                              as subset_id,
       ps.file_name                                               as proof_file_name,
       ps.version                                                 as proof_version,
       ps.date_published                                          as proof_published_at,
       ps.date_checked_in                                         as proof_returned_at,
       u_created_by.username                                      as proof_created_by,
       count(distinct psp.id)                                     as total_pages,
       count(distinct case when psp.status = 'A' then psp.id end) as total_pages_approved,
       count(distinct case when psp.status = 'R' then psp.id end) as total_pages_rejected,
       ps.id                                                      as proof_set_id
from proof_sets ps
         inner join users u_created_by on ps.created_by = u_created_by.id
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join card_panels cap on psp.card_panel_id = cap.id
         inner join subset_panels sup on cap.subset_panel_id = sup.id
where ps.date_published >= '2025-01-01 00:00:00'
  #and ps.date_published != '0000-00-00 00:00:00'
  and ps.proof_set_type = 1
  and ps.robot_round_letter = ''
group by ps.id
limit 1000;