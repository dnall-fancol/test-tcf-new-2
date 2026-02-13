<?php

require_once('class.ToppsDailyScheduleCellPartsSystem.php');
require_once('class.ToppsDailyScheduleColumns.php');
require_once('class.ToppsDailyScheduleRows.php');
require_once('class.ToppsDailyScheduleCellPartSystemClasses.php');

class ToppsDailyScheduleRowUpdater
{
    public $row = null;

    /**
     * @var ToppsDailyScheduleRows
     */
    protected static $rows_class = null;

    /**
     * @var ToppsDailyScheduleColumns
     */
    protected static $columns_class = null;

    /**
     * @var ToppsDailyScheduleColumn[]
     */
    protected static $columns = null;

    /**
     * @var ToppsDailyScheduleCells
     */
    protected static $cells_class = null;

    /**
     * @var Cards
     */
    protected static $cards_class = null;

    public function __construct($project_id, $subset_id = null, $imposition_id = null, $imposition_name = null, $board = null)
    {
        self::setup_required_classes();
        $this->row = self::$rows_class->fetchByGroup($project_id, $subset_id, $imposition_id, $imposition_name, $board);
        if (!$this->row) {
            // create the row for this group
            if ($imposition_id || !empty($imposition_name)) {
                $new_row_insert = array('project_id' => $project_id);
                if ($imposition_id)
                    $new_row_insert['imposition_id'] = $imposition_id;
                if (!empty($imposition_name))
                    $new_row_insert['imposition_name'] = $imposition_name;
                $new_row_id = self::$rows_class->insert($new_row_insert);
            } else if ($board) {
                $activeCardsInBoard = self::$cards_class->fetchByBoard($project_id, $board, true);
                if (mysql_num_rows($activeCardsInBoard) == 0) return;
                $new_row_id = self::$rows_class->insert(
                    array(
                        'project_id' => $project_id,
                        'board' => $board
                    )
                );
            } else {
                $activeCardsInSub = self::$cards_class->fetchBySubset($subset_id, true);
                if (count($activeCardsInSub) == 0) return;
                $new_row_id = self::$rows_class->insert(
                    array(
                        'project_id' => $project_id,
                        'subset_id' => $subset_id
                    )
                );
            }
            $this->row = self::$rows_class->fetchById($new_row_id);
        }
        // we now have a row so check that we have all cells.. create if not
        $row_cells = $this->row->get_cells();
        foreach (self::$columns as $column) {
            $found_column_in_row = false;
            foreach ($row_cells as $row_cell) {
                if ($row_cell->column_id == $column->id) {
                    $found_column_in_row = $row_cell;
                    break;
                }
            }
            $new_cell_part_required = false;
            $new_system_cell_part = new $column->system_class_name($column, $this->row);
            if (!$found_column_in_row) {
                $background_color_user_assigned = '';
                $text_color_user_assigned = '';
                if ($column->name === 'project_code') {
                    // check if all other project_code cells in the project have the same background color. if so, use it here
                    $project_code_cells_in_project = self::$cells_class->fetchByProjectAndColumn($project_id, $column->id);
                    $all_cells_have_same_background_in_project = true;
                    $previous_background_cell_in_project = null;
                    $previous_text_cell_in_project = null;
                    foreach ($project_code_cells_in_project as $project_code_cell_in_project) {
                        if ($previous_background_cell_in_project !== null && $project_code_cell_in_project->background_color_user_assigned != $previous_background_cell_in_project) {
                            $all_cells_have_same_background_in_project = false;
                            break;
                        }
                        $previous_background_cell_in_project = $project_code_cell_in_project->background_color_user_assigned;
                        $previous_text_cell_in_project = $project_code_cell_in_project->text_color_user_assigned;
                    }
                    if ($all_cells_have_same_background_in_project && !empty($previous_background_cell_in_project)) {
                        $background_color_user_assigned = $previous_background_cell_in_project;
                        if (!empty($previous_text_cell_in_project)) {
                            $text_color_user_assigned = $previous_text_cell_in_project;
                        }
                    }
                }
                // cell not in row.. create it
                $new_cell_id = ToppsDailyScheduleRow::$cells_class->insert(
                    array(
                        'row_id' => $this->row->id,
                        'column_id' => $column->id,
                        'background_color_user_assigned' => $background_color_user_assigned,
                        'text_color_user_assigned' => $text_color_user_assigned
                    )
                );
                $found_column_in_row = ToppsDailyScheduleRow::$cells_class->fetchById($new_cell_id);
                $new_cell_part_required = true;
            } else {
                // get last cell part. check if new part is required
                $system_cell_part = $found_column_in_row->get_cell_parts('ToppsDailyScheduleCellPartsSystem', 0, true);
                $num_system_cell_parts = count($system_cell_part);
                if ($system_cell_part && $num_system_cell_parts) {
                    if ($num_system_cell_parts > 1) {
                        // we should only ever have 1 system cell part showing
                        // if for some reason more than 1 non-hidden exists, hide all except the latest
                        foreach ($system_cell_part as $syscpK => $sys_cell_part) {
                            if ($syscpK == 0) {
                                continue; // keep one of them
                            }
                            $sys_cell_part->is_hidden = 1;
                            $sys_cell_part->save();
                        }
                    }
                    $system_cell_part = $system_cell_part[0];
                    if ($system_cell_part->value != $new_system_cell_part->value
                        || $system_cell_part->raw_value != $new_system_cell_part->raw_value) {
                        $new_cell_part_required = true;
                    }
                } else {
                    $new_cell_part_required = true;
                }
            }
            if ($new_cell_part_required) {
                $new_system_cell_part->insertPart($found_column_in_row);
            }
        }
    }

    protected static function setup_required_classes()
    {
        if (!self::$rows_class) self::$rows_class = new ToppsDailyScheduleRows();
        if (!self::$columns_class) self::$columns_class = new ToppsDailyScheduleColumns();
        if (!self::$columns) self::$columns = self::$columns_class->fetchAll(null, 'table_column_order ASC');
        if (!self::$cells_class) self::$cells_class = new ToppsDailyScheduleCells();
        if (!self::$cards_class) self::$cards_class = new Cards();
    }
}
