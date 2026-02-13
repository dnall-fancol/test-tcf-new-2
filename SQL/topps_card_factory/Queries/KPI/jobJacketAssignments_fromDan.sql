select `topps_card_factory`.`job_jacket_activities`.`id`                                                                                            AS `id`,
       `topps_card_factory`.`job_jackets`.`id`                                                                                                      AS `job_jacket_id`,
       `topps_card_factory`.`projects`.`code`                                                                                                       AS `project`,
       `topps_card_factory`.`job_jacket_types`.`name`                                                                                               AS `group_type`,
       `topps_card_factory`.`job_jackets`.`name_description`                                                                                        AS `group_name`,
       `topps_card_factory`.`job_jackets`.`card_panel_side`                                                                                         AS `card_panel_side`,
       `dept_by`.`name`                                                                                                                             AS `department_by`,
       `u_created_by`.`username`                                                                                                                    AS `assigned_by`,
       `dept_to`.`name`                                                                                                                             AS `department_to`,
       `u_assigned`.`username`                                                                                                                      AS `assigned_to`,
       `topps_card_factory`.`job_jacket_activities`.`operation`                                                                                     AS `operation`,
       `topps_card_factory`.`job_jackets`.`vds_due`                                                                                                 AS `vds_due`,
       `topps_card_factory`.`job_jackets`.`r1_proofs`                                                                                               AS `r1_due`,
       `topps_card_factory`.`job_jacket_activities`.`created_at`                                                                                    AS `date_time`,
       `topps_card_factory`.`pace_job_parts`.`subset_id`                                                                                            AS `subset_id`,
       `topps_card_factory`.`pace_job_parts`.`imposition_id`                                                                                        AS `imposition_id`,
       `topps_card_factory`.`job_jackets`.`updated_at`                                                                                              AS `updated_at`,
       (case
            when (`topps_card_factory`.`job_jackets`.`is_rush` = -(1)) then 'Dep'
            when (`topps_card_factory`.`job_jackets`.`is_rush` = 1) then 'L3'
            when (`topps_card_factory`.`job_jackets`.`is_rush` = 2) then 'L2'
            when (`topps_card_factory`.`job_jackets`.`is_rush` = 3) then 'L1E'
            when (`topps_card_factory`.`job_jackets`.`is_rush` = 6) then 'L1'
            else '' end)                                                                                                                            AS `rush`,
       `topps_card_factory`.`job_jackets`.`is_on_hold`                                                                                              AS `is_on_hold`,
       `topps_card_factory`.`job_jackets`.`hold_added_at`                                                                                           AS `hold_added_at`,
       (case
            when `topps_card_factory`.`job_jackets`.`is_on_hold` then trim(concat_ws(' ',
                                                                                     (select group_concat(`ht`.`name` separator ' ') AS `hold_reasons`
                                                                                      from (`topps_card_factory`.`job_jacket_hold_reasons` `hr` join `topps_card_factory`.`job_jacket_hold_types` `ht`
                                                                                            on ((`hr`.`job_jacket_hold_type_id` = `ht`.`id`)))
                                                                                      where (`hr`.`job_jacket_id` = `topps_card_factory`.`job_jackets`.`id`)
                                                                                      group by `topps_card_factory`.`job_jackets`.`id`),
                                                                                     `topps_card_factory`.`job_jackets`.`custom_hold_reason`)) end) AS `hold_reasons`,
       `topps_card_factory`.`job_jacket_activities`.`highest_proof_set_page_version`                                                                AS `largest_proof_round`,
       `topps_card_factory`.`job_jackets`.`files_print`                                                                                             AS `files_print`,
       `topps_card_factory`.`job_jacket_activities`.`correction_quantity`                                                                           AS `correction_quantity`,
       concat('https://toppscardfactory.rex3.com/jobJackets/show.php?id=',
              `topps_card_factory`.`job_jackets`.`id`)                                                                                              AS `cf_jj_url`
from (((((((((`topps_card_factory`.`job_jacket_activities` join `topps_card_factory`.`job_jackets`
              on ((`topps_card_factory`.`job_jackets`.`id` =
                   `topps_card_factory`.`job_jacket_activities`.`job_jacket_id`))) join `topps_card_factory`.`job_jacket_types`
             on ((`topps_card_factory`.`job_jacket_types`.`id` =
                  `topps_card_factory`.`job_jackets`.`job_jacket_type_id`))) join `topps_card_factory`.`pace_job_parts`
            on ((`topps_card_factory`.`pace_job_parts`.`id` =
                 `topps_card_factory`.`job_jackets`.`pace_job_part_id`))) join `topps_card_factory`.`pace_jobs`
           on ((`topps_card_factory`.`pace_jobs`.`id` =
                `topps_card_factory`.`pace_job_parts`.`pace_job_id`))) join `topps_card_factory`.`projects`
          on ((`topps_card_factory`.`projects`.`id` =
               `topps_card_factory`.`pace_jobs`.`project_id`))) left join `topps_card_factory`.`departments` `dept_by`
         on ((`dept_by`.`id` =
              `topps_card_factory`.`job_jacket_activities`.`department_id`))) left join `topps_card_factory`.`departments` `dept_to`
        on ((`dept_to`.`id` = `topps_card_factory`.`job_jackets`.`department_id`))) left join `topps_card_factory`.`users` `u_created_by`
       on ((`topps_card_factory`.`job_jacket_activities`.`created_by` =
            `u_created_by`.`id`))) left join `topps_card_factory`.`users` `u_assigned`
      on ((`topps_card_factory`.`job_jacket_activities`.`assigned_user_id` = `u_assigned`.`id`)))
where ((not (`topps_card_factory`.`job_jackets`.`is_archived`)) and `topps_card_factory`.`projects`.`active` and
       (not (`topps_card_factory`.`projects`.`shipped_product`)) and
       ((`topps_card_factory`.`job_jacket_activities`.`operation` = 'assign') or
        (`topps_card_factory`.`job_jacket_activities`.`operation` = 'create') or
        (`topps_card_factory`.`job_jacket_activities`.`operation` = 'move')) and
       (`topps_card_factory`.`job_jackets`.`created_at` >= (now() - interval 2 month)))