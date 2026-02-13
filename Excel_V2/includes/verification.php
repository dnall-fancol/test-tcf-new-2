<?php
class verifyRequirements {
    public $errors;
    public $sheetNamesArray;
    public $postedArray;
    public $projectID;
    public $project;
    public $objPHPExcel = null;
    public $projectsTable;
    public $componentsTable;
    public $subsetsTable;
    public $subsetPanelsTable;
    public $subsetsInVerificationRequest = array();
    // Card ID's should be unique. Store card ID's in this array and check.
    public $listOfToppsCardIdsInDocument = Array();
	public static $subsetsThatRequireBoard = Array();
    public $components_with_errors = array();
    public static $components_check_cache = Array();
    public static $listOfCardNumsInDocument = array();

    public function __construct($postedArray, $projectId) {
        $this->postedArray = $postedArray;
        $this->projectID = $projectId;

        $this->projectsTable = new Projects();
        $this->componentsTable = new Components();
        $this->subsetsTable = new Subsets();
        $this->subsetPanelsTable = new SubsetPanels();

        $this->project = $this->projectsTable->fetchById($this->projectID);
    }
	// this method will make sure that even if a sheet is disabled the mappings will still remain when enabled
 	public function mergeOldColumnMappingWithNew($postedArray = null)
	{
        if(!$postedArray)
            $postedArray = $this->postedArray;

		$res = mysql_query("SELECT subject_list_field_mapping FROM projects WHERE id='{$this->projectID}' LIMIT 1");
		$row = mysql_fetch_assoc($res);
		$sub_list_map = json_decode($row['subject_list_field_mapping'], true);
		$newCombinedArrayForSave = $postedArray;

        if(!empty($sub_list_map)) {
            foreach($sub_list_map as $sheetKey => $val) {
                if(is_numeric($sheetKey) && !array_key_exists($sheetKey, $newCombinedArrayForSave))
                    $newCombinedArrayForSave[$sheetKey] = $sub_list_map[$sheetKey];
            }
        }

		return $newCombinedArrayForSave;
	}

    public function errorHandler($errorToAddArray) {
        foreach($errorToAddArray as $errorValue) {
            $this->errors[] = $errorValue;
        }
    }

    public function checkRequiredColumns($sheetsWithUserDefinedColumns) {
        // compare the required columns to what the user mapped
        $requiredColumns = HardCodedVars::RequiredColumns($this->project);
        // remove from the array the key related to the file name used to check the project code
        unset($sheetsWithUserDefinedColumns['excelFileName']);
        unset($sheetsWithUserDefinedColumns['addNote']);
        $notFoundErrors = array();

        foreach ($sheetsWithUserDefinedColumns as $sheetKey => $sheetValue) {
            foreach ($requiredColumns as $requiredValue) {
                if ($sheetsWithUserDefinedColumns[$sheetKey][$requiredValue] == '') {
                    if(empty(GetExcelInfo::$sheet_index_arr))
                        $arg_two = $this->objPHPExcel;
                    else
                        $arg_two = null;

                    $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey, $arg_two);

                    $notFoundErrors[] = "Please map a $requiredValue for the $sheetName sheet.";
                    $this->components_with_errors[] = $sheetName;
                }
            }
        }

        if(count($notFoundErrors)) {
            $this->errorHandler($notFoundErrors);
            return false;
        } else {
            return true;
        }
    }

    public static function getActualRowErrorLine($rowGiven, $clearedRowArray, $sheetIndex) {

        if($clearedRowArray != null) {
                if(count($clearedRowArray[$sheetIndex]) > 0) {
                foreach($clearedRowArray[$sheetIndex] as $clearedKey => $clearedValue) {
                    if($clearedValue < $rowGiven) {
                        // if the cleared row occurred before the row thrown, increase it by 1
                        $rowGiven++;
                    }
                }
            }
        } else {
            $rowGiven++;
        }

        return $rowGiven; // return the actual row index
    }

    public static function checkProjectCode($filename, $return_as_array = false) {

        $filename = preg_replace("/[^a-zA-Z0-9\s]/", '', $filename);

        $projectsTable = new Projects();
		$projectInfo = $projectsTable->fetchAll(null, "id DESC");

        $noProjectErrors = array();

        foreach ($projectInfo as $project) {
            if (strpos($filename, $project['code']) !== false) {
                if($return_as_array) {
                    return $project;
                } else {
                    return $project['id'];
                }
            }
        }

        $noProjectErrors[] = "The project code associated with that filename cannot be found.";
        return $noProjectErrors;
    }

    public function verify_sl($sheetArray, $sheetsWithUserDefinedColumns) {
        /*
         *
         * MAKE SURE THE SHEETS HAVE ALL THE COLUMNS WE NEED FOR IMPORTING
         *
         */
        $required_columns_OK = $this->checkRequiredColumns($sheetsWithUserDefinedColumns);

        if($required_columns_OK === true) {

            $clearedRowsArray = null;

            $subsetsClass = new Subsets();
            $subsetErrors = array();

            $listOfToppsCardIdsInSheet = Array();
            $listOfAllToppsCardIdsInDoc = Array();
            $listOfAllToppsCardIdsInSheetSingle = Array();
            $listOfAllToppsCardIdsInSheetWithSubset = Array();
            $cardIDError = array();

            /*
             *
             *
             * GET ALL CARD IDs IN PROJECT FOR COMPARISON
             *
             *
             *
             */
            $q_all_c = "SELECT ca.*, su.name AS subset_name
                        FROM projects pr
                        INNER JOIN components co ON pr.id = co.project_id
                        INNER JOIN subsets su ON co.id = su.component_id
                        INNER JOIN cards ca ON su.id = ca.subset_id
                        WHERE pr.id={$this->projectID}";

            $res_all_cards = mysql_query($q_all_c);
            $all_cards_searcher = array();

            $InvalidPanelErrors = array();
            $InvalidSubjectErrors = array();
            $InvalidPlateErrors = array();
            $optional_col_errors = array();

            while($card_row = mysql_fetch_assoc($res_all_cards)) {
                $all_cards_searcher[$card_row['topps_card_id']] = $card_row;
            }

            $licensingBlacklistSubjectsT = new LicensingBlacklistSubjects();
            $blacklistedMap = $licensingBlacklistSubjectsT->getBlacklistedMap();

            /*
             *
             *
             * ITERATE THROUGH THE SHEETS
             *
             *
             *
             */
            foreach($sheetArray as $sheetKey => $sheetValue) {

                $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey);
                $component_object = self::find_component_from_name_in_request($sheetName);

                if (!StuffToExclude::SheetExcludeArray($sheetName, $this->projectID)) {
                    //$toppsCardIdCardNumberMap = array();

                    /*
                     *
                     *
                     * MAP USER DEFINED COLUMNS
                     *
                     *
                     *
                     */
                    $nameOfUserDefinedSubsetField = $sheetsWithUserDefinedColumns[$sheetKey]['Subset'];
                    $keyOfActualSubsetFieldInExcelArray = array_search($nameOfUserDefinedSubsetField, $sheetArray[$sheetKey][1]);

                    $nameOfUserDefinedCardIDField = $sheetsWithUserDefinedColumns[$sheetKey]['Card ID'];
                    $keyOfActualCardIDFieldInExcelArray = array_search($nameOfUserDefinedCardIDField, $sheetArray[$sheetKey][1]);

                    $nameOfUserDefinedSubjectField = $sheetsWithUserDefinedColumns[$sheetKey]['Subject Num'];
                    $keyOfActualSubjectFieldInExcelArray = array_search($nameOfUserDefinedSubjectField, $sheetArray[$sheetKey][1]);

                    $nameOfUserDefinedPanelField = $sheetsWithUserDefinedColumns[$sheetKey]['Panel ID'];
                    $keyOfActualPanelFieldInExcelArray = array_search($nameOfUserDefinedPanelField, $sheetArray[$sheetKey][1]);

                    $nameOfUserDefinedPlateField = $sheetsWithUserDefinedColumns[$sheetKey]['Plate Change ID'];
                    $keyOfActualPlateFieldInExcelArray = array_search($nameOfUserDefinedPlateField, $sheetArray[$sheetKey][1]);

                    if(array_key_exists('Board', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Board']))
                        $isBoardMappedOnSheet = true;
                    else
                        $isBoardMappedOnSheet = false;

                    if(array_key_exists('Design', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Design'])) {
                        $nameOfUserDefinedDesignField = $sheetsWithUserDefinedColumns[$sheetKey]['Design'];
                        $keyOfActualDesignFieldInExcelArray = array_search($nameOfUserDefinedDesignField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualDesignFieldInExcelArray = null;
                    }

                    if(array_key_exists('Card Number', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Card Number'])) {
                        $nameOfUserDefinedCardNumField = $sheetsWithUserDefinedColumns[$sheetKey]['Card Number'];
                        $keyOfActualCardNumFieldInExcelArray = array_search($nameOfUserDefinedCardNumField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualCardNumFieldInExcelArray = null;
                    }

                    if(array_key_exists('Alternate', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Alternate'])) {
                        $nameOfUserDefinedAlternateField = $sheetsWithUserDefinedColumns[$sheetKey]['Alternate'];
                        $keyOfActualAlternateFieldInExcelArray = array_search($nameOfUserDefinedAlternateField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualAlternateFieldInExcelArray = null;
                    }

                    if(array_key_exists('Team', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Team'])) {
                        $nameOfUserDefinedTeamField = $sheetsWithUserDefinedColumns[$sheetKey]['Team'];
                        $keyOfActualTeamFieldInExcelArray = array_search($nameOfUserDefinedTeamField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualTeamFieldInExcelArray = null;
                    }

                    if(array_key_exists('First Name', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['First Name'])) {
                        $nameOfUserDefinedFirstNameField = $sheetsWithUserDefinedColumns[$sheetKey]['First Name'];
                        $keyOfActualFirstNameFieldInExcelArray = array_search($nameOfUserDefinedFirstNameField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualFirstNameFieldInExcelArray = null;
                    }

                    if(array_key_exists('Last Name', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Last Name'])) {
                        $nameOfUserDefinedLastNameField = $sheetsWithUserDefinedColumns[$sheetKey]['Last Name'];
                        $keyOfActualLastNameFieldInExcelArray = array_search($nameOfUserDefinedLastNameField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualLastNameFieldInExcelArray = null;
                    }

                    if(array_key_exists('Inactive', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Inactive'])) {
                        $nameOfUserDefinedInactiveField = $sheetsWithUserDefinedColumns[$sheetKey]['Inactive'];
                        $keyOfActualInactiveFieldInExcelArray = array_search($nameOfUserDefinedInactiveField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualInactiveFieldInExcelArray = null;
                    }

                    if(array_key_exists('Topps Subject ID', $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey]['Topps Subject ID'])) {
                        $nameOfUserDefinedToppsSubjectIDField = $sheetsWithUserDefinedColumns[$sheetKey]['Topps Subject ID'];
                        $keyOfActualToppsSubjectIDFieldInExcelArray = array_search($nameOfUserDefinedToppsSubjectIDField, $sheetArray[$sheetKey][1]);
                    } else {
                        $keyOfActualToppsSubjectIDFieldInExcelArray = null;
                    }

                    $optional_cols_in_worksheet = array();

                    foreach(HardCodedVars::VerifyOptionalColumns() as $optionalColValue) {
                        if(array_key_exists($optionalColValue, $sheetsWithUserDefinedColumns[$sheetKey]) && !empty($sheetsWithUserDefinedColumns[$sheetKey][$optionalColValue])) {
                            $nameOfUserDefinedField = $sheetsWithUserDefinedColumns[$sheetKey][$optionalColValue];
                            $keyOfActualFieldInExcelArray = array_search($nameOfUserDefinedField, $sheetArray[$sheetKey][1]);
                            $optional_cols_in_worksheet[$optionalColValue] = $keyOfActualFieldInExcelArray;
                        }
                    }

                    /*
                     *
                     *
                     * ITERATE THROUGH THE ROWS AND COLUMNS
                     *
                     *
                     *
                     */
                    foreach($sheetArray[$sheetKey] as $sheetRowKey => $sheetRowValue) {
                        foreach($sheetArray[$sheetKey][$sheetRowKey] as $sheetColumnKey => $sheetColumnValue) {
                            $sheetColumnValue = trim($sheetColumnValue);
                            // make sure that the row we are on is not the column header row and that the field is not blank
                            if($sheetRowKey !== 1) {
                                /*
                                 *
                                 *
                                 * CHECK THE SUBSET COLUMNS
                                 *
                                 *
                                 *
                                 */
                                if($sheetColumnKey == $keyOfActualSubsetFieldInExcelArray)
                                {
                                    if(empty($sheetColumnValue))
                                    {
                                        $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                        $subsetErrors[] = "There is a blank subset listed under the component($sheetName) at row {$correctRow}.";

                                        $this->components_with_errors[] = $sheetName;
                                        $this->errorHandler($subsetErrors);
                                        return $subsetErrors[0];
                                    }

                                    $checkSingleSubsetResult = $this->checkSingleSubset($sheetColumnValue, $sheetName, $this->projectID);
                                    $subset_object = $subsetsClass->fetchByNameAndComponent($sheetColumnValue, $component_object->id, true);

                                    if($checkSingleSubsetResult === false)
                                    {
                                        $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                        $subsetErrors[] = "The subset($sheetColumnValue) from component($sheetName) could not be found at row {$correctRow}.";
                                        $this->components_with_errors[] = $sheetName;
                                    }
                                    else if($checkSingleSubsetResult === 'ProofByBoard')
                                    {
                                        if(!$isBoardMappedOnSheet)
                                        {
                                            // display one board error per subset
                                            if(!array_key_exists("board_{$sheetColumnValue}", $subsetErrors))
                                            {
                                                $subsetErrors["board_{$sheetColumnValue}"] = "The subset $sheetColumnValue from component $sheetName requires the Board column to be mapped.";
                                                $this->components_with_errors[] = $sheetName;
                                            }
                                        }

                                        if(!in_array($sheetColumnValue, self::$subsetsThatRequireBoard))
                                            self::$subsetsThatRequireBoard[] = $sheetColumnValue;
                                    }

                                    if($subset_object) {
                                        if($subset_object->isMasterMulti()) {
                                            if($keyOfActualDesignFieldInExcelArray === false || $keyOfActualDesignFieldInExcelArray === null) {
                                                $subsetErrors["board_{$sheetColumnValue}"] = "Master multi $sheetColumnValue subset from component $sheetName requires the Design column to be mapped.";
                                                $this->components_with_errors[] = $sheetName;
                                            }
                                        }

                                        $this->subsetsInVerificationRequest[$subset_object->name] = $subset_object;
                                    }
                                } else if($keyOfActualDesignFieldInExcelArray !== null && $sheetColumnKey == $keyOfActualDesignFieldInExcelArray) {
                                    /*
                                     *
                                     *
                                     * CHECK THE DESIGN COLUMNS
                                     *
                                     *
                                     *
                                     */
                                    $subset_name_on_row = $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray];
                                    $subset_object_master = $subsetsClass->fetchByNameAndComponent($subset_name_on_row, $component_object->id, true);
                                    if(!empty($sheetColumnValue)) {
                                        $subset_object_child = $subsetsClass->fetchByNameAndComponent($sheetColumnValue, $component_object->id, true);

                                        if(!$subset_object_child) {
                                            $subsetErrors[] = "The design {$sheetColumnValue} from component {$sheetName} cannot be found.";
                                            $this->components_with_errors[] = $sheetName;
                                        } else if(!$subset_object_master) {
                                            $subsetErrors[] = "The master subset {$subset_name_on_row} from component {$sheetName} cannot be found in CF";
                                            $this->components_with_errors[] = $sheetName;
                                        } else if(!$subset_object_master->isMasterMulti()) {
                                            $subsetErrors[] = "The master subset {$subset_name_on_row} from component {$sheetName} is not setup as a master-multi subset.";
                                            $this->components_with_errors[] = $sheetName;
                                        } else if($subset_object_child->master_subset_id != $subset_object_master->id) {
                                            $subsetErrors[] = "The design {$sheetColumnValue} from component {$sheetName} is not linked to subset {$subset_name_on_row} in CF";
                                            $this->components_with_errors[] = $sheetName;
                                        }
                                    } else if($subset_object_master && $subset_object_master->isMasterMulti()) {
                                        $subsetErrors[] = "The master subset {$subset_name_on_row} from component {$sheetName} requires a design subset.";
                                        $this->components_with_errors[] = $sheetName;
                                    }
                                } else if($sheetColumnKey == $keyOfActualCardIDFieldInExcelArray) {
                                    /*
                                     *
                                     *
                                     * CHECK THE CARD ID COLUMNS
                                     *
                                     *
                                     *
                                     */
                                    if($sheetColumnValue != '') {
                                        $cardIdVal = $sheetColumnValue;

                                        $subjectNum = $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubjectFieldInExcelArray];
                                        $panelCode = $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualPanelFieldInExcelArray];
                                        $plateNum = $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualPlateFieldInExcelArray];

                                        if($subjectNum == '')
                                            $subjectNum = '1';

                                        if($panelCode == '')
                                            $panelCode = 'A';

                                        if($plateNum == '')
                                            $plateNum = '1';

                                        $main_subset_name = trim($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray]);

                                        if($keyOfActualDesignFieldInExcelArray && !empty($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualDesignFieldInExcelArray])) {
                                            $subset_design_name_cmp = trim($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualDesignFieldInExcelArray]);
                                        } else {
                                            $subset_design_name_cmp = $main_subset_name;
                                        }

                                        if(isset($this->subsetsInVerificationRequest[$main_subset_name]))
                                            $row_subset = $this->subsetsInVerificationRequest[$main_subset_name];
                                        else
                                            $row_subset = null;

                                        $cardIDSCV = str_pad("$sheetColumnValue", 4, '0', STR_PAD_LEFT);
                                        $listOfAllToppsCardIdsInSheetSingle[] = $cardIDSCV;

                                        if($keyOfActualCardNumFieldInExcelArray && !empty($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualCardNumFieldInExcelArray])) {
                                            $topps_card_id_plate_unq_str = "{$cardIdVal}_{$plateNum}";
                                            $card_number_val = trim($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualCardNumFieldInExcelArray]);

                                            if(!empty($card_number_val)) {
                                                if($row_subset) {
                                                    if(!$row_subset->ignore_card_number_verification) {
                                                        if(isset(self::$listOfCardNumsInDocument[$main_subset_name]) &&
                                                            isset(self::$listOfCardNumsInDocument[$main_subset_name][$card_number_val])) {

                                                            if($keyOfActualInactiveFieldInExcelArray && !empty($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualInactiveFieldInExcelArray])) {
                                                                unset(self::$listOfCardNumsInDocument[$main_subset_name][$card_number_val]);
                                                            } else if(self::$listOfCardNumsInDocument[$main_subset_name][$card_number_val] != $topps_card_id_plate_unq_str) {
                                                                $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                                                $cardIDError[] = "The card number ($card_number_val) in the $sheetName component and subset
                                                                                {$sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray]}
                                                                                at row $correctRow is a duplicate.";
                                                            }
                                                        } else {
                                                            if($keyOfActualInactiveFieldInExcelArray && !empty($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualInactiveFieldInExcelArray]))
                                                                $count_card_number_as_active = false;
                                                            else
                                                                $count_card_number_as_active = true;

                                                            if($count_card_number_as_active)
                                                                self::$listOfCardNumsInDocument[$main_subset_name][$card_number_val] = $topps_card_id_plate_unq_str;
                                                        }
                                                    }
                                                }
                                            }
                                        }

                                        if(substr($sheetColumnValue, 0, 2) === '95' && $row_subset && !in_array($row_subset->id, array(5734, 5350, 3529, 137, 340))) {
                                            $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                            $cardIDError[] = "The cardID($sheetColumnValue) in the $sheetName sheet at row $correctRow cannot be in the 9500 range as it is reserved for common cards.";
                                        } else if(!$this->checkSingleCardID($sheetColumnValue)) {
                                            $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                            $cardIDError[] = "The cardID($sheetColumnValue) in the $sheetName sheet at row $correctRow must be between 1000 and 9999.";
                                        } else if(in_array("{$cardIdVal}.{$panelCode}.{$subjectNum}.{$plateNum}", $listOfToppsCardIdsInSheet)) {
                                            $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                            $cardIDError[] = "The card ID ($sheetColumnValue) in the $sheetName component and subset {$sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray]} at row $correctRow is a duplicate.";
                                        } else if(isset($all_cards_searcher[$sheetColumnValue])
                                                    && strtoupper(trim($all_cards_searcher[$sheetColumnValue]['subset_name'])) != strtoupper($subset_design_name_cmp)
                                                    && empty($all_cards_searcher[$sheetColumnValue]['moved_to_subset_id'])) {
                                            $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                            /*
                                             * This portion of the else-if statement may need to be revised now that we are allowing them to move subsets.
                                             * This portion of the tree can probably be safely removed. Waiting for a complain first to make sure it is expected.
                                             */
                                            $cardIDError[] = "The cardID($sheetColumnValue) in the $sheetName sheet at row $correctRow already exists in another subset {$all_cards_searcher[$sheetColumnValue]['subset_name']}. Please contact the dev team if you need to move it.";
                                        } else {
                                            $nameOfUserDefinedSubsetField = $sheetsWithUserDefinedColumns[$sheetKey]['Subset'];
                                            $keyOfActualSubsetFieldInExcelArray = array_search($nameOfUserDefinedSubsetField, $sheetArray[$sheetKey][1]);

                                            $listOfToppsCardIdsInSheet[] = "{$cardIdVal}.{$panelCode}.{$subjectNum}.{$plateNum}";
                                        }

                                        if(array_key_exists($cardIDSCV, $listOfAllToppsCardIdsInSheetWithSubset))
                                        {
                                            if($listOfAllToppsCardIdsInSheetWithSubset[$cardIDSCV] != $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray])
                                            {
                                                $cardIDError[] = "The card ID ($sheetColumnValue) in the $sheetName component and subset {$sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray]} at row $sheetRowKey is a duplicate.";
                                            }
                                        }
                                        else
                                        {
                                            $listOfAllToppsCardIdsInSheetWithSubset[$cardIDSCV] = $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray];
                                        }
                                    }
                                } else if($sheetColumnKey == $keyOfActualPanelFieldInExcelArray) {
                                    /*
                                     *
                                     *
                                     * CHECK THE PANEL COLUMNS
                                     *
                                     *
                                     *
                                     */

                                    if($sheetColumnValue == '') $sheetColumnValue = 'A';

                                    if((bool)preg_match("/^[a-zA-Z]+$/", $sheetColumnValue)) {

                                        $component = $this->componentsTable->fetchByNameAndProject($sheetName, $this->projectID);
                                        $compID = $component['id'];

                                        $nameOfUserDefinedSubsetField = $sheetsWithUserDefinedColumns[$sheetKey]['Subset'];
                                        $keyOfActualSubsetFieldInExcelArray = array_search($nameOfUserDefinedSubsetField, $sheetArray[$sheetKey][1]);

                                        $subsetName = $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray];

                                        if(empty($subsetName) || $subsetName == '') {

                                            $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                            $subsetErrors[] = "There is a blank subset listed under the component($sheetName) at row {$correctRow}.";
                                            $this->components_with_errors[] = $sheetName;
                                            $this->errorHandler($subsetErrors);
                                            return $subsetErrors[0];
                                        }

                                        $subset = $this->subsetsTable->fetchByNameAndComponent($subsetName, $compID);

                                        if($subset) {
                                            $subID = $subset['id'];
                                            $subsetPanel = $this->subsetPanelsTable->fetchByCodeAndSubset($sheetColumnValue, $subID);

                                            if(!$subsetPanel) {
                                                $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                                $InvalidPanelErrors[] = "The panel($sheetColumnValue) at row $correctRow does not exist for the subset($subsetName).";
                                                $this->components_with_errors[] = $sheetName;
                                            }
                                        } else {
                                            $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                            $InvalidPanelErrors[] = "The panel($sheetColumnValue) at row $correctRow does not exist for the subset($subsetName).";
                                            $this->components_with_errors[] = $sheetName;
                                        }
                                    } else {
                                        $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                        $InvalidPanelErrors[] = "The panel($sheetColumnValue) can only be alpha characters on the component $sheetName at row $correctRow.";
                                        $this->components_with_errors[] = $sheetName;
                                    }
                                } else if($sheetColumnKey == $keyOfActualSubjectFieldInExcelArray && $sheetColumnValue != '' && !(bool)preg_match("/^\+?[0-9]+$/",$sheetColumnValue)) {
                                    /*
                                     *
                                     *
                                     * CHECK THE SUBJECT COLUMNS
                                     *
                                     *
                                     *
                                     */
                                    $correctRow = self::getActualRowErrorLine($sheetRowKey, $clearedRowsArray, $sheetKey);
                                    $InvalidSubjectErrors[] = "The subject($sheetColumnValue) can only be numeric characters on component $sheetName at row $correctRow.";
                                    $this->components_with_errors[] = $sheetName;
                                } else if($sheetColumnKey == $keyOfActualPlateFieldInExcelArray && $sheetColumnValue != '' && !(bool)preg_match("/^\+?[0-9]+$/",$sheetColumnValue)) {
                                    /*
                                     *
                                     *
                                     * CHECK THE PLATE COLUMNS
                                     *
                                     *
                                     *
                                     */
                                    $InvalidPlateErrors[] = "The plate($sheetColumnValue) can only be numeric characters.";
                                    $this->components_with_errors[] = $sheetName;
                                } else if($sheetColumnKey == $keyOfActualFirstNameFieldInExcelArray) {
                                    $main_subset_name = trim($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray]);

                                    if(isset($this->subsetsInVerificationRequest[$main_subset_name])) {
                                        $row_subset = $this->subsetsInVerificationRequest[$main_subset_name];
                                    } else {
                                        $row_subset = $subsetsClass->fetchByNameAndComponent($main_subset_name, $component_object->id, true);
                                    }

                                    if($row_subset && !$row_subset->ignore_licensing_blacklist && intval($this->project->getYear()) >= 14) {
                                        $sub_first_name = trim($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualFirstNameFieldInExcelArray]);
                                        $sub_last_name = trim($sheetArray[$sheetKey][$sheetRowKey][$keyOfActualLastNameFieldInExcelArray]);

                                        if(isset($blacklistedMap["{$sub_first_name} {$sub_last_name}"]) && $blacklistedMap["{$sub_first_name} {$sub_last_name}"]->isBlacklistedFromComponent($component_object)) {
                                            $optional_col_errors[] = "Subject {$sub_first_name} {$sub_last_name} of the {$sheetName} component at row {$sheetRowKey} is on the licensing blacklist and cannot be added. Please contact the licensing department if you feel you have received this message in error.";
                                            $this->components_with_errors[] = $sheetName;
                                        }
                                    }
                                } else if ($sheetColumnKey == $keyOfActualToppsSubjectIDFieldInExcelArray) {
                                    $tsidRequired = $this->project->requiresToppsSubjectIdOnSLUpload();
                                    $tsidLen = strlen($sheetColumnValue);
                                    $tsidMAXLEN = 10;

                                    if ($tsidRequired && $tsidLen === 0) {
                                        $this->components_with_errors[] = $sheetName;
                                        $optional_col_errors[] = "Invalid Topps Subject ID value ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey.";
                                    }

                                    if ($tsidLen > $tsidMAXLEN) {
                                        $this->components_with_errors[] = $sheetName;
                                        $optional_col_errors[] = "Topps Subject ID value is too long ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey. Max is {$tsidMAXLEN} characters.";
                                    }
                                }


                                /*
                                 *
                                 *
                                 * CHECK THE OPTIONAL COLUMNS
                                 *
                                 *
                                 *
                                 */
                                foreach($optional_cols_in_worksheet as $optionalColValue => $keyOfActualFieldInExcelArray) {
                                    if($sheetColumnKey == $keyOfActualFieldInExcelArray && ($sheetColumnValue != '' || $optionalColValue == 'Board')) {
                                        $subsetNameCurrent = $sheetArray[$sheetKey][$sheetRowKey][$keyOfActualSubsetFieldInExcelArray];
                                        if($optionalColValue == 'Orientation') {
                                            if(!self::checkOrientation($sheetColumnValue))
                                            {
                                                $optional_col_errors[] = "Please check the values in the orientation column of the $sheetName component at row $sheetRowKey.";
                                                $this->components_with_errors[] = $sheetName;
                                            }
                                        } else if ($optionalColValue === 'Board') {
                                            if(in_array($subsetNameCurrent, self::$subsetsThatRequireBoard))
                                            {
                                                $boardStatus = self::checkBoard($sheetColumnValue);

                                                if($boardStatus === 'boardValueEmpty')
                                                {
                                                    $optional_col_errors[] = "Please check the values in the board column of the $sheetName component at row $sheetRowKey.
                                                                Subset {$subsetNameCurrent} requires a value in the board field.";
                                                    $this->components_with_errors[] = $sheetName;
                                                }
                                                else if($boardStatus === 'boardValueNotNumeric')
                                                {
                                                    $optional_col_errors[] = "Please check the values in the board column of the $sheetName component at row $sheetRowKey.
                                                                Only numerical values can be accepted.";
                                                    $this->components_with_errors[] = $sheetName;
                                                }
                                            }

                                            $boardStatus = self::checkBoard($sheetColumnValue);

                                            if($boardStatus === 'boardValueNotNumeric')
                                            {
                                                $optional_col_errors[] = "Please check the values in the board column of the $sheetName component at row $sheetRowKey.
                                                            Only numeric values can be accepted.";
                                                $this->components_with_errors[] = $sheetName;
                                            }
                                        } else if ($optionalColValue === 'Pickup Image Front' || $optionalColValue === 'Pickup Image Back') {
                                            $varArr = explode('/', $sheetColumnValue);
                                            if(is_array($varArr)) {
                                                if(!empty($varArr[0])) {
                                                    foreach($varArr as $val10) {
                                                        if(!self::checkPickupImage(trim(strtoupper($val10)))) {
                                                            $optional_col_errors[] = "Please check the values in the Pickup Image column of the $sheetName sheet at row $sheetRowKey.";
                                                            $this->components_with_errors[] = $sheetName;
                                                        }
                                                    }
                                                }
                                            } else {
                                                if(!self::checkPickupImage(trim(strtoupper($sheetColumnValue)))) {
                                                    $optional_col_errors[] = "Please check the values in the Pickup Image column of the $sheetName sheet at row $sheetRowKey.";
                                                    $this->components_with_errors[] = $sheetName;
                                                }
                                            }
                                        } else if ($optionalColValue === 'Pickup Card Front' || $optionalColValue === 'Pickup Card Back') {
                                            if(!self::checkPickupCard(trim(strtoupper($sheetColumnValue)))) {
                                                $optional_col_errors[] = "Please check the values ({$sheetColumnValue}) in the Pickup Card column of the $sheetName sheet at row $sheetRowKey.";
                                                $this->components_with_errors[] = $sheetName;
                                            }
                                        } else if ($optionalColValue === 'Pickup Variable Front' || $optionalColValue === 'Pickup Variable Back') {
                                            $varArr = explode('/', $sheetColumnValue);

                                            if(is_array($varArr)) {
                                                if(!empty($varArr[0])) {
                                                    foreach($varArr as $val10) {
                                                        if(!self::checkPickupVariable($val10)) {
                                                            $this->components_with_errors[] = $sheetName;
                                                            $optional_col_errors[] = "Please check the values in the PickupVariable column of the $sheetName component at row $sheetRowKey.";
                                                        }
                                                    }
                                                }
                                            } else {
                                                if(!self::checkPickupVariable($sheetColumnValue)) {
                                                    $this->components_with_errors[] = $sheetName;
                                                    $optional_col_errors[] = "Please check the values in the PickupVariable column of the $sheetName component at row $sheetRowKey.";
                                                }
                                            }
                                        } else if ($optionalColValue === 'Do Not Compose') {
                                            if(!self::is_valid_dnc_val($sheetColumnValue)) {
                                                $this->components_with_errors[] = $sheetName;
                                                $optional_col_errors[] = "Invalid DNC value ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey.";
                                            }
                                        } else if (substr($optionalColValue, 0, 8) === 'Quantity') {
                                            if(!is_numeric($sheetColumnValue)) {
                                                $this->components_with_errors[] = $sheetName;
                                                $optional_col_errors[] = "Invalid quantity value ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey.";
                                            }
                                        } else if (substr($optionalColValue, 0, 18) === 'Alternate Quantity') {
                                            if(!is_numeric($sheetColumnValue)) {
                                                $this->components_with_errors[] = $sheetName;
                                                $optional_col_errors[] = "Invalid alternate quantity value ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey.";
                                            }
                                        } else if (substr($optionalColValue, 0, 8) === 'Parallel') {
                                            if(!is_numeric($sheetColumnValue)) {
                                                $this->components_with_errors[] = $sheetName;
                                                $optional_col_errors[] = "Invalid parallel quantity value ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey.";
                                            }
                                        } else if ($optionalColValue === 'Base') {
                                            if(!is_numeric($sheetColumnValue)) {
                                                $this->components_with_errors[] = $sheetName;
                                                $optional_col_errors[] = "Invalid base quantity value ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey.";
                                            }
                                        } else if ($optionalColValue === 'Auto Type') {
                                            $autoTypeVal = strtolower(trim($sheetColumnValue));

                                            if($autoTypeVal !== '') {
                                                $autoTypeFirst = $autoTypeVal[0];
                                                $validAutoTypes = array(
                                                    'o',
                                                    's',
                                                    'f',
                                                    'r',
                                                    'h',
                                                );

                                                if (!in_array($autoTypeFirst, $validAutoTypes, true)) {
                                                    $this->components_with_errors[] = $sheetName;
                                                    $autoTypeListStr = strtoupper(implode(", ", $validAutoTypes));
                                                    $optional_col_errors[] = "Invalid auto type value ({$sheetColumnValue}) in the $sheetName component at row $sheetRowKey. Auto type should be blank or begin with: {$autoTypeListStr}";
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                $listOfAllToppsCardIdsInSheetSingle = array_unique($listOfAllToppsCardIdsInSheetSingle);
                $listOfAllToppsCardIdsInDoc = array_merge($listOfAllToppsCardIdsInDoc, $listOfAllToppsCardIdsInSheetSingle);
                $listOfAllToppsCardIdsInSheetSingle = Array();
                $listOfAllToppsCardIdsInSheetWithSubset = Array();
            }

            if(count($subsetErrors)) $this->errorHandler($subsetErrors);

            /*
             *
             *
             * CHECK FOR DUPLICATE CARD IDs
             *
             *
             *
             */
            if(count($cardIDError) == 0)
            {
                $allCardidsArr = array_count_values($listOfAllToppsCardIdsInDoc);
                foreach($allCardidsArr as $cardIdKey => $cardIdCount) {
                    if($cardIdCount > 1)
                        $cardIDError[] = "The card ID ($cardIdKey) is a duplicate.";
                }
            }

            if(count($cardIDError)) $this->errorHandler($cardIDError);
            if(count($InvalidPanelErrors)) $this->errorHandler($InvalidPanelErrors);
            if(count($InvalidSubjectErrors)) $this->errorHandler($InvalidSubjectErrors);
            if(count($InvalidPlateErrors)) $this->errorHandler($InvalidPlateErrors);
            if(count($optional_col_errors)) $this->errorHandler($optional_col_errors);
        }
    }

    public function outputComponents($sheetArray, $objPHPExcel) {

        foreach($sheetArray as $sheetKey => $sheetValue) {
            $sheetNames[] = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey, $objPHPExcel);
        }

        return $sheetNames;
    }

    public function checkSingleSubset($subset, $component, $projectID, $type = '') {

        $component = $this->componentsTable->fetchByNameAndProject($component, $projectID);
        $componentID = $component['id'];

        $subset = $this->subsetsTable->fetchByNameAndComponent($subset, $componentID, true);

        $noSubsetErrors = array();

        if($subset)
		{
            if($type == 'returnSubID')
			{
                return $subset['id'];
            }
 			else if($subset['proof_by_board'] == '1')
			{
				return 'ProofByBoard';
			}
			else
			{
				return true;
			}
        }

        return false;
    }

    public static function checkComponent($componentsArray, $projectID, $objPHPExcel) {

        $componentsTable = new Components();

        foreach($componentsArray as $key => $value) {

            $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($key, $objPHPExcel);

            if (!StuffToExclude::SheetExcludeArray($sheetName, $projectID)) {

                $component = $componentsTable->fetchByNameAndProject($sheetName, $projectID);

                if(!$component) {
                    $noComponentMatchError[] = "There is no component $sheetName listed under that project.";
                    return $noComponentMatchError;
                } else {
                    self::$components_check_cache[$sheetName] = $component;
                }
            }
        }

        return true;
    }

    public static function find_component_from_name_in_request($component_name) {
        foreach(self::$components_check_cache as $component) {
            if($component_name === $component->name) {
                return $component;
            }
        }

        return null;
    }

    public function checkSingleCardID($cardID) {
        $cardID = intval($cardID);
        if(empty($cardID)) return false;
        if(intval($this->project->getYear()) >= 14 && ($cardID < 1000 || $cardID > 9999)) return false;
        return true;
    }

    public static function is_valid_dnc_val($val) {
        $val = trim($val);

        if(empty($val))
            return true;

        if(strlen($val) == 4 && is_numeric($val))
            return true;

        if(stripos($val, "_") === false)
            return false;

        $split = explode('_', $val);

        if(count($split) != 2)
            return false;

        if(strlen($split[1]) != 4 || !is_numeric($split[1]))
            return false;

        if(strlen($split[0]) != 6)
            return false;

        return true;
    }

    public static function checkOrientation($orientationValue) {
        if(strtolower($orientationValue) == 'v' || strtolower($orientationValue) == 'l'
            || strtolower($orientationValue) == 'left' || strtolower($orientationValue) == 'right'
            || strtolower($orientationValue) == 'r' || strtolower($orientationValue) ==  'h'
            || $orientationValue == '' || strtolower($orientationValue) == 'horizontal'
            || strtolower($orientationValue) == 'vertical') {
            return true;
        } else {
            return false;
        }
    }

	public static function checkBoard($boardValue) {

		$boardValue = trim($boardValue);

		if(empty($boardValue))
		{
			return 'boardValueEmpty';
		}
		else if(!is_numeric($boardValue))
		{
			return 'boardValueNotNumeric';
		}
		else if(!empty($boardValue) && !is_numeric($boardValue))
		{
			return 'boardValueNotNumeric';
		}

        return 'OK';
    }

    public static function checkPickupVariable($var) {

        return true;

        if(preg_match("/^[0-9a-zA-Z]+$/", $var) && strlen($var) >= 4) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * This could use a refactor
     */
    public static function checkPickupImage($var) {
		if ($var == '' || $var == "N/A" || $var ==  "NA" || $var == "na" || $var ==  "n/a")
			return true;

		// check the regular style of pickup without the splats at the end *
		if(strlen($var) == 6)
			$regExpression = "(.{4})(F|B)(\d)"; //1234F1
		else if(strlen($var) == 7)
			$regExpression = "(.{4})([A-z]{1})(F|B)(\d)"; //1234AF1
		else if(strlen($var) == 13)
			$regExpression = "(.{6})_(.{4})(F|B)(\d)"; //11ODBB_1234F1
		else if(strlen($var) == 14)
			$regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)(\d)"; //11ODBB_1234AF1
		else
			$regExpression = false;

		if ($regExpression && preg_match("/{$regExpression}/", $var))
			return true; // valid

		// check pickups with possible splats at end * (\*{1})
		if(strlen($var) == 7)
			$regExpression = "(.{4})(F|B)(\d)(\*{1})"; //1234F1*
		else if(strlen($var) == 8)
			$regExpression = "(.{4})([A-z]{1})(F|B)(\d)(\*{1})"; //1234AF1*
		else if(strlen($var) == 14)
			$regExpression = "(.{6})_(.{4})(F|B)(\d)(\*{1})"; //11ODBB_1234F1*
		else if(strlen($var) == 15)
			$regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)(\d)(\*{1})"; //11ODBB_1234AF1*
		else
			$regExpression = false;

		if ($regExpression && preg_match("/{$regExpression}/", $var))
			return true; // valid

        // check pickups with possible double splats at end ** (\*{2})
        if(strlen($var) == 8)
            $regExpression = "(.{4})(F|B)(\d)(\*{2})"; //1234F1**
        else if(strlen($var) == 9)
            $regExpression = "(.{4})([A-z]{1})(F|B)(\d)(\*{2})"; //1234AF1**
        else if(strlen($var) == 15)
            $regExpression = "(.{6})_(.{4})(F|B)(\d)(\*{2})"; //11ODBB_1234F1**
        else if(strlen($var) == 16)
            $regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)(\d)(\*{2})"; //11ODBB_1234AF1**
        else
            $regExpression = false;

        if ($regExpression && preg_match("/{$regExpression}/", $var))
            return true; // valid

		return false; // invalid pickup
    }

    public static function checkPickupCard($var) {
        if ($var == '' || $var == "N/A" || $var ==  "NA" || $var == "na" || $var ==  "n/a")
            return true;

        if(strlen($var) == 4)
            $regExpression = "(.{4})"; //1234
        else if(strlen($var) == 5)
            $regExpression = "(.{4})([A-z]{1})"; //1234F or 1234A
        else if(strlen($var) == 6)
            $regExpression = "(.{4})([A-z]{1})(F|B)"; //1234AF
        else if(strlen($var) == 11)
            $regExpression = "(.{6})_(.{4})"; //11ODBB_1234
        else if(strlen($var) == 12)
            $regExpression = "(.{6})_(.{4})([A-z]{1})"; //11ODBB_1234F or 1234A
        else if(strlen($var) == 13)
            $regExpression = "(.{6})_(.{4})([A-z]{1})(F|B)"; //11ODBB_1234AF
        else
            $regExpression = false;

        if ($regExpression && preg_match("/{$regExpression}/", $var))
            return true; // valid

        return false; // invalid catch all
    }
}

?>