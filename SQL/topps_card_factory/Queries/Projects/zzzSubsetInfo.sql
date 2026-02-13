select pr.code,
       su.name,
       count(distinct ca.id)                                  as num_cards,
       count(distinct case when ca.active = 1 then ca.id end) as num_active_cards,
       count(distinct case when ca.active = 0 then ca.id end) as num_inactive_cards,
       concat("'", su.name, "',")
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         left join cards ca on su.id = ca.subset_id
where pr.code = '24TBB1'
  and su.name like 'zzz%'
  and su.name != 'ZZZ_REMOVED_OVERSIZED 1989 TOPPS DREAM TEAM'
  and su.name != 'ZZZ_REMOVED_OVERSIZED 1989 TOPPS DREAM TEAM AUTOGRAPH VARIATION'
group by su.id
#having num_active_cards = 0
#   and num_inactive_cards > 0
;


select pr.code,
       su.name,
       ca.topps_card_id,
       ca.active
from projects pr
         inner join components co on pr.id = co.project_id
         inner join subsets su on co.id = su.component_id
         inner join cards ca on su.id = ca.subset_id
where pr.code = '24TBB1'
;