SELECT pr.code                           AS 'CF Product Code',
       pr.name                           AS 'Product Name',
       co.name                           AS 'Component Name',
       pr.coa_code                       AS 'COA Code',
       (CASE
            WHEN pgm.board_number > 0 THEN concat('BOARD ', pgm.board_number)
            ELSE su.name END)            AS 'Subset',
       (CASE
            WHEN pgm.board_number > 0 THEN concat('B', pgm.board_number)
            ELSE concat('S', su.id) END) AS 'CF Subset ID',
       0                                 AS 'Manual/Artist Comp',
       (CASE
            WHEN pgm.board_number > 0 THEN NULL
            ELSE (SELECT subset_auto_types.name
                  FROM subset_auto_types
                  WHERE subset_auto_types.id = su.subset_auto_type_id)
           END)                          AS 'Auto Type',

       (CASE
            WHEN pgm.board_number > 0 THEN
                (SELECT count(distinct cards.topps_card_id, card_subjects.first_name, card_subjects.last_name,
                              card_subjects.team, card_subjects.position)
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets ON subsets.id = cards.subset_id
                          INNER JOIN components ON components.id = subsets.component_id
                 WHERE components.project_id = pr.id
                   AND card_panels.board = pgm.board_number
                   AND cards.active)
            ELSE
                (SELECT count(distinct cards.topps_card_id, card_subjects.first_name, card_subjects.last_name,
                              card_subjects.team, card_subjects.position)
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets ON subsets.id = cards.subset_id
                          INNER JOIN components ON components.id = subsets.component_id
                 WHERE components.project_id = pr.id
                   AND subsets.id = su.id
                   AND cards.active)
           END)                          AS '# of Subjects',

       (CASE
            WHEN pgm.board_number > 0 THEN
                (SELECT card_subjects.form
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets ON subsets.id = cards.subset_id
                          INNER JOIN components ON components.id = subsets.component_id
                 WHERE components.project_id = pr.id
                   AND card_panels.board = pgm.board_number
                   AND cards.active
                   AND card_subjects.form <> ''
                 LIMIT 1)
            ELSE
                (SELECT card_subjects.form
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets ON subsets.id = cards.subset_id
                          INNER JOIN components ON components.id = subsets.component_id
                 WHERE components.project_id = pr.id
                   AND subsets.id = su.id
                   AND cards.active
                   AND card_subjects.form <> ''
                 LIMIT 1)
           END)                          AS 'Form',

       (CASE
            WHEN pgm.board_number > 0 THEN
                (SELECT count(distinct cards.topps_card_id)
                 FROM cards
                          INNER JOIN card_panels ON cards.id = card_panels.card_id
                          INNER JOIN subsets ON subsets.id = cards.subset_id
                          INNER JOIN components ON components.id = subsets.component_id
                 WHERE components.project_id = pr.id
                   AND card_panels.board = pgm.board_number
                   AND cards.active)
            ELSE
                (SELECT count(distinct cards.topps_card_id)
                 FROM cards
                          INNER JOIN card_panels ON cards.id = card_panels.card_id
                          INNER JOIN subsets ON subsets.id = cards.subset_id
                          INNER JOIN components ON components.id = subsets.component_id
                 WHERE components.project_id = pr.id
                   AND subsets.id = su.id
                   AND cards.active)
           END)                          AS '# of Cards Assigned',

       COALESCE((CASE
                     WHEN pgm.board_number > 0 THEN
                         (SELECT sum(card_subjects.total_card_quantity)
                          FROM card_subjects
                                   INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                                   INNER JOIN cards ON cards.id = card_panels.card_id
                                   INNER JOIN subsets ON subsets.id = cards.subset_id
                                   INNER JOIN components ON components.id = subsets.component_id
                          WHERE components.project_id = pr.id
                            AND card_panels.board = pgm.board_number
                            AND cards.active)
                     ELSE
                         (SELECT sum(card_subjects.total_card_quantity)
                          FROM card_subjects
                                   INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                                   INNER JOIN cards ON cards.id = card_panels.card_id
                                   INNER JOIN subsets ON subsets.id = cards.subset_id
                                   INNER JOIN components ON components.id = subsets.component_id
                          WHERE components.project_id = pr.id
                            AND subsets.id = su.id
                            AND cards.active)
           END), 0)                      AS 'Total Card Qty',

       pgm.board_number                  AS 'Board Number',
       m.name                            AS 'Milestone Name',
       (CASE
            WHEN pgm.estimated_date = '0000-00-00 00:00:00'
                THEN NULL
            ELSE pgm.estimated_date END) AS 'Due',
       pgm.actual_date                   AS 'Complete',
       (CASE
            WHEN pr.shipped_product THEN 'Shipped'
            WHEN pr.active THEN 'Active'
            ELSE 'Inactive' END)         AS 'Product Status',
       (SELECT u_in.username
        FROM users u_in
        WHERE u_in.id = CASE
                            WHEN ro.role_name = 'Rex Coordinator' AND pr.production_coordinator IS NOT NULL AND
                                 pr.production_coordinator != 0 THEN pr.production_coordinator
                            WHEN ro.role_name = 'Topps Coordinator' AND pr.production_coordinator_topps IS NOT NULL AND
                                 pr.production_coordinator_topps != 0 THEN pr.production_coordinator_topps
                            WHEN ro.role_name = 'Associate Project Manager' AND
                                 pr.associate_project_manager IS NOT NULL AND pr.associate_project_manager != 0
                                THEN pr.associate_project_manager
                            WHEN ro.role_name = 'Assistant Brand Manager' AND pr.assistant_brand_manager IS NOT NULL AND
                                 pr.assistant_brand_manager != 0 THEN pr.assistant_brand_manager
                            WHEN ro.role_name = 'Brand Manager' AND pr.brand_manager IS NOT NULL AND
                                 pr.brand_manager != 0 THEN pr.brand_manager
                            WHEN ro.role_name = 'Art Director' AND pr.art_director IS NOT NULL AND pr.art_director != 0
                                THEN pr.art_director
                            WHEN ro.role_name = 'Designer' AND pr.lead_designer IS NOT NULL AND pr.lead_designer != 0
                                THEN pr.lead_designer
                            WHEN ro.role_name = 'Designer' AND pr.designer IS NOT NULL AND pr.designer != 0
                                THEN pr.designer
                            WHEN ro.role_name = 'Master Due' AND pr.mastered_by IS NOT NULL AND pr.mastered_by != 0
                                THEN pr.mastered_by
                            WHEN ro.role_name = 'Production Assistant' AND pr.production_assistant IS NOT NULL AND
                                 pr.production_assistant != 0 THEN pr.production_assistant
                            WHEN ro.role_name = 'Editor' AND pr.subject_list_editor IS NOT NULL AND
                                 pr.subject_list_editor != 0 THEN pr.subject_list_editor
                            ELSE 68 # 68 = not_assigned
            END)                         as 'Assignment'
FROM proofgroup_milestones pgm
         INNER JOIN project_milestones pm ON pm.id = pgm.project_milestone_id
         INNER JOIN projects pr ON pm.project_id = pr.id
         INNER JOIN milestones m on m.id = pm.milestone_id
         INNER JOIN roles ro on m.role_id = ro.id
         LEFT JOIN subsets su ON pgm.subset_id = su.id
         LEFT JOIN components co ON su.component_id = co.id
WHERE pr.id = '2542'
  AND pgm.applicable
  AND (pgm.subset_id IS NOT NULL OR pgm.board_number IS NOT NULL)
  AND (pgm.estimated_date IS NOT NULL OR pgm.actual_date IS NOT NULL)
  AND (su.id IS NULL OR su.id NOT IN
                        (SELECT DISTINCT subsets.id
                         # include all subsets except those that were scheduled as boards in the old schedule
                         # those will be included already in board records without the subset
                         FROM projects
                                  INNER JOIN components ON projects.id = components.project_id
                                  INNER JOIN subsets ON components.id = subsets.component_id
                                  INNER JOIN cards ON subsets.id = cards.subset_id
                                  INNER JOIN card_panels ON cards.id = card_panels.card_id
                                  INNER JOIN project_milestones pm ON projects.id = pm.project_id
                                  INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id AND
                                                                          pgm.board_number = card_panels.board
                         WHERE projects.id = '2542'
                           AND card_panels.board != 0
                           AND pgm.applicable
                           AND pgm.subset_id is null
                           AND (pgm.estimated_date IS NOT NULL OR pgm.actual_date IS NOT NULL)))
UNION
SELECT projects.code                                              AS 'CF Product Code',
       projects.name                                              AS 'Product Name',
       components.name                                            AS 'Component Name',
       projects.coa_code                                          AS 'COA Code',
       subsets.name                                               AS 'Subset',
       concat('S', subsets.id)                                    AS 'CF Subset ID',
       subsets.design_solicit                                     AS 'Manual/Artist Comp',
       (SELECT subset_auto_types.name
        FROM subset_auto_types
        WHERE subset_auto_types.id = subsets.subset_auto_type_id) AS 'Auto Type',
       (SELECT count(distinct cards.topps_card_id, card_subjects.first_name, card_subjects.last_name,
                     card_subjects.team, card_subjects.position)
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Subjects',
       (SELECT card_subjects.form
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active
          AND card_subjects.form <> ''
        LIMIT 1)                                                  AS 'Form',
       (SELECT count(distinct cards.topps_card_id)
        FROM cards
                 INNER JOIN card_panels ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Cards Assigned',
       COALESCE((SELECT sum(card_subjects.total_card_quantity)
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets su ON su.id = cards.subset_id
                          INNER JOIN components ON components.id = su.component_id
                 WHERE components.project_id = projects.id
                   AND su.id = subsets.id
                   AND cards.active), 0)                          AS 'Total Card Qty',
       '0'                                                        AS 'Board Number',
       'Final Approval'                                           AS 'Milestone Name',
       (CASE
            WHEN subsets.design_final_approval_due_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_final_approval_due_at END)        AS 'Due',
       (CASE
            WHEN subsets.design_final_approval_satisfied_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_final_approval_satisfied_at END)  AS 'Complete',
       (CASE
            WHEN projects.shipped_product THEN 'Shipped'
            WHEN projects.active THEN 'Active'
            ELSE 'Inactive' END)                                  AS 'Product Status',
       users.username                                             AS 'Assignment'
FROM subsets
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN users ON users.id = projects.art_director
WHERE projects.id = '2542'
UNION
SELECT projects.code                                                    AS 'CF Product Code',
       projects.name                                                    AS 'Product Name',
       components.name                                                  AS 'Component Name',
       projects.coa_code                                                AS 'COA Code',
       subsets.name                                                     AS 'Subset',
       concat('S', subsets.id)                                          AS 'CF Subset ID',
       subsets.design_solicit                                           AS 'Manual/Artist Comp',
       (SELECT subset_auto_types.name
        FROM subset_auto_types
        WHERE subset_auto_types.id = subsets.subset_auto_type_id)       AS 'Auto Type',
       (SELECT count(distinct cards.topps_card_id, card_subjects.first_name, card_subjects.last_name,
                     card_subjects.team, card_subjects.position)
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                             AS '# of Subjects',
       (SELECT card_subjects.form
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active
          AND card_subjects.form <> ''
        LIMIT 1)                                                        AS 'Form',
       (SELECT count(distinct cards.topps_card_id)
        FROM cards
                 INNER JOIN card_panels ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                             AS '# of Cards Assigned',
       COALESCE((SELECT sum(card_subjects.total_card_quantity)
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets su ON su.id = cards.subset_id
                          INNER JOIN components ON components.id = su.component_id
                 WHERE components.project_id = projects.id
                   AND su.id = subsets.id
                   AND cards.active), 0)                                AS 'Total Card Qty',
       '0'                                                              AS 'Board Number',
       'Actual Dropped for Mastering'                                   AS 'Milestone Name',
       (CASE
            WHEN subsets.design_dropped_for_mastering_due_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_dropped_for_mastering_due_at END)       AS 'Due',
       (CASE
            WHEN subsets.design_dropped_for_mastering_satisfied_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_dropped_for_mastering_satisfied_at END) AS 'Complete',
       (CASE
            WHEN projects.shipped_product THEN 'Shipped'
            WHEN projects.active THEN 'Active'
            ELSE 'Inactive' END)                                        AS 'Product Status',
       users.username                                                   AS 'Assignment'
FROM subsets
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN users ON users.id = projects.art_director
WHERE projects.id = '2542'
UNION
SELECT projects.code                                              AS 'CF Product Code',
       projects.name                                              AS 'Product Name',
       components.name                                            AS 'Component Name',
       projects.coa_code                                          AS 'COA Code',
       subsets.name                                               AS 'Subset',
       concat('S', subsets.id)                                    AS 'CF Subset ID',
       subsets.design_solicit                                     AS 'Manual/Artist Comp',
       (SELECT subset_auto_types.name
        FROM subset_auto_types
        WHERE subset_auto_types.id = subsets.subset_auto_type_id) AS 'Auto Type',
       (SELECT count(distinct cards.topps_card_id, card_subjects.first_name, card_subjects.last_name,
                     card_subjects.team, card_subjects.position)
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Subjects',
       (SELECT card_subjects.form
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active
          AND card_subjects.form <> ''
        LIMIT 1)                                                  AS 'Form',
       (SELECT count(distinct cards.topps_card_id)
        FROM cards
                 INNER JOIN card_panels ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Cards Assigned',
       COALESCE((SELECT sum(card_subjects.total_card_quantity)
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets su ON su.id = cards.subset_id
                          INNER JOIN components ON components.id = su.component_id
                 WHERE components.project_id = projects.id
                   AND su.id = subsets.id
                   AND cards.active), 0)                          AS 'Total Card Qty',
       '0'                                                        AS 'Board Number',
       'Design Packets Complete'                                  AS 'Milestone Name',
       (CASE
            WHEN subsets.engineering_meeting_due_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.engineering_meeting_due_at END)          AS 'Due',
       (CASE
            WHEN subsets.engineering_meeting_satisfied_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.engineering_meeting_satisfied_at END)    AS 'Complete',
       (CASE
            WHEN projects.shipped_product THEN 'Shipped'
            WHEN projects.active THEN 'Active'
            ELSE 'Inactive' END)                                  AS 'Product Status',
       users.username                                             AS 'Assignment'
FROM subsets
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN users ON users.id = projects.art_director
WHERE projects.id = '2542'
UNION
SELECT projects.code                                              AS 'CF Product Code',
       projects.name                                              AS 'Product Name',
       components.name                                            AS 'Component Name',
       projects.coa_code                                          AS 'COA Code',
       subsets.name                                               AS 'Subset',
       concat('S', subsets.id)                                    AS 'CF Subset ID',
       subsets.design_solicit                                     AS 'Manual/Artist Comp',
       (SELECT subset_auto_types.name
        FROM subset_auto_types
        WHERE subset_auto_types.id = subsets.subset_auto_type_id) AS 'Auto Type',
       (SELECT count(distinct cards.topps_card_id, card_subjects.first_name, card_subjects.last_name,
                     card_subjects.team, card_subjects.position)
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Subjects',
       (SELECT card_subjects.form
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active
          AND card_subjects.form <> ''
        LIMIT 1)                                                  AS 'Form',
       (SELECT count(distinct cards.topps_card_id)
        FROM cards
                 INNER JOIN card_panels ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Cards Assigned',
       COALESCE((SELECT sum(card_subjects.total_card_quantity)
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets su ON su.id = cards.subset_id
                          INNER JOIN components ON components.id = su.component_id
                 WHERE components.project_id = projects.id
                   AND su.id = subsets.id
                   AND cards.active), 0)                          AS 'Total Card Qty',
       '0'                                                        AS 'Board Number',
       'Design Licensor'                                          AS 'Milestone Name',
       (CASE
            WHEN subsets.design_licensor_due_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_licensor_due_at END)              AS 'Due',
       (CASE
            WHEN subsets.design_licensor_satisfied_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_licensor_satisfied_at END)        AS 'Complete',
       (CASE
            WHEN projects.shipped_product THEN 'Shipped'
            WHEN projects.active THEN 'Active'
            ELSE 'Inactive' END)                                  AS 'Product Status',
       users.username                                             AS 'Assignment'
FROM subsets
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN users ON users.id = projects.art_director
WHERE projects.id = '2542'
UNION
SELECT projects.code                                              AS 'CF Product Code',
       projects.name                                              AS 'Product Name',
       components.name                                            AS 'Component Name',
       projects.coa_code                                          AS 'COA Code',
       subsets.name                                               AS 'Subset',
       concat('S', subsets.id)                                    AS 'CF Subset ID',
       subsets.design_solicit                                     AS 'Manual/Artist Comp',
       (SELECT subset_auto_types.name
        FROM subset_auto_types
        WHERE subset_auto_types.id = subsets.subset_auto_type_id) AS 'Auto Type',
       (SELECT count(distinct cards.topps_card_id, card_subjects.first_name, card_subjects.last_name,
                     card_subjects.team, card_subjects.position)
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Subjects',
       (SELECT card_subjects.form
        FROM card_subjects
                 INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                 INNER JOIN cards ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active
          AND card_subjects.form <> ''
        LIMIT 1)                                                  AS 'Form',
       (SELECT count(distinct cards.topps_card_id)
        FROM cards
                 INNER JOIN card_panels ON cards.id = card_panels.card_id
                 INNER JOIN subsets su ON su.id = cards.subset_id
                 INNER JOIN components ON components.id = su.component_id
        WHERE components.project_id = projects.id
          AND su.id = subsets.id
          AND cards.active)                                       AS '# of Cards Assigned',
       COALESCE((SELECT sum(card_subjects.total_card_quantity)
                 FROM card_subjects
                          INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                          INNER JOIN cards ON cards.id = card_panels.card_id
                          INNER JOIN subsets su ON su.id = cards.subset_id
                          INNER JOIN components ON components.id = su.component_id
                 WHERE components.project_id = projects.id
                   AND su.id = subsets.id
                   AND cards.active), 0)                          AS 'Total Card Qty',
       '0'                                                        AS 'Board Number',
       'Designs Handoff to Engineering'                          AS 'Milestone Name',
       (CASE
            WHEN subsets.design_dropped_for_eng_due_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_dropped_for_eng_due_at END)       AS 'Due',
       (CASE
            WHEN subsets.design_dropped_for_eng_satisfied_at = '0000-00-00 00:00:00' THEN NULL
            ELSE subsets.design_dropped_for_eng_satisfied_at END) AS 'Complete',
       (CASE
            WHEN projects.shipped_product THEN 'Shipped'
            WHEN projects.active THEN 'Active'
            ELSE 'Inactive' END)                                  AS 'Product Status',
       users.username                                             AS 'Assignment'
FROM subsets
         INNER JOIN components ON components.id = subsets.component_id
         INNER JOIN projects ON projects.id = components.project_id
         INNER JOIN users ON users.id = projects.art_director
WHERE projects.id = '2542'
;
