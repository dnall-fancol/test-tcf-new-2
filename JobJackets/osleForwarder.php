<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';

$jobJacketId = null;

if (isset($_GET['jobJacketId']) && !empty($_GET['jobJacketId'])) {
    $jobJacketId = (int)$_GET['jobJacketId'];
}

if (!$jobJacketId) {
    die("Error parsing job jacket id.");
}

$jobJacketsT = new JobJackets();
$jobJacket = $jobJacketsT->fetchById($jobJacketId);

if (!$jobJacket) {
    die("Error finding job jacket.");
}

if ($jobJacket->getJobJacketTypeName() !== 'Subset') {
    die('Only subset job jackets can be forwarded to the OSLE.');
}

$paceJobPart = $jobJacket->paceJobPart();

if (!$paceJobPart) {
    die("Cannot find subset for job jacket.");
}

if (!$paceJobPart->subset_id) {
    die("Cannot find subset for pace job part.");
}

Header("Location: ../Dashboard/SubjectListView.php?subsetId={$paceJobPart->subset_id}");
exit();
