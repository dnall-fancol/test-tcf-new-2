<?php

require_once('../includes/config.inc.php');
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load("../info/11EXAMPLE(v2).xls");
$objPHPExcel->removeSheetByIndex(0);

$current_sheet = $objPHPExcel->createSheet(0);
$current_sheet->setTitle('Annotations');
$current_sheet->getColumnDimension('A')->setWidth(60);

if(isset($_REQUEST['from']) && isset($_REQUEST['to'])) {
    $from = date("Y-m-d", strtotime($_REQUEST['from']));
    $to = date("Y-m-d", strtotime($_REQUEST['to']));

    $between = "'{$from}' AND '{$to}'";
} else if(isset($_REQUEST['fromYmd']) && isset($_REQUEST['toYmd'])) {
    $between = "'{$_REQUEST['fromYmd']}' AND '{$_REQUEST['toYmd']}'";
} else {
    $between = "DATE_SUB(NOW(), INTERVAL 1 MONTH) AND NOW()";
}

if (isset($_REQUEST['with_string']) && !empty($_REQUEST['with_string'])) {
    $escapeSearch = mysql_real_escape_string($_REQUEST['with_string']);
    $with_string = " AND pspa.annotation LIKE '%{$escapeSearch}%'";
} else {
    $with_string = '';
}

$res_annos = mysql_query("SELECT
                              pspa.annotation,
                              COUNT(*) AS annotation_count
                          FROM proof_set_page_annotations pspa
                          WHERE
                              pspa.dt_added BETWEEN {$between}
                              {$with_string}
                          GROUP BY pspa.annotation
                          ORDER BY annotation_count DESC, annotation");

$current_ln = 1;
while($row = mysql_fetch_assoc($res_annos)) {
    $current_sheet->getCellByColumnAndRow(0, $current_ln)->setValue($row['annotation']);
    $current_sheet->getCellByColumnAndRow(1, $current_ln)->setValue($row['annotation_count']);
    $current_ln++;
}

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$rand = rand();

$new_file_name = "../Excel_V2/templates/Annotation_Groups_{$rand}.xls";
if(file_exists($new_file_name)) {
	unlink($new_file_name);
}
$objWriter->save($new_file_name);

header("Location: {$new_file_name}");

?>