<?php

require_once('../login/loginChecker.php');
require_once('_formAPIFuncs.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

ini_set("max_execution_time", "300");

header('Content-Type: application/json; charset=utf-8');

try {
    $endpoint = HybridHelpers::getHybridAPIBaseUrl() . "loadMultipleLicensorPreviews.php";

    $res = HybridHelpers::quickPost(
        $endpoint,
        array(
            'names' => $_POST['names'],
            'api_key' => ERQ_API_KEY,
        )
    );

    if ($res === false) {
        formAPIError("Error making request to get licensors.");
    }

    if (empty($res)) {
        formAPIError("No response from ERQ for latest licensor information.");
    } else {
        $resJ = json_decode($res, true);

        if (!$resJ || !is_array($resJ) || !isset($resJ['error'])) {
            formAPIError("Bad response from ERQ.");
        } else if ($resJ['error']) {
            $error = implode(" ", $resJ['messages']);
            formAPIError($error);
        } else if (!empty($resJ['data']) && count($resJ['data'])) {
            echo json_encode(array(
                'error' => false,
                'name_thumbs' => $resJ['data'],
            ));

            exit();
        } else {
            formAPIError("Unknown response from ERQ.");
        }
    }

    formAPIError("Unable to locate licensors.");
} catch (Exception $e) {
    error_log($e);
    formAPIError("Error gathering hybrid licensors: " . $e->getMessage());
}