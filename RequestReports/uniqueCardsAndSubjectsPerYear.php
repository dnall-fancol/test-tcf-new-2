<?php
require_once('../includes/config.inc.php');

header('Content-Type: text/html; charset=utf-8');

echo
'Number of unique card IDs on components containing "AUTO" -- containing, not an exact match — for each of the years CY11, CY12, CY13, and CY14.<br/>
Number of unique card IDs on components containing "RELIC" -- containing, not an exact match — for each of the years CY11, CY12, CY13, and CY14.<br/><br/>';

foreach(array('auto', 'relic') as $component_nm_type) {
    foreach(array('11', '12', '13', '14') as $year) {
        $res_unq_card = mysql_query("SELECT ca.id
            FROM projects pr
            INNER JOIN components co ON pr.id = co.project_id
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            WHERE
                pr.code LIKE '{$year}%'
                AND co.name LIKE '%{$component_nm_type}%'
                AND ca.active
            GROUP BY ca.id");

        echo "{$component_nm_type} {$year}: ".mysql_num_rows($res_unq_card)."<br/>";
    }

    echo "<br/>";
}

echo "<br/><br/><br/>";

echo
'Number of unique subjects on components containing "AUTO" -- containing, not an exact match — for each of the years CY11, CY12, CY13, and CY14.<br/>
Number of unique subjects on components containing "RELIC" -- containing, not an exact match — for each of the years CY11, CY12, CY13, and CY14.<br/><br/>';

foreach(array('auto', 'relic') as $component_nm_type) {
    foreach(array('11', '12', '13', '14') as $year) {
        $res_unq_card = mysql_query("SELECT cs.first_name, cs.last_name
            FROM projects pr
            INNER JOIN components co ON pr.id = co.project_id
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
            WHERE
                pr.code LIKE '{$year}%'
                AND co.name LIKE '%{$component_nm_type}%'
                AND ca.active
            GROUP BY CONCAT(cs.first_name, ' ', cs.last_name)");

        echo "{$component_nm_type} {$year}: ".mysql_num_rows($res_unq_card)."<br/>";
    }

    echo "<br/>";
}
