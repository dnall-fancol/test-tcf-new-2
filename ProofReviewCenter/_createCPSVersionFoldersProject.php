<?php

set_time_limit(600);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "600");

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProofSets.php');
require_once('class.CardPanelSide.php');
require_once('class.CreateProofFromCardPanelSides.php');
require_once('class.HybridHelpers.php');

$project = null;

if (!empty($_POST['projectCode'])) {
    $projectsT = new Projects();
    $project = $projectsT->fetchByCode($_POST['projectCode']);
}

if (!$project) {
    die("Project {$_POST['projectCode']} Not Found");
}

/*if (!ProofSet::shouldProjectUseERQ($project->code)) {
    die("Project {$project->code} is not on the list to utilize hybrid cloud.");
}*/

$allowedProofStatuses = array('R', 'A');
$sides = array('F', 'B');

$emailRecipients = array(
    array('email' => $User->email, 'name' => $User->getFullName()),
);

if ($User->username !== 'fcisneros') {
    $emailRecipients[] = array('email' => 'fcisneros@collectfanatics.com', 'name' => 'Franc Cisneros');
}

if ($User->username !== 'fharami') {
    $emailRecipients[] = array('email' => 'fharami@collectfanatics.com', 'name' => 'Fatima Harami');
}

$newDataRequest = array(
    'card_panel_sides' => array(),
    'cf' => array(
        'notifications' => array(
            'emails' => $emailRecipients,
        ),
        'start_timeout' => 300,
        'start_attempts_max' => 1,
    ),
);

$resCPS = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    pr.id={$project->id}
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
            echo "{$cpsId}: Ignored - Not Rejected or Approved<br/>";
            continue;
        }

        if (empty($tcfCPS->rampage_name)) {
            echo "{$cpsId}: Ignored - Rampage name not set on subset<br/>";
            continue;
        }

        if ($tcfCPS->status === 'A') {
            $impoPsp = $tcfCPS->shown_on_imposition(false, true, false, true, true);

            if ($impoPsp
                && is_array($impoPsp)
                && !empty($impoPsp['imposition_shipped_date'])
                && strtotime($impoPsp['imposition_shipped_date']) < strtotime("-30 days")) {
                echo "{$cpsId}: Ignored - Imposed and shipped 30+ days ago<br/>";
                continue;
            }
        }

        $cpsSideFolder = ($tcfCPS->card_panel_side[0] === 'F') ? 'FR' : 'BK';
        $latestVersion = $tcfCPS->get_latest_version_number();

        if ($latestVersion > 0) {
            echo "{$cpsId}: <b>VERSION - {$latestVersion}</b><br/>";

            $newDataRequest['card_panel_sides'][] = array(
                'project_code' => $tcfCPS->project_code,
                'group_no_round' => $tcfCPS->rampage_name,
                'cps' => "{$tcfCPS->project_code}_{$tcfCPS->topps_card_id}_{$cpsSideFolder}",
                'version' => $latestVersion,
            );
        } else {
            echo "{$cpsId}: Ignored - Not found<br/>";
            continue;
        }
    }
}

if (count($newDataRequest['card_panel_sides'])) {
    $erqId = createExternalRequest(
        'CloudHybridCreateCPSVersionFolders',
        $newDataRequest,
        $User->username,
        null,
        null,
        1
    );

    echo "ERQ created: {$erqId}<br/>";
} else {
    echo "No card panel sides to queue<br/>";
}
