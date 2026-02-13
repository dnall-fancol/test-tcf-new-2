<?php

$resGetI = mysql_query("SELECT
                            cs.id AS card_subject_id,
                            si.panel_side,
                            COUNT(*) AS num_images_subject
                        FROM card_subjects cs
                        INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                        INNER JOIN subset_images si ON sp.id = si.subset_panel_id
                                                    AND cs.subject_number = si.subject_number
                                                    AND si.panel_side='F'
                        WHERE sp.subset_id{$subsets_where_str}
                        GROUP BY cs.id, si.panel_side

                        UNION ALL

                        SELECT
                            cs.id AS card_subject_id,
                            si.panel_side,
                            COUNT(*) AS num_images_subject
                        FROM card_subjects cs
                        INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                        INNER JOIN subset_images si ON sp.id = si.subset_panel_id
                                                    AND cs.subject_number = si.subject_number
                                                    AND si.panel_side='B'
                        WHERE sp.subset_id{$subsets_where_str}
                        GROUP BY cs.id, si.panel_side");

$subject_side_img_num = array();
while($row = mysql_fetch_assoc($resGetI)) {
    $subject_side_img_num[$row['card_subject_id']][$row['panel_side']] = $row['num_images_subject'];
}

?>