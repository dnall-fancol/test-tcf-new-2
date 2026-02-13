SELECT pr.code        as project_code,
       co.name        as component_name,
       su.name        as subset_name,
       su.id          as subset_id,
       m.name         as milestone_name,
       pgm.estimated_date,
       pgm.actual_date,
       pgm.dt_updated as updated_at
FROM projects pr
         INNER JOIN components co ON pr.id = co.project_id
         INNER JOIN subsets su
                    ON co.id = su.component_id
                        AND su.name NOT LIKE 'zzz%'
         INNER JOIN proofgroup_milestones pgm
                    ON pgm.subset_id = su.id
                        AND pgm.applicable = 1
                        AND pgm.estimated_date IS NOT NULL
                        AND (pgm.estimated_date >= curdate() - interval 1 month
                            OR pgm.dt_updated >= curdate() - interval 1 month)
         INNER JOIN project_milestones pm ON pgm.project_milestone_id = pm.id
         INNER JOIN milestones m ON pm.milestone_id = m.id
WHERE pr.active
  AND NOT pr.shipped_product
  AND NOT pr.is_test_project;