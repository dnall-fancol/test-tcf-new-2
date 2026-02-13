<?php

class ToppsDailyScheduleCellPart extends Zend_Db_Table_Row_Abstract
{
    public $date_insert_display = '';

    public function init()
    {
        $this->date_insert_display = date('m/d/y', strtotime($this->dt_insert));
    }

    public function get_cell_part_value_wrap_style($text_color = '')
    {
        $value_span_styles = array();
        if(strlen($text_color) === 6)
        {
            $value_span_styles[] = "color: #{$text_color};";
        }
        else if(strlen($this->text_color_user_assigned))
        {
            $value_span_styles[] = "color: #{$this->text_color_user_assigned};";
        }
        if(count($value_span_styles))
        {
            $cell_disp_style = " style='".implode(' ', $value_span_styles)."'";
        }
        else
        {
            $cell_disp_style = '';
        }
        return $cell_disp_style;
    }

    private $_cell = null;

    /**
     * @return ToppsDailyScheduleCell
     */
    public function getCell() {
        if($this->_cell === null) {
            $cellsT = new ToppsDailyScheduleCells();
            $this->_cell = $cellsT->fetchById($this->cell_id);
        }
        return $this->_cell;
    }

    public function save() {
        $res = parent::save();
        $cell = $this->getCell();
        $cell->generate_html();
        return $res;
    }
}
