<?php

require_once('_validateSearchAssign.php');

$project = $form->getProject();

$searchVal = trim($_POST['searchVal']);

if (empty($searchVal)) {
    formAPIError("No search value provided.");
}

$searchVSplit = explode(' ', $searchVal);
$tcidSql = '';
$panelSql = '';
$side = null;
$tcidSpcific = false;
$panelSpecific = false;
$sideSpecific = false;

if (count($searchVSplit)) {
    $tcidV = trim($searchVSplit[0]);

    if ($tcidV) {
        if (strlen($tcidV) > 4) {
            $tcidV = substr($tcidV, 0, 4);
        }

        if (strlen($tcidV) === 4) {
            $tcidSql = " AND ca.topps_card_id = '" . mysql_real_escape_string($tcidV) . "' ";
            $tcidSpcific = true;
        } else if (strlen($tcidV) < 4) {
            $tcidSql = " AND ca.topps_card_id LIKE '" . mysql_real_escape_string($tcidV) . "%' ";
        }
    }

    if (isset($searchVSplit[1])) {
        $panelV = trim($searchVSplit[1]);

        if ($panelV) {
            if (strlen($panelV)) {
                $panelSql = " AND sup.panel_code = '" . mysql_real_escape_string($panelV[0]) . "' ";
                $panelSpecific = true;
            }
        }
    }

    if (isset($searchVSplit[2])) {
        $sideV = strtoupper(trim($searchVSplit[2]));

        if ($sideV) {
            if (strlen($sideV)) {
                if ($sideV[0] === 'F') {
                    $side = 'F';
                    $sideSpecific = true;
                } else if ($sideV[0] === 'B') {
                    $side = 'B';
                    $sideSpecific = true;
                }
            }
        }
    }
}

$res = mysql_query("SELECT cap.id AS card_panel_id, 
            sup.panel_code, 
            ca.topps_card_id, 
            su.name AS subset_name,
            sup.composition_not_required_front AS composition_not_required_F,
            sup.composition_not_required_back AS composition_not_required_B
    FROM projects pr
    INNER JOIN components co ON pr.id = co.project_id
    INNER JOIN subsets su ON co.id = su.component_id AND su.name NOT LIKE 'zzz%'
    INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
    INNER JOIN card_panels cap ON ca.id = cap.card_id
    INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
WHERE
    pr.id = {$project->id}
    {$tcidSql}
    {$panelSql}
ORDER BY ca.topps_card_id, sup.panel_code
LIMIT 10
");

$results = array();

while ($row = mysql_fetch_assoc($res)) {
    if ($side) {
        if (!$row['composition_not_required_' . $side]) {
            $results[] = array_merge($row, array('card_panel_side' => $side));
        }
    } else {
        if (!$row['composition_not_required_F']) {
            $results[] = array_merge($row, array('card_panel_side' => 'F'));
        }

        if (!$row['composition_not_required_B']) {
            $results[] = array_merge($row, array('card_panel_side' => 'B'));
        }
    }
}

if (count($results) === 1
    && $tcidSpcific
    && $panelSpecific
    && $sideSpecific) {
    $formCardsT = new FormCards();
    $cardPanelsT = new CardPanels();
    $cardPanel = $cardPanelsT->fetchById($results[0]['card_panel_id']);

    $formCard = $formCardsT->assignCPSToFormCard(
        $form->id,
        $position,
        $cardPanel,
        $side,
        $_SESSION['Login']['UserID']
    );

    $slot = new FormGridSlot($position, $formCard);

    echo json_encode(array(
        'error' => false,
        'slot' => $slot->toGrid(),
        'results' => $results,
    ));

    exit();
}

echo json_encode(array(
    'error' => false,
    'results' => $results,
));
