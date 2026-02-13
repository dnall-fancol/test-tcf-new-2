SELECT CASE
           WHEN latest_proof_info.card_panel_id iS NULL THEN 'Never Proofed'
           WHEN latest_proof_info.status = 'P' OR latest_proof_info.date_checked_in = '0000-00-00 00:00:00'
               THEN 'Out For Proof'
           WHEN open_annos_info.card_panel_id IS NOT NULL THEN 'Rejected'
           ELSE 'Approved'
           END AS cps_status
FROM projects pr
         INNER JOIN components co ON pr.id = co.project_id
         INNER JOIN subsets su ON co.id = su.component_id
         INNER JOIN cards ca ON su.id = ca.subset_id
         INNER JOIN card_panels cap ON ca.id = cap.card_id
         INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
         LEFT JOIN (SELECT psp_in.card_panel_id,
                           psp_in.status,
                           ps_in.date_checked_in
                    FROM proof_set_pages psp_in
                             INNER JOIN proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                        AND ps_in.licensor_num = 0
                        AND ps_in.date_published != '0000-00-00 00:00:00'
                    WHERE psp_in.project_code = '23SWCB'
                      AND psp_in.topps_card_id = '2213'
                      AND psp_in.card_panel_code = 'A'
                      AND psp_in.card_panel_side = 'B'
                      AND psp_in.is_blank = 0
                    ORDER BY psp_in.id DESC
                    LIMIT 1) AS latest_proof_info ON latest_proof_info.card_panel_id = cap.id
         LEFT JOIN (SELECT pspa_in.card_panel_id
                    FROM proof_set_pages psp_in
                             INNER JOIN proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                             INNER JOIN proof_set_page_annotations pspa_in ON psp_in.id = pspa_in.proof_set_page_id
                    WHERE psp_in.project_code = '23SWCB'
                      AND psp_in.topps_card_id = '2213'
                      AND psp_in.card_panel_code = 'A'
                      AND psp_in.card_panel_side = 'B'
                      AND psp_in.is_blank = 0
                      AND ps_in.date_published != '0000-00-00 00:00:00'
                      AND ps_in.licensor_num = 0
                      AND pspa_in.force_close = 0
                      AND pspa_in.is_verified = 0
                      AND pspa_in.is_stetted = 0
                      AND (pspa_in.is_ok_with_corx = 0 OR pspa_in.is_addressed = 0)
                    LIMIT 1) AS open_annos_info ON open_annos_info.card_panel_id = cap.id
WHERE pr.code = '23SWCB'
  AND ca.topps_card_id = '2213'
  AND sup.panel_code = 'A';