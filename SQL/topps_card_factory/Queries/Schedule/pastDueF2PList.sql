SELECT pr_out.code project_code,
       co_out.name component_name,
       su_out.name subset_name,
       pgm_out.estimated_date,
       m_out.name  milestone_name
FROM subsets su_out
         INNER JOIN proofgroup_milestones pgm_out ON su_out.id = pgm_out.subset_id
         INNER JOIN project_milestones pm_out ON pm_out.id = pgm_out.project_milestone_id
         INNER JOIN milestones m_out ON pm_out.milestone_id = m_out.id
         INNER JOIN components co_out on su_out.component_id = co_out.id
         INNER JOIN projects pr_out ON co_out.project_id = pr_out.id
WHERE su_out.id IN (SELECT DISTINCT s.id
                    FROM projects pr
                             INNER JOIN project_milestones pm ON pm.project_id = pr.id
                             INNER JOIN milestones m ON pm.milestone_id = m.id AND m.system_name = 'files_print'
                             INNER JOIN proofgroup_milestones pgm
                                        ON pgm.project_milestone_id = pm.id
                                            AND pgm.applicable
                                            AND pgm.actual_date IS NULL
                                            AND pgm.estimated_date IS NOT NULL
                                            AND pgm.estimated_date < CURDATE()
                             INNER JOIN subsets s ON pgm.subset_id = s.id AND s.name NOT LIKE 'zzz%'
                    WHERE pr.active
                      AND NOT pr.is_test_project)
  AND pgm_out.applicable
  AND pgm_out.actual_date IS NULL
  AND pgm_out.estimated_date IS NOT NULL
ORDER BY project_code, component_name, subset_name, pgm_out.estimated_date, milestone_name;