<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$importDumpData = array();

if (!empty($_POST['import_dump'])) {
    $requiredFields = array(
        'catalog_name' => array('empty_str'),
        'image_name' => array(),
        'image_ext' => array('empty_str'),
        'action' => array('empty_str'),
        'action_param_1' => array('nullable'),
        'last_message' => array('nullable'),
        'last_error' => array('nullable'),
        'image_record_id' => array('empty_str'),
    );

    $importDumpData = $_POST['import_dump'];

    foreach ($requiredFields as $requiredField => $requiredFieldOptions) {
        if (!isset($importDumpData[$requiredField])) {
            $apiHelper->sendErrorResponse("Import dump field not found {$requiredField}");
        }

        if ($importDumpData[$requiredField] === "" || $importDumpData[$requiredField] === "null") {
            if (in_array("nullable", $requiredFieldOptions)) {
                $importDumpData[$requiredField] = new Zend_Db_Expr('NULL');
            } else if (in_array("empty_str", $requiredFieldOptions)) {
                $importDumpData[$requiredField] = "";
            }
        }
    }
}

if (empty($importDumpData)) {
    $apiHelper->sendErrorResponse("No import dump data provided.");
}

$importDumpsT = new CumulusQueueImportDumps();

try {
    $importDumpId = $importDumpsT->insert($importDumpData);

    if ($importDumpId) {
        $apiHelper->sendSuccessResponse("Import dump has been created.", array('import_dump' => array('id' => $importDumpId)));
    } else {
        $apiHelper->sendErrorResponse("Error inserting new import dump record.");
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    error_log($e->getTraceAsString());

    $apiHelper->sendErrorResponse("Error creating new import dump record.");
}
