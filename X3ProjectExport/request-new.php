<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.X3ProjectExportFiles.php');

if (isset($_POST['request_new_report']) && !empty($_POST['project_id'])) {
    $twsrT = new X3ProjectExportFiles();
    $modules = '';

    if (isset($_POST['modules']) && is_array($_POST['modules'])) {
        $moduleNames = array();

        foreach ($_POST['modules'] as $moduleName) {
            $moduleName = trim($moduleName);

            if ($moduleName) {
                $moduleNames[] = $moduleName;
            }
        }

        if (count($moduleNames)) {
            $moduleNames = array_unique($moduleNames);
            $modules = implode(",", $moduleNames);
        }
    }

    $twsrT->insert(array(
        'user_id' => $User->id,
        'project_id' => $_POST['project_id'],
        'modules' => $modules,
        'created_at' => date("Y-m-d H:i:s"),
    ));
}

header("Location: list.php");
exit();
