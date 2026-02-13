<?php

require_once('../login/loginChecker.php');

require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("../Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

// AND projects.code LIKE '21%'
$projectCategoryName = 'WWE';
$filePath = "misc-files/NSO_{$projectCategoryName}_" . date('Y_m_d') . uniqid("", true) . ".xls";

$subQ = "SELECT      
                    TRIM(card_subjects.first_name) as first_name,
                    TRIM(card_subjects.last_name) as last_name,
                    TRIM(card_subjects.team) as team,
                    TRIM(card_subjects.position) as position,
                    TRIM(card_subjects.legal) as legal,
                    CONCAT(card_subjects.first_name, card_subjects.last_name) name_concat
                FROM card_subjects
                INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
                INNER JOIN cards ON cards.id = card_panels.card_id
                INNER JOIN subsets ON subsets.id = cards.subset_id
                INNER JOIN components ON components.id = subsets.component_id
                INNER JOIN projects ON projects.id = components.project_id
                INNER JOIN project_categories ON projects.project_category_id = project_categories.id
                WHERE 
                    cards.active
                    AND projects.active
                    AND card_subjects.inactive = ''
                    AND card_subjects.alternate = ''
                    AND project_categories.name = '{$projectCategoryName}'
                    AND (TRIM(card_subjects.first_name) <> '' OR TRIM(card_subjects.last_name) <> '')
                GROUP BY card_subjects.first_name, card_subjects.last_name, card_subjects.team, card_subjects.position, card_subjects.legal
                ORDER BY card_subjects.first_name, card_subjects.last_name, card_subjects.team, card_subjects.position, card_subjects.legal";

$objReader = new PHPExcel_Reader_Excel5();
$objPHPExcel = $objReader->load("../info/SubjectGroups.xls");
$current_sheet = $objPHPExcel->setActiveSheetIndex(0);
$current_row = 1;

$current_sheet->getCellByColumnAndRow(0, $current_row)->setValue('First Name');
$current_sheet->getCellByColumnAndRow(1, $current_row)->setValue('Last Name');
$current_sheet->getCellByColumnAndRow(2, $current_row)->setValue('Team');
$current_sheet->getCellByColumnAndRow(3, $current_row)->setValue('Position');
$current_sheet->getCellByColumnAndRow(4, $current_row)->setValue('Legal');
$current_sheet->getCellByColumnAndRow(5, $current_row)->setValue('Name Concat');

$current_row++;

function add_row($row, &$current_sheet, &$current_row)
{
    $current_sheet->getCellByColumnAndRow(0, $current_row)->setValue($row['first_name']);
    $current_sheet->getCellByColumnAndRow(1, $current_row)->setValue($row['last_name']);
    $current_sheet->getCellByColumnAndRow(2, $current_row)->setValue($row['team']);
    $current_sheet->getCellByColumnAndRow(3, $current_row)->setValue($row['position']);
    $current_sheet->getCellByColumnAndRow(4, $current_row)->setValue($row['legal']);
    $current_sheet->getCellByColumnAndRow(5, $current_row)->setValue($row['name_concat']);

    $current_row++;
}

$subR = mysql_query($subQ);

while ($subRow = mysql_fetch_assoc($subR)) {
    add_row($subRow, $current_sheet, $current_row);
}

$current_sheet->getColumnDimension('A')->setWidth(30);
$current_sheet->getColumnDimension('B')->setWidth(30);
$current_sheet->getColumnDimension('C')->setWidth(30);
$current_sheet->getColumnDimension('D')->setWidth(30);
$current_sheet->getColumnDimension('E')->setWidth(30);
$current_sheet->getColumnDimension('F')->setWidth(30);

$current_sheet->setTitle("Subjects {$projectCategoryName}");

$objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
$objWriter->save($filePath);

header("Location: " . $filePath);
exit();
