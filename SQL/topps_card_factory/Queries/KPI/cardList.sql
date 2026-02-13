select cps.subset_id,
       cps.card_panel_id,
       cps.topps_card_id,
       cps.card_panel_code,
       cps.card_panel_side,
       cps.dt_updated as updated_at,
       cps.card_object
from subset_status_summary_panel_side as cps
where cps.dt_updated >= date_sub(now(), interval 25 hour);

select count(*)
from subset_status_summary_panel_side as cps
where cps.dt_updated >= date_sub(now(), interval 4 hour);

select cps.subset_id,
       cps.card_panel_id,
       cps.topps_card_id,
       cps.card_panel_code,
       cps.card_panel_side,
       cps.dt_updated as updated_at,
       cps.card_object
from subset_status_summary_panel_side as cps;

select *
from subset_status_summary_panel_side;

select pr.code,
       cp.board,
       group_concat(distinct cs.team separator ', ')
from card_panels cp
         inner join cards ca on cp.card_id = ca.id and ca.active = 1
         inner join subsets su on ca.subset_id = su.id
         inner join components co on su.component_id = co.id
         inner join projects pr on co.project_id = pr.id and pr.active = 1 and pr.is_test_project = 0
         inner join card_subjects cs on cp.id = cs.card_panel_id and cs.team != ''
where cp.board != 0
group by pr.code, cp.board
having count(distinct cs.team) > 1
limit 500;