#Last 4 months
#Subset - milestone - Plan date - actual date - delta - number of proof round revisions - impo proof round revisions

SELECT pr.code                                            AS project_code,
       co.name                                            AS component_name,
       s.name                                             AS subset_name,
       m.name                                             AS milestone_name,
       pgm.estimated_date,
       pgm.actual_date,
       ABS(DATEDIFF(pgm.estimated_date, pgm.actual_date)) AS days_late,
       (SELECT ps.version
        FROM subsets su
                 INNER JOIN cards ca ON su.id = ca.subset_id
                 INNER JOIN card_panels cap ON ca.id = cap.card_id
                 INNER JOIN proof_set_pages psp
                            ON cap.id = psp.card_panel_id AND psp.is_blank = 0 AND psp.card_panel_side = 'F'
                 INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id AND ps.date_published != '0000-00-00 00:00:00'
                 INNER JOIN proof_set_types pst
                            ON ps.proof_set_type = pst.id AND (pst.name = 'subset' OR pst.name = 'board')
        WHERE su.id = s.id
        ORDER BY ps.version DESC
        LIMIT 1)                                          as highest_subset_or_board_proof_round_FRONT,
       (SELECT ps.version
        FROM subsets su
                 INNER JOIN cards ca ON su.id = ca.subset_id
                 INNER JOIN card_panels cap ON ca.id = cap.card_id
                 INNER JOIN proof_set_pages psp
                            ON cap.id = psp.card_panel_id AND psp.is_blank = 0 AND psp.card_panel_side = 'B'
                 INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id AND ps.date_published != '0000-00-00 00:00:00'
                 INNER JOIN proof_set_types pst
                            ON ps.proof_set_type = pst.id AND (pst.name = 'subset' OR pst.name = 'board')
        WHERE su.id = s.id
        ORDER BY ps.version DESC
        LIMIT 1)                                          as highest_subset_or_board_proof_round_BACK,
       (SELECT ps.version
        FROM subsets su
                 INNER JOIN cards ca ON su.id = ca.subset_id
                 INNER JOIN card_panels cap ON ca.id = cap.card_id
                 INNER JOIN proof_set_pages psp
                            ON cap.id = psp.card_panel_id AND psp.is_blank = 0 AND psp.card_panel_side = 'F'
                 INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id AND ps.date_published != '0000-00-00 00:00:00'
                 INNER JOIN proof_set_types pst
                            ON ps.proof_set_type = pst.id AND pst.name = 'imposed'
        WHERE su.id = s.id
        ORDER BY ps.version DESC
        LIMIT 1)                                          as highest_impo_proof_round_FRONT,
       (SELECT ps.version
        FROM subsets su
                 INNER JOIN cards ca ON su.id = ca.subset_id
                 INNER JOIN card_panels cap ON ca.id = cap.card_id
                 INNER JOIN proof_set_pages psp
                            ON cap.id = psp.card_panel_id AND psp.is_blank = 0 AND psp.card_panel_side = 'B'
                 INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id AND ps.date_published != '0000-00-00 00:00:00'
                 INNER JOIN proof_set_types pst
                            ON ps.proof_set_type = pst.id AND pst.name = 'imposed'
        WHERE su.id = s.id
        ORDER BY ps.version DESC
        LIMIT 1)                                          as highest_impo_proof_round_BACK
FROM projects pr
         INNER JOIN project_milestones pm ON pm.project_id = pr.id
         INNER JOIN milestones m ON pm.milestone_id = m.id
         INNER JOIN proofgroup_milestones pgm
                    ON pgm.project_milestone_id = pm.id
                        AND pgm.applicable
                        AND pgm.estimated_date IS NOT NULL
                        AND pgm.actual_date IS NOT NULL
                        AND pgm.estimated_date > '2024-11-01 00:00:00'
                        AND pgm.estimated_date < '2025-03-12 23:59:59'
                        AND pgm.actual_date > pgm.estimated_date
         INNER JOIN subsets s ON pgm.subset_id = s.id AND s.name NOT LIKE 'zzz%'
         INNER JOIN components co ON s.component_id = co.id
WHERE NOT pr.is_test_project
#AND pr.code = '25TBB2'
ORDER BY project_code, component_name, subset_name, pgm.estimated_date, pgm.actual_date, milestone_name;

SELECT m.name                                                  AS milestone_name,
       SUM(ABS(DATEDIFF(pgm.estimated_date, pgm.actual_date))) AS total_days_late,
       COUNT(distinct pgm.id)                                  AS num_tasks
FROM projects pr
         INNER JOIN project_milestones pm ON pm.project_id = pr.id
         INNER JOIN milestones m ON pm.milestone_id = m.id
         INNER JOIN proofgroup_milestones pgm
                    ON pgm.project_milestone_id = pm.id
                        AND pgm.applicable
                        AND pgm.estimated_date IS NOT NULL
                        AND pgm.actual_date IS NOT NULL
                        AND pgm.estimated_date > '2024-11-01 00:00:00'
                        AND pgm.estimated_date < '2025-03-12 23:59:59'
                        AND pgm.actual_date > pgm.estimated_date
         INNER JOIN subsets s ON pgm.subset_id = s.id AND s.name NOT LIKE 'zzz%'
         INNER JOIN components co ON s.component_id = co.id
WHERE NOT pr.is_test_project
#AND pr.code = '25TBB2'
GROUP BY milestone_name
ORDER BY milestone_name;