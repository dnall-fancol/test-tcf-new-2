<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../includes/class.ToppsDailyScheduleColumns.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.DashCronAPI.php');

$toppsDailyScheduleRowsClass = new ToppsDailyScheduleRows();

if (isset($_REQUEST['star_row'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['star_row']);
    $row->is_starred = 1;
    $row->starred_by_user_id = $_REQUEST['starred_by_user_id'];
    $row->save();
    echo $row->generate_html();
} else if (isset($_REQUEST['add_imposition_row'])) {
    $row_a = json_decode($_REQUEST['add_imposition_row'], true);
    $userNotes = $row_a['user_notes'];
    unset($row_a['user_notes']);
    $res = array('error' => false, 'message' => '');

    try {
        $existingRow = $toppsDailyScheduleRowsClass->fetchByGroup($row_a['project_id'], null, null, $row_a['imposition_name'], null);
        if ($existingRow) {
            throw new Exception("This row already exists. Make sure it is not hidden.");
        }

        $new_row_id = $toppsDailyScheduleRowsClass->insert($row_a);
        $row = $toppsDailyScheduleRowsClass->fetchById($new_row_id);
        $tdsCellPartsUser = new ToppsDailyScheduleCellPartsUser();
        $tdsColumnsClass = new ToppsDailyScheduleColumns();
        $updater = new ToppsDailyScheduleRowUpdater($row_a['project_id'], null, null, $row_a['imposition_name']);
        foreach ($userNotes as $userNote) {
            if (!empty($userNote['value'])) {
                $note = array();
                $column = $tdsColumnsClass->fetchByName($userNote['column_name']);
                $cell = $row->get_cell_by_column($column);

                if ($cell) {
                    $note['cell_id'] = $cell->id;
                    $note['is_system'] = 0;
                    $note['is_user'] = 1;
                    $note['created_by_user_id'] = $userNote['created_by_user_id'];
                    $note['value'] = $userNote['value'];
                    $note['raw_value'] = $userNote['value'];

                    $tdsCellPartsUser->insert($note);
                } else {
                    throw new Exception("Unable to find cell for user note. {$userNote['column_name']} - {$userNote['value']}");
                }
            }
        }
    } catch (Exception $e) {
        $res['error'] = true;
        $res['message'] = 'There was an error adding the imposition row. ' . $e->getMessage();
    }

    echo json_encode($res);
    exit();
} else if (isset($_REQUEST['set_project_code_cells_background_color'])) {
    $tdsRowsClass = new ToppsDailyScheduleRows();
    $row = $tdsRowsClass->fetchById($_REQUEST['set_project_code_cells_background_color']);
    $props = array(
        'background_color_user_assigned' => $_REQUEST['background_color_user_assigned'],
        'text_color_user_assigned' => $_REQUEST['text_color_user_assigned']
    );
    $tdsColumnsClass = new ToppsDailyScheduleColumns();
    $column = $tdsColumnsClass->fetchByName('project_code');
    $column->setCellPropertiesByProject($row->project_id, $props);
} else if (isset($_REQUEST['set_background_color'])) {
    $tdsCellsClass = new ToppsDailyScheduleCells();
    $cell = $tdsCellsClass->fetchById($_REQUEST['set_background_color']);
    $cell->setBackgroundColorUserAssigned($_REQUEST['background_color_user_assigned'], true);
} else if (isset($_REQUEST['remove_background_color'])) {
    $tdsCellsClass = new ToppsDailyScheduleCells();
    $cell = $tdsCellsClass->fetchById($_REQUEST['remove_background_color']);
    $cell->setBackgroundColorUserAssigned('', true);
} else if (isset($_REQUEST['forceShowAfterImpo'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['forceShowAfterImpo']);

    if ($row) {
        if ($row->force_front_back_impo_unset) {
            $row->force_front_back_impo_unset = 0;

            if ($row->board) {
                DashCronAPI::create_refresh_queue_entry_by_board($row->project_id, $row->board, 230, false);
            } else if ($row->subset_id) {
                DashCronAPI::create_refresh_queue_entry_by_subset($row->subset_id, false, 230, false, false);
            }
        } else {
            $row->front_back_impo_complete = 0;
            $row->force_front_back_impo_unset = 1;
        }

        $row->save();
    }
} else if (isset($_REQUEST['manuallyHideRow'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['manuallyHideRow']);
    $row->manuallyHide($_REQUEST['userId']);
} else if (isset($_REQUEST['hideAllProjectRows'])) {
    $projectRows = $toppsDailyScheduleRowsClass->fetchByProjectId($_REQUEST['hideAllProjectRows'], null, 0);
    foreach ($projectRows as $row) {
        $row->manuallyHide($_REQUEST['userId']);
    }
} else if (isset($_REQUEST['manuallyUnhideHideRow'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['manuallyUnhideHideRow']);
    $row->manually_hidden = 0;
    $row->manually_hidden_by = $_REQUEST['userId'];
    $row->save();
} else if (isset($_REQUEST['getRowDisplay'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['getRowDisplay']);
    echo $row->generate_html();
} else if (isset($_REQUEST['linkRowToImposition'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['linkRowToImposition']);
    $row->imposition_id = intval($_REQUEST['imposition_id']);
    $row->save();
    $updater = new ToppsDailyScheduleRowUpdater($row['project_id'], null, $row['imposition_id'], $row['imposition_name']);
    echo $row->generate_html();
} else if (isset($_REQUEST['unlinkRowToImposition'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['unlinkRowToImposition']);
    $row->imposition_id = 0;
    $row->save();
    $updater = new ToppsDailyScheduleRowUpdater($row['project_id'], null, null, $row['imposition_name']);
    echo $row->generate_html();
} else if (isset($_REQUEST['getPossibleImpositionLinksForRow'])) {
    require_once('../includes/class.Impositions.php');
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['getPossibleImpositionLinksForRow']);
    $projectImpos = Imposition::get_by_project($row->project_id);
    $possibleImpositions = array();
    foreach ($projectImpos as $projectImpo) {
        $impoAlreadyLinked = $toppsDailyScheduleRowsClass->fetchByImpositionId($projectImpo->imposition_id);
        if (!$impoAlreadyLinked) {
            $possibleImpositions[] = $projectImpo;
        }
    }
    echo json_encode($possibleImpositions);
} else if (isset($_REQUEST['manually_green_row'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['manually_green_row']);
    $tdsColumnsClass = new ToppsDailyScheduleColumns();
    $column = $tdsColumnsClass->fetchByName('group_name');
    if ($row->manually_greened_by) {
        $row->manually_greened_by = 0;
        $tdsCellsClass = new ToppsDailyScheduleCells();
        $tdsCell = $tdsCellsClass->fetchByRowIdAndColumnId($row->id, $column->id);
        $tdsCell->hideUserNotesMatchesPos("Manually set green");
    } else {
        $row->manually_greened_by = $_REQUEST['userId'];
        $row->insertNoteForColumn($column, 'Manually set green', $_REQUEST['userId']);
    }
    $row->save();
    echo $row->generate_html();
} else if (isset($_REQUEST['override_card_type_no_back_has_back'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['override_card_type_no_back_has_back']);
    $row->override_card_type_no_back = 1;
    $row->override_card_type_no_back_by = $_REQUEST['userId'];
    $row->save();
    $updater = new ToppsDailyScheduleRowUpdater($row['project_id'], $row['subset_id'], $row['imposition_id'], $row['imposition_name'], $row['board']);
    $row->refresh();
    echo $row->generate_html();
} else if (isset($_REQUEST['refresh_row'])) {
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['refresh_row']);
    $updater = new ToppsDailyScheduleRowUpdater($row['project_id'], $row["subset_id"], $row['imposition_id'], $row['imposition_name'], $row['board']);
}