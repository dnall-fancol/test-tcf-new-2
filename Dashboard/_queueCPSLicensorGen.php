<?php

require_once('../login/loginChecker.php');
require_once('../Forms/_formAPIFuncs.php');
require_once('../ProofReviewCenter/class.HybridHelpers.php');

ini_set("max_execution_time", "180");
header('Content-Type: application/json; charset=utf-8');
$cardPanelSides = array();

foreach ($_POST['cardPanelSides'] as $cardPanelSide) {
    $cardPanelSides[] = $cardPanelSide;
}

$notificationEmails = array(
    array('email' => $User->email, 'name' => $User->getFullName()),
);

try {
    $endpoint = HybridHelpers::getHybridAPIBaseUrl() . "generateLicensorsFromList.php";

    $res = HybridHelpers::quickPost(
        $endpoint,
        array(
            'cardPanelSides' => $cardPanelSides,
            'user' => $User->email,
            'emailNotifications' => $notificationEmails,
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
