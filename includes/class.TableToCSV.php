<?php

set_time_limit(600);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "600");

require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');

abstract class TableToDocument {
    public $new_file_name = '';

    public function __construct($table, $new_file_name, $project = null, $subset = null, $subset_info_first_row = false) {
        $this->new_file_name = $new_file_name;

        if($subset_info_first_row && $subset && $project) {
            array_unshift($table, array("{$project['code']}", "{$subset['name']}"));
        } else if($subset_info_first_row && $project) {
            array_unshift($table, array("{$project['code']}"));
        }

        $this->output($table);
    }
}

class TableToCSV extends TableToDocument {
    public function output($data) {
        $outstream = fopen($this->new_file_name, "w");
        array_walk($data, array($this, '__outputCSV'), $outstream);
        fclose($outstream);
    }

    public function __outputCSV(&$vals, $key, $filehandler) {
        fputcsv($filehandler, $vals);
    }
}

class TableToExcel extends TableToDocument {
    public static $cell_styles = array(
        'green' => array('font' => array('bold' => true, 'color' => array('rgb' => '54c67a')))
    );

    public static $row_styles = array(
        'green' => array('fill' => array('type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => array('rgb'=>'bae8c9')))
    );

    public function output($data) {
        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/Checklist.xls");

        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        $current_sheet->setTitle('Table');
        $current_row = 1;

        foreach($data as $row) {
            $current_column = 0;
            if(!isset($row['columns'])) continue;

            foreach($row['columns'] as $row_column) {
                $current_sheet->getCellByColumnAndRow($current_column, $current_row)->setValue($row_column['value']);

                if(!empty($row_column['style']) && isset(self::$cell_styles[$row_column['style']]))
                    $current_sheet->getStyleByColumnAndRow($current_column, $current_row)->applyFromArray(self::$cell_styles[$row_column['style']]);

                if(!empty($row['style']) && isset(self::$row_styles[$row['style']]))
                    $current_sheet->getStyleByColumnAndRow($current_column, $current_row)->applyFromArray(self::$row_styles[$row['style']]);

                $current_column++;
            }

            $current_row++;
        }

        for($ii=0; $ii<$current_row; $ii++)
            $current_sheet->getColumnDimensionByColumn($ii)->setAutoSize(true);

        $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
        $objWriter->save($this->new_file_name);
    }
}

if(isset($_POST)) {
    if(isset($_POST['table_to_csv']) || isset($_POST['table_to_excel'])) {
        $subT = new Subsets();
        $projT = new Projects();
        $compT = new Components();

        $from = $_POST['from'];
        $subset_nm = '';
        $subset = null;
        $project = null;
        $component = null;
        $proj_disp = '';

        if(isset($_POST['subset_id']) && !empty($_POST['subset_id'])) {
            $subset_id = $_POST['subset_id'];
            $subset = $subT->fetchById($subset_id);
            $component = $compT->fetchById($subset['component_id']);
            $project = $projT->fetchById($component['project_id']);
            $subset_nm = str_replace(' ', '_', $subset['name']).'_';
            $proj_disp = "{$project['code']}_";
        } else if(isset($_POST['project_id']) && !empty($_POST['project_id'])) {
            $proejct_id = $_POST['project_id'];
            $project = $projT->fetchById($proejct_id);
            $proj_disp = "{$project['code']}_";
        }

        $r = rand();

        if(isset($_POST['table_to_csv'])) {
            $new_file_name = "../Excel_V2/templates/{$proj_disp}{$subset_nm}{$from}_{$r}.csv";

            header("Content-type: text/csv");
            header("Content-Disposition: attachment; filename={$new_file_name}");
            header("Pragma: no-cache");
            header("Expires: 0");

            $tbc = new TableToCSV(json_decode($_POST['table_to_csv'], true), $new_file_name, $project, $subset, true);
        } else if(isset($_POST['table_to_excel'])) {
            require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
            require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
            require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
            require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
            require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

            $new_file_name = "../Excel_V2/templates/{$proj_disp}{$subset_nm}{$from}_{$r}.xls";

            header("Content-type: text/csv");
            header("Content-Disposition: attachment; filename={$new_file_name}");
            header("Pragma: no-cache");
            header("Expires: 0");

            $tbc = new TableToExcel(json_decode($_POST['table_to_excel'], true), $new_file_name, $project, $subset, true);
        }

        echo $tbc->new_file_name;
    }

}

?>
