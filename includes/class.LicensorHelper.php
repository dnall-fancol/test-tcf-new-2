<?php
require_once('config.inc.php');
require_once('class.Licensor.php');

class LicensorHelper {
    public static function get_file_system_path_from_http_href($href) {
        return Licensor::get_file_system_path_from_http_href($href);
    }

    public static function get_file_creation_date($image_str) {
        return Licensor::get_file_creation_date($image_str);
    }
}

if(isset($_REQUEST) && isset($_REQUEST['api_req'])) {
    if(isset($_REQUEST['get_file_creation_date'])) {
        echo LicensorHelper::get_file_creation_date($_REQUEST['get_file_creation_date']);
    } else if(isset($_REQUEST['refresh_licensor'])) {
        $licensor = Licensor::fromName($_REQUEST['refresh_licensor']);
        $licensor->refresh();
        if(isset($_REQUEST['redirect_to'])) {
            header("Location: ".$_REQUEST['redirect_to']."&refreshStatus=".$licensor->getRefreshStatus()."&refreshResponse=".$licensor->getRefreshResponse());
        }
    } else if(isset($_REQUEST['licensor_exists'])) {
        $licensor = Licensor::fromName($_REQUEST['licensor_exists']);
        echo json_encode($licensor->exists());
    } else if(isset($_REQUEST['refresh_all_in_proof'])) {
        require_once('../ProofReviewCenter/class.Proof.php');
        $proof = Proof::load($_REQUEST['refresh_all_in_proof']);
        Licensor::refreshAllInProof($proof);
    } else if(isset($_REQUEST['refresh_all_in_proofs'])) {
        require_once('../ProofReviewCenter/class.Proof.php');
        $proof_ids = explode(',', $_REQUEST['refresh_all_in_proofs']);
        $proofs = array();
        foreach($proof_ids as $proof_id)
        {
            $proofs[] = Proof::load($proof_id);
        }
        Licensor::refreshAllInProofs($proofs);
    } else if(isset($_REQUEST['refresh_all_cps'])) {
        require_once('../ProofReviewCenter/class.CardPanelSide.php');
        $cardPanelSides = array();
        foreach($_REQUEST['refresh_all_cps'] as $cps) {
            $cps = CardPanelSide::get_card_panel_side_loader($cps['project_code'], $cps['topps_card_id'], $cps['card_panel_code'], $cps['card_panel_side']);
            if($cps) {
                $cardPanelSides["{$cps->card_panel_id}_{$cps->card_panel_side}"] = $cps;
            }
        }
        $licensors = Licensor::fromCardPanelSides($cardPanelSides);
        Licensor::refreshMultiple($licensors);
    }
}
