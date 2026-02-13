<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.X3ProjectExportFiles.php');

if (isset($_POST['Requeue']) && !empty($_POST['id'])) {
    $id = (int)$_POST['id'];

    if (!$id) {
        die('No id provided.');
    }

    $twsrT = new X3ProjectExportFiles();
    $report = $twsrT->fetchById($id);

    if (!$report) {
        die('No report found.');
    }

    $twsrT->insert(array(
        'user_id' => $User->id,
        'project_id' => $report->project_id,
        'modules' => $report->modules,
        'created_at' => date("Y-m-d H:i:s"),
    ));
}

header("Location: list.php");
exit();
