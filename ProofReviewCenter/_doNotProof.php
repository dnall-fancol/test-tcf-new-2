<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.DoNotProofSides.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$sides = array('F', 'B');

function DNPAPIError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}

if (isset($_POST['setDoNotProof'])) {
    $customMessage = trim($_POST['customMessage']);

    foreach ($_POST['cardPanelSides'] as $cpsItem) {
        $cardPanelId = (int)$cpsItem['cardPanelId'];
        $side = strtoupper(trim($cpsItem['side']));

        if (strlen($side) > 1) {
            $side = $side[0];
        }

        if (!$cardPanelId) {
            continue;
            //DNPAPIError("No card panel provided.");
        }

        if (!in_array($side, $sides, true)) {
            continue;
            //DNPAPIError("Invalid side.");
        }

        $cardPanelsT = new CardPanels();
        $cardPanel = $cardPanelsT->fetchById($cardPanelId);

        if (!$cardPanel) {
            continue;
            //DNPAPIError("Card panel not found.");
        }

        $doNotProofSidesT = new DoNotProofSides();
        $existingDNP = $doNotProofSidesT->fetchByCPS($cardPanel->id, $side, 1);

        if ($existingDNP) {
            continue;
            //DNPAPIError("CPS is already set to Do Not Proof.");
        }

        setDoNotProof($doNotProofSidesT, $cardPanel, $side, $User, $customMessage);
    }
} else if (isset($_POST['unsetDoNotProof'])) {
    foreach ($_POST['existingDNPIds'] as $existingDNPId) {
        $existingDNPId = (int)$existingDNPId;

        if (!$existingDNPId) {
            continue;
            //DNPAPIError("No do not proof provided.");
        }

        $doNotProofSidesT = new DoNotProofSides();
        $existingDNP = $doNotProofSidesT->fetchById($existingDNPId);

        if (!$existingDNP) {
            continue;
            //DNPAPIError("CPS is not set to Do Not Proof.");
        }

        if (!$existingDNP->active) {
            continue;
            //DNPAPIError("CPS is not actively set to Do Not Proof.");
        }

        unsetDoNotProof($existingDNP, $User);
    }
}


function setDoNotProof(DoNotProofSides $doNotProofSidesT, CardPanel $cardPanel,
                                       $side, User $user, $customMessage)
{
    $doNotProofSidesT->getAdapter()->beginTransaction();

    $message = "DO NOT PROOF";

    if (strlen($customMessage)) {
        $message .= ": " . $customMessage;
    }

    try {
        $cpsComment = CardPanelSideComment::create(
            $cardPanel->id,
            $side,
            $message,
            $user->id,
            1
        );

        $doNotProofSidesT->insert(array(
            'card_panel_id' => $cardPanel->id,
            'side' => $side,
            'comment_id_added' => $cpsComment->id,
            'set_by_user_id' => $user->id,
        ));

        $doNotProofSidesT->getAdapter()->commit();
    } catch (Exception $e) {
        $doNotProofSidesT->getAdapter()->rollback();
        error_log($e);
        //DNPAPIError("Error creating Do Not Proof entry. Please try again and contact Dev if the issue persists.");
    }
}

function unsetDoNotProof(DoNotProofSide $existingDNP, User $user)
{
    $existingDNP->getTable()->getAdapter()->beginTransaction();

    try {
        $setCPSComment = CardPanelSideComment::fetch_by_id($existingDNP->comment_id_added);

        if ($setCPSComment && !$setCPSComment->is_corrected) {
            mysql_query("update card_panel_side_comments set is_corrected = 1, corrected_by = {$user->id}, hidden = 1 where id = " . $setCPSComment->id);
        }

        $unsetCPSComment = CardPanelSideComment::createComplete(
            $existingDNP->card_panel_id,
            $existingDNP->side,
            "CAN BE PROOFED",
            $user->id,
            1,
            1
        );

        $existingDNP->active = 0;
        $existingDNP->unset_by_user_id = $user->id;
        $existingDNP->comment_id_removed = $unsetCPSComment->id;
        $existingDNP->save();

        $existingDNP->getTable()->getAdapter()->commit();
    } catch (Exception $e) {
        $existingDNP->getTable()->getAdapter()->rollback();
        error_log($e);
        //DNPAPIError("Error removing Do Not Proof entry. Please try again and contact Dev if the issue persists.");
    }
}
