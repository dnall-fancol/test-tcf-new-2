<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofSets.php');
require_once('../ProofReviewCenter/class.Proof.php');

ini_set("memory_limit", "3G");

if (empty($_GET['proofSetId'])) {
    die("No id provided.");
}

$proofSet = null;
$proofSetId = (int)$_GET['proofSetId'];

if ($proofSetId) {
    $proofSetsT = new ProofSets();
    $proofSet = $proofSetsT->fetchById($proofSetId);
}

if (!$proofSet) {
    die("Proof set not found ({$proofSetId})");
}

$file_url = Proof::file_path_to_http_source($proofSet['file_path']);
$location = str_replace('http://170.55.134.215/', '', $file_url);
$unc = '\\\\192.168.14.202\main\t\topps\CARDS\\' . str_replace('/', '\\', $location);

if (!file_exists($unc)) {
    header('Content-type: text/plain');
    die("Unable to retrieve proof set file from location.");
}

$filename = basename($unc);
$contentType = 'application/pdf';
$content = NULL;

$content = @file_get_contents($unc);

if ($content && strlen($content) > 0) {
    header('Content-disposition: attachment; filename="' . $filename . '"');
    header('Content-type: ' . $contentType);
    echo $content;
} else {
    header('Content-type: text/plain');
    echo "Unable to retrieve proof set file from location.";
}
