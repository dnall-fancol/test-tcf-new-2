<?php

require_once('../../includes/config.inc.php');
require_once('../../api/CfApiAuth.php');
require_once('../../api/CfApiResponse.php');

$response = new CfApiResponse();
CfApiAuth::validateKey('projectlist', $response);

$projectsQ = mysql_query("SELECT
                                pr.code as project_code,
                                pr.name as project_name,
                                pr.coa_code as project_coa_code,
                                pr.active as project_active,
                                pr.shipped_product as project_shipped
                            FROM projects pr
                            WHERE
                                pr.is_test_project = 0
                            ORDER BY pr.code ASC");

$rows = array();

while ($projectRow = mysql_fetch_assoc($projectsQ)) {
    $row = array();

    $row['Project Code'] = $projectRow['project_code'];
    $row['Project Name'] = $projectRow['project_name'];
    $row['COA Code'] = (empty($projectRow['project_coa_code'])) ? null : $projectRow['project_coa_code'];
    $row['Active'] = (int)$projectRow['project_active'];
    $row['Shipped'] = (int)$projectRow['project_shipped'];

    $rows[] = $row;
}

$response->success($rows);
