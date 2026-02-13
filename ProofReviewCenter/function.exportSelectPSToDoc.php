<?php

require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/CachedObjectStorageFactory.php");
require_once(PATH_APPLICATION_BASE . "Excel_V2/phpexcel/Classes_new/PHPExcel/Settings.php");

function exportSelectPSToDoc($centerRes)
{
    $cacheMethod = PHPExcel_CachedObjectStorageFactory::cache_to_phpTemp;
    $cacheSettings = array('memoryCacheSize' => '1MB');
    PHPExcel_Settings::setCacheStorageMethod($cacheMethod, $cacheSettings);
    $objPHPExcel = new PHPExcel();
    $current_sheet = $objPHPExcel->getActiveSheet();
    $current_sheet->setTitle('Proof Sets');
    $current_row = 1;

    $firstRow = $centerRes[0];
    unset($firstRow['id']);
    unset($firstRow['link']);
    unset($firstRow['assigned_to']);
    unset($firstRow['file_name']);
    unset($firstRow['first_card_in_proof_link']);
    ksort($firstRow);
    $headers = array_keys($firstRow);
    exportSelectPSToDocAddRow($headers, $current_sheet, $current_row);

    foreach ($centerRes as $proofSet) {
        unset($proofSet['id']);
        unset($proofSet['link']);
        unset($proofSet['assigned_to']);
        unset($proofSet['file_name']);
        unset($proofSet['first_card_in_proof_link']);
        ksort($proofSet);
        exportSelectPSToDocAddRow(array_values($proofSet), $current_sheet, $current_row);
    }

    /*$current_sheet->getColumnDimension('A')->setWidth(14);
    $current_sheet->getColumnDimension('B')->setWidth(56);
    $current_sheet->getColumnDimension('C')->setWidth(15);
    $current_sheet->getColumnDimension('D')->setWidth(18);
    $current_sheet->getColumnDimension('E')->setWidth(24);*/

    $style = array(
        'font' => array(
            'bold' => true,
            //'size' => 15,
        ),
    );

    $current_sheet
        ->getStyle("A1:J1")
        ->applyFromArray($style);

    $objWriter = new PHPExcel_Writer_Excel2007($objPHPExcel);
    $fileName = "SelectProofSet_Export_" . date("Y-m-d_H-i-s") . '.xlsx';
    $localPath = 'RequestReports/misc-files/' . $fileName;
    $objWriter->save(PATH_APPLICATION_BASE . $localPath);
    $downloadLink = URL_APPLICATION_BASE . $localPath;
    return $downloadLink;
}

function exportSelectPSToDocAddRow($row, &$current_sheet, &$current_row)
{
    $current_sheet->fromArray($row, null, 'A' . $current_row);
    //$current_sheet->getStyle('J' . $current_row)->getAlignment()->setWrapText(true);
    //$current_sheet->getRowDimension($current_row)->setRowHeight(-1);
    $current_row++;
}
