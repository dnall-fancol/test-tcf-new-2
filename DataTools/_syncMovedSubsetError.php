<?php

die('already implemented');
require_once('../includes/config.inc.php');

$q = "

        SELECT
            ca.id AS card_id, ca.topps_card_id, sp.panel_code, cp.id AS card_panel_id, psp.id AS proof_set_page_id
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN cards ca ON su.id = ca.subset_id
        INNER JOIN card_panels cp ON ca.id = cp.card_id
        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
        LEFT JOIN proof_set_pages psp ON cp.id = psp.card_panel_id
        WHERE
            su.id=1012
            AND ca.active=1
            AND ca.topps_card_id IN (SELECT ca_in.topps_card_id
                                     FROM cards ca_in
                                     WHERE
                                        ca_in.subset_id=1208
                                        AND ca_in.active=1)



";

$res = mysql_query($q);

while($row = mysql_fetch_assoc($res)) {

    if(!empty($row['proof_set_page_id'])) {
        mysql_query("UPDATE proof_set_pages
                     SET card_panel_id = (SELECT cp_in.id
                                          FROM cards ca_in
                                          INNER JOIN card_panels cp_in ON ca_in.id = cp_in.card_id
                                          INNER JOIN subset_panels sp_in ON cp_in.subset_panel_id = sp_in.id
                                          WHERE
                                            ca_in.subset_id=1208
                                            AND ca_in.topps_card_id='{$row['topps_card_id']}'
                                            AND sp_in.panel_code='{$row['panel_code']}')
                     WHERE id={$row['proof_set_page_id']}");
    }

    mysql_query("UPDATE cards SET active=0 WHERE id={$row['card_id']}");
}

?>