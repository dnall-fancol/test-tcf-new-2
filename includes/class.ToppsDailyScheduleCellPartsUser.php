<?php

require_once('class.ToppsDailyScheduleCellParts.php');
require_once('class.ToppsDailyScheduleCellPartUser.php');

class ToppsDailyScheduleCellPartsUser extends ToppsDailyScheduleCellParts
{
    protected $_rowClass = 'ToppsDailyScheduleCellPartUser';

    public function fetchByCellId($cell_id, $is_hidden = 0, $showHiddenIfHiddenByUser = false)
    {
        $sel = $this->select();
        $sel->where('cell_id = ?', $cell_id);
        $sel->where('is_user = 1');

        if ($is_hidden !== null) {
            if ($is_hidden === 0 && $showHiddenIfHiddenByUser === true) {
                $sel->where("is_hidden = ? OR hidden_by_user_id <> 0", $is_hidden);
            } else {
                $sel->where('is_hidden = ?', $is_hidden);
            }
        }

        return $this->fetchAll($sel);
    }

    public function insertNoteFor($row, $column_name, $user_id, $value, $text_color = '', $hide_user_notes_that_match = null, $bold = false, $persist = 0)
    {
        $tdsColumnsClass = new ToppsDailyScheduleColumns();
        $tdsCellsClass = new ToppsDailyScheduleCells();

        if ($column_name instanceof ToppsDailyScheduleColumn) {
            $column = $column_name;
            $column_name = $column->name;
        } else {
            $column = $tdsColumnsClass->fetchByName($column_name, true);
        }

        $cell = $tdsCellsClass->fetchByRowIdAndColumnId($row->id, $column->id);
        $current_system_part_cell = $cell->fetchCurrentSystemPart();
        if (!$user_id) $user_id = 24;
        if ($current_system_part_cell) {
            $cell_part_related_id = $current_system_part_cell->id;
        } else {
            $cell_part_related_id = 0;
        }
        if ($hide_user_notes_that_match) {
            $cell->hideUserNotesMatchesPos($hide_user_notes_that_match);
        }
        $raw_value = $value;
        if ($bold) {
            $value = '<b>' . $value . '</b>';
        }
        $new_note = array(
            'cell_id' => $cell->id,
            'cell_part_related_id' => $cell_part_related_id,
            'created_by_user_id' => $user_id,
            'value' => $value,
            'raw_value' => $raw_value,
            'text_color_user_assigned' => $text_color,
            'persist_through_system_updates' => $persist,
        );
        $new_note_id = $this->insert($new_note);
        if ($column->hide_previous_user_notes_on_insert) {
            $new_note['id'] = $new_note_id;
            $this->hide_previous_user_notes($cell, $new_note);
        }

        return $new_note_id;
    }

    /**
     * @param ToppsDailyScheduleCell $cell
     * @param array $new_note
     * @param bool $include_inline_columns
     * @param array $excludeThese
     * @param string|null $requireTextColorUserAssigned
     */
    public function hide_previous_user_notes($cell,
                                             $new_note,
                                             $include_inline_columns = true,
                                             $excludeThese = array(),
                                             $requireTextColorUserAssigned = null)
    {
        if ($include_inline_columns === false) {
            $column = $cell->get_column();

            if ($column && $column->is_inline_editable) {
                return;
            }
        }

        $cell_parts = $cell->get_cell_parts('ToppsDailyScheduleCellPartsUser');

        foreach ($cell_parts as $cell_part) {
            if ($cell_part->id != $new_note['id']) {
                if ($cell_part->persist_through_system_updates) {
                    continue;
                }

                $shouldExclude = false;

                foreach ($excludeThese as $excludeMatch) {
                    if (stripos($cell_part->value, $excludeMatch) !== false) {
                        $shouldExclude = true;
                        break;
                    }
                }

                if (!$shouldExclude
                    && $requireTextColorUserAssigned
                    && $requireTextColorUserAssigned !== $cell_part->text_color_user_assigned) {
                    $shouldExclude = true;
                }

                if ($shouldExclude) {
                    continue;
                }

                $cell_part->is_hidden = 1;
                $cell_part->hidden_by_user_id = $new_note['created_by_user_id'];
                $cell_part->save();
            }
        }
    }

    public function insert($data)
    {
        $data['is_system'] = 0;
        $data['is_user'] = 1;
        return parent::insert($data);
    }
}