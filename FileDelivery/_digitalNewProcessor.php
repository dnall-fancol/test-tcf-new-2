<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/function.createExternalRequest.php');

if (empty($_POST['project'])) {
    throw new Exception("Project not set.");
}

$projectCode = trim($_POST['project']);
$projectsT = new Projects();
$project = $projectsT->fetchByCode($projectCode);

if (!$project) {
    throw new Exception("Project not found.");
}

ini_set("max_execution_time", "1000");
set_time_limit(1000);
ini_set("memory_limit", "1G");

$sides = array('F', 'B');
$files = array();

$resCPS = mysql_query("SELECT
                                    cp.id AS card_panel_id,
                                    cp.board,
                                    cp.common AS card_panel_common,
                                    cp.orientation,
                                    sp.panel_code AS card_panel_code,
                                    sp.id AS subset_panel_id,
                                    ca.id AS card_id,
                                    ca.topps_card_id,
                                    ca.active AS card_active,
                                    ca.common AS card_common,
                                    su.name AS subset_name,
                                    su.id AS subset_id,
                                    su.proof_by_board,
                                    su.rampage_name,
                                    pr.id AS project_id,
                                    pr.code AS project_code,
                                    co.id AS component_id,
                                    ct.back_required AS card_type_back_required,
                                    ct.front_required AS card_type_front_required,
                                    ct.name AS card_type_name,
                                    co.name AS component_name,
                                    sp.composition_not_required_back,
                                    sp.composition_not_required_front,
                                    null AS do_not_proof_side_id
                                FROM card_panels cp
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id and ca.active = 1
                                INNER JOIN subsets su ON ca.subset_id = su.id
                                INNER JOIN components co ON su.component_id = co.id
                                INNER JOIN projects pr ON co.project_id = pr.id
                                LEFT JOIN card_types ct ON su.card_type = ct.id
                                WHERE
                                    pr.id={$project->id}
                                ");

while ($rowCPS = mysql_fetch_assoc($resCPS)) {
    foreach ($sides as $cardPanelSide) {
        if ($cardPanelSide === 'B' && (!$rowCPS['card_type_back_required'] || $rowCPS['composition_not_required_back'])) {
            continue;
        }

        if ($cardPanelSide === 'F' && (!$rowCPS['card_type_front_required'] || $rowCPS['composition_not_required_front'])) {
            continue;
        }

        $cpsK = "{$rowCPS['topps_card_id']}_{$rowCPS['card_panel_code']}_{$cardPanelSide}";

        if (!isset($files[$cpsK])) {
            $rowCPS['card_panel_side'] = $cardPanelSide;
            $tcfCPS = new CardPanelSide($rowCPS, true, false, false);

            if ($tcfCPS->status === 'A') {
                $files[$cpsK] = array(
                    'project_code' => $rowCPS['project_code'],
                    'topps_card_id' => $rowCPS['topps_card_id'],
                    'card_panel_code' => $rowCPS['card_panel_code'],
                    'card_panel_side' => $cardPanelSide,
                    'rampage_name' => $rowCPS['rampage_name'],
                    'subset_name' => $rowCPS['subset_name'],
                    'hide_panel_code' => $rowCPS['card_panel_code'] === 'A' && $rowCPS['card_type_name'] === 'Normal',
                );
            }
        }
    }
}

if (!count($files)) {
    die("No approved CPSs found for {$project->code}");
}

$newDataRequest = array(
    'files' => array_values($files),
    'project_code' => $project->code,
    'cf' => array(
        'notifications' => array('emails' => array(
            array('email' => $User->email, 'name' => $User->getFullName()),
        )),
    ),
);

$erqId = createExternalRequest(
    'CloudHybridApprovedCPSDeliveryDL',
    $newDataRequest,
    $User->username,
    null,
    "fildldig_{$project->code}",
    1
);

header('Location: digital.php');
exit();
