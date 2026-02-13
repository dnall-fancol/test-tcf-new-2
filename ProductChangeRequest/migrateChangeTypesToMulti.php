<?php
exit();
require_once('../includes/config.inc.php');
require_once('../includes/class.PCRRequests.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$pcrRequestChangeTypesT = new PCRRequestChangeTypes();

$resRequests = mysql_query("select * from pcr_requests where change_type_id order by id desc");

while ($rowRequest = mysql_fetch_assoc($resRequests)) {
    if ($rowRequest['change_type_id']) {
        $pcrRequestChangeTypesT->insert(array(
            'pcr_request_id' => $rowRequest['id'],
            'pcr_change_type_id' => $rowRequest['change_type_id'],
            'created_at' => date("Y-m-d H:i:s"),
        ));
    }
}
