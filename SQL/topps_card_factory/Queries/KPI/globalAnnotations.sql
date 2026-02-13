select subset_id,
       panel_code,
       panel_side,
       annotation_category,
       num_cps_total,
       proof_set_round,
       detected_at,
       annotation_text
from global_annotations;

select `topps_card_factory`.`global_annotations`.`subset_id`                                    AS `subset_id`,
       `topps_card_factory`.`global_annotations`.`panel_code`                                   AS `panel_code`,
       `topps_card_factory`.`global_annotations`.`panel_side`                                   AS `panel_side`,
       `topps_card_factory`.`global_annotations`.`annotation_category`                          AS `annotation_category`,
       `topps_card_factory`.`global_annotations`.`num_cps_total`                                AS `num_cps_total`,
       `topps_card_factory`.`global_annotations`.`proof_set_round`                              AS `proof_set_round`,
       `topps_card_factory`.`global_annotations`.`detected_at`                                  AS `detected_at`,
       `topps_card_factory`.`global_annotations`.`annotation_text`                              AS `annotation_text`,
       `topps_card_factory`.`global_annotations`.`dt_updated`                                   AS `global_annotation_updated_at`,
       `topps_card_factory`.`global_annotations`.`dt_updated`                                   AS `updated_at`,
       group_concat(distinct proof_set_pages.proof_set_id separator ',')                        as proof_set_ids,
       group_concat(distinct proof_set_page_annotation_categories.id separator ',')             as category_ids,
       group_concat(distinct proof_set_page_annotation_categories.full_path_name separator ',') as category_names
from `topps_card_factory`.`global_annotations`
         left join global_annotation_annotations
                   on global_annotations.id = global_annotation_annotations.global_annotation_id
         left join proof_set_page_annotations
                   on global_annotation_annotations.proof_set_page_annotation_id = proof_set_page_annotations.id
         left join proof_set_pages on proof_set_page_annotations.proof_set_page_id = proof_set_pages.id
         left join proof_set_page_annotation_categories
                   on proof_set_page_annotations.category_id = proof_set_page_annotation_categories.id
where (`topps_card_factory`.`global_annotations`.`dt_updated` >= (now() - interval 1 month))
group by global_annotations.id;

