<?php

require_once('class.ToppsDailyScheduleCells.php');

class ToppsDailyScheduleColumn extends Zend_Db_Table_Row_Abstract
{
    public $system_class_name;

    public function init()
    {
        $this->system_class_name = 'system_' . $this->name;
    }

    public function setCellPropertiesByProject($project_id, $property_name, $property_value = null)
    {
        $tdsCellsClass = new ToppsDailyScheduleCells();
        $cells = $tdsCellsClass->fetchByProjectAndColumn($project_id, $this->id);

        foreach ($cells as $cell) {
            if (is_array($property_name)) {
                foreach ($property_name as $prop_nm => $prop_val) {
                    $cell->{$prop_nm} = $prop_val;
                }
            } else {
                $cell->{$property_name} = $property_value;
            }

            $cell->save();
        }
    }

    public function getTabIndex()
    {
        if ($this->include_in_tab) {
            return '0';
        }

        return '-1';
    }
}
