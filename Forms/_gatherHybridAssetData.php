<?php

require_once('../login/loginChecker.php');
//require_once('../includes/config.inc.php');
require_once('_formAPIFuncs.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

ini_set("max_execution_time", "300");

header('Content-Type: application/json; charset=utf-8');

try {
    $endpoint = HybridHelpers::getHybridAPIBaseUrl() . "getLatestAssetVersionForList.php";

    $res = HybridHelpers::quickPost(
        $endpoint,
        array(
            'cardPanelSides' => $_POST['cardPanelSides'],
            'api_key' => ERQ_API_KEY,
        )
    );

    if ($res === false) {
        formAPIError("Error making request to get latest asset version.");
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
        } else if (!empty($resJ['data']) && array_key_exists('card_panel_sides', $resJ['data'])) {
            echo json_encode(array(
                'error' => false,
                'card_panel_sides' => $resJ['data']['card_panel_sides'],
            ));

            exit();
        } else {
            formAPIError("Unknown response from ERQ.");
        }
    }

    formAPIError("Unable to locate asset.");
} catch (Exception $e) {
    error_log($e);
    formAPIError("Error creating Hybrid request: " . $e->getMessage());
}