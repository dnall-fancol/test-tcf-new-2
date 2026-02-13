select pr.code,
       dr.topps_card_id,
       dr.data_format,
       vt.name as variable_type_name,
       dr.variable_value,
       dr.note
from projects pr
         inner join data_repository dr on pr.id = dr.project_id
         left join variable_types vt on dr.variable_type_id = vt.id
where pr.code = :projectCode;

select pr.code,
       ca.topps_card_id,
       sv.name as subset_variable_name,
       sv.on_front,
       sv.on_back,
       vt.name as variable_type_name,
       sp.panel_code,
       cv.variable_value
from projects pr
         inner join components c on pr.id = c.project_id
         inner join subsets s on c.id = s.component_id
         inner join cards ca on s.id = ca.subset_id
         inner join card_panels cap on ca.id = cap.card_id
         inner join card_variables cv on cap.id = cv.card_panel_id
         left join subset_variables sv on cv.subset_variable_id = sv.id
         left join subset_panels sp on sv.subset_panel_id = sp.id
         left join variable_types vt on sv.variable_type = vt.id
where pr.code = :projectCode;

select pr.code,
       ca.topps_card_id,
       sup.panel_code,
       cs.rex_var_1,
       cs.rex_var_2,
       cs.rex_var_3,
       cs.rex_var_4,
       cs.rex_var_5,
       cs.rex_var_6,
       cs.rex_var_7,
       cs.rex_var_8,
       cs.rex_var_9,
       cs.rex_var_10,
       cs.rex_var_11,
       cs.rex_var_12,
       cs.rex_var_13,
       cs.rex_var_14,
       cs.rex_var_15,
       cs.rex_var_16,
       cs.rex_var_17,
       cs.rex_var_18,
       cs.rex_var_19,
       cs.rex_var_20,
       cs.rex_var_21,
       cs.rex_var_22,
       cs.rex_var_23,
       cs.rex_var_24,
       cs.rex_var_25
from projects pr
         inner join components c on pr.id = c.project_id
         inner join subsets s on c.id = s.component_id
         inner join cards ca on s.id = ca.subset_id
         inner join card_panels cap on ca.id = cap.card_id
         inner join subset_panels sup on cap.subset_panel_id = sup.id
         inner join card_subjects cs on cap.id = cs.card_panel_id
where pr.code = :projectCode;

select pr.code,
       cdr.*
from projects pr
         inner join composition_data_records cdr on pr.id = cdr.Project_ID
where pr.code = :projectCode;