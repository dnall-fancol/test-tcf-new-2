<?php

require_once '../includes/cumulusQueueAPIHelper.php';

$apiHelper = new CumulusQueueAPIHelper($_POST);
$apiHelper->authenticateOrRedirect();

$importDumpData = array();

if (!empty($_POST['pre_approved_cropster'])) {
    $requiredFields = array(
        'NameNoExt' => array('empty_str'),
        'Cropster Images 2' => array('nullable'),
        'Cropster Images 3' => array('nullable'),
        'user' => array(),
        'record_name' => array('nullable'),
        'catalog_name' => array('nullable'),
        'record_id' => array(),
        'category_id' => array(),
    );

    $importDumpData = $_POST['pre_approved_cropster'];

    foreach ($requiredFields as $requiredField => $requiredFieldOptions) {
        if (!isset($importDumpData[$requiredField])) {
            $apiHelper->sendErrorResponse("Pre approved cropster field not found {$requiredField}");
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
    $apiHelper->sendErrorResponse("No pre approved cropster data provided.");
}

$preApprovedT = new CumulusQueuePreapprovedCropsters();

try {
    $id = $preApprovedT->insert($importDumpData);

    if ($id) {
        $apiHelper->sendSuccessResponse("Pre approved cropster has been created.", array('pre_approved_cropster' => array('id' => $id)));
    } else {
        $apiHelper->sendErrorResponse("Error inserting new pre approved cropster record.");
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    error_log($e->getTraceAsString());

    $apiHelper->sendErrorResponse("Error creating new pre approved cropster record.");
}
