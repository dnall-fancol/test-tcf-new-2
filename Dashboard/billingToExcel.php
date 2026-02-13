<?php

require_once('../includes/config.inc.php');

require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');

require_once("phpexcel/Classes_new/PHPExcel.php");
require_once("phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

$project_to_export = $_REQUEST['project_id'];
$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load("../info/11EXAMPLE(v2).xls");

$project = $projectsTable->fetchById($project_to_export);
$billing_summary = json_decode($_REQUEST['billing_summary'], true);

$current_sheet_index = 0;
$sheets_to_make = array('Retouch Billing Summary', 'Retouch Billing Project Details', 'Retouch Billing Subset Details');
// make all the sheets
foreach($sheets_to_make as $sheet_to_make) {
	$current_sheet = $objPHPExcel->setActiveSheetIndex($current_sheet_index);
	$newSheet = clone $current_sheet;
	$newSheet->setTitle(substr($sheet_to_make, 0, 31));
	$newSheetIndex = $current_sheet_index + 1;
	$objPHPExcel->addSheet($newSheet, $newSheetIndex);

	$current_sheet_index++;
}

// get rid of the sample sheet that comes with the original doc
$objPHPExcel->removeSheetByIndex(0);

$current_sheet_index = 0;
// fill the new sheets with the sample subset data
foreach($components as $component) {
	$current_sheet = $objPHPExcel->setActiveSheetIndex($current_sheet_index);
	$current_sheet->freezePane('B2');
	$subsets = $subsetsTable->fetchByComponent($component);
	$current_sub_ln = $opts['sheet_start_ln'];
	foreach($subsets as $subset) {
		// put the subset name in the second column & set to bold-underline
		$current_sheet->getCellByColumnAndRow(1, $current_sub_ln)->setValue($subset['name']);
		$current_sheet->getStyleByColumnAndRow(1, $current_sub_ln)->applyFromArray($subsetColumnArray);
		// put data in columns
		$current_sheet->getCellByColumnAndRow($opts['Card ID'], $current_sub_ln + 1)->setValue('xxxx');
		$current_sheet->getCellByColumnAndRow($opts['Subset'], $current_sub_ln + 1)->setValue($subset['name']);
		// seperate subsets in sheet
		$current_sub_ln += 11;
	}
	$current_sheet_index++;
}

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);

$new_file_name = "templates/{$project['code']}_VERSION1.xls";
if(file_exists($new_file_name)) {
	unlink($new_file_name);
}
$objWriter->save($new_file_name);

header("Location: {$new_file_name}");

?>