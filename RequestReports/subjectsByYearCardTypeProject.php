<?php
require_once '../includes/config.inc.php';

$res = mysql_query("
    SELECT
        pr.code project_code,
        COUNT(*) num_subject_instances,
        st.name subset_type_name
    FROM projects pr
    INNER JOIN components co ON pr.id = co.project_id
    INNER JOIN subsets su ON co.id = su.component_id
    INNER JOIN cards ca ON su.id = ca.subset_id
    INNER JOIN card_panels cp ON ca.id = cp.card_id
    INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
    INNER JOIN subset_types st ON su.subset_type_id = st.id
    WHERE
        ca.active = 1
        AND SUBSTRING(pr.code, 1, 2) = '14'
    GROUP BY pr.id, st.id
    ORDER BY project_code, subset_type_name, COUNT(*)
");

header("Content-Type: text/csv");
header("Content-Disposition: attachment; filename=subjectsByYearCardTypeProject.csv");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$fp = fopen('php://output', 'w');

fputcsv($fp, array(
    'Project',
    'Subset Type',
    'Num Subjects'
));

while($row = mysql_fetch_assoc($res)) {
    fputcsv($fp, array(
        $row['project_code'],
        $row['subset_type_name'],
        $row['num_subject_instances']
    ));
}

fclose($fp);

