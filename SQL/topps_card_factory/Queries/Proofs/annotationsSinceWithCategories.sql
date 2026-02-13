select psp.project_code,
       psp.topps_card_id,
       psp.card_panel_code,
       psp.card_panel_side,
       pspac.name    as annotation_category_name,
       pspa.dt_added as annotation_created_at,
       pspa.annotation
from proof_set_page_annotations pspa
         left join proof_set_page_annotation_categories pspac on pspa.category_id = pspac.id
         inner join proof_set_pages psp on pspa.proof_set_page_id = psp.id
where pspa.dt_added >= '2020-03-14 00:00:00';