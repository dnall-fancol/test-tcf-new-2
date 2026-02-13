<?php
require_once('../includes/config.inc.php');

$res = mysql_query("SELECT
		pr.id project_id,
		pr.code project_code,
		pr.name project_name,
		us_lead_designer.username designer,
		us_masterer.username masterer,
		COUNT(su.id) num_subsets
	FROM projects pr
	INNER JOIN components co ON co.project_id = pr.id
	INNER JOIN subsets su ON su.component_id = co.id
	LEFT JOIN users us_lead_designer ON pr.lead_designer = us_lead_designer.id
	LEFT JOIN users us_masterer ON pr.mastered_by = us_masterer.id
	WHERE
		pr.code LIKE '14%'
	GROUP BY pr.id
	ORDER BY pr.code");



header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=userProjectWorkAlloc.csv');

$output = fopen('php://output', 'w');
fputcsv($output, array(
	'Code',
	'Name',
	'Designer 1',
	'Mastered By',
	'Num Subsets',
	'DM Published'
));

while($row = mysql_fetch_assoc($res)) {
	$res_dm = mysql_query("SELECT d.dt_published
            FROM documents d
            INNER JOIN document_pages dp ON d.id = dp.document_id
            INNER JOIN document_page_categories dpc ON dp.id = dpc.document_page_id
            INNER JOIN subsets su ON dpc.category_id = su.id
			INNER JOIN components co ON su.component_id = co.id
            WHERE
                co.project_id = {$row['project_id']}
                AND d.published=1
            ORDER BY d.dt_published ASC
            LIMIT 1");

	if($row_dm = mysql_fetch_assoc($res_dm)) {
		$row['dm_published'] = date('m/d/y', strtotime($row_dm['dt_published']));
	} else {
		$row['dm_published'] = '';
	}

	unset($row['project_id']);

	fputcsv($output, $row);
}
