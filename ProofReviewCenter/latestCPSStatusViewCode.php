<?php

require_once('../includes/config.inc.php');

// card_panel_id, proof_set_page_id, proof_set_id, project_code, project_id, topps_card_id, panel_code, panel_side, status, version

$res = mysql_query("SELECT
                        cp.id AS card_panel_id,
                        psp.id AS proof_set_page_id,
                        psp.proof_set_id,
                        p.code AS project_code,
                        p.id AS project_id,
                        ca.topps_card_id,
                        sp.panel_code,
                        'F' AS panel_side,
                        psp.status,
                        psp.version
                    FROM cards ca
                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                    INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                    INNER JOIN subsets s ON ca.subset_id = s.id
                    INNER JOIN components c ON s.component_id = c.id
                    INNER JOIN projects p ON c.project_id = p.id
                    LEFT JOIN proof_set_pages psp ON psp.id = (SELECT psp_in.id
                                                               FROM proof_set_pages psp_in
                                                               INNER JOIN proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                                               INNER JOIN proof_set_types pst_in ON ps_in.proof_set_type = pst_in.id
                                                               WHERE
                                                                    psp_in.project_code = p.code
                                                                    AND psp_in.topps_card_id = ca.topps_card_id
                                                                    AND psp_in.card_panel_code = sp.panel_code
                                                                    AND psp_in.card_panel_side='F'
                                                                    AND psp_in.is_blank=0
                                                                    AND (pst_in.name='subset' OR pst_in.name='board' OR pst_in.name='imposed')
                                                                    AND ps_in.date_published!='0000-00-00 00:00:00'
                                                               ORDER BY psp_in.id DESC
                                                               LIMIT 1)
                    WHERE
                        p.active=1
                        AND ca.active=1

                    UNION ALL

                    SELECT
                        cp.id AS card_panel_id,
                        psp.id AS proof_set_page_id,
                        psp.proof_set_id,
                        p.code AS project_code,
                        p.id AS project_id,
                        ca.topps_card_id,
                        sp.panel_code,
                        'B' AS panel_side,
                        psp.status,
                        psp.version
                    FROM cards ca
                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                    INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                    INNER JOIN subsets s ON ca.subset_id = s.id
                    INNER JOIN components c ON s.component_id = c.id
                    INNER JOIN projects p ON c.project_id = p.id
                    LEFT JOIN proof_set_pages psp ON psp.id = (SELECT psp_in.id
                                                               FROM proof_set_pages psp_in
                                                               INNER JOIN proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                                               INNER JOIN proof_set_types pst_in ON ps_in.proof_set_type = pst_in.id
                                                               WHERE
                                                                    psp_in.project_code = p.code
                                                                    AND psp_in.topps_card_id = ca.topps_card_id
                                                                    AND psp_in.card_panel_code = sp.panel_code
                                                                    AND psp_in.card_panel_side='B'
                                                                    AND psp_in.is_blank=0
                                                                    AND (pst_in.name='subset' OR pst_in.name='board' OR pst_in.name='imposed')
                                                                    AND ps_in.date_published!='0000-00-00 00:00:00'
                                                               ORDER BY psp_in.id DESC
                                                               LIMIT 1)
                    WHERE
                        p.active=1
                        AND ca.active=1");


?>