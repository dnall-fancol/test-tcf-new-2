select projects.code   as project_code,
       projects.name   as project_name,
       components.name as component_name,
       subsets.name    as subset_name,
       cards.topps_card_id,
       card_subjects.card_number,
       card_subjects.first_name,
       card_subjects.last_name,
       card_subjects.topps_subject_id,
       SUM(card_subjects.total_card_quantity),
       SUM(card_subjects.quantity_base),
       SUM(card_subjects.quantity_parallel_1),
       SUM(card_subjects.quantity_parallel_2),
       SUM(card_subjects.quantity_parallel_3),
       SUM(card_subjects.quantity_parallel_4),
       SUM(card_subjects.quantity_parallel_5),
       SUM(card_subjects.quantity_parallel_6),
       SUM(card_subjects.quantity_parallel_7),
       SUM(card_subjects.quantity_parallel_8),
       SUM(card_subjects.quantity_parallel_9),
       SUM(card_subjects.quantity_parallel_10),
       SUM(card_subjects.quantity_parallel_11),
       SUM(card_subjects.quantity_parallel_12),
       SUM(card_subjects.quantity_parallel_13),
       SUM(card_subjects.quantity_parallel_14),
       SUM(card_subjects.quantity_parallel_15),
       SUM(card_subjects.quantity_parallel_16),
       SUM(card_subjects.quantity_parallel_17),
       SUM(card_subjects.quantity_parallel_18),
       SUM(card_subjects.quantity_parallel_19),
       SUM(card_subjects.quantity_parallel_20)
from card_subjects
         inner join card_panels on card_panels.id = card_subjects.card_panel_id
         inner join subset_panels on subset_panels.id = card_panels.subset_panel_id
         inner join card_types on card_types.id = subset_panels.card_type_required
         inner join cards on cards.id = card_panels.card_id
         inner join subsets on subsets.id = cards.subset_id
         inner join components on components.id = subsets.component_id
         inner join projects on projects.id = components.project_id
where
  #projects.code = '22TBB1'
    projects.code like '22%'
  and (components.name like '%relic%' or subsets.name like '%relic%')
group by cards.id,
         CONCAT(card_subjects.first_name, card_subjects.last_name),
         card_subjects.topps_subject_id
order by projects.code,
         components.name,
         subsets.name,
         cards.topps_card_id,
         card_subjects.topps_subject_id,
         card_subjects.first_name,
         card_subjects.last_name