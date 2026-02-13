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

$allowedSides = array('F', 'B');
$allowedProofStatuses = array('R');
$errors = array();
//$projectsInRequest = array();

$newDataRequest = array(
    'card_panel_sides' => array(),
    'cf' => array(
        'notifications' => array('emails' => array(array('email' => $User->email, 'name' => $User->getFullName()))),
    ),
);

if (!empty($_POST['cardPanelSides']) && is_array($_POST['cardPanelSides'])) {
    foreach ($_POST['cardPanelSides'] as $cardPanelSidePost) {
        if (!empty($cardPanelSidePost['card_panel_id']) && !empty($cardPanelSidePost['card_panel_side'])) {
            $cardPanelId = (int)$cardPanelSidePost['card_panel_id'];
            $cardPanelSide = trim($cardPanelSidePost['card_panel_side']);
            $cpsHasError = false;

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

                    if (!in_array($tcfCPS->status, $allowedProofStatuses, true)) {
                        ApiResponses::apiAddError("Invalid status for CPS: {$tcfCPS->status}. Must be in " . implode(" | ", $allowedProofStatuses), $errors);
                    }

                    if (empty($tcfCPS->rampage_name)) {
                        ApiResponses::apiAddError("Invalid rampage name set for subset.", $errors);
                    }

                    if ($tcfCPS->shown_on_imposition()) {
                        ApiResponses::apiAddError("CPS has been shown on an imposition.", $errors);
                    }

                    $cpsSideFolder = ($tcfCPS->card_panel_side[0] === 'F') ? 'FR' : 'BK';
                    $latestVersion = $tcfCPS->get_latest_version_number();

                    if ($latestVersion > 0) {
                        $codeFlag = ($tcfCPS->card_panel_code === 'A' && $tcfCPS->card_type_name === 'Normal') ? '' : $tcfCPS->card_panel_code;
                        $cpsStr = "{$tcfCPS->project_code}_{$tcfCPS->topps_card_id}{$codeFlag}_{$cpsSideFolder}";

                        $newDataRequest['card_panel_sides'][] = array(
                            'project_code' => $tcfCPS->project_code,
                            'group_no_round' => $tcfCPS->rampage_name,
                            'cps' => $cpsStr,
                            'version' => $latestVersion,
                        );
                    }
                }
            }
        }
    }
}

/*foreach (array_keys($projectsInRequest) as $projectInRequest) {
    if (!ProofSet::shouldProjectUseERQ($projectInRequest)) {
        ApiResponses::apiAddError("Project {$projectInRequest} is not on the list to utilize hybrid cloud.", $errors);
    }
}*/

ApiResponses::apiReturnErrorIfErrors($errors);

$erqId = createExternalRequest(
    'CloudHybridCreateCPSVersionFolders',
    $newDataRequest,
    $User->username,
    null,
    null,
    1
);

ApiResponses::apiReturnSuccess(array(
    'erq_id' => $erqId,
));
