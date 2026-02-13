<?php

class SLVerification
{
    private $sheetColumnMap;
    private $componentsTable;
    private $subsetsTable;
    private $subsetPanelsTable;
    private $project;
    private $blacklistedMap;
    private $subsetsInVerificationRequest = array();
    private $subsetsThatRequireBoard = array();
    private $listOfCardNumsInDocument = array();

    public $errors = array();
    public $components_with_errors = array();

    private static $componentsNameCheckCache = array();

    /**
     * @param array $sheetColumnMap A map with component/sheet names as keys and a map of their Excel column names and our internal column names.
     * @param Project $project
     */
    public function __construct($sheetColumnMap, Project $project)
    {
        $this->sheetColumnMap = $sheetColumnMap;
        $this->project = $project;

        $this->componentsTable = new Components();
        $this->subsetsTable = new Subsets();
        $this->subsetPanelsTable = new SubsetPanels();

        $licensingBlacklistSubjectsT = new LicensingBlacklistSubjects();
        $this->blacklistedMap = $licensingBlacklistSubjectsT->getBlacklistedMap();
    }

    // make sure that even if a sheet is disabled the mappings will still remain when enabled
    public function mergeOldColumnMappingWithNew($sheetColumnMap = null)
    {
        if (!$sheetColumnMap) {
            $sheetColumnMap = $this->sheetColumnMap;
        }

        $res = mysql_query("SELECT subject_list_field_mapping FROM projects WHERE id={$this->project->id} LIMIT 1");
        $row = mysql_fetch_assoc($res);
        $sub_list_map = json_decode($row['subject_list_field_mapping'], true);
        $newCombinedArrayForSave = $sheetColumnMap;

        if (!empty($sub_list_map)) {
            foreach ($sub_list_map as $sheetKey => $val) {
                if (is_numeric($sheetKey) && !array_key_exists($sheetKey, $newCombinedArrayForSave)) {
                    $newCombinedArrayForSave[$sheetKey] = $val;
                }
            }
        }

        return $newCombinedArrayForSave;
    }

    // for all sheets in the excel doc
    // check if the sheet name exists as a component name within the project
    public static function checkComponent($componentsArray, $projectID)
    {
        $componentsTable = new Components();

        foreach ($componentsArray as $key => $value) {
            $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($key);

            if (!StuffToExclude::SheetExcludeArray($sheetName, $projectID)) {
                $component = $componentsTable->fetchByNameAndProject($sheetName, $projectID);

                if (!$component) {
                    $noComponentMatchError[] = "There is no component $sheetName listed under that project.";
                    return $noComponentMatchError;
                }

                self::$componentsNameCheckCache[$sheetName] = $component;
            }
        }

        return true;
    }

    /**
     * @param string $filename
     * @param bool $return_as_array
     * @return array|mixed
     */
    public static function checkProjectCode($filename, $return_as_array = false)
    {
        $projectsT = new Projects();

        if (strpos($filename, '/') !== false) {
            $filenameOnly = basename($filename);
        } else {
            $filenameOnly = $filename;
        }

        if ($filenameOnly && strlen($filenameOnly) > 6) {
            $projectCodeFromFileName = substr($filenameOnly, 0, 6);

            if ($projectCodeFromFileName) {
                $project = $projectsT->fetchByCode($projectCodeFromFileName);

                if ($project) {
                    if ($return_as_array) {
                        return $project;
                    }

                    return $project['id'];
                }
            }
        }

        $filename = preg_replace("/[^a-zA-Z0-9\s]/", '', $filename);
        $projectInfo = $projectsT->fetchAll(null, "id DESC");

        foreach ($projectInfo as $project) {
            if (strpos($filename, $project['code']) !== false) {
                if ($return_as_array) {
                    return $project;
                }

                return $project['id'];
            }
        }

        return array("The project code associated with that filename cannot be found.");
    }

    private function addErrors($errorToAddArray)
    {
        foreach ($errorToAddArray as $errorValue) {
            $this->addError($errorValue);
        }
    }

    private function addError($errorValue)
    {
        $this->errors[] = $errorValue;
    }

    // during verification process, each sheet must have these columns
    public static function RequiredColumns(Project $project)
    {
        $req = array(
            'Card ID',
            'Panel ID',
            'Subject Num',
            'Subset',
            'Plate Change ID',
        );

        if ($project->requiresToppsSubjectIdOnSLUpload()) {
            $req[] = 'Topps Subject ID';
        }

        return $req;
    }

    /**
     * Go through the headers in their excel doc and make sure it has the required columns
     *
     * @param array $sheetsWithUserDefinedColumns This is just a map with each sheet/component and the list of headers they provided
     * @return bool
     */
    private function checkRequiredColumns($sheetsWithUserDefinedColumns)
    {
        // compare the required columns to what the user mapped
        $requiredColumns = self::RequiredColumns($this->project);

        // get rid of elements we don't care about here
        unset($sheetsWithUserDefinedColumns['excelFileName']);
        unset($sheetsWithUserDefinedColumns['addNote']);

        $notFoundErrors = array();

        // go through each sheet
        foreach ($sheetsWithUserDefinedColumns as $sheetKey => $sheetData) {
            // go through each required column and make sure it exists in the sheet
            foreach ($requiredColumns as $requiredValue) {
                if ($sheetData[$requiredValue] == '') {
                    // get the sheet name from the index
                    $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey);
                    $notFoundErrors[] = "Please map a $requiredValue for the $sheetName sheet.";
                    $this->components_with_errors[] = $sheetName;
                }
            }
        }

        if (count($notFoundErrors)) {
            $this->addErrors($notFoundErrors);
            return false;
        }

        return true;
    }

    private static function getActualRowErrorLine($rowGiven)
    {
        return $rowGiven + 1;
    }

    // check the subset name they give us. make sure it's part of the component they give us.
    // let the system know if it's a board. should probably use an enum.
    private function checkSingleSubset($subset, $component, $projectID)
    {
        $component = $this->componentsTable->fetchByNameAndProject($component, $projectID, true);
        $subset = $this->subsetsTable->fetchByNameAndComponent($subset, $component['id'], true);

        if ($subset) {
            if ($subset['proof_by_board'] == '1') {
                return 'ProofByBoard'; // subset exists and is set to proof by board // enum?
            }

            return true; // subset exists
        }

        return false; // subset does not exist
    }

    private static function findComponentFromNameInCache($name)
    {
        foreach (self::$componentsNameCheckCache as $component) {
            if ($name === $component->name) {
                return $component;
            }
        }

        return null;
    }

    // card ids 1000 to 9999
    // a better way to validate this might be to just regex a 4 char numeric string
    // a long time ago they could format ids differently, which is why the check for >= 14
    private function checkSingleCardID($cardID)
    {
        $cardID = (int)$cardID;

        if (empty($cardID)) {
            return false;
        }

        if (($cardID < 1000 || $cardID > 9999)
            && (int)$this->project->getYear() >= 14) {
            return false;
        }

        return true;
    }

    // DNC values. I can't remember all the possibilities off the top of my head
    // would need to look at what they've entered over time
    // this just tells the system that we will not be composed these cards
    // and that they can be referenced to another card that will be composed instead
    private static function checkDNC($val)
    {
        $val = trim($val);

        if (empty($val)) {
            return true;
        }

        if (is_numeric($val) && strlen($val) === 4) {
            return true;
        }

        if (strpos($val, "_") === false) {
            return false;
        }

        $split = explode('_', $val);

        if (count($split) !== 2) {
            return false;
        }

        if (!is_numeric($split[1]) || strlen($split[1]) !== 4) {
            return false;
        }

        if (strlen($split[0]) !== 6) {
            return false;
        }

        return true;
    }

    // check the panel code. default to A if blank. panels should exist in the project config within a subset.
    // this should really just validate A-Z capitalized
    private function checkPanel($sheetColumnValue, $sheetName, $sheetRowKey, $subsetName)
    {
        if ($sheetColumnValue == '') {
            $sheetColumnValue = 'A';
        }

        if ((bool)preg_match("/^[a-zA-Z]+$/", $sheetColumnValue)) {
            if (!empty($subsetName)) {
                $component = $this->componentsTable->fetchByNameAndProject($sheetName, $this->project->id, true);
                $subset = $this->subsetsTable->fetchByNameAndComponent($subsetName, $component['id'], true);

                if ($subset) {
                    $subID = $subset['id'];
                    $subsetPanel = $this->subsetPanelsTable->fetchByCodeAndSubset($sheetColumnValue, $subID, true);

                    if (!$subsetPanel) {
                        $this->addGenericError('panel', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), "Panel does not exist for this subset ({$subsetName}).");
                    }
                } else {
                    $this->addGenericError('panel', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), "Panel does not exist for this subset ({$subsetName}).");
                }
            }
        } else {
            $this->addGenericError('panel', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), "Panel can only be alpha characters.");
        }
    }

    // validate pickup images. multiple images can be entered using '/' as a separator
    private function checkPickupImage($sheetColumnValue, $sheetName, $sheetRowKey)
    {
        $varArr = explode('/', $sheetColumnValue);

        if (is_array($varArr)) {
            if (!empty($varArr[0])) {
                foreach ($varArr as $val10) {
                    if (!self::checkPickupImageVal(strtoupper(trim($val10)))) {
                        $this->addGenericError('pickup image', $sheetName, $sheetColumnValue, $sheetRowKey);
                    }
                }
            }
        } else if (!self::checkPickupImageVal(strtoupper(trim($sheetColumnValue)))) {
            $this->addGenericError('pickup image', $sheetName, $sheetColumnValue, $sheetRowKey);
        }
    }

    private function checkAutoType($autoTypeColVal, $sheetName, $sheetRowKey)
    {
        $autoTypeVal = strtolower(trim($autoTypeColVal));

        if ($autoTypeVal !== '') {
            $autoTypeFirst = $autoTypeVal[0];
            $validAutoTypes = array('o', 's', 'r', 'f', 'h');

            if (!in_array($autoTypeFirst, $validAutoTypes, true)) {
                $autoTypeListStr = strtoupper(implode(", ", $validAutoTypes));
                $this->addGenericError('auto type', $sheetName, $autoTypeColVal, $sheetRowKey, "Auto type should be blank or begin with: {$autoTypeListStr}");
            }
        }
    }

    private function checkRelicType($autoTypeColVal, $sheetName, $sheetRowKey)
    {
        $autoTypeVal = strtolower(trim($autoTypeColVal));

        if ($autoTypeVal !== '') {
            $autoTypeFirst = $autoTypeVal[0];
            $validAutoTypes = array('g', 'c', 'p', 'm', 't', 'e', 'a',);

            if (!in_array($autoTypeFirst, $validAutoTypes, true)) {
                $autoTypeListStr = strtoupper(implode(", ", $validAutoTypes));
                $this->addGenericError('relic type', $sheetName, $autoTypeColVal, $sheetRowKey, "Relic type should be blank or begin with: {$autoTypeListStr}");
            }
        }
    }
    
    private static function isValidJSON($string)
    {
        json_decode($string);
        return (json_last_error() == JSON_ERROR_NONE);
    }

    private function checkProductBuilderJSON($productBuilderJSON, $sheetName, $sheetRowKey)
    {
        if ($productBuilderJSON && !self::isValidJSON($productBuilderJSON)) {
            $this->addGenericError('product_builder_json', $sheetName, $productBuilderJSON, $sheetRowKey, "product_builder_json should be blank or contain valid json.");
        }
    }

    private function checkCardTitle($colVal, $sheetName, $sheetRowKey)
    {
        $len = strlen($colVal);

        if ($len > 510) {
            $this->addGenericError('card title', $sheetName, $colVal, $sheetRowKey, "Card titles have a max length of 510 characters. {$len} provided.");
        }
    }

    // orientation should be blank or be one of the values below
    // any case is fine. I believe during upload we format the value
    private function checkOrientation($orientationValue, $sheetName, $sheetRowKey)
    {
        if ($orientationValue == '') {
            return;
        }

        $low = strtolower($orientationValue);

        $match = $low === 'v'
            || $low === 'l'
            || $low === 'left'
            || $low === 'right'
            || $low === 'r'
            || $low === 'h'
            || $low === 'horizontal'
            || $low === 'vertical';

        if (!$match) {
            $this->addGenericError('orientation', $sheetName, $orientationValue, $sheetRowKey);
        }
    }

    // a bit of duplication.
    // some regex can be combined and overall refactor this and the check pickup card method as well.
    private static function checkPickupImageVal($var)
    {
        if ($var == '' || $var === "N/A" || $var === "NA" || $var === "na" || $var === "n/a") {
            return true;
        }

        // check the regular style of pickup without the splats at the end *
        if (strlen($var) === 6) {
            $regExpression = "(.{4})(F|B)(\d)";//1234F1
        } else if (strlen($var) === 7) {
            $regExpression = "(.{4})([A-z]{1})(F|B)(\d)";//1234AF1
        } else if (strlen($var) === 13) {
            $regExpression = "(.{6})_(.{4})(F|B)(\d)";//11ODBB_1234F1
        } else if (strlen($var) === 14) {
            $regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)(\d)";//11ODBB_1234AF1
        } else {
            $regExpression = false;
        }

        if ($regExpression && preg_match("/{$regExpression}/", $var)) {
            return true;
        }

        // check pickups with possible splats at end * (\*{1})
        if (strlen($var) === 7) {
            $regExpression = "(.{4})(F|B)(\d)(\*{1})";//1234F1*
        } else if (strlen($var) === 8) {
            $regExpression = "(.{4})([A-z]{1})(F|B)(\d)(\*{1})";//1234AF1*
        } else if (strlen($var) === 14) {
            $regExpression = "(.{6})_(.{4})(F|B)(\d)(\*{1})";//11ODBB_1234F1*
        } else if (strlen($var) === 15) {
            $regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)(\d)(\*{1})";//11ODBB_1234AF1*
        } else {
            $regExpression = false;
        }

        if ($regExpression && preg_match("/{$regExpression}/", $var)) {
            return true;
        }

        // check pickups with possible double splats at end ** (\*{2})
        if (strlen($var) === 8) {
            $regExpression = "(.{4})(F|B)(\d)(\*{2})";//1234F1**
        } else if (strlen($var) === 9) {
            $regExpression = "(.{4})([A-z]{1})(F|B)(\d)(\*{2})";//1234AF1**
        } else if (strlen($var) === 15) {
            $regExpression = "(.{6})_(.{4})(F|B)(\d)(\*{2})";//11ODBB_1234F1**
        } else if (strlen($var) === 16) {
            $regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)(\d)(\*{2})"; //11ODBB_1234AF1**
        } else {
            $regExpression = false;
        }

        return $regExpression && preg_match("/{$regExpression}/", $var);
    }

    // validate a pickup card value. this should be refactored and merged with PU images because it's so similar
    private static function checkPickupCard($var)
    {
        if ($var == '' || $var === "N/A" || $var === "NA" || $var === "na" || $var === "n/a") {
            return true;
        }

        if (strlen($var) === 4) {
            $regExpression = "(.{4})"; //1234
        } else if (strlen($var) === 5) {
            $regExpression = "(.{4})([A-z]{1})"; //1234F or 1234A
        } else if (strlen($var) === 6) {
            $regExpression = "(.{4})([A-z]{1})(F|B)"; //1234AF
        } else if (strlen($var) === 11) {
            $regExpression = "(.{6})_(.{4})"; //11ODBB_1234
        } else if (strlen($var) === 12) {
            $regExpression = "(.{6})_(.{4})([A-z]{1})";//11ODBB_1234F or 1234A
        } else if (strlen($var) === 13) {
            $regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)";//11ODBB_1234AF
        } else {
            $regExpression = false;
        }

        return $regExpression && preg_match("/{$regExpression}/", $var);
    }

    // put every card in the project in a map, so it can be referenced easily
    private function getAllCardsForProjectMap()
    {
        $allCardsQuery = "SELECT ca.*, su.name AS subset_name
                        FROM projects pr
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id
                        WHERE pr.id={$this->project->id}";

        $allCardsRes = mysql_query($allCardsQuery);
        $allCardsSearcher = array();

        while ($allCardRow = mysql_fetch_assoc($allCardsRes)) {
            $allCardsSearcher[$allCardRow['topps_card_id']] = $allCardRow;
        }

        return $allCardsSearcher;
    }

    private function getColumnKey($uploadColumnsMap, $col, $sheetDataHeader)
    {
        return array_search($uploadColumnsMap[$col], $sheetDataHeader);
    }

    private function getOptionalColumnKey($uploadColumnsMap, $col, $sheetDataHeader)
    {
        if (array_key_exists($col, $uploadColumnsMap) && !empty($uploadColumnsMap[$col])) {
            return array_search($uploadColumnsMap[$col], $sheetDataHeader);
        }

        return null;
    }

    // This is the main method that loops through all the data and does the verification
    // This method could use some serious refactoring
    // By the time this has been called it should only have rows that contain a Card ID
    // The Excel library has already filtered out any rows that don't contain data
    // We take a full array out of the excel library
    // It might be better to consider using the excel libraries iterator functions for performance (but for the most part there's no performance issues currently)
    // Instead of having it return a full array of everything
    public function verifySL($sheetArray, $sheetsWithUserDefinedColumns, $logFp = null)
    {
        if (!$this->checkRequiredColumns($sheetsWithUserDefinedColumns)) {
            return; // some sheets are missing required columns. don't bother checking the rest of the document.
        }

        addToSLVerificationLogFile($logFp, "Done check required columns");

        $listOfUniqCPInfoInDoc = array();
        $listOfAllToppsCardIdsInDoc = array();
        $cardIDError = array();
        $allCardsSearcher = $this->getAllCardsForProjectMap();

        addToSLVerificationLogFile($logFp, "Done get all cards for project map");

        // loop through each sheet / component in the excel doc
        foreach ($sheetArray as $sheetKey => $sheetData) {
            $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey);
            addToSLVerificationLogFile($logFp, "Start sheet {$sheetName}");

            if (StuffToExclude::SheetShouldBeExcluded($sheetName, $this->project)) {
                continue; // we don't care about this sheet. it is not a card factory component.
            }

            addToSLVerificationLogFile($logFp, "Done {$sheetName} check exclusion");

            $componentData = self::findComponentFromNameInCache($sheetName);
            $listOfAllToppsCardIdsInSheetSingle = array();
            $listOfAllToppsCardIdsInSheetWithSubset = array();
            $subsetsWithMappingIssueForSheet = array();

            if (array_key_exists('Board', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Board'])) {
                $isBoardMappedOnSheet = true;
            } else {
                $isBoardMappedOnSheet = false;
            }

            // get the key of the column in the excel doc (since they can name and order the columns however they want)
            $keyOfActualSubsetFieldInExcelArray = $this->getColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Subset', $sheetData[1]);
            $keyOfActualCardIDFieldInExcelArray = $this->getColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Card ID', $sheetData[1]);
            $keyOfActualSubjectFieldInExcelArray = $this->getColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Subject Num', $sheetData[1]);
            $keyOfActualPanelFieldInExcelArray = $this->getColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Panel ID', $sheetData[1]);
            $keyOfActualPlateFieldInExcelArray = $this->getColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Plate Change ID', $sheetData[1]);

            //$keyOfActualDesignFieldInExcelArray = $this->getOptionalColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Design', $sheetData[1]);
            $keyOfActualCardNumFieldInExcelArray = $this->getOptionalColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Card Number', $sheetData[1]);
            $keyOfActualFirstNameFieldInExcelArray = $this->getOptionalColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'First Name', $sheetData[1]);
            $keyOfActualLastNameFieldInExcelArray = $this->getOptionalColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Last Name', $sheetData[1]);
            $keyOfActualInactiveFieldInExcelArray = $this->getOptionalColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Inactive', $sheetData[1]);
            //$keyOfActualToppsSubjectIDFieldInExcelArray = $this->getOptionalColumnKey($sheetsWithUserDefinedColumns[$sheetKey], 'Topps Subject ID', $sheetData[1]);

            $optional_cols_in_worksheet = array();

            // build a map of the optional columns that need to be verified only if they are present in the sheet
            foreach (HardCodedVars::VerifyOptionalColumns() as $optionalColValue) {
                if (array_key_exists($optionalColValue, $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey][$optionalColValue])) {
                    $nameOfUserDefinedField = $sheetsWithUserDefinedColumns[$sheetKey][$optionalColValue];
                    $keyOfActualFieldInExcelArray = array_search($nameOfUserDefinedField, $sheetData[1]);
                    $optional_cols_in_worksheet[$optionalColValue] = $keyOfActualFieldInExcelArray;
                }
            }

            addToSLVerificationLogFile($logFp, "Done {$sheetName} verify optional columns");

            // loop through each row in the sheet
            foreach ($sheetData as $sheetRowKey => $sheetRowData) {
                if ($sheetRowKey === 1) {
                    continue;
                }

                // loop through each column in the row
                // I really don't like how we loop through each column and then check if the column is the index we want to validate
                // I think this should be completely refactored
                foreach ($sheetRowData as $sheetColumnKey => $sheetColumnValue) {
                    $sheetColumnValue = trim($sheetColumnValue);
                    // make sure that the row we are on is not the column header row and that the field is not blank
                    if ($sheetColumnKey == $keyOfActualSubsetFieldInExcelArray) {
                        if (empty($sheetColumnValue)) { // subset names cannot be blank
                            $this->addGenericError('subset', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), 'Subset is blank.');
                            return;
                        }

                        $checkSingleSubsetResult = $this->checkSingleSubset($sheetColumnValue, $sheetName, $this->project->id);
                        $subset_object = $this->subsetsTable->fetchByNameAndComponent($sheetColumnValue, $componentData->id, true);

                        // validate the subset exists within the component and check if a board number is required
                        if ($checkSingleSubsetResult === false) {
                            $this->addGenericError('subset', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), 'Subset could not be found.');
                        } else if ($checkSingleSubsetResult === 'ProofByBoard') {
                            if (!$isBoardMappedOnSheet && !in_array($sheetColumnValue, $subsetsWithMappingIssueForSheet, true)) {
                                // display one board error per subset
                                $this->addGenericError('board', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), "The subset ({$sheetColumnValue}) requires the Board column to be mapped.");
                                $subsetsWithMappingIssueForSheet[] = $sheetColumnValue;
                            }

                            if (!in_array($sheetColumnValue, $this->subsetsThatRequireBoard, true)) {
                                $this->subsetsThatRequireBoard[] = $sheetColumnValue;
                            }
                        }

                        if ($subset_object) {
                            // check if subset is a master multi subset. I don't believe these are used anymore, but need to confirm.
                            /*if ($subset_object->isMasterMulti()) {
                                if ($keyOfActualDesignFieldInExcelArray === false || $keyOfActualDesignFieldInExcelArray === null) {
                                    $this->addGenericError('design', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), "Master multi subset requires the Design column to be mapped.");
                                    $subsetsWithMappingIssueForSheet[] = $sheetColumnValue;
                                }
                            }*/

                            $this->subsetsInVerificationRequest[$subset_object->name] = $subset_object;
                        }
                    } /*else if ($keyOfActualDesignFieldInExcelArray !== null && $sheetColumnKey == $keyOfActualDesignFieldInExcelArray) {
                        $subset_name_on_row = $sheetRowData[$keyOfActualSubsetFieldInExcelArray];
                        $this->checkDesignColumns($componentData, $subset_name_on_row, $sheetColumnValue, $sheetRowKey, $sheetName);
                    }*/ else if ($sheetColumnKey == $keyOfActualCardIDFieldInExcelArray) {
                        if ($sheetColumnValue != '') {
                            $cardIdVal = $sheetColumnValue;

                            $subjectNum = $sheetRowData[$keyOfActualSubjectFieldInExcelArray];
                            $panelCode = $sheetRowData[$keyOfActualPanelFieldInExcelArray];
                            $plateNum = $sheetRowData[$keyOfActualPlateFieldInExcelArray];

                            if ($subjectNum == '') {
                                $subjectNum = '1';
                            }

                            if ($panelCode == '') {
                                $panelCode = 'A';
                            }

                            if ($plateNum == '') {
                                $plateNum = '1';
                            }

                            $main_subset_name = trim($sheetRowData[$keyOfActualSubsetFieldInExcelArray]);

                            /*if ($keyOfActualDesignFieldInExcelArray && !empty($sheetRowData[$keyOfActualDesignFieldInExcelArray])) {
                                $subset_design_name_cmp = trim($sheetRowData[$keyOfActualDesignFieldInExcelArray]);
                            } else {*/
                            $subset_design_name_cmp = $main_subset_name;
                            /*}*/

                            if (isset($this->subsetsInVerificationRequest[$main_subset_name])) {
                                $row_subset = $this->subsetsInVerificationRequest[$main_subset_name];
                            } else {
                                $row_subset = null;
                            }

                            $cardIDSCV = str_pad((string)$sheetColumnValue, 4, '0', STR_PAD_LEFT);
                            $listOfAllToppsCardIdsInSheetSingle[] = $cardIDSCV;

                            if ($keyOfActualCardNumFieldInExcelArray && !empty($sheetRowData[$keyOfActualCardNumFieldInExcelArray])) {
                                $topps_card_id_plate_unq_str = "{$cardIdVal}_{$plateNum}";
                                $card_number_val = trim($sheetRowData[$keyOfActualCardNumFieldInExcelArray]);

                                // a card number should on be used once per card
                                // unless one of them is inactive, then it can be reused
                                if (!empty($card_number_val)) {
                                    if ($row_subset && !$row_subset->ignore_card_number_verification) {
                                        if (isset($this->listOfCardNumsInDocument[$main_subset_name][$card_number_val])) {
                                            if ($keyOfActualInactiveFieldInExcelArray && !empty($sheetRowData[$keyOfActualInactiveFieldInExcelArray])) {
                                                unset($this->listOfCardNumsInDocument[$main_subset_name][$card_number_val]);
                                            } else if ($this->listOfCardNumsInDocument[$main_subset_name][$card_number_val] !== $topps_card_id_plate_unq_str) {
                                                $correctRow = self::getActualRowErrorLine($sheetRowKey);
                                                $cardIDError[] = "The card number ($card_number_val) in the $sheetName component and subset
                                                                            {$sheetRowData[$keyOfActualSubsetFieldInExcelArray]}
                                                                            at row $correctRow is a duplicate.";
                                            }
                                        } else {
                                            if ($keyOfActualInactiveFieldInExcelArray && !empty($sheetRowData[$keyOfActualInactiveFieldInExcelArray])) {
                                                $count_card_number_as_active = false;
                                            } else {
                                                $count_card_number_as_active = true;
                                            }

                                            if ($count_card_number_as_active) {
                                                $this->listOfCardNumsInDocument[$main_subset_name][$card_number_val] = $topps_card_id_plate_unq_str;
                                            }
                                        }
                                    }
                                }
                            }

                            if ($row_subset && strpos($sheetColumnValue, '95') === 0/* && !in_array((int)$row_subset->id, array(5734, 5350, 3529, 137, 340), true)*/) {
                                $correctRow = self::getActualRowErrorLine($sheetRowKey);
                                $cardIDError[] = "The cardID($sheetColumnValue) in the $sheetName sheet at row $correctRow cannot be in the 9500 range as it is reserved for common cards.";
                            } else if (!$this->checkSingleCardID($sheetColumnValue)) {
                                $correctRow = self::getActualRowErrorLine($sheetRowKey);
                                $cardIDError[] = "The cardID($sheetColumnValue) in the $sheetName sheet at row $correctRow must be between 1000 and 9999.";
                            } else if (in_array("{$cardIdVal}.{$panelCode}.{$subjectNum}.{$plateNum}", $listOfUniqCPInfoInDoc, true)) {
                                // this combination of card id, panel, subject num, and plate should only be unique within the excel doc. no duplicates.
                                $correctRow = self::getActualRowErrorLine($sheetRowKey);
                                $cardIDError[] = "The card ID ($sheetColumnValue) in the $sheetName component and subset {$sheetRowData[$keyOfActualSubsetFieldInExcelArray]} at row $correctRow is a duplicate.";
                            } else if (isset($allCardsSearcher[$sheetColumnValue])
                                && empty($allCardsSearcher[$sheetColumnValue]['moved_to_subset_id'])
                                && strtoupper(trim($allCardsSearcher[$sheetColumnValue]['subset_name'])) !== strtoupper($subset_design_name_cmp)) {
                                // once a card is created it cannot be moved to another subset without dev help
                                $correctRow = self::getActualRowErrorLine($sheetRowKey);
                                $cardIDError[] = "The cardID($sheetColumnValue) in the $sheetName sheet at row $correctRow already exists in another subset {$allCardsSearcher[$sheetColumnValue]['subset_name']}. Please contact the dev team if you need to move it.";
                            } else {
                                $listOfUniqCPInfoInDoc[] = "{$cardIdVal}.{$panelCode}.{$subjectNum}.{$plateNum}";
                            }

                            if (array_key_exists($cardIDSCV, $listOfAllToppsCardIdsInSheetWithSubset)) {
                                // make sure a card id isn't on multiple subsets within the sheet/component
                                if ($listOfAllToppsCardIdsInSheetWithSubset[$cardIDSCV] != $sheetRowData[$keyOfActualSubsetFieldInExcelArray]) {
                                    $cardIDError[] = "The card ID ($sheetColumnValue) in the $sheetName component and subset {$sheetRowData[$keyOfActualSubsetFieldInExcelArray]} at row $sheetRowKey is a duplicate.";
                                }
                            } else {
                                $listOfAllToppsCardIdsInSheetWithSubset[$cardIDSCV] = $sheetRowData[$keyOfActualSubsetFieldInExcelArray];
                            }
                        }
                    } else if ($sheetColumnKey == $keyOfActualPanelFieldInExcelArray) {
                        $subsetName = $sheetRowData[$keyOfActualSubsetFieldInExcelArray];
                        $this->checkPanel($sheetColumnValue, $sheetName, $sheetRowKey, $subsetName);
                    } else if ($sheetColumnKey == $keyOfActualSubjectFieldInExcelArray) {
                        if ($sheetColumnValue != '' && !(bool)preg_match("/^\+?[0-9]+$/", $sheetColumnValue)) {
                            $this->addGenericError('subject', $sheetName, $sheetColumnValue, self::getActualRowErrorLine($sheetRowKey), 'Subject should only be numeric characters.');
                        }
                    } else if ($sheetColumnKey == $keyOfActualPlateFieldInExcelArray) {
                        if ($sheetColumnValue != '' && !(bool)preg_match("/^\+?[0-9]+$/", $sheetColumnValue)) {
                            $this->addGenericError('plate', $sheetName, $sheetColumnValue, $sheetRowKey, "Plate can only be numeric values.");
                        }
                    } else if ($sheetColumnKey == $keyOfActualFirstNameFieldInExcelArray) {
                        $this->checkBlacklist($componentData, trim($sheetRowData[$keyOfActualSubsetFieldInExcelArray]), trim($sheetRowData[$keyOfActualFirstNameFieldInExcelArray]), trim($sheetRowData[$keyOfActualLastNameFieldInExcelArray]), $sheetName, $sheetColumnValue, $sheetRowKey);
                    } /*else if ($sheetColumnKey == $keyOfActualToppsSubjectIDFieldInExcelArray) {
                        $this->checkToppsSubjectId($sheetColumnValue, $sheetName, $sheetRowKey);
                    }*/

                    // go through the optional columns and validate them if present
                    foreach ($optional_cols_in_worksheet as $optionalColValue => $keyOfActualFieldInExcelArray) {
                        if ($sheetColumnKey == $keyOfActualFieldInExcelArray && ($sheetColumnValue != '' || $optionalColValue === 'Board')) {
                            $subsetNameCurrent = $sheetRowData[$keyOfActualSubsetFieldInExcelArray];
                            if ($optionalColValue === 'Orientation') {
                                $this->checkOrientation($sheetColumnValue, $sheetName, $sheetRowKey);
                            } else if ($optionalColValue === 'Board') {
                                $this->checkBoard($subsetNameCurrent, $sheetColumnValue, $sheetName, $sheetRowKey);
                            } else if ($optionalColValue === 'Pickup Image Front' || $optionalColValue === 'Pickup Image Back') {
                                $this->checkPickupImage($sheetColumnValue, $sheetName, $sheetRowKey);
                            } else if ($optionalColValue === 'Pickup Card Front' || $optionalColValue === 'Pickup Card Back') {
                                if (!self::checkPickupCard(strtoupper(trim($sheetColumnValue)))) {
                                    $this->addGenericError('pickup card', $sheetName, $sheetColumnValue, $sheetRowKey);
                                }
                            } else if ($optionalColValue === 'Do Not Compose') {
                                if (!self::checkDNC($sheetColumnValue)) {
                                    $this->addGenericError('DNC', $sheetName, $sheetColumnValue, $sheetRowKey);
                                }
                            } else if (strpos($optionalColValue, 'Quantity') === 0) {
                                if (!is_numeric($sheetColumnValue)) {
                                    $this->addGenericError('quantity', $sheetName, $sheetColumnValue, $sheetRowKey);
                                }
                            } else if (strpos($optionalColValue, 'Alternate Quantity') === 0) {
                                if (!is_numeric($sheetColumnValue)) {
                                    $this->addGenericError('alternate quantity', $sheetName, $sheetColumnValue, $sheetRowKey);
                                }
                            } else if (strpos($optionalColValue, 'Parallel') === 0) {
                                if (!is_numeric($sheetColumnValue)) {
                                    $this->addGenericError('parallel quantity', $sheetName, $sheetColumnValue, $sheetRowKey);
                                }
                            } else if ($optionalColValue === 'Base') {
                                if (!is_numeric($sheetColumnValue)) {
                                    $this->addGenericError('base quantity', $sheetName, $sheetColumnValue, $sheetRowKey);
                                } else if ((int)$sheetColumnValue > 1000000000) {
                                    $this->addGenericError('base quantity', $sheetName, $sheetColumnValue, $sheetRowKey, "Base quantity max is 1000000000.");
                                } else if ((int)$sheetColumnValue < 0) {
                                    $this->addGenericError('base quantity', $sheetName, $sheetColumnValue, $sheetRowKey, "Base quantity should be a positive number.");
                                }
                            } else if ($optionalColValue === 'Auto Type') {
                                $this->checkAutoType($sheetColumnValue, $sheetName, $sheetRowKey);
                            } else if ($optionalColValue === 'Relic Type') {
                                $this->checkRelicType($sheetColumnValue, $sheetName, $sheetRowKey);
                            } else if ($optionalColValue === 'Card Title') {
                                $this->checkCardTitle($sheetColumnValue, $sheetName, $sheetRowKey);
                            } else if ($optionalColValue === 'product_builder_json') {
                                $this->checkProductBuilderJSON($sheetColumnValue, $sheetName, $sheetRowKey);
                            }
                        }
                    }
                }
            }

            addToSLVerificationLogFile($logFp, "Done {$sheetName} looping each row");

            // keep a list of all cards ids that are used in previous sheets/components
            $listOfAllToppsCardIdsInSheetSingle = array_unique($listOfAllToppsCardIdsInSheetSingle);
            $listOfAllToppsCardIdsInDoc = array_merge($listOfAllToppsCardIdsInDoc, $listOfAllToppsCardIdsInSheetSingle);
            addToSLVerificationLogFile($logFp, "Done sheet {$sheetName}");
        }

        addToSLVerificationLogFile($logFp, "Done loop sheet array");

        if (count($cardIDError) === 0) {
            // a card id should only be found on one component/sheet
            foreach (array_count_values($listOfAllToppsCardIdsInDoc) as $cardIdKey => $cardIdCount) {
                if ($cardIdCount > 1) {
                    $cardIDError[] = "The card ID ($cardIdKey) is a duplicate.";
                }
            }
        }

        addToSLVerificationLogFile($logFp, "Done check card id dupes");

        if (count($cardIDError)) {
            $this->addErrors($cardIDError);
        }

        addToSLVerificationLogFile($logFp, "Done adding errors");
    }

    // subjects can be blacklisted so that they cannot be used on the sl
    // they can be blocked from auto, relic or all subset types
    private function checkBlacklist($componentData, $subsetName, $firstName, $lastName, $sheetName, $sheetColumnValue, $sheetRowKey)
    {
        if (!isset($this->blacklistedMap["{$firstName} {$lastName}"])) {
            return;
        }

        if (isset($this->subsetsInVerificationRequest[$subsetName])) {
            $subsetData = $this->subsetsInVerificationRequest[$subsetName];
        } else {
            $subsetData = $this->subsetsTable->fetchByNameAndComponent($subsetName, $componentData->id, true);
        }

        if ($subsetData
            && !$subsetData->ignore_licensing_blacklist
            && (int)$this->project->getYear() >= 14
            && $this->blacklistedMap["{$firstName} {$lastName}"]->isBlacklistedFromComponent($componentData)) {
            $this->addGenericError('Licensing Blacklist', $sheetName, $sheetColumnValue, $sheetRowKey, "Subject {$firstName} {$lastName} is on the licensing blacklist and cannot be added. Please contact the licensing department if you feel you have received this message in error.");
        }
    }

    // board should be empty or have a number (this really should specifically validate an int)
    // if the subset requires a board then it cannot be empty
    private function checkBoard($subsetNameCurrent, $boardColVal, $sheetName, $sheetRowKey)
    {
        $boardStatus = self::checkBoardVal($boardColVal);

        if ($boardStatus === 'boardValueNotNumeric') {
            $this->addGenericError('board', $sheetName, $boardColVal, $sheetRowKey, 'Only numeric values can be accepted.');
        }

        if ($boardStatus === 'boardValueEmpty' && in_array($subsetNameCurrent, $this->subsetsThatRequireBoard, true)) {
            $this->addGenericError('board', $sheetName, $boardColVal, $sheetRowKey, "Subset {$subsetNameCurrent} requires a value in the board field.");
        }
    }

    private static function checkBoardVal($boardValue)
    {
        $boardValue = trim($boardValue);

        if (empty($boardValue)) {
            return 'boardValueEmpty'; // enums?
        }

        if (!is_numeric($boardValue)) {
            return 'boardValueNotNumeric';
        }

        return null;
    }

    // I don't believe master subsets are used anymore
    private function checkDesignColumns($componentData, $subsetNameOnRow, $designColVal, $sheetRowKey, $sheetName)
    {
        $subset_object_master = $this->subsetsTable->fetchByNameAndComponent($subsetNameOnRow, $componentData->id, true);

        if (!empty($designColVal)) {
            $subset_object_child = $this->subsetsTable->fetchByNameAndComponent($designColVal, $componentData->id, true);

            if (!$subset_object_child) {
                $this->addGenericError('design', $sheetName, $designColVal, self::getActualRowErrorLine($sheetRowKey), "Design cannot be found.");
            } else if (!$subset_object_master) {
                $this->addGenericError('master subset', $sheetName, $subsetNameOnRow, self::getActualRowErrorLine($sheetRowKey), "Master subset ({$designColVal}) cannot be found in CF.");
            } else if (!$subset_object_master->isMasterMulti()) {
                $this->addGenericError('master subset', $sheetName, $subsetNameOnRow, self::getActualRowErrorLine($sheetRowKey), "Master subset ({$designColVal}) is not setup as a master-multi subset.");
            } else if ((int)$subset_object_child->master_subset_id !== (int)$subset_object_master->id) {
                $this->addGenericError('design', $sheetName, $designColVal, self::getActualRowErrorLine($sheetRowKey), "Design is not linked to subset ({$subsetNameOnRow}) in CF.");
            }
        } else if ($subset_object_master && $subset_object_master->isMasterMulti()) {
            $this->addGenericError('master subset', $sheetName, $subsetNameOnRow, self::getActualRowErrorLine($sheetRowKey), "Master subset ({$designColVal}) requires a design subset.");
        }
    }

    // tsid is required for all now
    // id is a string
    // there is a max length (put this in config instead)
    private function checkToppsSubjectId($tsidVal, $sheetName, $sheetRowKey)
    {
        $tsidRequired = $this->project->requiresToppsSubjectIdOnSLUpload();
        $tsidLen = strlen($tsidVal);
        $tsidMAXLEN = 10;

        if ($tsidRequired && $tsidLen === 0) {
            $this->addGenericError('Topps Subject ID', $sheetName, $tsidVal, $sheetRowKey, "An ID is required.");
        }

        if ($tsidLen > $tsidMAXLEN) {
            $this->addGenericError('Topps Subject ID', $sheetName, $tsidVal, $sheetRowKey, "Value is too long. Max is {$tsidMAXLEN} characters.");
        }
    }

    private function addGenericError($columnName, $sheetName, $sheetColumnValue, $sheetRowKey, $additional = null)
    {
        $this->components_with_errors[] = $sheetName;
        $errStr = "Invalid {$columnName} value ({$sheetColumnValue}) in the {$sheetName} component at row {$sheetRowKey}.";

        if ($additional) {
            $errStr .= ' ' . $additional;
        }

        $this->addError($errStr);
    }
}
