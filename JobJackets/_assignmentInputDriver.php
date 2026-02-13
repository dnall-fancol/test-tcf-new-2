<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';

$departmentName = null;
$locationName = null;
$addEmptyOption = false;
$jobJacket = null;

if (!empty($_GET['departmentName'])) {
    $departmentName = trim($_GET['departmentName']);
}

if (!empty($_GET['locationName'])) {
    $locationName = trim($_GET['locationName']);
}

if (!empty($_GET['addEmptyOption'])) {
    $addEmptyOption = true;
}

if (!empty($_GET['jobJacket'])) {
    $jobJacketId = (int)$_GET['jobJacket'];

    if ($jobJacketId) {
        $jobJacketsT = new JobJackets();
        $jobJacket = $jobJacketsT->fetchById($jobJacketId);
    }
}

echo JobJacketAssignmentChoicesHelper::buildAssignmentSelectInnerHTML(
    $departmentName, $locationName, $addEmptyOption, $jobJacket
);
