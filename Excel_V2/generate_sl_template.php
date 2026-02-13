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

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$objReader = new PHPExcel_Reader_Excel5();

$objPHPExcel = $objReader->load("../info/11EXAMPLE(v2).xls");

$project = $projectsTable->fetchById($_REQUEST['id']);
$components = $componentsTable->fetchByProject($project);

$opts = array('sheet_start_ln' => 4, 'Panel ID' => 2, 'Subject Num' => 3, 'Plate Change ID' => 4,
    'Card Number' => 1, 'Team' => 7, 'Position' => 8,
    'Card ID' => 0, 'First Name' => 5, 'Last Name' => 6,
    'Card Title' => 9, 'Form' => 12, 'Orientation' => 13,
    'Board' => 11, 'Inactive' => 14, 'Legal' => 15, 'RexVar1' => 23,
    'RexVar2' => 24, 'RexVar3' => 25, 'RexVar4' => 26,
    'RexVar5' => 27, 'RexVar6' => 28, 'RexVar7' => 29,
    'RexVar8' => 30, 'RexVar9' => 31, 'RexVar10' => 32,
    'Pickup Image Front' => 16, 'Pickup Image Back' => 17,
    'Pickup Variable Front' => 18, 'Pickup Variable Back' => 19,
    'Pickup Card Front' => 20, 'Pickup Card Back' => 21, 'Subset' => 10,
    'Legal' => 15, 'Do Not Compose' => 22);

$subsetColumnArray = array('font' => array('bold' => true, 'underline' => PHPExcel_Style_Font::UNDERLINE_SINGLE));

$current_sheet_index = 0;
// make all the sheets
foreach ($components as $component) {
    $current_sheet = $objPHPExcel->setActiveSheetIndex($current_sheet_index);
    $newSheet = clone $current_sheet;
    $newSheet->setTitle(substr($component['name'], 0, 31));
    $newSheetIndex = $current_sheet_index + 1;
    $objPHPExcel->addSheet($newSheet, $newSheetIndex);

    $current_sheet_index++;
}

// get rid of the sample sheet that comes with the original doc
$objPHPExcel->removeSheetByIndex(0);

$current_sheet_index = 0;
// fill the new sheets with the sample subset data
foreach ($components as $component) {
    $current_sheet = $objPHPExcel->setActiveSheetIndex($current_sheet_index);
    $current_sheet->freezePane('B2');
    $subsets = $subsetsTable->fetchByComponent($component, null, true);
    $current_sub_ln = $opts['sheet_start_ln'];
    foreach ($subsets as $subset) {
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

if (file_exists($new_file_name)) {
    unlink($new_file_name);
}

$objWriter->save($new_file_name);

header("Location: {$new_file_name}");
