<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsDailyScheduleColumns.php');
require_once('../includes/class.ToppsDailyScheduleCells.php');
require_once('../includes/class.ToppsDailyScheduleCellPartsUser.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../includes/class.Subsets.php');

$toppsDailyScheduleCellPartsUser = new ToppsDailyScheduleCellPartsUser();
$toppsDailyScheduleRowsClass = new ToppsDailyScheduleRows();

if (isset($_REQUEST['submit_note'])) {
    $note = json_decode($_REQUEST['submit_note'], true);
    $note['raw_value'] = $note['value'];
    $new_note_id = $toppsDailyScheduleCellPartsUser->insert($note);
    $tdsCellsClass = new ToppsDailyScheduleCells();
    $tdsColumnsClass = new ToppsDailyScheduleColumns();
    $cell = $tdsCellsClass->fetchById($note['cell_id']);
    $column = $cell->get_column();
    $rowId = $cell->row_id;

    if (isset($_REQUEST['row_id'])) {
        $rowId = $_REQUEST['row_id'];
    }

    if ($column->name === 'date_entered_front' || $column->name === 'date_entered_back') {
        $dt_pt_first_ent_col = $tdsColumnsClass->fetchByName('date_pt_first_entered');
        $pt_fist_ent_cell = $tdsCellsClass->fetchByRowIdAndColumnId($rowId, $dt_pt_first_ent_col->id);
        $pt_first_ent_parts = $pt_fist_ent_cell->get_cell_parts();
        $num_usable_cell_parts = 0;
        $last_usable_cell_part_system = null;
        foreach ($pt_first_ent_parts as $pt_first_ent_part) {
            if (!empty($pt_first_ent_part->value)) {
                $num_usable_cell_parts++;
                if ($pt_first_ent_part->is_system) {
                    $last_usable_cell_part_system = $pt_first_ent_part->id;
                }
            }
        }
        if ($num_usable_cell_parts === 0) {
            if ($last_usable_cell_part_system) $note['cell_part_related_id'] = $last_usable_cell_part_system;
            else $note['cell_part_related_id'] = 0;
            $note['cell_id'] = $pt_fist_ent_cell->id;
            $toppsDailyScheduleCellPartsUser->insert($note);
        }
    }
    if ($column->hide_previous_user_notes_on_insert) {
        $note['id'] = $new_note_id;
        $toppsDailyScheduleCellPartsUser->hide_previous_user_notes($cell, $note);
    }
    if (isset($_REQUEST['hex_color_user_assigned_bg']) && !empty($_REQUEST['hex_color_user_assigned_bg'])) {
        $cell->setBackgroundColorUserAssigned($_REQUEST['hex_color_user_assigned_bg'], true);
    }
    $cell->hideCSRActionRequiredNotes();
    $row = $toppsDailyScheduleRowsClass->fetchById($rowId);
    $row->update_last_updated_column();
    if ($column->name === 'priority') {
        $row->priority = $note['raw_value'];
        $row->priority_updated = new Zend_Db_Expr('NOW()');
        $row->save();
        $tdsRowUpdater = new ToppsDailyScheduleRowUpdater($row->project_id, $row->subset_id,
            $row->imposition_id, $row->imposition_name, $row->board);
        $row->refresh();
    }
    echo $row->generate_html();
} else if (isset($_REQUEST['edit_note'])) {
    $noteArr = $_REQUEST['edit_note'];
    $editNote = $toppsDailyScheduleCellPartsUser->fetchById($noteArr['id']);
    if ($editNote) {
        $editNote->setFromArray($noteArr);
        $editNote->save();
    }
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['row_id']);
    $row->update_last_updated_column();
    echo $row->generate_html();
} else if (isset($_REQUEST['hide_note'])) {
    $toppsDailyScheduleCellParts = new ToppsDailyScheduleCellParts();
    $note = $toppsDailyScheduleCellParts->fetchById($_REQUEST['hide_note']);
    $note->is_hidden = 1;
    $note->hidden_by_user_id = $_REQUEST['hidden_by_user_id'];
    $note->save();
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['row_id']);
    echo $row->generate_html();
} else if (isset($_REQUEST['unhide_note'])) {
    $toppsDailyScheduleCellParts = new ToppsDailyScheduleCellParts();
    $note = $toppsDailyScheduleCellParts->fetchById($_REQUEST['unhide_note']);
    $note->is_hidden = 0;
    $note->hidden_by_user_id = 0;
    $note->save();
} else if (isset($_REQUEST['setRetoucher'])) {
    $subsetsClass = new Subsets();
    $row = $toppsDailyScheduleRowsClass->fetchById($_REQUEST['setRetoucher']);
    $updatedTDSRowIds = array();
    $subsets = array();

    if ($row->group_type === ToppsDailyScheduleRowGroupType::Board) {
        $projectBoardsT = new ProjectBoards();
        $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard($row->project_id, $row->board);

        if ($projectBoard) {
            $subsets = $projectBoard->fetchSubsets();
        }
    } else {
        $rowSub = $subsetsClass->fetchById($row->subset_id);

        if ($rowSub) {
            $subsets[] = $rowSub;
        }
    }

    if (count($subsets)) {
        foreach ($subsets as $subset) {
            $subset->retouch_vendor = $_REQUEST['vendor_id'];
            $subset->save();

            if (isset($_REQUEST['update_all_subsets_in_project'])
                && !empty($_REQUEST['update_all_subsets_in_project'])) {
                $project = $subset->getComponent()->getProject();

                foreach ($project->getSubsets() as $subset_to_update) {
                    $subset_to_update->retouch_vendor = $_REQUEST['vendor_id'];
                    $subset_to_update->save();
                }

                $project->retouch_vendor = $_REQUEST['vendor_id'];
                $project->save();

                foreach ($toppsDailyScheduleRowsClass->fetchByProjectId($row->project_id) as $tdsRowUpdated) {
                    $updatedTDSRowIds[] = $tdsRowUpdated->id;
                }
            } else {
                $updatedTDSRowIds[] = $row->id;
            }
        }
    }

    echo json_encode(array_unique($updatedTDSRowIds));
} else if (isset($_REQUEST['copy_user_note_to_another_cell'])) {
    $tdsCellsClass = new ToppsDailyScheduleCells();
    $note = $toppsDailyScheduleCellPartsUser->fetchById($_REQUEST['copy_user_note_to_another_cell']);

    if ($note) {
        $another_cell = $tdsCellsClass->fetchById($_REQUEST['another_cell_id']);

        if ($another_cell) {
            $note->copy_to_cell($another_cell, $toppsDailyScheduleCellPartsUser);
            $row = $toppsDailyScheduleRowsClass->fetchById($another_cell->row_id);
            echo $row->generate_html();
        }
    }
} else if (isset($_REQUEST['run_tds_updater_list'])) {
    foreach ($_REQUEST['run_tds_updater_list'] as $toUpdateRow) {
        $row = $toppsDailyScheduleRowsClass->fetchById($toUpdateRow);
        if ($row) {
            $updater = new ToppsDailyScheduleRowUpdater($row['project_id'], $row['subset_id'], $row['imposition_id'], $row['imposition_name'], $row['board']);
        }
    }
}
