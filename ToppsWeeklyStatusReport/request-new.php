<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ToppsWeeklyStatusReports.php');

$twsrT = new ToppsWeeklyStatusReports();

if (isset($_POST['request_new_report'])) {
    $twsrT->insert(array(
        'user_id' => $User->id,
        'created_at' => date("Y-m-d H:i:s"),
    ));
}

header("Location: list.php");
exit();
