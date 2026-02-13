<?php

require_once('../includes/config.inc.php');

if(isset($_GET['queue_type'])) {
    $queue_type = $_GET['queue_type'];
    $subset_id = $_GET['subset_id'];
    if($queue_type == 'annotation') {
        $res = mysql_query("SELECT
                                anq.*
                            FROM annotation_queue anq
                            INNER JOIN projects pr ON anq.project_code = pr.code
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                                                AND ca.topps_card_id = anq.topps_card_id
                            WHERE
                                anq.has_flowed='0'
                                AND su.id='{$subset_id}'");

        while($row = mysql_fetch_assoc($res)) {
            echo "<b>{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}</b>  {$row['annotation']}";

            echo "<br/>";
        }

    } else if($queue_type == 'data') {
        $res = mysql_query("SELECT
                                dq.*,
                                ca.topps_card_id,
                                CONCAT(cs.first_name, ' ', cs.last_name) AS name,
                                su.name AS subset_name,
                                sp.panel_code AS card_panel_code,
                                detc.column_name
                            FROM data_queue dq
                            INNER JOIN card_subjects cs ON dq.card_subject_id = cs.id
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN subsets su ON su.id = ca.subset_id
                            INNER JOIN subset_panels sp ON sp.id = cp.subset_panel_id
                            INNER JOIN data_entry_type_columns detc ON dq.data_entry_type_column_id = detc.id
                            WHERE
                                dq.processing_date IS NULL
                                AND su.id='{$subset_id}'");

        while($row = mysql_fetch_assoc($res)) {
            echo "<b>{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}</b><br/>
                  {$row['name']}<br/>
                  {$row['column_name']} :: {$row['changed_to']}<br/><br/>";

            echo "<br/>";
        }
    }
}

?>