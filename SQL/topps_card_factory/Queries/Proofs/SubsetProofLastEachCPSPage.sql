select *
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id and ca.active = 1
         inner join card_panels cap on ca.id = cap.card_id
         inner join (select psp.id, psp.status, psp.card_panel_id
                     from projects pr_in
                              inner join components co on pr.id = co.project_id
                              inner join subsets su on co.id = su.component_id
                              inner join cards ca on su.id = ca.subset_id and ca.active = 1
                              inner join card_panels cap on ca.id = cap.card_id
                              inner join proof_set_pages psp on cap.id = psp.card_panel_id and psp.card_panel_side = 'F'
                     where su.id = 32401
                     order by psp.id desc
                     limit 1) as last_psp on last_psp.card_panel_id = cap.id
where su.id = 32401;