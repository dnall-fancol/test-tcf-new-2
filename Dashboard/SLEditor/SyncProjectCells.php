<?php

require_once('../../includes/config.inc.php');

$projectId = (int)$_POST['project_id'];

if ($projectId) {
    mysql_query("UPDATE osle_history SET sync_date=NOW() WHERE sl_id IN (SELECT id FROM subject_lists WHERE project_id='{$projectId}')");
    $res = mysql_query("SELECT id FROM subject_lists WHERE project_id='{$projectId}' ORDER BY id DESC LIMIT 1");
    $sl = mysql_fetch_assoc($res);

    if ($sl) {
        mysql_query("UPDATE subject_lists SET list_version = list_version + 1, osle_sync=1 WHERE id='{$sl['id']}'");
    }
}
