SELECT pgm.estimated_date task_due_at,
       pgm.actual_date    task_complete_at,
       su.name AS         subset_name,
       pgm.board_number,
       pr.code            project_code,
       pr.name            project_name,
       m.name             milestone_name
FROM proofgroup_milestones pgm
         INNER JOIN project_milestones pm ON pm.id = pgm.project_milestone_id
         INNER JOIN projects pr ON pm.project_id = pr.id
         INNER JOIN milestones m on m.id = pm.milestone_id
         LEFT JOIN subsets su ON pgm.subset_id = su.id
WHERE pr.code LIKE '22MAEX'
  AND pgm.applicable
  AND (pgm.subset_id IS NOT NULL OR pgm.board_number IS NOT NULL)
  AND (pgm.estimated_date IS NOT NULL OR pgm.actual_date IS NOT NULL)
  AND (su.id IS NULL OR su.id NOT IN (SELECT subsets.id
                                      FROM projects
                                               INNER JOIN components ON projects.id = components.project_id
                                               INNER JOIN subsets ON components.id = subsets.component_id
                                               INNER JOIN cards ON subsets.id = cards.subset_id
                                               INNER JOIN card_panels ON cards.id = card_panels.card_id
                                      WHERE projects.code LIKE '22MAEX'
                                        AND card_panels.board != 0))
ORDER BY CASE
             WHEN pgm.estimated_date IS NOT NULL THEN pgm.estimated_date
             WHEN pgm.actual_date IS NOT NULL THEN pgm.actual_date
             ELSE pgm.id END;