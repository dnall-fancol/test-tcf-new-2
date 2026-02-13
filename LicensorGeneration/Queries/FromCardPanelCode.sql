SELECT DISTINCT psp.card_panel_id,
                CASE WHEN psp.card_panel_side = 'F' THEN 'FR' ELSE 'BK' END as side
FROM proof_sets ps
         INNER JOIN proof_set_pages psp on ps.id = psp.proof_set_id
         INNER JOIN card_panels cp on psp.card_panel_id = cp.id
         INNER JOIN cards c on cp.card_id = c.id
         INNER JOIN subset_panels sp on cp.subset_panel_id = sp.id
         INNER JOIN subsets s on c.subset_id = s.id
         INNER JOIN components co on s.component_id = co.id
         INNER JOIN projects p on co.project_id = p.id
WHERE p.code = '22BUCB'
  AND c.topps_card_id = '1302'
  AND sp.panel_code = 'A'
  AND psp.is_blank = 0