select pr.code as project_code,
       co.name as component_name,
       su.name as subset_name,
       ga.panel_code,
       ga.panel_side,
       ga.proof_set_round,
       ga.num_cps_total,
       ga.detected_at,
       ga.annotation_category,
       ga.annotation_text
from global_annotations ga
         inner join subsets su on ga.subset_id = su.id
         inner join components co on su.component_id = co.id
         inner join projects pr on co.project_id = pr.id
where ga.detected_at >= '2024-01-01 00:00:00'
  and ga.detected_at <= '2024-12-31 23:59:59';