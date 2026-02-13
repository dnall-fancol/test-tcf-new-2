SELECT pr.code                AS 'CF Product Code',
       pr.name                AS 'Product Name',
       pr.coa_code            AS 'COA Code',
       (CASE
            WHEN pgm.board_number > 0 THEN concat('BOARD ', pgm.board_number)
            ELSE su.name END) AS 'Subset',
       pgm.board_number       AS 'Board Number',
       m.name                 AS 'Milestone Name',
       pgm.estimated_date     AS 'Due',
       pgm.actual_date        AS 'Complete',
       (SELECT u_in.username
        FROM users u_in
        WHERE u_in.id = CASE
                            WHEN ro.role_name = 'Rex Coordinator' AND pr.production_coordinator IS NOT NULL AND pr.production_coordinator != 0 THEN pr.production_coordinator
                            WHEN ro.role_name = 'Topps Coordinator' AND pr.production_coordinator_topps IS NOT NULL AND pr.production_coordinator_topps != 0 THEN pr.production_coordinator_topps
                            WHEN ro.role_name = 'Associate Project Manager' AND pr.associate_project_manager IS NOT NULL AND pr.associate_project_manager != 0 THEN pr.associate_project_manager
                            WHEN ro.role_name = 'Assistant Brand Manager' AND pr.assistant_brand_manager IS NOT NULL AND pr.assistant_brand_manager != 0 THEN pr.assistant_brand_manager
                            WHEN ro.role_name = 'Brand Manager' AND pr.brand_manager IS NOT NULL AND pr.brand_manager != 0 THEN pr.brand_manager
                            WHEN ro.role_name = 'Art Director' AND pr.art_director IS NOT NULL AND pr.art_director != 0 THEN pr.art_director
                            WHEN ro.role_name = 'Designer' AND pr.lead_designer IS NOT NULL AND pr.lead_designer != 0 THEN pr.lead_designer
                            WHEN ro.role_name = 'Designer' AND pr.designer IS NOT NULL AND pr.designer != 0 THEN pr.designer
                            WHEN ro.role_name = 'Master Due' AND pr.mastered_by IS NOT NULL AND pr.mastered_by != 0 THEN pr.mastered_by
                            WHEN ro.role_name = 'Production Assistant' AND pr.production_assistant IS NOT NULL AND pr.production_assistant != 0 THEN pr.production_assistant
                            WHEN ro.role_name = 'Editor' AND pr.subject_list_editor IS NOT NULL AND pr.subject_list_editor != 0 THEN pr.subject_list_editor
                            ELSE 68 # 68 = not_assigned
            END)              as 'Assignment'
FROM proofgroup_milestones pgm
         INNER JOIN project_milestones pm ON pm.id = pgm.project_milestone_id
         INNER JOIN projects pr ON pm.project_id = pr.id
         INNER JOIN milestones m on m.id = pm.milestone_id
         INNER JOIN roles ro on m.role_id = ro.id
         LEFT JOIN subsets su ON pgm.subset_id = su.id
WHERE pr.id = 1657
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
                         WHERE projects.id = 1657
                           AND card_panels.board != 0
                           AND pgm.applicable
                           AND pgm.subset_id is null
                           AND (pgm.estimated_date IS NOT NULL OR pgm.actual_date IS NOT NULL)))
ORDER BY CASE
             WHEN pgm.estimated_date IS NOT NULL THEN pgm.estimated_date
             WHEN pgm.actual_date IS NOT NULL THEN pgm.actual_date
             ELSE pgm.id END;