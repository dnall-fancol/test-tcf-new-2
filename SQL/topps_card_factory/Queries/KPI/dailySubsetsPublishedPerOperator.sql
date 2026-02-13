select pr.code                                                    AS project_code,
       su.name                                                    AS subset_name,
       ps.file_name,
       ps.version,
       ps.date_published,
       u_created_by.username                                      AS ps_created_by,
       count(distinct psp.id)                                     AS total_pages,
       count(distinct case when psp.status = 'A' then psp.id end) AS total_pages_approved,
       count(distinct case when psp.status = 'R' then psp.id end) AS total_pages_rejected
from projects pr
         inner join components co
                    on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id and ca.active = 1
         inner join card_panels cap on ca.id = cap.card_id
         inner join proof_set_pages psp on cap.id = psp.card_panel_id and psp.is_blank = 0
         inner join proof_sets ps
                    on psp.proof_set_id = ps.id
                        and ps.date_published != '0000-00-00 00:00:00'
                        and ps.id > 300000
                        and ps.licensor_num = 0
                        and ps.robot_round_letter = ''
         inner join proof_set_types pst on ps.proof_set_type = pst.id and pst.name = 'subset'
         inner join users u_created_by on ps.created_by = u_created_by.id
where pr.active = 1
group by ps.id, su.id
order by ps.id desc
limit 200;