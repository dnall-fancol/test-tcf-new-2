<?php

require_once('../includes/config.inc.php');
require_once '../includes/class.Projects.php';
require_once '../Dashboard/class.CardImagesNoZ.php';
require_once '../ProofReviewCenter/class.CardPanelSide.php';

if (empty($_GET['projectCode'])) {
    die('No projectCode provided.');
}

$projectCode = trim($_GET['projectCode']);
$projectsT = new Projects();
$project = $projectsT->fetchByCode($projectCode);

if (!$project) {
    die('No project found for project code: ' . $projectCode);
}

$resCards = mysql_query("SELECT
       ca.topps_card_id,
       sp.panel_code,
       su.name AS subset_name,
       su.id AS subset_id,
       GROUP_CONCAT(distinct cs.first_name SEPARATOR ' / ') AS first_name,
       GROUP_CONCAT(distinct cs.last_name SEPARATOR ' / ') AS last_name,
       GROUP_CONCAT(distinct cs.team SEPARATOR ' / ') AS team,
       cp.id AS card_panel_id,
       cp.board,
       group_concat(distinct trim(concat(ci.image_name, ' ', ci.pickup_image)) separator ' ')  as card_image_names_to_search
    FROM projects pr
    INNER JOIN components co ON pr.id = co.project_id
    INNER JOIN subsets su ON co.id = su.component_id
    INNER JOIN cards ca ON su.id = ca.subset_id
    INNER JOIN card_panels cp ON ca.id = cp.card_id
    INNER JOIN subset_panels sp on cp.subset_panel_id = sp.id
    INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
    LEFT JOIN card_images ci ON ci.card_panel_id = cp.id
    WHERE
        ca.active
        AND pr.code = '{$project->code}'
    GROUP BY cp.id");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=activeCardsInProject.csv');

$output = fopen('php://output', 'w');

$imageColumnNames = array(
    'Image Status',
    'Last Retouch',
    'Source Subset',
    'Source Image Name',
    'Source Image Status',
    'Source CP Status',
);

$columns = array(
    'Card ID',
    'Panel',
    'Side',
    'First Name',
    'Last Name',
    'Team',
    'Subset',
    'Board',
    'CPS Status',
);

for ($i = 1; $i <= 9; $i++) {
    foreach ($imageColumnNames as $imageColumnName) {
        $columns[] = $imageColumnName . ' ' . $i;
    }
}

fputcsv($output, $columns);

if (mysql_num_rows($resCards) > 0) {
    $allImageNames = array();

    while ($rowCard = mysql_fetch_assoc($resCards)) {
        $imagesNamesForCard = explode(' ', $rowCard['card_image_names_to_search']);

        foreach ($imagesNamesForCard as $imageNameForCard) {
            $imageNameForCard = trim($imageNameForCard);

            if ($imageNameForCard && !in_array($imageNameForCard, $allImageNames, true)) {
                $allImageNames[] = $imageNameForCard;
            }
        }
    }

    if (count($allImageNames)) {
        $cipGather = new CumulusCIPImageInfoGatherer($allImageNames);
        $cipGather->search();
    }

    mysql_data_seek($resCards, 0);
}

while ($rowCard = mysql_fetch_assoc($resCards)) {
    foreach (array('B', 'F') as $side) {
        $cpsCacheRes = mysql_query("SELECT card_object
                            FROM subset_status_summary_panel_side
                            WHERE
                                card_panel_id={$rowCard['card_panel_id']}
                                AND card_panel_side='{$side}'");

        $cpsCacheRow = mysql_fetch_assoc($cpsCacheRes);
        $status = null;

        if ($cpsCacheRow) {
            $cpsCardObj = json_decode($cpsCacheRow['card_object'], true);

            if (!empty($cpsCardObj) && isset($cpsCardObj['status'])) {
                $status = $cpsCardObj['status'];
            }
        }

        if ($status === null) {
            $cps = CardPanelSide::get_card_panel_side($rowCard['card_panel_id'], $side);
            $status = $cps->status;
        }

        $images = CardImagesNoZ::getImageStatusDisplayCardPanelSide($rowCard['card_panel_id'], $side);
        $imagesReport = array();

        while ($image_ = mysql_fetch_assoc($images)) {
            $image = new CardImagesNoZ($image_);
            $image->build_dependent($project->code);
            $image->get_cropster_status();
            $image->check_if_staged();

            $imageStatusDesc = $image->get_received_status_and_date();
            $imageSourceSubset = $image->get_source_subset_name();

            if ($image->is_staged) {
                $imageStatusDesc .= " Staged";
            }

            if ($image->getIsTPIA()) {
                $imageStatusDesc .= " (TPIA)";
            }

            $sourceCPStatus = $image->source_production_status;
            if (stripos($sourceCPStatus, 'Inactive') !== false) {
                $sourceCPStatus = 'Inactive';
            } else if (stripos($sourceCPStatus, 'DNC') !== false) {
                $sourceCPStatus = 'DNC';
            }

            $imagesReport[] = array(
                'status' => $imageStatusDesc,
                'lastRetouch' => $image->last_retouching_date_str,
                'sourceSubset' => $imageSourceSubset,
                'sourceImage' => $image->pickup_image,
                'sourceStatus' => CardImagesNoZ::getReportSourceImageStatus($image),
                'sourceCPStatus' => $sourceCPStatus . ' ' . $image->get_source_cps_return_date(),
            );
        }

        $sideOutput = array(
            $rowCard['topps_card_id'],
            $rowCard['panel_code'],
            $side,
            $rowCard['first_name'],
            $rowCard['last_name'],
            $rowCard['team'],
            $rowCard['subset_name'],
            ($rowCard['board']) ? $rowCard['board'] : '',
            $status,
        );

        foreach ($imagesReport as $imageReportData) {
            foreach ($imageReportData as $imageReportDataV) {
                $sideOutput[] = $imageReportDataV;
            }
        }

        fputcsv($output, $sideOutput);
    }
}
