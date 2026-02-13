<?php

require_once('../login/loginChecker.php');

/**
 * @var User $User
 */

$data = array();

if (!empty($_GET["projectId"])) {
    $projectId = (int)$_GET['projectId'];

    if ($projectId) {
        $projectQ = "SELECT pr.id, pr.code, pr.project_category_id, pc.name AS project_category_name
                FROM projects pr
                LEFT JOIN project_categories pc ON pr.project_category_id = pc.id
                WHERE pr.id = {$projectId}
                LIMIT 1";

        $projectRes = mysql_query($projectQ);
        $projectRow = mysql_fetch_assoc($projectRes);

        if ($projectRow) {
            $data = $projectRow;
        }
    }
}

echo json_encode($data);
