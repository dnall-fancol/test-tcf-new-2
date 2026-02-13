# New Subset Method
select coalesce((select proofgroup_milestones.estimated_date sdate
                 from milestones
                          inner join project_milestones on milestones.id = project_milestones.milestone_id
                          inner join proofgroup_milestones
                                     on project_milestones.id = proofgroup_milestones.project_milestone_id
                 where milestones.system_name = 'sl_up'
                   and proofgroup_milestones.subset_id = 597
                   and proofgroup_milestones.estimated_date is not null
                   and proofgroup_milestones.actual_date is null
                 order by proofgroup_milestones.estimated_date
                 limit 1),
                (select proofgroup_milestones.actual_date sdate
                 from milestones
                          inner join project_milestones on milestones.id = project_milestones.milestone_id
                          inner join proofgroup_milestones
                                     on project_milestones.id = proofgroup_milestones.project_milestone_id
                 where milestones.system_name = 'sl_up'
                   and proofgroup_milestones.subset_id = 597
                   and proofgroup_milestones.actual_date is not null
                 order by proofgroup_milestones.actual_date DESC
                 limit 1)) scheduled;

# New Board Method
select coalesce((select proofgroup_milestones.estimated_date sdate
                 from milestones
                          inner join project_milestones on milestones.id = project_milestones.milestone_id
                          inner join proofgroup_milestones
                                     on project_milestones.id = proofgroup_milestones.project_milestone_id
                 where milestones.system_name = 'sl_up'
                   and (
                         (project_milestones.project_id = 38 and proofgroup_milestones.board_number = 5)
                         OR proofgroup_milestones.subset_id IN (SELECT subsets.id
                                                                FROM projects
                                                                         INNER JOIN components ON projects.id = components.project_id
                                                                         INNER JOIN subsets ON components.id = subsets.component_id
                                                                         INNER JOIN cards ON subsets.id = cards.subset_id
                                                                         INNER JOIN card_panels ON cards.id = card_panels.card_id
                                                                         LEFT JOIN proofgroup_milestones pgm_in
                                                                                   ON subsets.id = pgm_in.subset_id
                                                                                       AND pgm_in.board_number = 5
                                                                         LEFT JOIN project_milestones pm_in
                                                                                   ON pgm_in.project_milestone_id = pm_in.id
                                                                         LEFT JOIN milestones m_in
                                                                                   on pm_in.milestone_id = m_in.id
                                                                WHERE projects.id = 38
                                                                  AND card_panels.board = 5
                                                                  AND cards.active = 1
                                                                  AND (pgm_in.id IS NULL OR m_in.system_name != 'sl_up')))
                   and proofgroup_milestones.estimated_date is not null
                   and proofgroup_milestones.actual_date is null
                 order by proofgroup_milestones.estimated_date
                 limit 1),
                (select proofgroup_milestones.actual_date sdate
                 from milestones
                          inner join project_milestones on milestones.id = project_milestones.milestone_id
                          inner join proofgroup_milestones
                                     on project_milestones.id = proofgroup_milestones.project_milestone_id
                 where milestones.system_name = 'sl_up'
                   and (
                         (project_milestones.project_id = 38 and proofgroup_milestones.board_number = 5)
                         OR proofgroup_milestones.subset_id IN (SELECT subsets.id
                                                                FROM projects
                                                                         INNER JOIN components ON projects.id = components.project_id
                                                                         INNER JOIN subsets ON components.id = subsets.component_id
                                                                         INNER JOIN cards ON subsets.id = cards.subset_id
                                                                         INNER JOIN card_panels ON cards.id = card_panels.card_id
                                                                         LEFT JOIN proofgroup_milestones pgm_in
                                                                                   ON subsets.id = pgm_in.subset_id
                                                                                       AND pgm_in.board_number = 5
                                                                         LEFT JOIN project_milestones pm_in
                                                                                   ON pgm_in.project_milestone_id = pm_in.id
                                                                         LEFT JOIN milestones m_in
                                                                                   on pm_in.milestone_id = m_in.id
                                                                WHERE projects.id = 38
                                                                  AND card_panels.board = 5
                                                                  AND cards.active = 1
                                                                  AND (pgm_in.id IS NULL OR m_in.system_name != 'sl_up')))
                   and proofgroup_milestones.actual_date is not null
                 order by proofgroup_milestones.actual_date DESC
                 limit 1)) scheduled;