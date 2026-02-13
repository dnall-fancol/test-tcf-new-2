<?php

require_once('../login/loginChecker.php');
require_once('../Forms/_formAPIFuncs.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

ini_set("max_execution_time", "300");

header('Content-Type: application/json; charset=utf-8');

// $target = '';
// if (isset($_POST['target'])) {
//     $target = $_POST['target'];
// }


$email = $User["email"];

try {
    $endpoint = HybridHelpers::getHybridAPIBaseUrl() . "generateLicensorsFromList.php";

    $res = HybridHelpers::quickPost(
        $endpoint,
        array(
            'cardPanelSides' => array(
                array(
                    'card_panel_id' => 1350610,
                    'card_panel_side' => 'F',
                ),
                array(
                    'card_panel_id' => 1350613,
                    'card_panel_side' => 'F',
                ),
            ),
            'user' => $email,
            'api_key' => ERQ_API_KEY,
        )
    );

    if ($res === false) {
        formAPIError("Error making request to generate licensors.");
    }

    if (empty($res)) {
        formAPIError("No response from ERQ for generating licensors.");
    } else {
        $resJ = json_decode($res, true);

        if (!$resJ || !is_array($resJ) || !isset($resJ['error'])) {
            formAPIError("Bad response from ERQ.");
        } else if ($resJ['error']) {
            $error = implode(" ", $resJ['messages']);
            formAPIError($error);
        } else if (!empty($resJ['data']) && count($resJ['data'])) {
            echo json_encode($resJ['data']);
            exit();
        } else {
            formAPIError("Unknown response from ERQ.");
        }
    }

    formAPIError("Unable to generate licensor queue.");
} catch (Exception $e) {
    error_log($e);
    formAPIError("Error creating queue for hybrid licensors: " . $e->getMessage());
}