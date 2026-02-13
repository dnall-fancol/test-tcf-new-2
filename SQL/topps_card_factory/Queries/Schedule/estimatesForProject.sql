SELECT pr_out.code project_code,
       co_out.name component_name,
       su_out.name subset_name,
       pgm_out.estimated_date,
       pgm_out.actual_date,
       m_out.name  milestone_name
FROM projects pr_out
         INNER JOIN project_milestones pm_out ON pm_out.project_id = pr_out.id
         INNER JOIN proofgroup_milestones pgm_out ON pm_out.id = pgm_out.project_milestone_id
         INNER JOIN milestones m_out ON pm_out.milestone_id = m_out.id
         INNER JOIN subsets su_out ON pgm_out.subset_id = su_out.id
         INNER JOIN components co_out on su_out.component_id = co_out.id
WHERE pr_out.code = '24CFBL'
  AND pgm_out.applicable
  AND pgm_out.estimated_date IS NOT NULL
  AND su_out.name NOT LIKE 'zzz%'
ORDER BY project_code, component_name, subset_name, pgm_out.estimated_date, pgm_out.actual_date, milestone_name;