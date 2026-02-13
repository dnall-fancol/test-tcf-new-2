select pr.code, c.name as comonent_name, s.name as subset_name, ca.topps_card_id, sp.panel_code
from projects pr
         inner join components c on pr.id = c.project_id
         inner join subsets s on c.id = s.component_id
         inner join cards ca on s.id = ca.subset_id
         inner join card_panels cp on ca.id = cp.card_id
         inner join subset_panels sp on sp.id = cp.subset_panel_id
where pr.code = '25UCLF'
  and cp.board in (4);

select pr.code, c.name as comonent_name, s.name as subset_name, ca.topps_card_id, sp.panel_code, ca.active
from projects pr
         inner join components c on pr.id = c.project_id
         inner join subsets s on c.id = s.component_id
         inner join cards ca on s.id = ca.subset_id
         inner join card_panels cp on ca.id = cp.card_id
         inner join subset_panels sp on sp.id = cp.subset_panel_id
where pr.code = '25PRML'
  and cp.board in (10);