SELECT DISTINCT psp.card_panel_id,
                CASE WHEN psp.card_panel_side = 'F' THEN 'FR' ELSE 'BK' END as side
FROM proof_sets ps
         INNER JOIN proof_set_pages psp on ps.id = psp.proof_set_id
WHERE ps.date_checked_in = '0000-00-00 00:00:00'
  AND ps.date_published != '0000-00-00 00:00:00'
  AND psp.is_blank = 0