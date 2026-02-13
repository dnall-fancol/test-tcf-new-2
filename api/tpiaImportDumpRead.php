<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$importDumpsT = new CumulusQueueImportDumps();

$dumps = $importDumpsT->fetchAll(
    $importDumpsT->select()
        ->where("action LIKE 'image_data_changed' OR action LIKE 'image_name_changed' OR action LIKE 'image_new_record'")
        ->order('id')
);

$apiHelper->sendSuccessResponse("Import dumps retrieved.", array('data' => $dumps->toArray()));
