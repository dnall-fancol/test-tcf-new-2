<?php
if (defined('CLI') && CLI) {
    if (stripos(__FILE__, 'c:\\toppscardfactory\\') !== false) {
        require_once('C:\\ToppsCardFactory\\includes\\config.inc.php');
    }

    require_once(PATH_APPLICATION_BASE . 'includes\\class.Projects.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.Components.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.Subsets.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.SubsetPanels.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.Cards.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.Users.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.CardPanels.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.SubjectLists.php');
    require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.ProofGroups.php');
    require_once(PATH_APPLICATION_BASE . 'ProofReviewCenter\\class.CardPanelSide.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\function.NoResponseCurlRequest.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.ColumnAliasMapping.php');
    require_once(PATH_APPLICATION_BASE . 'includes\\class.PickupCardHelper.php');
} else {
    require_once('../includes/config.inc.php');
    require_once('../includes/class.Projects.php');
    require_once('../includes/class.Components.php');
    require_once('../includes/class.Subsets.php');
    require_once('../includes/class.SubsetPanels.php');
    require_once('../includes/class.Cards.php');
    require_once('../includes/class.Users.php');
    require_once('../includes/class.CardPanels.php');
    require_once('../includes/class.SubjectLists.php');
    require_once('../ProofReviewCenter/class.ProofGroups.php');
    require_once('../ProofReviewCenter/class.CardPanelSide.php');
    require_once('../includes/function.NoResponseCurlRequest.php');
    require_once('../includes/class.ColumnAliasMapping.php');
    require_once('../includes/class.PickupCardHelper.php');
}

class GetExcelInfo
{
    public $excelFile;
    public $errors;
    public static $sheet_index_arr = array();

    public function __construct($excelFile)
    {
        $this->excelFile = $excelFile;
    }

    public function getSubjectListInfo($projectID, $excelFileName, $writeToDb = null, $addNote = null, $importLog = null, $userId = null,
                                       $idOfSubjectListRow = null, $subsets_used = null)
    {
        $subjectListsTable = new SubjectLists();
        $res_sl = mysql_query("SELECT file_name, list_version, notes, id, uploaded_file_name FROM subject_lists WHERE project_id={$projectID} ORDER BY id DESC LIMIT 1");
        $getVersionRow = mysql_fetch_assoc($res_sl);

        $subjectListInfo['previousFilename'] = ($getVersionRow['file_name'] == '') ? 'None found' : $getVersionRow['file_name'];

        if ($getVersionRow && !empty($getVersionRow['uploaded_file_name'])) {
            $subjectListInfo['previousFilename'] = $getVersionRow['uploaded_file_name'];
        }

        $subjectListInfo['previousVersion'] = ($getVersionRow['list_version'] == '') ? 0 : $getVersionRow['list_version'];

        $insertDataSubject['project_id'] = $projectID;
        $insertDataSubject['file_name'] = $excelFileName;

        if ($writeToDb != null) {
            $insertDataSubject['notes'] = $addNote;

            if ($importLog != null) {
                $insertDataSubject['import_log'] = $importLog;
            }

            if ($userId && !empty($userId)) {
                $insertDataSubject['user_id'] = $userId;
            } else {
                @session_start();
                if (isset($_SESSION['Login']['UserID']) && !empty($_SESSION['Login']['UserID']))
                    $insertDataSubject['user_id'] = $_SESSION['Login']['UserID'];
                else
                    $insertDataSubject['user_id'] = 0;
            }

            $insertDataSubject['completed_upload'] = '1';

            if (!empty($subsets_used)) {
                $insertDataSubject['subsets_used'] = $subsets_used;
            }

            if ($idOfSubjectListRow) {
                $where[] = $subjectListsTable->getAdapter()->quoteInto('id = ?', $idOfSubjectListRow);
                $subjectListsTable->update($insertDataSubject, $where);
            } else {
                $insertDataSubject['list_version'] = self::getVersionFromSubjectFileName($excelFileName);
                $subjectListsTable->insert($insertDataSubject);
            }
        }

        $subjectListInfo['uploadedFilename'] = $excelFileName;

        if (isset($_REQUEST) && !empty($_REQUEST['uploadedFileName'])) {
            $subjectListInfo['uploadedFilename'] = $_REQUEST['uploadedFileName'];
        }

        if (isset($insertDataSubject['list_version'])) {
            $subjectListInfo['uploadedVersion'] = $insertDataSubject['list_version'];
        }

        $subjectListInfo['notes'] = $getVersionRow['notes'];
        $subjectListInfo['subjectListId'] = $getVersionRow['id'];

        return $subjectListInfo;
    }

    public function checkIfUploadedBefore($projectID)
    {
        $res = mysql_query("SELECT id FROM subject_lists WHERE project_id={$projectID}");
        return (mysql_num_rows($res) > 0);
    }

    public static function getVersionFromSubjectFileName($name)
    {
        $pos = stripos($name, '_VERSION');
        $versionStart = $pos + 8; // the version number will begin directly after _VERSION
        $version = '';

        for ($i = $versionStart; $i < strlen($name); $i++) {
            if (is_numeric($name[$i])) {
                $version .= $name[$i];
            } else {
                break;
            }
        }

        if (is_numeric($version) === true) {
            if ((int)$version == $version) {
                return $version;
            }

            return self::getVersionFromSubjectFileNameWithBrackets($name);
        }

        return self::getVersionFromSubjectFileNameWithBrackets($name);
    }

    public static function getVersionFromSubjectFileNameWithBrackets($name)
    {
        $pos = stripos($name, '(');
        $pos2 = stripos($name, ')');
        $version = preg_replace("/[^0-9]/", '', substr($name, $pos + 1, $pos2 - $pos - 1));

        if (is_numeric($version) === true) {
            if ((int)$version == $version) {
                return $version;
            }

            return '0';
        }

        return '0';
    }

    // this method will remove ignored components from the column mappings
    public static function slice_field_mapping(&$field_mapping, $sheet_map, $hid_comps_)
    {
        $hid_comps_ = trim($hid_comps_);

        if (!empty($hid_comps_)) {
            $hid_comps_ = explode(",", $hid_comps_);

            foreach ($hid_comps_ as $hid_comp_) {
                $hid_comp_ = trim($hid_comp_);
                $key_of_sheet_in_entire_map = array_search($hid_comp_, $sheet_map);

                if ($key_of_sheet_in_entire_map !== false) {
                    array_splice($field_mapping, $key_of_sheet_in_entire_map, 1);
                }
            }
        }
    }

    public function createSheetsColumnArray($objPHPExcel, $type, $verification = null, $projectID)
    {
        // this method takes the excel object and creates an array based on the individual sheets and columns
        $i = 0;
        $empty_in_a_row = 0;

        foreach ($objPHPExcel->getAllSheets() as $objWorksheet) {
            self::$sheet_index_arr[$i] = $objWorksheet->getTitle();

            foreach ($objWorksheet->getRowIterator() as $row) {
                $cellIterator = $row->getCellIterator();
                $cellIterator->setIterateOnlyExistingCells(false);

                foreach ($cellIterator as $cell) {

                    //set array keys equal to the sheet names and set the values to the column names
                    if ($type === 'name') {
                        $sheetsArray[] = $objWorksheet->getTitle();  //this gives us an array of the sheet names. need the sheet index to call that sheet again during verification
                    } else {
                        $cell_val = $cell->getValue();
                        $sheetsArray[$i][] = $cell_val; // this gives us the sheet index for php excel to use later

                        if (trim($cell_val) == '') {
                            $empty_in_a_row++;
                        } else {
                            $empty_in_a_row = 0;
                        }
                    }

                    if ($empty_in_a_row > 15) {
                        break; // if there are this many empty spaces between columns, something is wrong. Stop reading the lines.
                    }
                }

                // only get the first row to make the columns array
                break;
            }

            $empty_in_a_row = 0;
            $i++;
        }

        // ensure that no single sheet has multiple same name columns
        if ($verification == null) {
            foreach ($sheetsArray as $sheetKey => $sheetValue) {
                $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey, $objPHPExcel);

                if (!StuffToExclude::SheetExcludeArray($sheetName, $projectID)) {
                    $columnsInSheet = array();
                    foreach ($sheetsArray[$sheetKey] as $columnKey => $columnValue) {

                        if (in_array($columnValue, $columnsInSheet)) {

                            $sheetName = $this->getComponentSheetNameFromIndex($sheetKey, $objPHPExcel);

                            if ($columnValue == '') {
                                //$errors[] = "Blank columns in sheet($sheetName).";
                            } else {
                                $errors[] = "Duplicate columns($columnValue) in sheet($sheetName).";
                            }

                        } else {
                            $columnsInSheet[] = $columnValue;
                        }
                    }

                    unset($columnsInSheet);
                }
            }
        }

        if (isset($errors)) {
            $this->errorHandler(($errors));
        }

        return $sheetsArray;
    }

    public static function createArrayFromSheets($objPHPExcel, $for = null, $projectID = null, &$clearedRowsArray = null, &$sheetsWithUserDefinedColumns = null, $start_index = 0)
    {
        $i = $start_index;
        $sheetArray = array();
        self::$sheet_index_arr = array();

        foreach ($objPHPExcel->getAllSheets() as $sheet) {
            $sheet_title = $sheet->getTitle();

            if ($for === null) {
                $sheetArray[$i] = $sheet->toArray();
            } else {
                $sheetArray[$i] = array();
                $sheet->{$for}($sheetArray[$i], $projectID, $clearedRowsArray, $sheetsWithUserDefinedColumns, $i);
                if ($sheetArray[$i] === null) {
                    unset($sheetArray[$i]);
                    continue;
                }
            }

            self::$sheet_index_arr[$i] = $sheet_title;
            $i++;
        }

        return $sheetArray;
    }

    public function errorHandler($errorToAddArray)
    {
        foreach ($errorToAddArray as $errorValue) {
            $this->errors[] = $errorValue;
        }
    }

    public static function getSheetsToUseArray($sheetsAvailableToUse, $sheetsToNotUse = null)
    {
        if (isset($sheetsAvailableToUse)) {
            $sheetsToUseArray = explode(',', $sheetsAvailableToUse);

            foreach ($sheetsToUseArray as $sheetToUseKey => $sheetToUseVal) {
                if (empty($sheetToUseVal)) {
                    unset($sheetsToUseArray[$sheetToUseKey]);
                } else if (is_array($sheetsToNotUse) && in_array($sheetToUseVal, $sheetsToNotUse)) {
                    unset($sheetsToUseArray[$sheetToUseKey]);
                }
            }
        } else {
            $sheetsToUseArray = null;
        }

        return $sheetsToUseArray;
    }

    public function SaveCompletePHPExcelObjectToDb($idOfSubjectListRow)
    {
        $setReadDataOnly = false;
        $sheetsToLoadArray = null;
        $objPHPExcel = $this->GenerateExcelObj($sheetsToLoadArray, $setReadDataOnly);
        $db_safe_excel_object = base64_encode(serialize($objPHPExcel));
        mysql_query("UPDATE subject_lists SET excel_php_object='{$db_safe_excel_object}' WHERE id={$idOfSubjectListRow}");

        if (mysql_error()) {
            require_once('Zend/Mail.php');
            require_once('Zend/Mail/Transport/Smtp.php');
            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();
            $mail->addTo("kevinrio@gmail.com", "Kevin Rio");
            $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
            $mail->setSubject("Excel object error");
            $emailBody = "SL id = {$idOfSubjectListRow} <br/><br/>" . mysql_error();
            $mail->setBodyHtml($emailBody);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }
    }

    public function SaveCompletePHPExcelObjectToExcelFile($row, $objPHPExcel)
    {
        require_once("phpexcel/Classes_new/PHPExcel.php");
        require_once("phpexcel/Classes_new/PHPExcel/IOFactory.php");
        require_once("phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");

        if (substr($row['file_name'], -1) == 'x') {
            $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, "Excel2007");
        } else {
            require_once("phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");
            $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
        }

        $objWriter->setPreCalculateFormulas(false);
        $objWriter->save("excel-files/{$row['file_name']}");
    }

    public static function addToGetExcelInfoLogFile($fp, $msg)
    {
        if ($fp) {
            $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
            fwrite($fp, $line);
        }
    }

    public function GenerateExcelObj($sheetsToLoadArray = null, $setReadDataOnly = true, $project_id = null,
                                     $return_only_sheet_names = false, $fpLog = null)
    {
        self::addToGetExcelInfoLogFile($fpLog, "Starting GenerateExcelObj");

        // this method loads the excel file and creates an object that can be used to iterate and read through it
        if (defined('CLI') && CLI) {
            require_once(PATH_APPLICATION_BASE . "Excel_V2\\phpexcel\\Classes_new\\PHPExcel.php");
        } else {
            require_once("phpexcel/Classes_new/PHPExcel.php");
        }

        if ($sheetsToLoadArray && is_array($sheetsToLoadArray)) {
            $sheets_to_load_only = $sheetsToLoadArray;
        } else {
            $sheets_to_load_only = null;
        }

        // check whether to use excel5 or 07 reader
        $ext_last = substr($this->excelFile, -1);

        if ($ext_last === 'x') {
            if (defined('CLI') && CLI) {
                require_once(PATH_APPLICATION_BASE . "Excel_V2\\phpexcel\\Classes_new\\PHPExcel\\Cell\\AdvancedValueBinder.php");
                require_once(PATH_APPLICATION_BASE . "Excel_V2\\phpexcel\\Classes_new\\PHPExcel\\IOFactory.php");
            } else {
                require_once("phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
                require_once("phpexcel/Classes_new/PHPExcel/IOFactory.php");
            }

            $objReader = PHPExcel_IOFactory::createReader('Excel2007');
        } else {

            if (defined('CLI') && CLI) {
                require_once(PATH_APPLICATION_BASE . "Excel_V2\\phpexcel\\Classes_new\\PHPExcel\\Reader\\Excel5.php");
                require_once(PATH_APPLICATION_BASE . "Excel_V2\\phpexcel\\Classes_new\\PHPExcel\\Cell\\AdvancedValueBinder.php");
                require_once(PATH_APPLICATION_BASE . "Excel_V2\\phpexcel\\Classes_new\\PHPExcel\\IOFactory.php");
            } else {
                require_once("phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
                require_once("phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
                require_once("phpexcel/Classes_new/PHPExcel/IOFactory.php");
            }

            $objReader = new PHPExcel_Reader_Excel5();
        }

        self::addToGetExcelInfoLogFile($fpLog, "End create reader");

        $worksheets_in_file = $objReader->listWorksheetNames($this->excelFile);

        self::addToGetExcelInfoLogFile($fpLog, "End list worksheet names");

        if ($return_only_sheet_names) {
            return $worksheets_in_file;
        }

        // new workbooks can have over a dozen sheets that we don't want to load.
        // get the components that could be in the sheet and ignore the others
        if (!$sheets_to_load_only && $project_id && $setReadDataOnly) {
            $componentsClass = new Components();
            $components = $componentsClass->fetchByProject($project_id);
            if (count($components)) {
                foreach ($components as $component) {
                    $arr_search_k = array_search($component['name'], $worksheets_in_file);
                    if ($arr_search_k !== false) {
                        if (!is_array($sheets_to_load_only)) $sheets_to_load_only = array();
                        $sheets_to_load_only[$arr_search_k] = $component['name'];
                    }
                }
            }
        }

        self::addToGetExcelInfoLogFile($fpLog, "End get component sheet names");

        if ($sheets_to_load_only) {
            $objReader->setLoadSheetsOnly($sheets_to_load_only);
        }

        self::addToGetExcelInfoLogFile($fpLog, "End set load sheets only");

        if ($setReadDataOnly) {
            $objReader->setReadDataOnly(true);
        }

        self::addToGetExcelInfoLogFile($fpLog, "End set read data only");

        return $objReader->load($this->excelFile);
    }

    public static function getComponentSheetNameFromIndex($sheetIndex, $objPHPExcel = null)
    {
        if ($objPHPExcel) {
            $objPHPExcel->getAllSheets();
            $objPHPExcel->setActiveSheetIndex($sheetIndex);
            $objWorksheet3 = $objPHPExcel->getActiveSheet();
            $sheetName = $objWorksheet3->getTitle();
        } else {
            if (isset(self::$sheet_index_arr[$sheetIndex])) {
                $sheetName = self::$sheet_index_arr[$sheetIndex];
            } else {
                $sheetName = $sheetIndex;
            }
        }

        return $sheetName;
    }

    public function getMappedDBArray($projectInfo, &$to_use_map_key)
    {
        if (!empty($projectInfo['sheet_column_map_assoc'])) {
            $map = $projectInfo['sheet_column_map_assoc'];
            $to_use_map_key = 'SheetName';
        } else {
            $map = $projectInfo['subject_list_field_mapping'];
            $to_use_map_key = 'sheetKey';
        }

        return json_decode($map, true);
    }

    public function get_comps_in_project($projectID)
    {
        $res_chk_comp = mysql_query("SELECT co.name FROM components co WHERE co.project_id={$projectID}");
        $comps_in_proj = array();

        while ($row_co = mysql_fetch_assoc($res_chk_comp)) {
            $comps_in_proj[] = $row_co['name'];
        }

        return $comps_in_proj;
    }
}

class GenerateHTML extends GetExcelInfo
{

    public function __construct($excelFile)
    {
        parent::__construct($excelFile);
    }

    public function generateSheetForms($sheetsArray, $objPHPExcel, $mappedDBArray, $projectID, $mapdb_key_to_use = 'sheetKey', $return_type = 'html')
    {
        if ($return_type === 'array') {
            $html = array();
        } else {
            $html = '';
        }

        $colsDefaultHidden = array('product_builder_json', 'product_builder_has_autos', 'product_builder_has_relics',);

        foreach ($sheetsArray as $sheetKey => $sheetValue) {

            $SheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey, $objPHPExcel);
            if (!StuffToExclude::SheetExcludeArray($SheetName, $projectID)) {
                if ($return_type === 'html') {
                    $sheetKeyNoSpace = str_replace(' ', '_', $sheetKey);
                    $html .= "<div class='sheet' id='{$sheetKeyNoSpace}'>";
                    $html .= "<h3>{$SheetName}</h3>";
                }

                //get the hard-coded columns
                $preNamedColumnsArr = HardCodedVars::MappingColumns();
                $options = array();

                if ($mapdb_key_to_use === 'SheetName') {
                    $map_db_sht_k = $SheetName;
                } else {
                    $map_db_sht_k = $sheetKey;
                }

                foreach ($preNamedColumnsArr as $columnValue) {

                    if ($return_type === 'array') {
                        if (!isset($html[$SheetName])) $html[$SheetName] = array();
                    } else {
                        $class = 'colsel_' . str_replace(' ', '_', $columnValue);
                        $sel_wrap_classes = array($class);

                        if (in_array($columnValue, $colsDefaultHidden, true)) {
                            $sel_wrap_classes[] = 'hide-map-col';
                        }

                        $html .= "<div class='" . implode(' ', $sel_wrap_classes) . "'>";
                        $html .= "<h6>{$columnValue}</h6><br />";
                        $html .= "<select class='dropDownBox' name='{$SheetName}[{$columnValue}]'>";
                        $html .= "<option value=''></option>";
                    }

                    foreach ($sheetsArray[$sheetKey] as $preDefinedColumnskey => $preDefinedColumns) {
                        // if mapped, use that match
                        if (is_array($mappedDBArray)
                            && array_key_exists($map_db_sht_k, $mappedDBArray)
                            && array_key_exists($columnValue, $mappedDBArray[$map_db_sht_k])
                            && !empty($mappedDBArray[$map_db_sht_k][$columnValue])
                            && in_array($mappedDBArray[$map_db_sht_k][$columnValue], $sheetsArray[$sheetKey])) {

                            if (!in_array($mappedDBArray[$map_db_sht_k][$columnValue], $options)) {
                                if ($return_type === 'array') {
                                    //AutoUploadSLDrop::debug_email_error(array($html, $SheetName, $columnValue));
                                    $html[$SheetName][$columnValue] = $mappedDBArray[$map_db_sht_k][$columnValue];
                                } else {
                                    $html .= "<option value='{$mappedDBArray[$map_db_sht_k][$columnValue]}' selected>{$mappedDBArray[$map_db_sht_k][$columnValue]}</option>";
                                }
                            }

                            $options[] = $mappedDBArray[$map_db_sht_k][$columnValue];
                            unset($sheetsArray[$sheetKey][$columnValue]);
                            unset($mappedDBArray[$map_db_sht_k][$columnValue]);
                        } else if ($columnValue == $preDefinedColumns && !empty($mappedDBArray[$map_db_sht_k][$columnValue]) && $columnValue == $mappedDBArray[$map_db_sht_k][$columnValue]) {
                            if (!in_array($mappedDBArray[$map_db_sht_k][$columnValue], $options)) {
                                if ($return_type === 'array') {
                                    $html[$SheetName][$columnValue] = $mappedDBArray[$map_db_sht_k][$columnValue];
                                } else {
                                    $html .= "<option value='{$mappedDBArray[$map_db_sht_k][$columnValue]}' selected>{$mappedDBArray[$map_db_sht_k][$columnValue]}</option>";
                                }
                            }

                            $options[] = $mappedDBArray[$map_db_sht_k][$columnValue];
                            unset($sheetsArray[$sheetKey][$preDefinedColumnskey]);
                            unset($mappedDBArray[$map_db_sht_k][$columnValue]);
                        } else if ($columnValue == $preDefinedColumns
                            && (empty($mappedDBArray[$map_db_sht_k])
                                || count(array_unique($mappedDBArray[$map_db_sht_k])) <= 1
                                || in_array($columnValue, $colsDefaultHidden, true))) {
                            if (!in_array($preDefinedColumns, $options)) {
                                if ($return_type === 'array') {
                                    $html[$SheetName][$columnValue] = $preDefinedColumns;
                                } else {
                                    $html .= "<option value='{$preDefinedColumns}' selected>{$preDefinedColumns}</option>";
                                }
                            }

                            $options[] = $preDefinedColumns;
                            unset($sheetsArray[$sheetKey][$preDefinedColumnskey]);

                            if (in_array($columnValue, $colsDefaultHidden, true)
                                && isset($mappedDBArray[$map_db_sht_k][$columnValue])) {
                                unset($mappedDBArray[$map_db_sht_k][$columnValue]);
                            }
                        }
                    }

                    foreach ($sheetsArray[$sheetKey] as $preDefinedColumnsNotAuto) {
                        $preDefinedColumnsNotAuto_trim = trim($preDefinedColumnsNotAuto);
                        if (empty($preDefinedColumnsNotAuto_trim)) continue;
                        if (in_array($preDefinedColumnsNotAuto, $colsDefaultHidden, true)) continue;
                        // iterate through the columns that don't match and set them as possible options
                        if (is_array($preNamedColumnsArr) && is_array($mappedDBArray) && array_key_exists($map_db_sht_k, $mappedDBArray) && is_array($mappedDBArray[$map_db_sht_k])) {
                            if (/*!in_array($preDefinedColumnsNotAuto, $preNamedColumnsArr) && */ !in_array($preDefinedColumnsNotAuto, $mappedDBArray[$map_db_sht_k])) {
                                if (!in_array($preDefinedColumnsNotAuto, $options)) {
                                    if ($return_type === 'html') {
                                        $html .= "<option value='{$preDefinedColumnsNotAuto}'>{$preDefinedColumnsNotAuto}</option>";
                                    }
                                }
                            }
                        } else if (!in_array($preDefinedColumnsNotAuto, $preNamedColumnsArr)) {
                            if (!in_array($preDefinedColumnsNotAuto, $options)) {
                                if ($return_type === 'html') {
                                    $html .= "<option value='{$preDefinedColumnsNotAuto}'>{$preDefinedColumnsNotAuto}</option>";
                                }
                            }
                        }
                    }

                    if ($return_type === 'html') {
                        $html .= "</select>";
                        $html .= "</div>";
                    }
                }

                if ($return_type === 'html') {
                    $html .= "</div>";
                }
            }
        }

        return $html;
    }
}

class StuffToExclude
{
    private static $projectsTable;
    private static $projectInfoMap = array();

    // the sheet names to exclude from the forms
    public static function SheetExcludeArray($compare, $id)
    {
        if (self::$projectsTable === null) {
            self::$projectsTable = new Projects();
        }

        if (!isset(self::$projectInfoMap[$id])) {
            self::$projectInfoMap[$id] = self::$projectsTable->fetchById($id);
        }

        if (self::$projectInfoMap[$id]) {
            return self::SheetShouldBeExcluded($compare, self::$projectInfoMap[$id]);
        }

        return false;
    }

    public static function SheetShouldBeExcluded($compare, Project $project)
    {
        // sheetsToUse should technically be called sheetsToNotUse
        // because it is a list of sheets that don't match component names
        $excludeArray = explode("/", $project['sheetsToUse']);

        if (in_array((string)$compare, $excludeArray, true)) {
            return true;
        }

        return false;
    }
}

class HardCodedVars
{
    public static $columnNamesArray = array(
        'Card ID', 'Panel ID', 'Subject Num', 'Plate Change ID', 'Card Number',
        'First Name', 'Last Name', 'Team', 'Position', 'Form',
        'Subset', 'Legal', 'Orientation', 'Board',
        'Pickup Image Front', 'Pickup Image Back', 'Pickup Card Front',
        'Pickup Card Back', 'Pickup Variable Front',
        'Pickup Variable Back', 'Card Title', 'Inactive',
        'RexVar1', 'RexVar2', 'RexVar3', 'RexVar4', 'RexVar5', 'RexVar6',
        'RexVar7', 'RexVar8', 'RexVar9', 'RexVar10',
        'RexVar11', 'RexVar12', 'RexVar13', 'RexVar14', 'RexVar15', 'RexVar16',
        'RexVar17', 'RexVar18', 'RexVar19', 'RexVar20',
        'RexVar21', 'RexVar22', 'RexVar23', 'RexVar24', 'RexVar25',
        'Alternate', 'Exclude From Checklist', 'Do Not Compose', 'Total Card Quantity',
        'Design', 'Sell Sheet Image', 'Box Image', 'Base',
        'Parallel 1', 'Parallel 2', 'Parallel 3', 'Parallel 4',
        'Parallel 5', 'Parallel 6', 'Parallel 7', 'Parallel 8', 'Parallel 9',
        'Parallel 10', 'Parallel 11', 'Parallel 12', 'Parallel 13',
        'Parallel 14', 'Parallel 15', 'Parallel 16', 'Parallel 17',
        'Parallel 18', 'Parallel 19', 'Parallel 20',
        'Parallel 21',
        'Parallel 22',
        'Parallel 23',
        'Parallel 24',
        'Parallel 25',
        'Parallel 26',
        'Parallel 27',
        'Parallel 28',
        'Parallel 29',
        'Parallel 30',
        'Parallel 31',
        'Parallel 32',
        'Parallel 33',
        'Parallel 34',
        'Parallel 35',
        'Parallel 36',
        'Parallel 37',
        'Parallel 38',
        'Parallel 39',
        'Parallel 40',
        'Parallel 41',
        'Parallel 42',
        'Parallel 43',
        'Parallel 44',
        'Parallel 45',
        'Parallel 46',
        'Parallel 47',
        'Parallel 48',
        'Parallel 49',
        'Parallel 50',
        'Parallel 51',
        'Parallel 52',
        'Parallel 53',
        'Parallel 54',
        'Parallel 55',
        'Parallel 56',
        'Parallel 57',
        'Parallel 58',
        'Parallel 59',
        'Parallel 60',
        'Quantity 1', 'Quantity 2', 'Quantity 3', 'Quantity 4', 'Quantity 5', 'Quantity 6',
        'Quantity 7', 'Quantity 8', 'Quantity 9', 'Quantity 10',
        'Quantity 11', 'Quantity 12', 'Quantity 13', 'Quantity 14', 'Quantity 15',
        'Quantity 16', 'Quantity 17', 'Quantity 18', 'Quantity 19', 'Quantity 20',
        'Alternate Quantity 1', 'Alternate Quantity 2', 'Alternate Quantity 3',
        'Alternate Quantity 4', 'Alternate Quantity 5',
        'Alternate Quantity 6', 'Alternate Quantity 7', 'Alternate Quantity 8',
        'Alternate Quantity 9', 'Alternate Quantity 10',
        'Topps Subject ID', 'Auto Total', 'Auto Type', 'Relic Type',
        'Prospect',
        'Multi-Signer',
        'Sell Sheet',
        'Inscription',
        'Inscription Detail',
        'product_builder_json',
        'product_builder_has_autos',
        'product_builder_has_relics',
    );

    // the hardcoded columns to check for when new excel documents are uploaded
    public static function MappingColumns()
    {
        return self::$columnNamesArray;
    }

    // if these columns exist, they need to be checked
    public static function VerifyOptionalColumns()
    {
        return array(
            'Orientation',
            'Board',
            'Pickup Image Front',
            'Pickup Image Back',
            'Pickup Variable Front',
            'Pickup Variable Back',
            'Plate Change ID',
            'Do Not Compose',
            'Pickup Card Front',
            'Pickup Card Back',
            'Base',
            'Parallel 1',
            'Parallel 2',
            'Parallel 3',
            'Parallel 4',
            'Parallel 5',
            'Parallel 6',
            'Parallel 7',
            'Parallel 8',
            'Parallel 9',
            'Parallel 10',
            'Parallel 11',
            'Parallel 12',
            'Parallel 13',
            'Parallel 14',
            'Parallel 15',
            'Parallel 16',
            'Parallel 17',
            'Parallel 18',
            'Parallel 19',
            'Parallel 20',
            'Parallel 21',
            'Parallel 22',
            'Parallel 23',
            'Parallel 24',
            'Parallel 25',
            'Parallel 26',
            'Parallel 27',
            'Parallel 28',
            'Parallel 29',
            'Parallel 30',
            'Parallel 31',
            'Parallel 32',
            'Parallel 33',
            'Parallel 34',
            'Parallel 35',
            'Parallel 36',
            'Parallel 37',
            'Parallel 38',
            'Parallel 39',
            'Parallel 40',
            'Parallel 41',
            'Parallel 42',
            'Parallel 43',
            'Parallel 44',
            'Parallel 45',
            'Parallel 46',
            'Parallel 47',
            'Parallel 48',
            'Parallel 49',
            'Parallel 50',
            'Parallel 51',
            'Parallel 52',
            'Parallel 53',
            'Parallel 54',
            'Parallel 55',
            'Parallel 56',
            'Parallel 57',
            'Parallel 58',
            'Parallel 59',
            'Parallel 60',
            'Quantity 1',
            'Quantity 2',
            'Quantity 3',
            'Quantity 4',
            'Quantity 5',
            'Quantity 6',
            'Quantity 7',
            'Quantity 8',
            'Quantity 9',
            'Quantity 10',
            'Alternate Quantity 1',
            'Alternate Quantity 2',
            'Alternate Quantity 3',
            'Alternate Quantity 4',
            'Alternate Quantity 5',
            'Auto Total',
            'Auto Type',
            'Relic Type',
            'Card Title',
            'product_builder_json',
        );
    }
}
