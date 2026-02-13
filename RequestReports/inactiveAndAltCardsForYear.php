<?php
require_once('../includes/config.inc.php');

if(empty($_GET['year'])) {
    die('No year provided.');
}

$year = intval($_GET['year']);

if(!$year) {
    die('Invalid year.');
}

$resCards = mysql_query("SELECT
        pr.code project_code,
        co.name component_name,
        su.name subset_name,
        ca.topps_card_id,
        ca.active,
        cs.alternate
    FROM projects pr
    INNER JOIN components co ON pr.id = co.project_id
    INNER JOIN subsets su ON co.id = su.component_id
    INNER JOIN cards ca ON su.id = ca.subset_id
    INNER JOIN card_panels cp ON ca.id = cp.card_id
    INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
    WHERE
        pr.code LIKE '{$year}%'
        AND ((NOT ca.active) OR (cs.alternate IS NOT NULL AND cs.alternate != ''))
    GROUP BY ca.id");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=inactiveAndAltCardsForYear.csv');

$output = fopen('php://output', 'w');
fputcsv($output, array(
    'Project',
    'Component',
    'Subset',
    'Card',
    'Inactive',
    'Alternate'
));

while($rowCard = mysql_fetch_assoc($resCards)) {
    if($rowCard['active']) {
        $rowCard['active'] = '';
    } else {
        $rowCard['active'] = 'x';
    }
    if(!empty($rowCard['alternate'])) {
        $rowCard['alternate'] = 'x';
    } else {
        $rowCard['alternate'] = '';
    }
    fputcsv($output, $rowCard);
}
