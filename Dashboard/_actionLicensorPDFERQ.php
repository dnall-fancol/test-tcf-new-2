<?php

set_time_limit(60);
ini_set("memory_limit", "256M");
ini_set("max_execution_time", "60");

require_once('../login/loginChecker.php');
//require_once('../includes/config.inc.php');
require_once('../includes/function.createExternalRequest.php');

function createActionLicensorLog()
{
    $unq = uniqid(date("Y-m-d_H_i_s"), true);
    return fopen(PATH_APPLICATION_BASE . "logs\\licensors\\action\\{$unq}.log", 'w');
}

function addToActionLicensorLog($fp, $msg)
{
    if ($fp) {
        $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
        fwrite($fp, $line);
    }
}

if (!empty($_GET['log'])) {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);

    $log = createActionLicensorLog();
    addToActionLicensorLog($log, "Start request");
} else {
    $log = null;
}

$targets = array();
$projectCode = '';
$groupName = '';

if (isset($_POST['targets'])) {
    $targets = $_POST['targets'];
}

if (isset($_POST['project'])) {
    $projectCode = $_POST['project'];
}

if (isset($_POST['subset'])) {
    $groupName = str_replace(array(' ', '&'), '_', $_POST['subset']);
}

addToActionLicensorLog($log, print_r($_POST, true));

try {
    if (empty($targets) || !is_array($targets)) {
        throw new Exception("Targets not formatted.");
    }

    $newDataRequest = array(
        'whitepaper_name' => 'TCF_PROOF_SET_STITCHING',
        'input_name' => 'submitAPI',
        'time_out' => 10,
        'files' => $targets,
        'cf' => array(
            'notifications' => array(
                'emails' => array(
                    array('email' => $User->email, 'name' => $User->getFullName()),
                )
            ),
            'project_code' => $projectCode,
            'group_name' => $groupName,
        ),
    );

    $erqId = createExternalRequest(
        'CloudHybridLicensorManualStitcher',
        $newDataRequest,
        $User->username,
        'CloudHybridLicensorManualStitcherCheck',
        'manual licensor stitch'
    );

    echo json_encode(array(
        'error' => false,
        'data' => array(
            'id' => $erqId,
        ),
    ));
} catch (Exception $e) {
    error_log($e);

    echo json_encode(array(
        'error' => true,
        'message' => $e->getMessage(),
    ));
}

addToActionLicensorLog($log, "End request");
