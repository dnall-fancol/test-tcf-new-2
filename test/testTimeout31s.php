<?php

require_once('../login/loginChecker.php');

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

require_once("includes/getExcelInfo.php");
require_once("includes/SLVerification.php");

echo "Start: " . date("Y-m-d H:i:s") . "\n";

$theExcelDoc = new GenerateHTML("../Excel_V2/excel-files/24TBUS_VERSION212KTEST.xlsx");

$sheetsToUseArray = GetExcelInfo::getSheetsToUseArray(
    "BASE,INSERT,AUTOGRAPH,RELIC,AUTOGRAPH RELIC,PACKAGING,SELL SHEET",
    array("TBUS BASE", "notes", "SKU SHEET - Summary", "notes", "PCR")
);

$objPHPExcel = $theExcelDoc->GenerateExcelObj($sheetsToUseArray, true, "24TBUS");

echo "End: " . date("Y-m-d H:i:s") . "\n";

