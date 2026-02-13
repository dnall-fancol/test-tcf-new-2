<?php
require_once('class.ParallelCards.php');

function ProcessParallelInspection($project_code, $panel, $parallel, $card_num_prefix, $card_num,
                                   $num_inspected, $num_rejected, $note, $user_id)
{
    $parallelCardsT = new ParallelCards();
    $parCardInspT = new ParallelCardInspections();

    $num_inspected = intval($num_inspected);
    $num_rejected = intval($num_rejected);
    $num_approved = $num_inspected - $num_rejected;

    $res = mysql_query("SELECT DISTINCT pc.id
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
        INNER JOIN parallel_types pt ON psu.parallel_type_id = pt.id
        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
        INNER JOIN card_panels cp ON pc.card_id = cp.card_id
        INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
        WHERE
            pr.code='{$project_code}'
            AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'
            AND pt.name = '{$parallel}'
            AND psu.card_number_prefix = '{$card_num_prefix}'
            AND cs.card_number = '{$card_num_prefix}-{$card_num}'");

    $row = mysql_fetch_assoc($res);

    if ($row && $parallelCard = $parallelCardsT->fetchById($row['id'])) {
        $serials_organized = $parallelCard->organizeSerialNumberStatuses();
        $new_inspections = array();

        if ($num_approved > 0) {
            for ($i = 1; $i <= $num_approved; $i++) {
                $taken_from_rejected = false;
                foreach ($serials_organized['rejected'] as $k => $v) {
                    $serial_number = $v['parallel_card_number'];
                    $new_inspections[] = array(
                        'user_id' => $user_id,
                        'parallel_card_id' => $parallelCard->id,
                        'parallel_card_number' => $serial_number,
                        'num_approved' => 1,
                        'note' => '',
                        'inspected_by_group_id' => 1,
                        'rejection_reasons_notes' => array()
                    );
                    unset($serials_organized['rejected'][$serial_number]);
                    $taken_from_rejected = true;
                    break;
                }
                if ($taken_from_rejected === false) {
                    foreach ($serials_organized['missing'] as $k => $v) {
                        $serial_number = $v['parallel_card_number'];
                        $new_inspections[] = array(
                            'user_id' => $user_id,
                            'parallel_card_id' => $parallelCard->id,
                            'parallel_card_number' => $serial_number,
                            'num_approved' => 1,
                            'note' => '',
                            'inspected_by_group_id' => 1,
                            'rejection_reasons_notes' => array()
                        );
                        unset($serials_organized['missing'][$serial_number]);
                        break;
                    }
                }
            }
        }

        if ($num_rejected > 0) {
            for ($i = 1; $i <= $num_rejected; $i++) {
                $taken_from_missing = false;
                foreach ($serials_organized['missing'] as $k => $v) {
                    $serial_number = $v['parallel_card_number'];
                    $new_inspections[] = array(
                        'user_id' => $user_id,
                        'parallel_card_id' => $parallelCard->id,
                        'parallel_card_number' => $serial_number,
                        'num_approved' => 0,
                        'note' => '',
                        'inspected_by_group_id' => 1,
                        'rejection_reasons_notes' => array($note)
                    );
                    unset($serials_organized['missing'][$serial_number]);
                    $taken_from_missing = true;
                    break;
                }
                if ($taken_from_missing === false) {
                    $taken_from_rejected = false;
                    foreach ($serials_organized['rejected'] as $k => $v) {
                        $serial_number = $v['parallel_card_number'];
                        $new_inspections[] = array(
                            'user_id' => $user_id,
                            'parallel_card_id' => $parallelCard->id,
                            'parallel_card_number' => $serial_number,
                            'num_approved' => 0,
                            'note' => '',
                            'inspected_by_group_id' => 1,
                            'rejection_reasons_notes' => array($note)
                        );
                        unset($serials_organized['rejected'][$serial_number]);
                        $taken_from_rejected = true;
                        break;
                    }
                    if ($taken_from_rejected === false) {
                        foreach ($serials_organized['approved'] as $k => $v) {
                            $serial_number = $v['parallel_card_number'];
                            $new_inspections[] = array(
                                'user_id' => $user_id,
                                'parallel_card_id' => $parallelCard->id,
                                'parallel_card_number' => $serial_number,
                                'num_approved' => 0,
                                'note' => '',
                                'inspected_by_group_id' => 1,
                                'rejection_reasons_notes' => array($note)
                            );
                            unset($serials_organized['approved'][$serial_number]);
                            break;
                        }
                    }
                }
            }
        }

        foreach ($new_inspections as $inspection_new) {
            $rej_reasons_notes = $inspection_new['rejection_reasons_notes'];
            unset($inspection_new['rejection_reasons_notes']);
            $new_inspection_id = $parCardInspT->insert($inspection_new);
            if ($rej_reasons_notes && is_array($rej_reasons_notes) && count($rej_reasons_notes)) {
                foreach ($rej_reasons_notes as $new_rejection_reasons_note) {
                    $new_rejection_reasons_note = mysql_real_escape_string($new_rejection_reasons_note);
                    mysql_query("INSERT INTO parallel_card_inspection_rejection_reason_notes
                    SET
                    reason_id = 15,
                    inspection_id = {$new_inspection_id},
                    user_id = {$user_id},
                    note = '{$new_rejection_reasons_note}'");
                }
            }
        }

        return true;
    }
    else {
        /*
         * IF THE PROVIDED INFORMATION DOES NOT MATCH A PARALLEL CARD IN CF, THEN WE WILL TRY TO FIND OUT WHY
         */
        $errors = array();

        $res_proj = mysql_query("SELECT id FROM projects WHERE code='{$project_code}'");

        if(mysql_num_rows($res_proj)) {
            $res_pc_code = mysql_query("SELECT DISTINCT pc.id
                FROM projects pr
                INNER JOIN components co ON pr.id = co.project_id
                INNER JOIN subsets su ON co.id = su.component_id
                INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
                INNER JOIN parallel_types pt ON psu.parallel_type_id = pt.id
                INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
                WHERE
                    pr.code='{$project_code}'
                    AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'");

            if(mysql_num_rows($res_pc_code)) {
                $res_parallel = mysql_query("SELECT DISTINCT pc.id
                    FROM projects pr
                    INNER JOIN components co ON pr.id = co.project_id
                    INNER JOIN subsets su ON co.id = su.component_id
                    INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
                    INNER JOIN parallel_types pt ON psu.parallel_type_id = pt.id
                    INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
                    INNER JOIN card_panels cp ON pc.card_id = cp.card_id
                    INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
                    WHERE
                        pr.code='{$project_code}'
                        AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'
                        AND pt.name = '{$parallel}'");

                if(mysql_num_rows($res_parallel)) {
                    $res_card_num_prefix = mysql_query("SELECT DISTINCT pc.id
                        FROM projects pr
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
                        INNER JOIN parallel_types pt ON psu.parallel_type_id = pt.id
                        INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
                        INNER JOIN card_panels cp ON pc.card_id = cp.card_id
                        INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
                        WHERE
                            pr.code='{$project_code}'
                            AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'
                            AND pt.name = '{$parallel}'
                            AND psu.card_number_prefix = '{$card_num_prefix}'");

                    if(mysql_num_rows($res_card_num_prefix)) {
                        $res_card_num = mysql_query("SELECT DISTINCT pc.id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN parallel_subsets psu ON su.id = psu.subset_id
                            INNER JOIN parallel_types pt ON psu.parallel_type_id = pt.id
                            INNER JOIN parallel_cards pc ON psu.id = pc.parallel_subset_id
                            INNER JOIN card_panels cp ON pc.card_id = cp.card_id
                            INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
                            WHERE
                                pr.code='{$project_code}'
                                AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$panel}'
                                AND pt.name = '{$parallel}'
                                AND psu.card_number_prefix = '{$card_num_prefix}'
                                AND cs.card_number = '{$card_num_prefix}-{$card_num}'");

                        if(!mysql_num_rows($res_card_num)) {
                            $errors[] = 'Card num not found for project, panel, parallel & prefix.';
                        }
                    }
                    else {
                        $errors[] = 'Card num prefix not found on subset for project, panel & parallel.';
                    }
                }
                else {
                    $errors[] = 'Parallel not found for project & panel.';
                }
            }
            else {
                $errors[] = 'Panel not found for project.';
            }
        }
        else {
            $errors[] = 'Project not found.';
        }

        return $errors;
    }
}
