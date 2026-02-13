<?php
require_once('../includes/config.inc.php');

$ident = $_GET['ident'];
$projectId = $_GET['project_id'];
$groupType = $_GET['group_type'];

$results = array();

if($groupType === 'subset') {
    $res = mysql_query("SELECT imp.id, imp.name
            FROM cards ca
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN imposlots sl ON sl.card_panel_id = cp.id
            INNER JOIN imposition imp ON sl.imposition_id = imp.id
            WHERE
              ca.subset_id = {$ident}
              AND ca.active
            GROUP BY imp.id");
    while($row = mysql_fetch_assoc($res)) {
        $results[] = $row;
    }
} else if($groupType === 'board') {
    $res = mysql_query("SELECT imp.id, imp.name
            FROM components co
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN imposlots sl ON sl.card_panel_id = cp.id
            INNER JOIN imposition imp ON sl.imposition_id = imp.id
            WHERE
                co.project_id = {$projectId}
                AND cp.board = {$ident}
                AND ca.active
            GROUP BY imp.id");
    while($row = mysql_fetch_assoc($res)) {
        $results[] = $row;
    }
}

echo json_encode($results);
