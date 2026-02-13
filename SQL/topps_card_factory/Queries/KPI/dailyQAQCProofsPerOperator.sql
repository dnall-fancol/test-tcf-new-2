select `topps_card_factory`.`proof_sets`.`id`                                   AS `proof_set_id`,
       `topps_card_factory`.`proof_set_page_annotations`.`id`                   AS `annotation_id`,
       `topps_card_factory`.`proof_set_pages`.`id`                              AS `proof_set_page_id`,
       `topps_card_factory`.`proof_set_pages`.`card_panel_id`                   AS `card_panel_id`,
       `topps_card_factory`.`proof_set_pages`.`card_panel_side`                 AS `card_panel_side`,
       `topps_card_factory`.`users`.`username`                                  AS `annotation_created_by`,
       `topps_card_factory`.`proof_set_page_annotations`.`dt_added`             AS `annotation_created_at`,
       `topps_card_factory`.`proof_set_page_annotations`.`is_addressed`         AS `annotation_is_addressed`,
       `topps_card_factory`.`proof_set_page_annotations`.`addressed_date`       AS `annotation_addressed_date`,
       `topps_card_factory`.`proof_set_page_annotations`.`is_corrected`         AS `annotation_is_corrected`,
       `topps_card_factory`.`proof_set_page_annotations`.`is_stetted`           AS `annotation_is_stetted`,
       `topps_card_factory`.`proof_set_page_annotations`.`verified_note_text`   AS `annotation_verified_note_text`,
       u_verified_by.`username`                                                 AS `annotation_verified_by`,
       `topps_card_factory`.`proof_set_page_annotations`.`annotation`           AS `annotation`,
       `topps_card_factory`.`proof_sets`.`dt_updated`                           AS `proof_set_updated_at`,
       `topps_card_factory`.`proof_set_pages`.`dt_updated`                      AS `proof_set_page_updated_at`,
       `topps_card_factory`.`proof_set_page_annotations`.`dt_updated`           AS `proof_set_page_annotation_updated_at`,
       greatest(`topps_card_factory`.`proof_sets`.`dt_updated`, `topps_card_factory`.`proof_set_pages`.`dt_updated`,
                `topps_card_factory`.`proof_set_page_annotations`.`dt_updated`) AS `updated_at`
from (((`topps_card_factory`.`proof_sets` join `topps_card_factory`.`proof_set_pages`
        on (((`topps_card_factory`.`proof_sets`.`id` = `topps_card_factory`.`proof_set_pages`.`proof_set_id`) and
             (`topps_card_factory`.`proof_set_pages`.`is_blank` = 0)))) join `topps_card_factory`.`proof_set_page_annotations`
       on ((`topps_card_factory`.`proof_set_pages`.`id` =
            `topps_card_factory`.`proof_set_page_annotations`.`proof_set_page_id`))) join `topps_card_factory`.`users`
      on ((`topps_card_factory`.`proof_set_page_annotations`.`updated_by` = `topps_card_factory`.`users`.`id`)))
         left join `topps_card_factory`.`users` u_verified_by
                   on ((`topps_card_factory`.`proof_set_page_annotations`.`verified_by` = u_verified_by.`id`))
where (((`topps_card_factory`.`proof_sets`.`proof_set_type` = 1)
    or
        (`topps_card_factory`.`proof_sets`.`proof_set_type` = 2)
    or
        (`topps_card_factory`.`proof_sets`.`proof_set_type` = 3))
    and
       (`topps_card_factory`.`proof_sets`.`date_published` >= date_sub(now(), interval 1 year)));