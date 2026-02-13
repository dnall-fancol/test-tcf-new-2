<?php

set_time_limit(600);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "600");

require_once('../login/loginChecker.php');
//require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.ProofSets.php');
require_once('class.CardPanelSide.php');
require_once('class.CreateProofFromCardPanelSides.php');
require_once('class.HybridHelpers.php');

$project = null;
$subset = null;
$subsetWhere = '';
$sides = array('F', 'B');
$allowedProofStatuses = array('P', 'R', 'A');
$erqCreatedByUsername = $User->username;
//$erqCreatedByUsername = 'Req Test';

if (!empty($_POST['projectCode'])) {
    $projectsT = new Projects();
    $project = $projectsT->fetchByCode($_POST['projectCode']);
}

if (!$project) {
    die("Project {$_POST['projectCode']} Not Found");
}

if (!empty($_POST['subsetId'])) {
    $subsetsT = new Subsets();
    $subset = $subsetsT->fetchById($_POST['subsetId']);

    if (!$subset) {
        die("Subset {$_POST['subsetId']} Not Found");
    } else {
        $subsetWhere = "AND su.id={$subset->id}";
    }
}

if (!empty($_POST['side'])
    && is_string($_POST['side'])) {
    $postSide = strtoupper($_POST['side'][0]);

    if (in_array($postSide, $sides, true)) {
        $sides = array($postSide);
    }
}

$newDataRequest = array(
    'card_panel_sides' => array(),
    'cf' => array(
        'notifications' => array('emails' => array(array('email' => $User->email, 'name' => $User->getFullName()))),
        'start_timeout' => 220,
        'start_attempts_max' => 1,
    ),
);

$resCPS = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    pr.id={$project->id}
                                    {$subsetWhere}
                                    AND ca.active = 1
                                    AND (sp.composition_not_required_back = 0
                                            OR sp.composition_not_required_front = 0)
                                    AND (ct.back_required = 1 OR ct.front_required = 1)
                                ");

while ($rowCPS = mysql_fetch_assoc($resCPS)) {
    foreach ($sides as $cardPanelSide) {
        $rowCPS['card_panel_side'] = $cardPanelSide;
        $tcfCPS = new CardPanelSide($rowCPS, true, false, false);
        $cpsId = "{$tcfCPS->topps_card_id}-{$tcfCPS->card_panel_code}-{$tcfCPS->card_panel_side}";

        if (!in_array($tcfCPS->status, $allowedProofStatuses, true)) {
            echo "{$cpsId}: Ignored - Status Not Pending, Rejected, or Approved<br/>";
            continue;
        }

        if (empty($tcfCPS->rampage_name)) {
            echo "{$cpsId}: Ignored - Rampage name not set on subset<br/>";
            continue;
        }

        $newDataRequest['card_panel_sides'][] = array(
            'project_code' => $tcfCPS->project_code,
            'topps_card_id' => $tcfCPS->topps_card_id,
            'card_panel_code' => $tcfCPS->card_panel_code,
            'card_panel_side' => $tcfCPS->card_panel_side,
            'rampage_name' => $tcfCPS->rampage_name,
            'card_type_name' => $tcfCPS->card_type_name,
        );
    }
}

if (count($newDataRequest['card_panel_sides'])) {
    $erqId = createExternalRequest(
        'CloudHybridCreateLicensorsCPS',
        $newDataRequest,
        $erqCreatedByUsername,
        null,
        null,
        1
    );

    echo "ERQ created: {$erqId}<br/>";
} else {
    echo "No card panel sides to queue<br/>";
}
