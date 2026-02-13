select pr.code,
       dr.topps_card_id,
       cs.first_name,
       cs.last_name,
       cs.subject_number,
       su.name as subset_name,
       vt.name,
       dr.variable_value
from projects pr
         inner join data_repository dr on pr.id = dr.project_id
         inner join variable_types vt on dr.variable_type_id = vt.id
         inner join card_variables cv on dr.card_variable_id = cv.id
         inner join subset_variables sv on cv.subset_variable_id = sv.id
         inner join card_panels cap on cv.card_panel_id = cap.id and sv.subset_panel_id = cap.subset_panel_id
         inner join card_subjects cs on cap.id = cs.card_panel_id and sv.source_position = cs.subject_number
         inner join subset_panels sup on sv.subset_panel_id = sup.id
         inner join subsets su on sup.subset_id = su.id
where pr.code in (
                  '23SWCB',
                  '22TTTB'
    )
  and cs.plate_number = 1;
