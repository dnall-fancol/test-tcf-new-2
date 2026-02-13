<?php
require_once('../login/loginChecker.php');

require_once '../includes/class.SubsetAutoTypes.php';
require_once '../includes/class.SubsetRelics.php';

$subsetRelicsT = new SubsetRelics();
$subsetAutoTypesT = new SubsetAutoTypes();

$subset_auto_types_map = array();
foreach ($subsetAutoTypesT->fetchAll() as $sub_auto_type) {
    $subset_auto_types_map[$sub_auto_type['id']] = $sub_auto_type['name'];
}

$auto_csv_name = 'misc-files/AUTOForecast_' . date('Y-m-d') . '_' . strtotime('now') . '.csv';
$relic_csv_name = 'misc-files/RELICForecast_' . date('Y-m-d') . '_' . strtotime('now') . '.csv';
$auto_csv = fopen($auto_csv_name, 'w');
$relic_csv = fopen($relic_csv_name, 'w');

$query = trim("
    SELECT
        pr.code project_code,
        ca.topps_card_id,
        prcat.name project_category_name,
        TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) subject_player_name,
        su.subset_auto_type_id,
        cs.team subject_team,
        cs.alternate,
        cs.quantity_1,
        cs.quantity_2,
        cs.quantity_3,
        cs.quantity_4,
        cs.quantity_5,
        cs.quantity_6,
        cs.quantity_7,
        cs.quantity_8,
        cs.quantity_9,
        cs.quantity_10,
        cs.quantity_11,
        cs.quantity_12,
        cs.quantity_13,
        cs.quantity_14,
        cs.quantity_15,
        cs.quantity_16,
        cs.quantity_17,
        cs.quantity_18,
        cs.quantity_19,
        cs.quantity_20,
        cs.alternate_quantity_1,
        cs.alternate_quantity_2,
        cs.alternate_quantity_3,
        cs.alternate_quantity_4,
        cs.alternate_quantity_5,
        cs.alternate_quantity_6,
        cs.alternate_quantity_7,
        cs.alternate_quantity_8,
        cs.alternate_quantity_9,
        cs.alternate_quantity_10,
        su.relics_per_subject,
        sut.name subset_type_name,
        su.name subset_name,
        su.id subset_id,
        sut.is_auto,
        sut.is_relic
    FROM projects pr
    INNER JOIN project_categories prcat ON pr.project_category_id = prcat.id
    INNER JOIN components co ON pr.id = co.project_id
    INNER JOIN subsets su ON co.id = su.component_id
    INNER JOIN subset_types sut ON su.subset_type_id = sut.id
    INNER JOIN cards ca ON su.id = ca.subset_id
    INNER JOIN card_panels cp ON ca.id = cp.card_id
    INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
    WHERE
        (sut.is_auto = 1 OR sut.is_relic = 1)
        AND ca.active
    ORDER BY pr.code, ca.topps_card_id
");

$res = mysql_query($query);

function add_row_to_sheet($sheet, $project_code, $card_id, $category, $card_type, $subset, $player_name, $team, $auto_rel_type,
                          $relic_width, $relic_length, $quantity, $is_alt_quantity = '')
{
    $map = array(
        $project_code, $card_id, $category, $card_type, $subset, $player_name,
        $team, $auto_rel_type, $relic_width, $relic_length, $quantity, $is_alt_quantity
    );

    fputcsv($sheet, $map);
}

foreach(array($auto_csv, $relic_csv) as $csv_type) {
    add_row_to_sheet($csv_type, 'PROJECT', 'CARD ID', 'CATEGORY', 'CARD TYPE',
        'SUBSET', 'PLAYER NAME', 'TEAM', 'ATO/REL TYPE', 'RELIC WIDTH', 'RELIC LENGTH',
        'QUANTITY', 'IS ALT QUANTITY');
}

while ($row = mysql_fetch_assoc($res)) {
    $quantities_sum = 0;
    for ($i = 1; $i < 21; $i++) {
	    if($row['quantity_' . $i]) {
		    $quantities_sum += $row['quantity_' . $i];
	    }
    }

    if ($row['is_auto'] && $row['is_relic']) {
        $card_type = 'Auto Relic';
    }
    else if ($row['is_relic']) {
        $card_type = 'Relic';
    }
    else {
        $card_type = 'Auto';
    }

    if ($row['is_auto']) {
        if (isset($subset_auto_types_map[$row['subset_auto_type_id']])) {
            $auto_type_name = $subset_auto_types_map[$row['subset_auto_type_id']];
        }
        else {
            $auto_type_name = '';
        }

        if(empty($row['alternate'])) {
            add_row_to_sheet($auto_csv, $row['project_code'], $row['topps_card_id'], $row['project_category_name'], $card_type,
                $row['subset_name'], $row['subject_player_name'], $row['subject_team'], $auto_type_name, '', '',
                $quantities_sum);
        }
    }

    if ($row['is_relic']) {
        $alternate_quantities_sum = 0;
        for ($i = 1; $i < 11; $i++) {
	        if($row['alternate_quantity_' . $i]) {
		        $alternate_quantities_sum += $row['alternate_quantity_' . $i];
	        }
        }

        foreach ($subsetRelicsT->fetchBySubsetId($row['subset_id'], 1) as $subset_relic) {
            $relic_type_name = $subset_relic->getRelicType()->name;

            $quantity = $row['relics_per_subject'] * $quantities_sum;

            if(empty($row['alternate'])) {
                add_row_to_sheet($relic_csv, $row['project_code'], $row['topps_card_id'], $row['project_category_name'], $card_type,
                    $row['subset_name'], $row['subject_player_name'], $row['subject_team'], $relic_type_name,
                    $subset_relic->relic_width, $subset_relic->relic_height, $quantity);
            }

            if($alternate_quantities_sum) {
                $quantity = $row['relics_per_subject'] * $alternate_quantities_sum;

                add_row_to_sheet($relic_csv, $row['project_code'], $row['topps_card_id'], $row['project_category_name'], $card_type,
                    $row['subset_name'], $row['subject_player_name'], $row['subject_team'], $relic_type_name,
                    $subset_relic->relic_width, $subset_relic->relic_height, $quantity, 'ALT');
            }
        }
    }
}

fclose($auto_csv);
fclose($relic_csv);

echo "<a target='_blank' href='{$auto_csv_name}'>AUTO CSV</a>";
echo "<br/>";
echo "<a target='_blank' href='{$relic_csv_name}'>RELIC CSV</a>";
