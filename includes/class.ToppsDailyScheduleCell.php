<?php

require_once('class.ToppsDailyScheduleCellPartsSystem.php');
require_once('class.ToppsDailyScheduleCellPartsUser.php');
require_once('class.ToppsDailyScheduleColumns.php');

/**
 * @property string $text_color_user_assigned
 * @property string $background_color_user_assigned
 */
class ToppsDailyScheduleCell extends Zend_Db_Table_Row_Abstract
{
    public $cell_parts = array();
    public $column;
    public $row;

    public static $cell_parts_classes = array();
    public static $columnClass;

    public function get_cell_parts($alternate_cell_parts_class = null,
                                   $is_hidden = 0, $showHiddenIfHiddenByUser = false)
    {
        $cell_parts_class_to_use = ($alternate_cell_parts_class) ? $alternate_cell_parts_class : "ToppsDailyScheduleCellParts";
        $showHiddenIfHiddenByUserStr = ($showHiddenIfHiddenByUser) ? 'true' : 'false';
        $reqUnq = $cell_parts_class_to_use . $is_hidden . $showHiddenIfHiddenByUserStr;

        if (!isset(self::$cell_parts_classes[$cell_parts_class_to_use])) {
            self::$cell_parts_classes[$cell_parts_class_to_use] = new $cell_parts_class_to_use();
        } else if (isset($this->cell_parts[$reqUnq]) && $this->cell_parts[$reqUnq]) {
            return $this->cell_parts[$reqUnq];
        }

        $this->cell_parts[$reqUnq] = self::$cell_parts_classes[$cell_parts_class_to_use]->fetchByCellId($this->id,
            $is_hidden, $showHiddenIfHiddenByUser);

        return $this->cell_parts[$reqUnq];
    }

    /**
     * @param bool $valueIsNotEmpty
     * @param null $is_hidden
     * @return ToppsDailyScheduleCellPartUser|null
     */
    public function getLatestUserPart($valueIsNotEmpty = true, $is_hidden = null)
    {
        $tdsCellParts = $this->get_cell_parts('ToppsDailyScheduleCellPartsUser', $is_hidden);
        $latest = null;
        foreach ($tdsCellParts as $cellPart) {
            if (!$latest || strtotime($cellPart->dt_insert) > strtotime($latest->dt_insert)) {
                if ($valueIsNotEmpty === false || !empty($cellPart->raw_value)) {
                    $latest = $cellPart;
                }
            }
        }
        return $latest;
    }

    public function getUnrelatedUserParts()
    {
        $parts = $this->get_cell_parts('ToppsDailyScheduleCellPartsUser', null, null);
        $parts_new = array();
        foreach ($parts as $part) {
            if (!$part->cell_part_related_id) {
                $parts_new[] = $part;
            }
        }
        return $parts_new;
    }

    public function fetchCurrentSystemPart()
    {
        $system_parts = $this->get_cell_parts('ToppsDailyScheduleCellPartsSystem');

        if (count($system_parts)) {
            return $system_parts[0];
        }

        return null;
    }

    /**
     * @return ToppsDailyScheduleColumn
     */
    public function get_column()
    {
        if ($this->column) return $this->column;
        if (!self::$columnClass) self::$columnClass = new ToppsDailyScheduleColumns();
        $this->column = self::$columnClass->fetchById($this->column_id, true);
        return $this->column;
    }

    /**
     * @return ToppsDailyScheduleRow
     */
    public function get_row()
    {
        if ($this->row) return $this->row;
        $rowT = new ToppsDailyScheduleRows();
        $this->row = $rowT->fetchById($this->row_id);
        return $this->row;
    }

    public function setBackgroundColorUserAssigned($color, $save = false, $updateRelated = true)
    {
        $this->background_color_user_assigned = $color;
        if ($save) $this->save();

        if ($updateRelated) {
            $column = $this->get_column();
            if ($column) {
                if ($column->name === 'date_entered_back') {
                    $this->updateRelatedCellBackgroundColors($color, array('back', 'date_due_back'));
                } else if ($column->name === 'back') {
                    $this->updateRelatedCellBackgroundColors($color, array('date_entered_back', 'date_due_back'));
                } else if ($column->name === 'date_due_back') {
                    $this->updateRelatedCellBackgroundColors($color, array('back', 'date_entered_back'));
                } else if ($column->name === 'front') {
                    $this->updateRelatedCellBackgroundColors($color, array('date_due', 'date_entered_front'));
                } else if ($column->name === 'date_due') {
                    $this->updateRelatedCellBackgroundColors($color, array('front', 'date_entered_front'));
                } else if ($column->name === 'date_entered_front') {
                    $this->updateRelatedCellBackgroundColors($color, array('date_due', 'front'));
                }
            }
        }
    }

    public function updateRelatedCellBackgroundColors($color, $related)
    {
        $row = $this->get_row();
        if ($row) {
            if (!self::$columnClass) self::$columnClass = new ToppsDailyScheduleColumns();
            foreach ($related as $columnName) {
                $column = self::$columnClass->fetchByName($columnName);
                if ($column) {
                    $cell = $row->get_cell_by_column($column);
                    if ($cell) {
                        $cell->setBackgroundColorUserAssigned($color, true, false);
                    }
                }
            }
        }
    }

    public function get_tds_inline_styles($back_color = '')
    {
        $styles = array();
        if (strlen($back_color) === 6) {
            $styles[] = "background-color: #{$back_color};";
        } else if (strlen($this->background_color_user_assigned) === 6) {
            $styles[] = "background-color: #{$this->background_color_user_assigned};";
        }
        if (strlen($this->text_color_user_assigned)) {
            $styles[] = "color: #{$this->text_color_user_assigned};";
        }
        if (count($styles)) {
            $cell_disp_style = " style='" . implode(' ', $styles) . "'";
        } else {
            $cell_disp_style = '';
        }
        return $cell_disp_style;
    }

    public function hideAllUserNotes()
    {
        $userNotesInCell = $this->get_cell_parts('ToppsDailyScheduleCellPartsUser', 0);

        foreach ($userNotesInCell as $userNoteInCell) {
            if ($userNoteInCell->persist_through_system_updates) {
                continue;
            }

            $userNoteInCell->is_hidden = 1;
            $userNoteInCell->save();
        }
    }

    public function hideUserNotesMatchesPos($note)
    {
        $userNotesInCell = $this->getUserNotesMatchesPos($note);

        foreach ($userNotesInCell as $userNoteInCell) {
            $userNoteInCell->is_hidden = 1;
            $userNoteInCell->save();
        }
    }

    public function getUserNotesMatchesPos($note)
    {
        if (!is_array($note)) {
            $note = (array)$note;
        }

        $userNotesInCell = $this->get_cell_parts('ToppsDailyScheduleCellPartsUser', 0);
        $matchedNotes = array();

        foreach ($userNotesInCell as $userNoteInCell) {
            foreach ($note as $n) {
                if (stripos($userNoteInCell->value, $n) !== false) {
                    $matchedNotes[] = $userNoteInCell;
                    break;
                }
            }
        }

        return $matchedNotes;
    }

    public function hideCSRActionRequiredNotes()
    {
        $this->hideUserNotesMatchesPos("CSR action required");
    }

    public function getHTML($row = null)
    {
        $html = $this->cache_html;

        if (!$html) {
            $html = $this->generate_html($row);
        }

        return $html;
    }

    /**
     * @param ToppsDailyScheduleRow $row
     * @return string
     */
    public function generate_html($row = null)
    {
        if (!$row) $row = $this->get_row();
        $column = $this->get_column();
        $html = '';
        $td_classes = '';
        $td_classes .= ($column->is_date_format) ? "idf " : '';
        $td_classes .= "{$column->name}_td ";
        $extra_cell_data = '';
        if ($column->is_inline_editable) $td_classes .= "iie ";
        if ($column->hide_from_tds_main_ui) $td_classes .= "hfv ";
        if (!$column->hide_from_tds_main_ui &&
            !$column->is_inline_editable &&
            !$column->hide_previous_user_notes_on_insert) {
            $td_classes .= "is_pa ";
        }
        if ($column->name === 'front' || $column->name === 'date_due' || $column->name === 'date_entered_front') {
            if ($row->front_out_for_proof)
                $td_classes .= "ciofp ";
            else if ($row->front_ready_for_composition)
                $td_classes .= "cirfc ";

            if ($row->front_approved)
                $td_classes .= "sia ";
        } else if ($column->name === 'back' || $column->name === 'date_due_back' || $column->name === 'date_entered_back') {
            if ($row->back_out_for_proof)
                $td_classes .= "ciofp ";
            else if ($row->back_ready_for_composition)
                $td_classes .= "cirfc ";

            if ($row->back_approved)
                $td_classes .= "sia ";
        } else if ($row->manually_hidden && $column->name === 'group_name') {
            $extra_cell_data = "<div class='ecdw'><a class='muh' href='javascript:void(0)'>Unhide</a></div>";
        }
        if (!empty($this->background_color_user_assigned)) {
            $td_classes .= "bcua ";
        }
        $html .= "<td{$this->get_tds_inline_styles()} class='{$td_classes}' id='cid_{$this->id}'>";

        $user_cell_parts = $this->get_cell_parts('ToppsDailyScheduleCellPartsUser');
        $system_cell_parts = $this->get_cell_parts('ToppsDailyScheduleCellPartsSystem');

        if ($column->name === 'group_name') {
            $html .= "<img src='../images/menuicon.png' class='mitc'/>";
        }
        $html .= "<div class='spw'>";

        foreach ($system_cell_parts as $system_cell_part) {
            if ($column->name !== 'image_retoucher' || !$row->imposition_id) {
                $html .= $system_cell_part->get_tds_cell_part_display('', $column, $row->group_type);
            }
        }

        $html .= "</div>";
        $html .= "<div class='upw'>";
        foreach ($user_cell_parts as $user_cell_part) {
            $html .= nl2br($user_cell_part->get_tds_cell_part_display('', $column));
        }
        if (!count($user_cell_parts)
            && $column->is_inline_editable
            && $column->name !== 'due_at_printer'
            && $column->name !== 'date_due'
            && $column->name !== 'date_due_back'
            && $column->name !== 'image_retoucher') {
            if ($column->is_date_format) {
                $html .= "<input tabindex='{$column->getTabIndex()}' type='text' class='inedf iefidf'/>";
            } else {
                $html .= "<input tabindex='{$column->getTabIndex()}' type='text' class='inedf'/>";
            }
        }
        $html .= "</div>";
        if ($column->name === 'front' || $column->name === 'back') {
            $html .= "<input placeholder='Quick note entry...' tabindex='{$column->getTabIndex()}' type='text' class='innf inta'/>";
        }
        $html .= $extra_cell_data;
        $html .= "</td>";
        $this->cache_html = $html;
        $this->save(false);
        return $html;
    }

    public function save($genHtml = true)
    {
        $res = parent::save();
        if ($genHtml) {
            $this->generate_html();
        }
        return $res;
    }
}