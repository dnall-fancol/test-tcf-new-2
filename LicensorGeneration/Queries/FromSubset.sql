SELECT DISTINCT psp.card_panel_id,
                CASE WHEN psp.card_panel_side = 'F' THEN 'FR' ELSE 'BK' END as side,
                1 as force_generate
FROM proof_sets ps
         INNER JOIN proof_set_pages psp on ps.id = psp.proof_set_id
         INNER JOIN card_panels cp on psp.card_panel_id = cp.id
         INNER JOIN cards c on cp.card_id = c.id
         INNER JOIN subsets s on c.subset_id = s.id
WHERE s.id = 21913
  AND psp.is_blank = 0