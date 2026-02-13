<?php

require_once('class.ToppsDailyScheduleCellPart.php');
require_once('class.Vendors.php');

class ToppsDailyScheduleCellPartSystem extends ToppsDailyScheduleCellPart
{
    protected static $vendorsClass;
    protected static $allVendorsList;

    public function get_related_cell_parts()
    {
        $cellPartsSystemClass = new ToppsDailyScheduleCellPartsSystem();

        return $cellPartsSystemClass->fetchAll(
            $cellPartsSystemClass->select()
                ->where('cell_part_related_id = ?', $this->id)
                ->where('is_user = 1')
                ->order('dt_insert ASC')
        );
    }

    public function get_tds_cell_part_display($text_color = '', $column = null, $group_type = null)
    {
        $cell_disp_style = $this->get_cell_part_value_wrap_style($text_color);
        $cell_part_display_val = $this->value;

        if ($column && $column->is_inline_editable) {
            if ($column->name === 'image_retoucher') {
                if (self::$vendorsClass === null) self::$vendorsClass = new Vendors();
                if (self::$allVendorsList === null) self::$allVendorsList = self::$vendorsClass->fetchAll(null, 'company');

                $cell_part_display_val = "<select tabindex='{$column->getTabIndex()}' class='inedf iefrs'>";

                if (empty($this->raw_value)) {
                    $cell_part_display_val .= "<option value=''>None</option>";
                }

                foreach (self::$allVendorsList as $vendor) {
                    if (!empty($this->raw_value) && $vendor->company === $this->raw_value) {
                        $selected = " selected='selected'";
                    } else {
                        $selected = '';
                    }

                    $cell_part_display_val .= "<option{$selected} value='{$vendor->id}'>{$vendor->company}</option>";
                }

                $cell_part_display_val .= "</select>";
            } else if (($column->name === 'due_at_printer'
                    && $group_type === ToppsDailyScheduleRowGroupType::Subset)
                || $column->name === 'date_due'
                || $column->name === 'date_due_back') {
                $extraClass = '';

                $inputDate = strtotime($this->raw_value . ' 00:00:00');
                $todayDate = strtotime(date('Y-m-d 00:00:00'));

                if ($inputDate && $todayDate >= $inputDate) {
                    $extraClass .= ' pddi';
                }

                $rvalue = $this->raw_value;

                if (!empty($rvalue)) {
                    $rvalue = date('m/d/y', strtotime($rvalue));

                    if (!$rvalue || $rvalue == '12/31/69') {
                        $rvalue = $this->raw_value;
                    }
                }

                $cell_part_display_val = "<input tabindex='{$column->getTabIndex()}' type='text' value='{$rvalue}' class='inedf iefidf{$extraClass}'/>";
            }
        }

        return "<span{$cell_disp_style} class='sypc' id='scpi_{$this->id}'>{$cell_part_display_val}</span>";
    }
}
