<?php

require_once('../includes/config.inc.php');

$resProjects = mysql_query("SELECT
        pr.code project_code
        FROM projects pr
        ");

while ($rowProject = mysql_fetch_assoc($resProjects)) {
    mysql_query("INSERT INTO delayed_request_reports SET
            settings='{\"project_code\":\"{$rowProject['project_code']}\"}',
            created_at=NOW(),
            created_by_user_id=24,
            generator='RRDSubjectListExtractGenerator'
        ");
}
