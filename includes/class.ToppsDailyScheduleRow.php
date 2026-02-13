<?php
require_once('class.ToppsDailyScheduleColumns.php');

class ToppsDailyScheduleRow extends Zend_Db_Table_Row_Abstract
{
    public $group_type = null;
    public $cells = null;

    public static $cells_class = null;

    public function init()
    {
        if ($this->subset_id)
            $this->group_type = ToppsDailyScheduleRowGroupType::Subset;
        else if ($this->imposition_id || !empty($this->imposition_name))
            $this->group_type = ToppsDailyScheduleRowGroupType::Imposition;
        else if ($this->board)
            $this->group_type = ToppsDailyScheduleRowGroupType::Board;
    }

    /**
     * @param bool $cache_override
     * @return ToppsDailyScheduleCell[]
     */
    public function get_cells($cache_override = false)
    {
        if ($this->cells && !$cache_override) return $this->cells;
        if (!self::$cells_class) self::$cells_class = new ToppsDailyScheduleCells();
        $this->cells = self::$cells_class->fetchByRowId($this->id);
        return $this->cells;
    }

    /**
     * @param ToppsDailyScheduleColumn $column
     * @return ToppsDailyScheduleCell
     */
    public function get_cell_by_column($column)
    {
        return $this->getCellByColumn($column);
    }

// deprecate one of these
    public function getCellByColumn($column)
    {
        if ($column) {
            if (!self::$cells_class) self::$cells_class = new ToppsDailyScheduleCells();
            return self::$cells_class->fetchByRowIdAndColumnId($this->id, $column->id);
        }
        return null;
    }

    public function update_last_updated_column()
    {
        $tdsColumnsClass = new ToppsDailyScheduleColumns();
        $lastUpdatedCol = new system_last_updated($tdsColumnsClass->fetchByName('last_updated'), $this);
        $lastUpdatedCol->insertPart();
    }

    public function getSubset()
    {
        $subsetsClass = new Subsets();
        return $subsetsClass->fetchById($this->subset_id);
    }

    private $_projectBoard = null;

    public function getBoard()
    {
        if ($this->_projectBoard === null) {
            $projectBoardsT = new ProjectBoards();
            $this->_projectBoard = $projectBoardsT->fetchByProjectIdAndBoard($this->project_id, $this->board);
        }
        return $this->_projectBoard;
    }

    public function get_row_research_details()
    {
        $details = $this->toArray();

        if ($this->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            $details['group_type'] = 'Subset';
            $subset = $this->getSubset();
            $details['component_id'] = $subset->component_id;
        } else if ($this->group_type === ToppsDailyScheduleRowGroupType::Board) {
            $details['component_id'] = null;
            $details['group_type'] = 'Board';
            $projectBoard = $this->getBoard();

            if ($projectBoard) {
                $subset = $projectBoard->fetchSubset();

                if ($subset) {
                    $details['component_id'] = $subset->component_id;
                }
            }
        } else {
            $details['group_type'] = 'Imposition';
            $details['component_id'] = null;
        }

        return $details;
    }

    public function generate_topps_daily_schedule_html_history_table()
    {
        $dailyScheduleColumnsClass = new ToppsDailyScheduleColumns();
        $main_table_columns = $dailyScheduleColumnsClass->fetchCols();
        $cells = $this->get_cells();
        $history_rows = array();
        $history_rows[] = array();
        foreach ($cells as $cell) {
            $cellParts = $cell->get_cell_parts('ToppsDailyScheduleCellPartsSystem', null);
            $cell->get_column();
            foreach ($cellParts as $system_cell_part) {
                $cell_part_placed_in_a_row = false;
                foreach ($history_rows as &$history_row) {
                    if (isset($history_row[$cell->column->table_column_order])) {
                        continue;
                    } else {
                        $this->put_cell_in_history_row($history_row, $cell, $system_cell_part);
                        $cell_part_placed_in_a_row = true;
                        break;
                    }
                }
                if (!$cell_part_placed_in_a_row) {
                    $new_row = array();
                    $hist_res = $this->put_cell_in_history_row($new_row, $cell, $system_cell_part);
                    if ($hist_res) {
                        $history_rows[] = $new_row;
                    }
                }
            }

            $new_row = array();
            $unrelated_result = $this->put_unrelated_user_notes_in_history_row($new_row, $cell);
            if ($unrelated_result) {
                $history_rows[] = $new_row;
            }
        }
        $table = "<div><div id='history_main_table_wrap'><table id='history_main_table'>";
        $table .= "<thead>";
        $table .= "<tr>";
        foreach ($main_table_columns as $main_table_column) {
            $table .= "<th>{$main_table_column->name_display}</th>";
        }
        $table .= "</tr>";
        $table .= "</thead><tbody>";
        foreach ($history_rows as &$history_row) {
            foreach ($main_table_columns as $main_table_column) {
                if (!isset($history_row[$main_table_column->table_column_order])) {
                    $history_row[$main_table_column->table_column_order] = '';
                }
            }
            ksort($history_row);
            $table .= "<tr>";
            foreach ($history_row as $history_cell) {
                $table .= "<td>{$history_cell}</td>";
            }
            $table .= "</tr>";
        }
        $table .= "</tbody></table></div></div>";
        return $table;
    }

    public function manuallyHide($userId)
    {
        $this->manually_hidden = 1;
        $this->manually_hidden_by = $userId;
        $this->save();
    }

    protected function put_cell_in_history_row(&$history_row, &$cell, &$system_cell_part)
    {
        $system_cell_part_notes = $system_cell_part->get_related_cell_parts();
        $found_some_data = false;
        if (strlen($system_cell_part->value)) {
            $found_some_data = true;
        }
        $cell_html = "
            <div class='spw'>
                <span class='sypc'>{$system_cell_part->value}</span>
            </div>";
        $cell_html .= "<div class='upw'>";
        foreach ($system_cell_part_notes as $system_cell_part_note) {
            if (strlen($system_cell_part_note->value)) {
                if ($system_cell_part_note->is_user && $system_cell_part_note->is_hidden &&
                    $system_cell_part_note->created_by_user_id && $system_cell_part_note->raw_value != 'Manually set green') {
                    $unhideMsg = " <span class='uhnote'>Unhide</span>";
                } else {
                    $unhideMsg = '';
                }

                $cell_html .= "
                <div class='uspc' id='scpid_{$system_cell_part_note->id}'>
                    <span class='upct'>{$system_cell_part_note->value}{$unhideMsg}</span>
                </div>";

                $found_some_data = true;
            }
        }

        if (!$found_some_data) {
            return null;
        }

        $cell_html .= "</div>";

        if (isset($history_row[$cell->column->table_column_order])) {
            $history_row[$cell->column->table_column_order] .= $cell_html;
        } else {
            $history_row[$cell->column->table_column_order] = $cell_html;
        }

        return true;
    }

    protected function put_unrelated_user_notes_in_history_row(&$history_row, &$cell)
    {
        $cell_html = "<div class='upw'>";
        $found_some_data = false;
        foreach ($cell->getUnrelatedUserParts() as $system_cell_part_note) {
            if (strlen($system_cell_part_note->value)) {
                if ($system_cell_part_note->is_user && $system_cell_part_note->is_hidden &&
                    $system_cell_part_note->created_by_user_id && $system_cell_part_note->raw_value != 'Manually set green') {
                    $unhideMsg = " <span class='uhnote'>Unhide</span>";
                } else {
                    $unhideMsg = '';
                }

                $cell_html .= "
                <div class='uspc' id='scpid_{$system_cell_part_note->id}'>
                    <span class='upct'>{$system_cell_part_note->value}{$unhideMsg}</span>
                </div>";

                $found_some_data = true;
            }
        }

        if (!$found_some_data) {
            return null;
        }

        $cell_html .= "</div>";

        if (isset($history_row[$cell->column->table_column_order])) {
            $history_row[$cell->column->table_column_order] .= $cell_html;
        } else {
            $history_row[$cell->column->table_column_order] = $cell_html;
        }

        return true;
    }

    public function findMissingColumns()
    {
        $res = mysql_query("SELECT col.*
            FROM topps_daily_schedule_columns col
            WHERE col.id NOT IN (SELECT DISTINCT co.id FROM topps_daily_schedule_rows row
              INNER JOIN topps_daily_schedule_cells cell ON cell.row_id = row.id
              INNER JOIN topps_daily_schedule_columns co ON cell.column_id = co.id
              WHERE row.id={$this->id})");
        $rows = array();
        while ($row = mysql_fetch_assoc($res)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function getDashboardStatusRow()
    {
        if ($this->group_type === ToppsDailyScheduleRowGroupType::Board ||
            $this->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            if ($this->group_type === ToppsDailyScheduleRowGroupType::Board) {
                $res = mysql_query("SELECT * FROM board_status WHERE project_id={$this->project_id} AND board={$this->board}");
            } else {
                $res = mysql_query("SELECT * FROM subset_status WHERE subset_id={$this->subset_id}");
            }
            return mysql_fetch_assoc($res);
        }

        return null;
    }

    public function isAllDNC()
    {
        if ($this->group_type === ToppsDailyScheduleRowGroupType::Board ||
            $this->group_type === ToppsDailyScheduleRowGroupType::Subset) {
            if ($status_row = $this->getDashboardStatusRow()) {
                if ((int)$status_row['all_dnc'] === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    public function generate_html($system_cell_part_filters = array(),
                                  $user_cell_part_filters = array(),
                                  $forPriorityListFetch = false)
    {
        $row_classes = array();
        if (($this->front_approved && $this->back_approved)
            || $this->manually_greened_by) {
            $row_classes[] = 'bsa';
        }

        if ($this->isAllDNC()) {
            $row_classes[] = 'adnc';
        }

        $row_html = "<tr class='" . implode(' ', $row_classes) . "' id='ri_{$this->id}'>";
        $has_system_cell_part_filters = count($system_cell_part_filters);
        $has_user_cell_part_filters = count($user_cell_part_filters);
        $cells = $this->get_cells();

        foreach ($cells as $cell) {
            if ($forPriorityListFetch === true
                && $cell->get_column()->name === 'priority'
                && isset(ToppsDailyScheduleRows::$lastTdsFetchIdPriorityMap[$this->id])) {
                $prepPriority = ToppsDailyScheduleRows::$lastTdsFetchIdPriorityMap[$this->id];
                $row_html .= "<td class='priority_td prepress_priority' id='cid_{$cell->id}'>{$prepPriority}</td>";
                continue;
            }

            if ($has_system_cell_part_filters) {
                $system_cell_parts = $cell->get_cell_parts('ToppsDailyScheduleCellPartsSystem');

                foreach ($system_cell_parts as $system_cell_part) {
                    if ($this->should_filter_row($system_cell_part_filters, $cell->get_column(), $system_cell_part, true)) {
                        return '';
                    }
                }
            }

            if ($has_user_cell_part_filters) {
                $user_cell_parts = $cell->get_cell_parts('ToppsDailyScheduleCellPartsUser');

                if (!count($user_cell_parts) && $this->should_filter_row($user_cell_part_filters, $cell->get_column(), null)) {
                    return '';
                }

                $num_failed_user_part_filters = 0;
                $num_attempted_user_part_filters = 0;

                foreach ($user_cell_parts as $user_cell_part) {
                    $num_attempted_user_part_filters++;

                    if ($this->should_filter_row($user_cell_part_filters, $cell->get_column(), $user_cell_part)) {
                        $num_failed_user_part_filters++;
                    }
                }

                if ($num_attempted_user_part_filters && $num_failed_user_part_filters === $num_attempted_user_part_filters) {
                    return '';
                }
            }

            $row_html .= $cell->getHTML($this);
        }

        $row_html .= "</tr>";
        return $row_html;
    }

    public function should_filter_row(&$cell_part_filters, $column, $cell_part, $unset_on_find = false)
    {
        foreach ($cell_part_filters as $filter_index => $cell_part_filter) {
            if ($cell_part_filter->should_filter_row($column, $cell_part)) {
                if ($unset_on_find) unset($cell_part_filters[$filter_index]);
                return true;
            }
        }
        return false;
    }

    public function insertNoteForColumn($column, $note, $userId)
    {
        $tdsCell = $this->getCellByColumn($column);

        if ($tdsCell) {
            $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
            $tdsCellPartsUserClass->insertNoteFor($this, $column->name, $userId, $note);
        }
    }

    public function enterBlankUserNoteForColumn($column)
    {
        $this->insertNoteForColumn($column, '', 68);
    }

    public function hideAllUserNotesForColumn($column, $userIdHiding,
                                              $include_inline_columns = true, $exclude = array(),
                                              $requireTextColorUserAssigned = null)
    {
        $tdsCell = $this->getCellByColumn($column);

        if ($tdsCell) {
            $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();

            $tdsCellPartsUserClass->hide_previous_user_notes(
                $tdsCell,
                array('id' => null, 'created_by_user_id' => $userIdHiding),
                $include_inline_columns,
                $exclude,
                $requireTextColorUserAssigned);
        }
    }

    public function save()
    {
        $res = parent::save();
        foreach ($this->get_cells() as $cell) {
            $cell->cache_html = new Zend_Db_Expr('NULL');
            $cell->save(false);
        }
        return $res;
    }

    public function getJobPartNum()
    {
        $jobPartNum = '';

        $columnsT = new ToppsDailyScheduleColumns();
        $col = $columnsT->fetchByName('part');

        if (!$col) {
            throw new Exception('Unable to find part column in TDS.');
        }

        $cell = $this->getCellByColumn($col);

        foreach ($cell->get_cell_parts() as $cellPart) {
            if (!empty($cellPart->raw_value) && is_numeric($cellPart->raw_value)) {
                $jobPartNum = $cellPart->raw_value;
                break;
            }
        }

        return $jobPartNum;
    }

    public function forceUnhide($sideApproved)
    {
        if ($this->manually_hidden
            || $this->front_back_impo_complete
            || $this->{$sideApproved}) {
            $this->manually_hidden = 0;
            $this->manually_hidden_by = 0;
            $this->front_back_impo_complete = 0;
            $this->{$sideApproved} = 0;
            $this->save();
        }
    }
}

class ToppsDailyScheduleRowFilter
{
    public $column_name;
    public $value_to_match;

    public function __construct()
    {
    }

    public function should_filter_row($column, $cell_part)
    {
        if ($column->name !== $this->column_name) return false;
        if (!$cell_part) return true;
        if (stripos($cell_part->raw_value, $this->value_to_match) !== false) {
            return true;
        }
        return false;
    }
}

class ToppsDailyScheduleRowFilterDateRange extends ToppsDailyScheduleRowFilter
{
    public $value_to_match2;

    public function should_filter_row($column, $cell_part)
    {
        if ($column->name !== $this->column_name) return false;
        if (!$cell_part) return true;
        if (empty($cell_part->raw_value)) return true;
        $sys_cell_part_val_stamp = strtotime($cell_part->raw_value);

        if (strtotime($this->value_to_match) <= $sys_cell_part_val_stamp &&
            strtotime($this->value_to_match2) >= $sys_cell_part_val_stamp)
            return false;
        else
            return true;
    }
}

final class ToppsDailyScheduleRowGroupType
{
    const Subset = 0;
    const Imposition = 1;
    const Board = 2;

    private function __construct()
    {
    } // enum
}

final class ToppsDailyScheduleRowPriority
{
    const Red = 3;
    const Yellow = 2;
    const Green = 1;
    const White = 0;

    private function __construct()
    {
    } // enum
}
