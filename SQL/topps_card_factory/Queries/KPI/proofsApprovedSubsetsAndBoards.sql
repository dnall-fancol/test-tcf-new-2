SELECT ps.id                                                 AS proof_set_id,
       ps.file_name                                          AS proof_file_name,
       psp.project_code                                      AS project_code,
       case when cap.board = 0 then sup.subset_id else 0 end AS subset_id,
       cap.board,
       ps.date_checked_in                                    AS checked_in_at,
       COUNT(psp.id)                                         AS numCPS,
       SUM(CASE WHEN psp.status = 'A' THEN 1 ELSE 0 END)     AS numCPSApproved,
       SUM(CASE WHEN psp.status = 'R' THEN 1 ELSE 0 END)     AS numCPSRejected
FROM proof_sets ps
         INNER JOIN proof_set_pages psp
                    ON ps.id = psp.proof_set_id
                        AND psp.is_blank = 0
         INNER JOIN card_panels cap ON psp.card_panel_id = cap.id
         INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
WHERE #ps.date_published != '0000-00-00 00:00:00'
    ps.date_published >= '2025-01-01 00:00:00'
  AND ps.date_checked_in != '0000-00-00 00:00:00'
GROUP BY ps.id
ORDER BY ps.date_checked_in DESC
limit 50
;