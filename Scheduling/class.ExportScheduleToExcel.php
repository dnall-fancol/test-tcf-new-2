<?php

require_once('../includes/config.inc.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

class ExportScheduleToExcel {
    public $new_file_name = '';

    public static $cell_styles = array(
        'achieved' => array('font' => array('bold' => true, 'color' => array('rgb' => '54c67a'))),
        'past_due' => array('font' => array('bold' => true, 'color' => array('rgb' => 'f65056'))),
        'default_text' => array('font' => array('bold' => true))
    );

    public function __construct($schedule) {
        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/Checklist.xls");

        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        $current_sheet->setTitle('Schedule');
        $current_row = 1;
        $max_columns = 0;
        $has_set_milestone = false;

        foreach($schedule as $schedule_row) {
            $current_column = 0;

            foreach($schedule_row as $row_column) {
                if($row_column['content'] == 'Set Milestone') {
                    $row_column['content'] = '';
                    $has_set_milestone = true;
                } else {
                    $row_column['content'] = $this->get_full_date_if_date($row_column['content']);
                }

                $current_sheet->getCellByColumnAndRow($current_column, $current_row)->setValue($row_column['content']);

                if(!empty($row_column['style']))
                    $current_sheet->getStyleByColumnAndRow($current_column, $current_row)->applyFromArray(self::$cell_styles[$row_column['style']]);

                $current_column++;

                if($current_column > $max_columns)
                    $max_columns = $current_column;
            }

            $current_row++;
        }

        if($has_set_milestone)
            $max_columns--;

        for($ii=0; $ii<$max_columns; $ii++)
            $current_sheet->getColumnDimensionByColumn($ii)->setAutoSize(true);

        $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
        $this->new_file_name = '../Scheduling/schedules_exported/schedule_'.rand().'.xls';
        $objWriter->save($this->new_file_name);
    }

    public function is_date_str($str = null, $ex = null) {
        if(!$ex)
            $ex = explode("/", $str);

        if(count($ex) == 3) return true;
        return false;
    }

    public function get_full_date_if_date($str) {
        $ex = explode("/", $str);

        if($this->is_date_str($str, $ex) && $ex[2] != '00') {
            $ex[2] = '20'.$ex[2];
            $str = implode("/", $ex);
        }

        return $str;
    }
}

class ExportProjectSchedule extends ExportScheduleToExcel {

}

class ExportTaskList extends ExportScheduleToExcel {

}

if(isset($_POST) && isset($_POST['ajax_request'])) {
    if(isset($_POST['export_project_schedule'])) {
        $schedule = json_decode($_POST['export_project_schedule'], true);
        $ex = new ExportProjectSchedule($schedule);
        echo $ex->new_file_name;
    }
}

?>