<?php

set_time_limit(500);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "500");

require_once('../login/loginChecker.php');

require_once('../includes/class.ProofSets.php');
require_once('class.CardPanelSide.php');
require_once('class.CreateProofFromCardPanelSides.php');
require_once('class.HybridHelpers.php');

class ApiResponses
{
    public static function apiReturnError($errors)
    {
        echo json_encode(array(
            'error' => true,
            'messages' => $errors,
        ));

        exit();
    }

    public static function apiReturnIgnorableError($errors)
    {
        echo json_encode(array(
            'error' => false,
            'ignorable_error' => true,
            'messages' => $errors,
        ));

        exit();
    }

    public static function apiAddError($error, &$errors)
    {
        $errors[] = $error;
    }

    public static function apiReturnErrorIfErrors($errors)
    {
        if (count($errors)) {
            self::apiReturnError($errors);
        }
    }

    public static function apiReturnSuccess($data)
    {
        echo json_encode(array(
            'error' => false,
            'data' => $data,
        ));

        exit();
    }
}

function getLatestUrlsHybridCloud($cardPanelSidesData)
{
    $endpoint = HybridHelpers::getHybridAPIBaseUrl() . "getLatestAssetVersionForList.php";

    $res = HybridHelpers::quickPost(
        $endpoint,
        array(
            'cardPanelSides' => $cardPanelSidesData,
            'api_key' => ERQ_API_KEY,
        )
    );

    if ($res === false) {
        ApiResponses::apiReturnError(array("Error making request to get latest asset version."));
    }

    if (empty($res)) {
        ApiResponses::apiReturnError(array("No response from ERQ for latest licensor information."));
    } else {
        $resJ = json_decode($res, true);

        if (!$resJ || !is_array($resJ) || !isset($resJ['error'])) {
            ApiResponses::apiReturnError(array("Bad response from ERQ."));
        } else if ($resJ['error']) {
            $error = implode(" ", $resJ['messages']);
            ApiResponses::apiReturnError(array($error));
        } else if (!empty($resJ['data']) && array_key_exists('card_panel_sides', $resJ['data'])) {
            return $resJ['data']['card_panel_sides'];
        } else {
            ApiResponses::apiReturnError(array("Unknown response from ERQ."));
        }
    }

    ApiResponses::apiReturnError(array("Unable to locate asset."));
}

/**
 * @var CardPanelSide[] $cardPanelSides
 * @var CardPanelSide[] $validatingCardPanelSides
 */
$cardPanelSides = array();
$validatingCardPanelSides = array();

$allowedSides = array('F', 'B');
$allowedProofStatuses = array('NP', 'R');
$errors = array();
$ignorableErrors = array();
$projectsInRequest = array();
$groupsInRequest = array();
$getCPSHybridCloudVersions = array();
$cpsCleanRepublish = array();
$ignoreIgnorableErrors = false;

if (!empty($_POST['ignoreIgnorableErrors'])) {
    $ignoreIgnorableErrors = (bool)$_POST['ignoreIgnorableErrors'];
}

if (!empty($_POST['cardPanelSides']) && is_array($_POST['cardPanelSides'])) {
    foreach ($_POST['cardPanelSides'] as $cardPanelSidePost) {
        if (!empty($cardPanelSidePost['card_panel_id']) && !empty($cardPanelSidePost['card_panel_side'])) {
            $cardPanelId = (int)$cardPanelSidePost['card_panel_id'];
            $cardPanelSide = trim($cardPanelSidePost['card_panel_side']);
            $cpsHasError = false;
            $cleanRepublish = false;

            if (!empty($cardPanelSidePost['clean_republish'])
                && (int)$cardPanelSidePost['clean_republish'] === 1) {
                $cleanRepublish = true;
            }

            if (!in_array($cardPanelSide, $allowedSides, true)) {
                ApiResponses::apiAddError("Invalid card panel side: {$cardPanelSide}", $errors);
                $cpsHasError = true;
            }

            if (!$cardPanelId) {
                ApiResponses::apiAddError("Invalid card panel id: {$cardPanelSidePost['card_panel_id']}", $errors);
                $cpsHasError = true;
            }

            if (!$cpsHasError) {
                $resCPS = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    cp.id={$cardPanelId}
                                ");

                $rowCPS = mysql_fetch_assoc($resCPS);

                if ($rowCPS) {
                    $rowCPS['card_panel_side'] = $cardPanelSide;
                    $tcfCPS = new CardPanelSide($rowCPS, true, false, false);

                    if (!in_array($tcfCPS->status, $allowedProofStatuses, true)
                        && $cleanRepublish === false) {
                        ApiResponses::apiAddError("Invalid proof status for {$tcfCPS->topps_card_id}-{$tcfCPS->card_panel_code}-{$tcfCPS->card_panel_side}: {$tcfCPS->status}. Must be " . implode(" | ", $allowedProofStatuses), $errors);
                    }

                    $cpsId = array(
                        'card_panel_id' => $tcfCPS->card_panel_id,
                        'card_panel_side' => $tcfCPS->card_panel_side,
                    );

                    $cpsKey = "{$tcfCPS->card_panel_id}_{$tcfCPS->card_panel_side}";

                    $getCPSHybridCloudVersions[$cpsKey] = $cpsId;
                    $validatingCardPanelSides[] = $tcfCPS;

                    if ($cleanRepublish) {
                        $cpsCleanRepublish[$cpsKey] = $cpsId;
                    }
                }
            }
        }
    }
}

$hybridCloudVersionsResult = getLatestUrlsHybridCloud($getCPSHybridCloudVersions);

foreach ($validatingCardPanelSides as $validatingCardPanelSide) {
    $cpsHash_ = "{$validatingCardPanelSide->card_panel_id}_{$validatingCardPanelSide->card_panel_side}";

    if (!empty($hybridCloudVersionsResult[$cpsHash_]) && !empty($hybridCloudVersionsResult[$cpsHash_]['url'])) {
        $latestUrl = $hybridCloudVersionsResult[$cpsHash_]['url'];
        $validatingCardPanelSide->latest_hybrid_url = $latestUrl;

        if (!in_array($validatingCardPanelSide->project_code, $projectsInRequest, true)) {
            $projectsInRequest[] = $validatingCardPanelSide->project_code;
        }

        if (!in_array($validatingCardPanelSide->proof_group_name_no_space, $groupsInRequest, true)) {
            $groupsInRequest[] = $validatingCardPanelSide->proof_group_name_no_space;
        }

        $latestProofVersion = $validatingCardPanelSide->get_latest_version_number();
        $hybridVersion = HybridHelpers::getVersionNumberFromHybridUrl($latestUrl);

        if (isset($cpsCleanRepublish[$cpsHash_]) && $latestProofVersion !== $hybridVersion) {
            ApiResponses::apiAddError("Hybrid CPS version {$hybridVersion} should be equal to the last CPS version {$latestProofVersion} for CLEAN proofing. {$latestUrl}", $ignorableErrors);
        } else if (!isset($cpsCleanRepublish[$cpsHash_]) && $latestProofVersion >= $hybridVersion) {
            ApiResponses::apiAddError("Hybrid CPS version {$hybridVersion} is not greater than the last CPS version {$latestProofVersion} shown on a proof. {$latestUrl}", $ignorableErrors);
        } else {
            if (isset($cpsCleanRepublish[$cpsHash_])) {
                $validatingCardPanelSide->clean_republish = true;
            }

            $cardPanelSides[] = $validatingCardPanelSide;
        }
    } else {
        ApiResponses::apiAddError("Unable to find hybrid asset for {$validatingCardPanelSide->topps_card_id} {$validatingCardPanelSide->card_panel_code} {$validatingCardPanelSide->card_panel_side}", $ignorableErrors);
    }
}

if (!count($cardPanelSides)) {
    ApiResponses::apiAddError("No valid card panel sides found. Confirm that the proper version numbers exist on Hybrid cloud.", $errors);
}

if (count($groupsInRequest) > 1) {
    ApiResponses::apiAddError("Multiple proof groups found in request. " . implode(" | ", $groupsInRequest), $errors);
}

if (count($projectsInRequest) > 1) {
    ApiResponses::apiAddError("Multiple projects found in request. " . implode(" | ", $projectsInRequest), $errors);
}

foreach ($projectsInRequest as $projectInRequest) {
    if (!ProofSet::shouldProjectUseERQ($projectInRequest)) {
        ApiResponses::apiAddError("Project {$projectInRequest} is not on the list to utilize hybrid cloud.", $errors);
    }
}

ApiResponses::apiReturnErrorIfErrors($errors);

if (!$ignoreIgnorableErrors && count($ignorableErrors)) {
    ApiResponses::apiReturnIgnorableError($ignorableErrors);
}

try {
    $creator = new CreateProofFromCardPanelSides($cardPanelSides, $User);
    $erqId = $creator->invoke();

    ApiResponses::apiReturnSuccess(array(
        'erq_id' => $erqId,
    ));
} catch (Exception $e) {
    ApiResponses::apiReturnError(array("Proof creation failure: " . $e->getMessage()));
}
