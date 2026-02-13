<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$importDumpId = null;

if (!empty($_POST['import_dump']) && !empty($_POST['import_dump']['id'])) {
    $importDumpId = intval($_POST['import_dump']['id']);
}

if (!$importDumpId) {
    $apiHelper->sendErrorResponse("Unable to get import dump id from provided data.");
}

$importDumpsT = new CumulusQueueImportDumps();
$importDump = $importDumpsT->fetchById($importDumpId);

if (!$importDump) {
    $apiHelper->sendErrorResponse("Unable to find import dump for id {$importDumpId}");
}

$importDump->delete();

$apiHelper->sendSuccessResponse("Import dump has been deleted.");
