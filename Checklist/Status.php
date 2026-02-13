<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../api/CfApiAuth.php');
require_once('../api/CfApiResponse.php');

$response = new CfApiResponse();
CfApiAuth::validateKey('cpsstatus', $response);

$projectCode = null;
$project = null;

if (!empty($_GET['projectCode'])) {
    $projectCode = $_GET['projectCode'];
}

if ($projectCode) {
    $projectsT = new Projects();
    $project = $projectsT->fetchByCode($projectCode);
}

if (!$project) {
    $response->withErrors(
        "Project not found for {$projectCode}",
        null,
        '400'
    );
}

$sides = array('F', 'B');
$rows = array();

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
                                    sp.composition_not_required_back,
                                    sp.composition_not_required_front,
                                    null AS do_not_proof_side_id,
                                    (select sssps.card_object from subset_status_summary_panel_side sssps where sssps.card_panel_id = cp.id and sssps.card_panel_side = 'F') as front_card_object,
                                    (select sssps.card_object from subset_status_summary_panel_side sssps where sssps.card_panel_id = cp.id and sssps.card_panel_side = 'B') as back_card_object
                                FROM card_panels cp
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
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

        if (!isset($rows[$cpsK])) {
            $isApproved = null;
            $sideLong = ($cardPanelSide[0] === 'B') ? 'back' : 'front';

            if (!empty($rowCPS["{$sideLong}_card_object"])) {
                $co = json_decode($rowCPS["{$sideLong}_card_object"], true);

                if ($co && !empty($co['status'])) {
                    $isApproved = ($co['status'] === 'Approved');
                }
            }

            if ($isApproved === null) {
                $rowCPS['card_panel_side'] = $cardPanelSide;
                $tcfCPS = new CardPanelSide($rowCPS, true, false, false);
                $isApproved = ($tcfCPS->status === 'A');
            }

            $cloudflowSide = ($cardPanelSide === 'B') ? 'BK' : 'FR';
            $panelCodeInUrl = ($rowCPS['card_panel_code'] === 'A' && $rowCPS['card_type_name'] === 'Normal') ? '' : $rowCPS['card_panel_code'];

            $rows[$cpsK] = array(
                'project_code' => $rowCPS['project_code'],
                'topps_card_id' => $rowCPS['topps_card_id'],
                'panel_code' => $rowCPS['card_panel_code'],
                'panel_side' => $cardPanelSide,
                'approved' => $isApproved,
                'hybrid_asset_name' => "{$rowCPS['project_code']}_{$rowCPS['topps_card_id']}{$panelCodeInUrl}_{$cloudflowSide}.pdf"
            );
        }
    }
}

$response->success($rows);
