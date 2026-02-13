<?php

require_once("../phpexcel/Classes_new/PHPExcel.php");
require_once("../phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
/*
require_once("../phpexcel/Classes_new/PHPExcel/Reader/Excel2007.php");
require_once("../phpexcel/Classes_new/PHPExcel/Writer/Excel2007.php");

$objReader = new PHPExcel_Reader_Excel2007();
$objPHPExcel = $objReader->load('test.xlsx');

$objWriter = new PHPExcel_Writer_Excel2007($objPHPExcel);
$objWriter->save('test_output.xlsx');
*/

require_once("../phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load('test.xls');

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$objWriter->save('test_output.xls');

?>