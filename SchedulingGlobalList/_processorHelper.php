<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once("GlobalListProcessor.php");

header('Content-Type: application/json');

function returnError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

if (!isset($_POST['projects']) || !is_array($_POST['projects'])) {
    returnError('No projects element found.');
}

if (empty($_POST['projects'])) {
    returnError('No projects supplied.');
}

$projects = array();
$projectsT = new Projects();

foreach ($_POST['projects'] as $projectCode) {
    $project = $projectsT->fetchByCode($projectCode);

    if (!$project) {
        returnError("Project not found: {$projectCode}.");
    }

    $projects[] = $project;
}

if (!count($projects)) {
    returnError("No projects found.");
}

$gl = new GlobalListProcessor($projects);
$gl->handle();

echo json_encode(array(
    'file_download' => $gl->saveFileDownloadPath(),
    'error' => false,
    'message' => '',
));
