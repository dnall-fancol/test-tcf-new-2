select proc.name             as project_category,
       pro.id                as project_id,
       pro.code              as project_code,
       sub.id                as subset_id,
       cap.board             as board_number,
       psp.card_panel_code,
       psp.card_panel_side,
       car.topps_card_id,
       ps.version            as proof_round,
       pst.name              as proof_set_type,
       ps.file_name          as proof_set_name,
       pspa_creator.username as anno_creator_username,
       pspa.is_stetted       AS STET,
       pspa.annotation       as anno_text
from proof_sets ps
         inner join proof_set_types pst on ps.proof_set_type = pst.id
         inner join proof_set_pages psp on ps.id = psp.proof_set_id and psp.is_blank = 0
         inner join proof_set_page_annotations pspa on psp.id = pspa.proof_set_page_id
         inner join card_panels cap on psp.card_panel_id = cap.id
         inner join cards car on cap.card_id = car.id and car.active = 1
         inner join subsets sub on car.subset_id = sub.id
         inner join components com on sub.component_id = com.id
         inner join projects pro on com.project_id = pro.id and pro.is_test_project = 0
         inner join project_categories proc on pro.project_category_id = proc.id
         left join users pspa_creator on pspa.updated_by = pspa_creator.id
where ps.date_published >= '2021-01-01 00:00:00'
  and pst.name in ('subset', 'board', 'imposed')
  and ps.date_checked_in != '0000-00-00 00:00:00';