<?php

require_once('class.ToppsDailyScheduleCellPart.php');
require_once('class.Users.php');

class ToppsDailyScheduleCellPartUser extends ToppsDailyScheduleCellPart
{
    public $created_by_user = null;

    public static $usersClass = null;

    public function get_created_by_user()
    {
        if ($this->created_by_user) return $this->created_by_user;
        if (!self::$usersClass) self::$usersClass = new Users();
        $this->created_by_user = self::$usersClass->fetchById($this->created_by_user_id, true);
        return $this->created_by_user;
    }

    public function get_created_by_display()
    {
        $this->get_created_by_user();
        $usr = 'N/A';
        if ($this->created_by_user) {
            if ($this->created_by_user->username === 'not_assigned') {
                $usr = 'System (NA)';
            } else {
                $usr = $this->created_by_user->getFirstInitialLastName();
            }
        }
        return "Note created by {$usr} on {$this->date_insert_display}";
    }

    /**
     * @param string $text_color
     * @param ToppsDailyScheduleColumn|null $column
     * @return string
     */
    public function get_tds_cell_part_display($text_color = '', $column = null)
    {
        $u_cell_part_title = $this->get_created_by_display();
        $cell_disp_style = $this->get_cell_part_value_wrap_style($text_color);
        $cell_part_display_val = $this->value;

        if ($column
            && $column->is_inline_editable
            && $column->name !== 'due_at_printer'
            && $column->name !== 'date_due'
            && $column->name !== 'date_due_back') {
            $extraClass = '';

            if ($column->is_date_format) {
                $extraClass .= ' iefidf';
            }

            $cell_part_display_val = "<input tabindex='{$column->getTabIndex()}' type='text' class='inedf{$extraClass}' value='{$cell_part_display_val}'/>";
        }

        return "<div class='uspc' id='ucpi_{$this->id}'><span{$cell_disp_style} title='{$u_cell_part_title}' class='upct'>{$cell_part_display_val}</span></div>";
    }

    /**
     * @param ToppsDailyScheduleCell $cell
     * @param ToppsDailyScheduleCellPartsUser $cellPartsClass
     * @return ToppsDailyScheduleCellPartUser
     */
    public function copy_to_cell($cell, $cellPartsClass)
    {
        $new_note = $this->toArray();
        unset($new_note['id']);
        unset($new_note['dt_insert']);
        $new_note['cell_id'] = $cell->id;
        $current_system_part = $cell->fetchCurrentSystemPart();
        if ($current_system_part) {
            $new_note['cell_part_related_id'] = $current_system_part->id;
        } else {
            $new_note['cell_part_related_id'] = 0;
        }
        $new_note_id = $cellPartsClass->insert($new_note);
        $new_note_o = $cellPartsClass->fetchById($new_note_id);
        $this_note_cell = $this->getCell();
        if ($this_note_cell && !empty($this_note_cell->background_color_user_assigned)) {
            $new_note_cell = $new_note_o->getCell();
            $new_note_cell->setBackgroundColorUserAssigned($this_note_cell->background_color_user_assigned, true);
        }
        return $new_note_o;
    }
}
