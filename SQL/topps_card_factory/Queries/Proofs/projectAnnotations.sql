SELECT pr.code               AS project_code,
       proc.name             as project_category,
       co.name               AS component_name,
       su.name               AS subset_name,
       ca.topps_card_id,
       sup.panel_code,
       psp.card_panel_side,
       cap.board,
       ps.file_name,
       ps.version            AS proof_set_version,
       psp.version           AS proof_set_page_version,
       pspac.name            AS anno_category,
       pspa.annotation,
       pspa.is_stetted,
       pspa.dt_added         AS dt_annotation_added,
       pspa_creator.username as anno_creator_username
FROM projects pr
         INNER JOIN components co ON pr.id = co.project_id
         INNER JOIN subsets su ON co.id = su.component_id
         INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
         INNER JOIN card_panels cap ON ca.id = cap.card_id
         INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
         INNER JOIN proof_set_pages psp on cap.id = psp.card_panel_id and psp.is_blank = 0
         INNER JOIN proof_sets ps
                    ON psp.proof_set_id = ps.id
                        AND ps.date_published != '0000-00-00 00:00:00'
                        AND ps.licensor_num = 0
         INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id AND pst.name IN ('subset', 'board', 'imposed')
         INNER JOIN proof_set_page_annotations pspa
                    ON psp.id = pspa.proof_set_page_id
                        AND pspa.dt_added >= '2025-01-01 00:00:00'
                        AND pspa.dt_added <= '2025-12-31 23:59:59'
         LEFT JOIN users pspa_creator ON pspa.updated_by = pspa_creator.id
         LEFT JOIN project_categories proc ON pr.project_category_id = proc.id
         LEFT JOIN proof_set_page_annotation_categories pspac ON pspa.category_id = pspac.id
WHERE pr.is_test_project = 0
ORDER BY pspa.dt_added;

SELECT pr.code               AS project_code,
       proc.name             as project_category,
       co.name               AS component_name,
       su.name               AS subset_name,
       ca.topps_card_id,
       sup.panel_code,
       psp.card_panel_side,
       cap.board,
       ps.date_published     AS proof_set_published,
       ps.date_checked_in    AS proof_set_returned,
       ps.file_name,
       ps.version            AS proof_set_version,
       psp.version           AS proof_set_page_version,
       pspac.name            AS anno_category,
       pspa.is_stetted,
       pspa.dt_added         AS dt_annotation_added,
       pspa_creator.username as anno_creator_username,
       pspa.annotation
FROM projects pr
         INNER JOIN components co ON pr.id = co.project_id
         INNER JOIN subsets su ON co.id = su.component_id
         INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
         INNER JOIN card_panels cap ON ca.id = cap.card_id
         INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
         INNER JOIN proof_set_pages psp on cap.id = psp.card_panel_id and psp.is_blank = 0
         INNER JOIN proof_sets ps
                    ON psp.proof_set_id = ps.id
                        AND ps.date_published != '0000-00-00 00:00:00'
         INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id AND pst.name IN ('subset', 'board', 'imposed')
         INNER JOIN proof_set_page_annotations pspa
                    ON psp.id = pspa.proof_set_page_id
         LEFT JOIN users pspa_creator ON pspa.updated_by = pspa_creator.id
         LEFT JOIN project_categories proc ON pr.project_category_id = proc.id
         LEFT JOIN proof_set_page_annotation_categories pspac ON pspa.category_id = pspac.id
WHERE pr.code in (
                  '22BUCB',
                  '23BUCB',
                  '24BUCB',
                  '25BUCB',
                  '23BUBB',
                  '24BUBB',
                  '25BUBB',
                  '23BBFB',
                  '24BBFB',
                  '25BBFB',
                  '22BUCF',
                  '23BUCF',
                  '24BUCF',
                  '25BUCF'
    )
ORDER BY pspa.dt_added;