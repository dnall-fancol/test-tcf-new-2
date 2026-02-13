<?php
require_once('../login/loginChecker.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

$resDaily = mysql_query("
    SELECT
        DATE(ins.created_time) row_date,
        COUNT(*) num_inspected,
        SUM(ins.num_approved) num_approved
    FROM parallel_card_inspections ins
    GROUP BY DATE(ins.created_time)
    ORDER BY DATE(ins.created_time)");

$fileName = 'DailyInspectionInfo_'.strtotime('now').'.xls';
$fullFilePath = PATH_APPLICATION_BASE.'Dashboard\\parallel_reports\\'.$fileName;

$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load("../info/ParallelsReportTemplate.xls");
$current_sheet = $objPHPExcel->setActiveSheetIndex(0);

$current_row = 1;

$current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('Date');
$current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Inspected');
$current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Approved');

$current_row += 1;

while($rowDaily = mysql_fetch_assoc($resDaily))
{
    $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue(date("m/d/Y", strtotime($rowDaily['row_date'])));
    $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($rowDaily['num_inspected']);
    $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($rowDaily['num_approved']);

    $current_row++;
}

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$objWriter->save($fullFilePath);
header("Location: parallel_reports/".$fileName);
