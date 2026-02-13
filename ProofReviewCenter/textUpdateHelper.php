<?php
require_once '../includes/config.inc.php';
require_once 'class.PRCTextUpdater.php';

if(isset($_GET['get_card_variables_for_psp'])) {
    $pspT = new ProofSetPages();
    $proofSetPage = $pspT->fetchById($_GET['get_card_variables_for_psp']);
    $cardVariables = array();
    if($proofSetPage && $proofSetPage->card_panel_id) {
        $textUpdater = new PRCTextUpdater($proofSetPage);
        $cardVariables = $textUpdater->getCardVariables(true);
    }
    echo json_encode($cardVariables);
    exit();
} else if(isset($_POST['check_for_updates']) || isset($_POST['make_updates'])) {
    $pspT = new ProofSetPages();
    $proofSetPage = $pspT->fetchById($_POST['proof_set_page_id']);
    $response = null;
    if($proofSetPage && $proofSetPage->card_panel_id) {
        $textUpdater = new PRCTextUpdater($proofSetPage);
        $response = $textUpdater->checkForUpdates($_POST['card_variable_wraps']);
        if(isset($_POST['make_updates'])) {
            $response = $textUpdater->makeUpdates($response, $_POST['user_id']);
        }
    }
    echo json_encode($response);
    exit();
}
