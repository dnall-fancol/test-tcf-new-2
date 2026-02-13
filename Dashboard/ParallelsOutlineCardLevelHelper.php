<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ParallelSubsetManager.php');
require_once('../includes/class.ParallelCardInspections.php');
require_once('../includes/class.ParallelCardInspectionRejectionReasonNotes.php');
require_once('../includes/class.ParallelCards.php');
require_once('../includes/class.Subsets.php');

if (isset($_REQUEST['load_card_level_table'])) {
    $parallelSubsetsClass = new ParallelSubsets();
    $parallel_subset = $parallelSubsetsClass->fetchById($_REQUEST['load_card_level_table']);
    echo $parallel_subset->build_outline_table();
}
else if (isset($_REQUEST['add_inspection'])) {
    $parallelCardInspectionsClass = new ParallelCardInspections();

    if (isset($_REQUEST['multi_process']) && !empty($_REQUEST['multi_process'])) {
        $inspections = json_decode($_REQUEST['add_inspection'], true);
    }
    else {
        $insp_ = json_decode($_REQUEST['add_inspection'], true);
        $inspections = array();
        if (strpos($insp_['parallel_card_number'], ',')) {
            $nums = array();
            foreach (explode(',', $insp_['parallel_card_number']) as $par_c_num) {
                $nums[] = trim($par_c_num);
            }
            foreach ($nums as $num) {
                $insp__ = $insp_;
                $insp__['parallel_card_number'] = $num;
                $inspections[] = $insp__;
            }
        }
        else {
            $inspections[] = $insp_;
        }
    }

    foreach ($inspections as $inspection_new) {
        $inspection_new_rejection_reasons_notes = $inspection_new['rejection_reasons_notes'];
        unset($inspection_new['rejection_reasons_notes']);

        $new_inspection_id = $parallelCardInspectionsClass->insert($inspection_new);
        if ($inspection_new_rejection_reasons_notes) {
            foreach ($inspection_new_rejection_reasons_notes as $new_rejection_reasons_note) {
                $new_rejection_reasons_note['note'] = mysql_real_escape_string($new_rejection_reasons_note['note']);
                mysql_query("INSERT INTO parallel_card_inspection_rejection_reason_notes
                SET
                    reason_id = {$new_rejection_reasons_note['reason_id']},
                    inspection_id = {$new_inspection_id},
                    user_id = {$new_rejection_reasons_note['user_id']},
                    note = '{$new_rejection_reasons_note['note']}'");
            }
        }
    }

    echo json_encode(ParallelSubsetManager::replace_subset_and_card_level_rows_update(
        $inspection_new['parallel_card_id']));
}
else if (isset($_REQUEST['edit_inspection'])) {
    $inspectionsClass = new ParallelCardInspections();
    $reasonsClass = new ParallelCardInspectionRejectionReasonNotes();
    $inspection = json_decode($_REQUEST['edit_inspection'], true);
    $db_inspection = $inspectionsClass->fetchById($inspection['id']);
    $db_inspection->user_id = $inspection['user_id'];
    $db_inspection->num_approved = $inspection['num_approved'];
    $db_inspection->parallel_card_number = $inspection['parallel_card_number'];
    $db_inspection->note = $inspection['note'];
    $db_inspection->inspected_by_group_id = $inspection['inspected_by_group_id'];
    $still_existing_reason_ids = array();
    foreach ($inspection['rejection_reasons_notes'] as $rejection_reason_note) {
        if (isset($rejection_reason_note['id']) && !empty($rejection_reason_note['id'])) {
            $db_reason_note = $reasonsClass->fetchById($rejection_reason_note['id']);
            $still_existing_reason_ids[$rejection_reason_note['id']] = true;
            $db_reason_note->user_id = $rejection_reason_note['user_id'];
            $db_reason_note->note = $rejection_reason_note['note'];
            $db_reason_note->reason_id = $rejection_reason_note['reason_id'];
            $db_reason_note->save();
        }
        else {
            $rejection_reason_note['inspection_id'] = $inspection['id'];
            if (isset($rejection_reason_note['id'])) unset($rejection_reason_note['id']);
            $new_reason_id = $reasonsClass->insert($rejection_reason_note);
            $still_existing_reason_ids[$new_reason_id] = true;
        }
    }
    $all_reason_notes_for_inspection = $reasonsClass->fetchByInspectionId($inspection['id']);
    foreach ($all_reason_notes_for_inspection as $reason_note) {
        if (!isset($still_existing_reason_ids[$reason_note['id']])) {
            $reason_note->delete();
        }
    }
    $db_inspection->save();

    echo json_encode(ParallelSubsetManager::replace_subset_and_card_level_rows_update(
        $db_inspection['parallel_card_id']));
}
else if (isset($_REQUEST['delete_inspection'])) {
    $inspectionsClass = new ParallelCardInspections();
    $inspection = $inspectionsClass->fetchById($_REQUEST['delete_inspection']);
    $parallel_card_id = $inspection->parallel_card_id;
    $inspection->delete();
    echo json_encode(ParallelSubsetManager::replace_subset_and_card_level_rows_update($parallel_card_id));
}
else if (isset($_REQUEST['view_inspection_history'])) {
    $parallelCardsClass = new ParallelCards();
    $parallel_card = $parallelCardsClass->fetchById($_REQUEST['view_inspection_history']);
    echo $parallel_card->build_inspection_history();
}
else if (isset($_REQUEST['edit_assembly_panel'])) {
    $parallelCardsClass = new ParallelCards();
    $parallel_card = $parallelCardsClass->fetchById($_REQUEST['parallel_card_id']);
    $parallel_card->assembly_panel_code = $_REQUEST['edit_assembly_panel'];
    $parallel_card->assembly_panel_code_update_by_user_id = $_REQUEST['user_id'];
    $parallel_card->save();
    $all_parallel_cards_for_card_id = $parallelCardsClass->fetchByCardId($parallel_card->card_id);
    foreach ($all_parallel_cards_for_card_id as $parallel_card_for_card_id) {
        if ($parallel_card->id != $parallel_card_for_card_id->id &&
            $parallel_card_for_card_id->assembly_panel_code != $parallel_card->assembly_panel_code) {
            $parallel_card_for_card_id->assembly_panel_code = $parallel_card->assembly_panel_code;
            $parallel_card_for_card_id->assembly_panel_code_update_by_user_id = $parallel_card->assembly_panel_code_update_by_user_id;
            $parallel_card_for_card_id->save();
        }
    }
    $project_code_res = mysql_query("
        SELECT pr.code
        FROM cards ca
        INNER JOIN subsets su ON ca.subset_id = su.id
        INNER JOIN components co ON su.component_id = co.id
        INNER JOIN projects pr ON co.project_id = pr.id
        WHERE ca.id = {$parallel_card->card_id}");
    $project_code_row = mysql_fetch_assoc($project_code_res);
    echo $parallel_card->build_outline_row($project_code_row['code']);
}
else if (isset($_REQUEST['check_assembly_panel_change_adverse_effect'])) {
    $parallelCardsClass = new ParallelCards();
    $parallel_card = $parallelCardsClass->fetchById($_REQUEST['parallel_card_id']);
    $to_be_updated = array();

    $all_parallel_cards_for_card_id = $parallelCardsClass->fetchByCardId($parallel_card->card_id);

    foreach ($all_parallel_cards_for_card_id as $parallel_card_for_card_id) {
        if ($parallel_card->id != $parallel_card_for_card_id->id) {
            $to_be_updated[] = $parallel_card_for_card_id->toArray();
        }
    }

    echo json_encode($to_be_updated);
}
else if (isset($_REQUEST['get_parallel_card_details'])) {
    $parallelCardsClass = new ParallelCards();
    $parallel_card = $parallelCardsClass->fetchById($_REQUEST['get_parallel_card_details']);
    echo json_encode($parallel_card->toArray());
}
else if (isset($_REQUEST['get_inspection_details'])) {
    $parallelCardInspectionsClass = new ParallelCardInspections();
    $inspection = $parallelCardInspectionsClass->fetchById($_REQUEST['get_inspection_details']);
    echo json_encode($inspection->toArray());
}
else if (isset($_REQUEST['load_card_level_rejection_report_table'])) {
    $subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($_REQUEST['load_card_level_rejection_report_table']);
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_subset_rejection_report();
}
else if (isset($_REQUEST['load_card_level_subset_overview_report_table'])) {
    $subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($_REQUEST['load_card_level_subset_overview_report_table']);
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_subset_overview_report();
}
else if (isset($_REQUEST['override_parallel_card_stats'])) {
    $parallelCardsClass = new ParallelCards();
    $stat_info = json_decode($_REQUEST['override_parallel_card_stats'], true);
    $parallel_card = $parallelCardsClass->fetchById($stat_info['parallel_card_id']);
    if ($stat_info['override_num_parallels'] === '') {
        $parallel_card->override_num_parallels = new Zend_Db_Expr('NULL');
    }
    else {
        $parallel_card->override_num_parallels = $stat_info['override_num_parallels'];
    }
    $parallel_card->save();
    echo json_encode(ParallelSubsetManager::replace_subset_and_card_level_rows_update($parallel_card));
}
else if (isset($_REQUEST['change_card_shipped_status'])) {
    $cardsClass = new Cards();
    $card = $cardsClass->fetchById($_REQUEST['change_card_shipped_status']);
    $card->parallels_shipped = $_REQUEST['new_card_shipped_status'];
    $card->parallels_shipped_by_user_id = $_REQUEST['user_id'];
    $card->parallels_shipped_dt = new Zend_Db_Expr('NOW()');
    $card->save();
}
else if (isset($_REQUEST['load_card_level_subset_ship_report'])) {
    $subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($_REQUEST['load_card_level_subset_ship_report']);
    $parallel_subset_manager = new ParallelSubsetManager($subset);
    echo $parallel_subset_manager->get_subset_ship_report();
}
else if (isset($_REQUEST['get_unapproved_parallel_card_numbers'])) {
    $parallelCardsClass = new ParallelCards();
    $parallel_card = $parallelCardsClass->fetchById($_REQUEST['get_unapproved_parallel_card_numbers']);
    echo json_encode($parallel_card->getUnapprovedCardNumberInspections());
}
else if (isset($_REQUEST['quickApproveParallelCardNumber'])) {
    $parallelCardsClass = new ParallelCards();
    $parallelCardInspectionsClass = new ParallelCardInspections();
    $parallel_card = $parallelCardsClass->fetchById($_REQUEST['parallel_card_id']);
    $parallelCardInspectionsClass->insert(array(
        'parallel_card_id' => $_REQUEST['parallel_card_id'],
        'parallel_card_number' => $_REQUEST['parallel_card_number'],
        'num_approved' => 1,
        'user_id' => $_REQUEST['user_id'],
        'note' => ''
    ));
    echo json_encode(ParallelSubsetManager::replace_subset_and_card_level_rows_update($_REQUEST['parallel_card_id']));
}
else if (isset($_REQUEST['project_topps_card_id_parallel_num_search'])) {
    $toppsCardId = $_REQUEST['topps_card_id'];
    $assembly = $_REQUEST['assembly'];
    $projectId = $_REQUEST['project_id'];
    $cardNumPrefix = $_REQUEST['card_num_prefix'];
    $cardNum = $_REQUEST['card_num'];

    if(!empty($toppsCardId)) {
        $topps_card_id_s = "AND ca.topps_card_id = '{$toppsCardId}'";
    } else {
        $topps_card_id_s = '';
    }

    if(!empty($assembly)) {
        $assembly_s = "AND CONCAT(pc.assembly_panel_code, pc.plate_number) = '{$assembly}'";
    } else {
        $assembly_s = '';
    }

    if(!empty($cardNumPrefix)) {
        $card_num_prefix_s = "AND ps.card_number_prefix = '{$cardNumPrefix}'";
        $prefix_card_num = $cardNumPrefix;
    } else {
        $card_num_prefix_s = '';
        $prefix_card_num = '%';
    }

    if(!empty($cardNum)) {
        $card_num_s = "AND cs.card_number LIKE '{$prefix_card_num}-{$cardNum}'";
    } else {
        $card_num_s = '';
        if(!empty($card_num_prefix_s)) {
            $card_num_s = "AND cs.card_number LIKE '{$cardNumPrefix}-%'";
        }
    }

    $res = mysql_query("SELECT
          ca.id card_id, ca.topps_card_id, cs.card_number,
          pc.override_num_parallels, pc.id parallel_card_id, pt.name parallel_type_name, ps.num_parallels,
          pc.assembly_panel_code, pc.plate_number
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN cards ca ON su.id = ca.subset_id
        INNER JOIN card_panels cp ON ca.id = cp.card_id
        INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
        INNER JOIN parallel_cards pc ON ca.id = pc.card_id AND pc.plate_number = cs.plate_number
        INNER JOIN parallel_subsets ps ON pc.parallel_subset_id = ps.id
        INNER JOIN parallel_types pt ON ps.parallel_type_id = pt.id
        WHERE
            pr.id = {$projectId}
            {$topps_card_id_s}
            {$assembly_s}
            {$card_num_prefix_s}
            {$card_num_s}
        GROUP BY pc.id");

    $arr = array();
    while ($row = mysql_fetch_assoc($res)) {
        $resCount = mysql_query("SELECT COUNT(*) cx
            FROM parallel_card_inspections pci
            WHERE pci.parallel_card_id = {$row['parallel_card_id']}
            GROUP BY pci.parallel_card_id");
        $rowCount = mysql_fetch_assoc($resCount);
        $row['num_inspections'] = $rowCount['cx'];
        $arr[] = $row;
    }
    echo json_encode($arr);
}
else if (isset($_REQUEST['override_parallel_cards_to_0_remove_inspections'])) {
    $parallelCardsClass = new ParallelCards();
    foreach ($_REQUEST['parallel_card_ids'] as $pcId) {
        if ($parallel_card = $parallelCardsClass->fetchById($pcId)) {
            $parallel_card->setNumRequired0AndDeleteInspections();
        }
    }
}
else if (isset($_REQUEST['quickDeleteInspections'])) {
    $inspectionsT = new ParallelCardInspections();
    $inspectionIds = $_REQUEST['quickDeleteInspections'];
    foreach ($inspectionIds as $inspectionId) {
        $insp = $inspectionsT->fetchById($inspectionId);
        if ($insp) {
            $insp->delete();
        }
    }
}