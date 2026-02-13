<?php
require_once('../includes/config.inc.php');

header('Content-Type: text/html; charset=utf-8');

echo 'Number of products in years CY11, CY12, CY13, CY14 per category<br/><br/>';

foreach(array('11', '12', '13', '14') as $year) {
    echo "{$year}<br/>";

    $res_projs = mysql_query("SELECT COUNT(*) num_projects, pc.name
        FROM projects pr
        INNER JOIN project_categories pc ON pc.id = pr.project_category_id
        WHERE
            pr.code LIKE '{$year}%'
        GROUP BY pc.id");

    while($row = mysql_fetch_assoc($res_projs)) {
        echo "{$row['name']}: {$row['num_projects']} <br/>";
    }

    echo "<br/><br/>";
}

echo "<br/>";
echo 'Total number of subsets in years CY11, CY12, CY13, CY14 per category<br/><br/>';

foreach(array('11', '12', '13', '14') as $year) {
    echo "{$year}<br/>";

    $res_projs = mysql_query("SELECT COUNT(*) num_projects, pc.name
        FROM projects pr
        INNER JOIN project_categories pc ON pc.id = pr.project_category_id
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        WHERE
            pr.code LIKE '{$year}%'
        GROUP BY pc.id");

    while($row = mysql_fetch_assoc($res_projs)) {
        echo "{$row['name']}: {$row['num_projects']} <br/>";
    }

    echo "<br/><br/>";
}

echo "<br/>";
echo 'Total number of [active] cards in years CY11, CY12, CY13, CY14 per category<br/><br/>';

foreach(array('11', '12', '13', '14') as $year) {
    echo "{$year}<br/>";

    $res_projs = mysql_query("SELECT COUNT(*) num_projects, pc.name
        FROM projects pr
        INNER JOIN project_categories pc ON pc.id = pr.project_category_id
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN cards ca ON su.id = ca.subset_id
        WHERE
            pr.code LIKE '{$year}%'
            AND ca.active
        GROUP BY pc.id");

    while($row = mysql_fetch_assoc($res_projs)) {
        echo "{$row['name']}: {$row['num_projects']} <br/>";
    }

    echo "<br/><br/>";
}