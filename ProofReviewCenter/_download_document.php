<?php

require_once('../login/loginChecker.php');
require_once('../ProofReviewCenter/class.DesignMaster.php');

$debug = false;
$user_id = null;
$document_id = (int)$_REQUEST['document_id'];
@session_start();

if (isset($_SESSION['Login']['UserID'])
    && $_SESSION['Login']['UserID']) {
    $user_id = (int)$_SESSION['Login']['UserID'];
}

function showDownloadDocError($message, $debug)
{
    if ($debug) {
        die($message);
    } else {
        throw new Exception($message);
    }
}

if (TCF_APP_ENV === 'DEV'
    || $user_id === 24) {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);
    $debug = true;
}

if (!$document_id) {
    showDownloadDocError("Unable to load document id.", $debug);
}

$res = mysql_query("SELECT * FROM documents WHERE id={$document_id}");
$row = mysql_fetch_assoc($res);

if (!$row) {
    showDownloadDocError("Unable to locate document.", $debug);
}

if (empty($row['downloaded_by']) && $user_id) {
    mysql_query("UPDATE documents SET downloaded_by={$user_id}, dt_downloaded=NOW() WHERE id={$document_id}");
}

$loc = Document::getDMFolderPath() . $row['name'];

if (!file_exists($loc)) {
    $loc = Document::getDMFolderPath(true) . $row['name'];
}

if (file_exists($loc)) {
    header("Content-type:application/pdf");
    header("Content-Disposition:attachment;filename=\"{$row['name']}\"");
    readfile($loc);
} else {
    showDownloadDocError("Unable to find design master file.", $debug);
}
