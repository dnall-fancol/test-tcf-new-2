<?php

include("includes/getExcelInfo.php");
include("includes/SLVerification.php");
include("includes/uploadDoc.php");

$id = $_REQUEST['id'];
$excelFileName = $_REQUEST['excelFileName'];
$theExcelDoc = new GetExcelInfo($excelFileName);
$objPHPExcel = $theExcelDoc->GenerateExcelObj();   
$sheetsArray = GetExcelInfo::createArrayFromSheets($objPHPExcel);
$sheetsArrayCleared = UploadExcel::clearEmptyRows($sheetsArray, $objPHPExcel, $id);
$sheetsWithUserDefinedColumns = UploadExcel::getMappedColumnsDb($id);

set_time_limit(160);

class VariableUpload extends UploadExcel {

    public static function getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, $fieldName) {
        if(array_key_exists($fieldName, $sheetsWithUserDefinedColumns[$sheetKey])) {
            $nameOfUserDefinedField = $sheetsWithUserDefinedColumns[$sheetKey][$fieldName];
            $keyOfActualFieldInExcelArray = array_search($nameOfUserDefinedField, $sheetArray[$sheetKey][1]);
            return $keyOfActualFieldInExcelArray;
        } else {
            return false;
        }
    }
    
    public static function InsertToDB($sheetArray, $sheetsWithUserDefinedColumns, $objPHPExcel, $filename, $projectID) {     
        
		require_once('includes/includes/class.Cards.php');
		require_once('includes/includes/class.ProjectVariables.php');
		require_once('includes/includes/class.CardVariables.php');
		require_once('includes/includes/class.CardImages.php');
		require_once('includes/includes/class.Teams.php');
		$cards = new Cards();
		$pvTable = new ProjectVariables();
		$cvTable = new CardVariables();
		$ciTable = new CardImages();
		$teamsTable = new Teams();
        
        $projectId = SLVerification::checkProjectCode($filename);
        
        foreach($sheetArray as $sheetKey => $sheetValue) {
            
            $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey, $objPHPExcel);
            
            if (!StuffToExclude::SheetExcludeArray($sheetName, $projectID)) {
            
            $componentName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey, $objPHPExcel);
            $componentId = UploadExcel::getComponentIDFromName($componentName, $projectId);
                          
                foreach($sheetArray[$sheetKey] as $sheetRowKey => $sheetRowValue) {
                    
                // sheetrowkey 1 will be the column headers, which do not get uploaded
                if($sheetRowKey != '1') {
                    
                // before we fill the database rows, we first check the mapped fields
                // if the field is mapped, we use the mapped column to fill value
                // if it is not mapped, we try to find it using a hardcoded version that is typically used to label columns in the excel sheets
                // if still nothing is found, it is left blank
                
				$cardData = array();
				$cardData['component_id'] = $componentId;    
				$cardData['subset_id'] = self::getSubsetIDFromName($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Subset')], $componentId);
				$cardData['player_last_name'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Last Name')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Last Name')]) : '';
				$cardData['player_first_name'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'First Name')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'First Name')]) : '';
                $cardData['player_team'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Team')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Team')]) : '';
                $cardData['player_position'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Position')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Position')]) : '';
                $cardData['form_number'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Form')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Form')]) : '';
				$cardData['topps_card_id'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card ID')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card ID')]) : '';
				$cardData['card_number'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card Number')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card Number')]) : '';
				// first get orientation then set value to either V or H
                $cardData['card_orientation'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Orientation')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Orientation')]) : '';
				$cardData['card_orientation'] = self::setCardOrientation($cardData['card_orientation']); 
				
				$cardData['board'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Board')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Board')]) : '';  
				$cardData['board'] = self::setBoard($cardData['board']);              
                
                $cardData['card_title'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card Title')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card Title')]) : '';
        		$cardData['pickup_info'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Info (Card #)')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Info (Card #)')]) : '';
				$cardData['pickup_image_front'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Image Front')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Image Front')]) : '';
				$cardData['pickup_image_back'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Image Back')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Image Back')]) : '';
				$cardData['pickup_variables_front'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Variable Front')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Variable Front')]) : '';	
                $cardData['pickup_variables_back'] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Variable Back')) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Pickup Variable Back')]) : '';
				
                for($rexVari=1; $rexVari<=5; $rexVari++) { 
                    $cardData["RexVar{$rexVari}"] = (self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, "RexVar{$rexVari}")) ? self::getRealValue($sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, "RexVar{$rexVari}")]) : '';	              
                }
                
                $toppsCardId = $sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card ID')];
				$cardData['topps_card_id'] = $sheetArray[$sheetKey][$sheetRowKey][self::getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, 'Card ID')];
                
                $card = null;		
				$card = $cards->fetchByToppsCardId($projectID, $toppsCardId);
                
                if($card) {
                
                    //populate card number card variables
    					$cardVariableRows = $cvTable->fetchByCard($card->id, 'card_number', 1);
    					$cardVariable = $cardVariableRows->current();
    					if ($cardVariable)
    					{
    						if (!$cardVariable->ignore_subject_list_update)
    						{
    							$cardVariable->variable_value = $card->card_number;
    							$cardVariable->updated_by_subject_list = 1;
    							$cardVariable->save();
    						}
    					}
    					else
    					{
    						$subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'card_number', 1);
        						  if($subsetVariableID != false) {
                                      unset($cardDataVar);                              
                                      $cardDataVar = Array();
                                      $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                      $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                      $cardDataVar['variable_value'] = $card->card_number;
                                      $cardDataVar['updated_by_subject_list'] = 1;	    			
                                      mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                                  subset_variable_id='$subsetVariableID',
                                                                                  variable_value='{$cardDataVar['variable_value']}',
                                                                                  updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                                  }
    					}
                          
                        $cardVariable = null;
                        $cardVariableRows = null;
                        $cardVariableRows = $cvTable->fetchByCard($card->id, 'Card Title', 1);
    					$cardVariable = $cardVariableRows->current();
                        
    					if ($cardVariable)
    					{
    						if (!$cardVariable->ignore_subject_list_update)
    						{
    							$cardVariable->variable_value = $card->card_title;
    							$cardVariable->updated_by_subject_list = 1;
    							$cardVariable->save();
    						}
    					}
    					else
    					{
    						$subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'Card Title', 1);
        						  if($subsetVariableID != false) {
                                      unset($cardDataVar);                              
                                      $cardDataVar = Array();
                                      $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                      $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                      $cardDataVar['variable_value'] = $card->card_title;
                                      $cardDataVar['updated_by_subject_list'] = 1;	    			
                                      mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                                  subset_variable_id='$subsetVariableID',
                                                                                  variable_value='{$cardDataVar['variable_value']}',
                                                                                  updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                                  }
    					}   
                        
                        // iterate through the RexVar variables (currently 5 of them) 
                        
                        for($rexVari=1; $rexVari<=5; $rexVari++) { 
                            
                            $cardVariable = null;
                            $cardVariableRows = null;
                            $cardVariableRows = $cvTable->fetchByCard($card->id, "RexVar{$rexVari}", 1);
        					$cardVariable = $cardVariableRows->current();
                            
        					if ($cardVariable)
        					{
        						if (!$cardVariable->ignore_subject_list_update)
        						{
        							$cardVariable->variable_value = $cardData["RexVar{$rexVari}"];
        							$cardVariable->updated_by_subject_list = 1;
        							$cardVariable->save();
        						}
        					}
        					else
        					{
        						$subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], "RexVar{$rexVari}", 1);
            						  
                                      if($subsetVariableID != false) {
                                          unset($cardDataVar);                              
                                          $cardDataVar = Array();
                                          $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                          $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                          $cardDataVar['variable_value'] = $cardData["RexVar{$rexVari}"];
                                          $cardDataVar['updated_by_subject_list'] = 1;	    			
                                          mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                                      subset_variable_id='$subsetVariableID',
                                                                                      variable_value='{$cardDataVar['variable_value']}',
                                                                                      updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                                      }
        					}  
                        
                        }
                    
                    $pickupImgFrontArr = explode("/", $cardData['pickup_image_front']);
                    
                    foreach($pickupImgFrontArr as $pickupImgSlotKey => $pickupImgSlotValue) {
                    
                        if (strlen($pickupImgSlotValue))
						{
							$cardImageData['pickup_image'] = $pickupImgSlotValue;
							$cardImageData['image_received'] = date('Y-m-d H:i:s');
							
                            $cardImage = null;
							$cardImage = $ciTable->fetchByCardPosition($card->id, 'F', ($pickupImgSlotKey + 1));
							
							if ($cardImage)
							{
								$cardImage->setFromArray($cardImageData);
								$cardImage->save();
							}
						}
                        
                    }   
                    
                    $pickupImgBackArr = explode("/", $cardData['pickup_image_back']);
                    
                    foreach($pickupImgBackArr as $pickupImgBSlotKey => $pickupImgBSlotValue) {
                    
                        if (strlen($pickupImgBSlotValue))
						{
							$cardImageData['pickup_image'] = $pickupImgBSlotValue;
							$cardImageData['image_received'] = date('Y-m-d H:i:s');
							
                            $cardImage = null;
							$cardImage = $ciTable->fetchByCardPosition($card->id, 'B', ($pickupImgBSlotKey + 1));
							
							if ($cardImage)
							{
								$cardImage->setFromArray($cardImageData);
								$cardImage->save();
							}
						}
                        
                    }                               
                
                if(strpos($cardData['player_first_name'], '/')) {    
                    
                    $firstNames = explode("/", $cardData['player_first_name']);                    
                    $lastNames = explode("/", $cardData['player_last_name']);
                    $teams = explode("/", $cardData['player_team']);
                    $positions = explode("/", $cardData['player_position']);
                                        
					//populate other known card variables
					foreach ($firstNames as $playerKey => $playerFirstName)
					{
					    $cardVariable = null;
                        $cardVariableRows = null;
						$cardVariableRows = $cvTable->fetchByCard($card->id, 'player_firstname', ($playerKey + 1));                        
						$cardVariable = $cardVariableRows->current();
						if ($cardVariable)
						{
							if (!$cardVariable->ignore_subject_list_update)
							{
								$cardVariable->variable_value = $playerFirstName;
								$cardVariable->updated_by_subject_list = 1;
								$cardVariable->save();
							}
						}
						else
						{
                          $subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'player_firstname', ($playerKey + 1));
                            if($subsetVariableID != false) {
        						  unset($cardDataVar);                              
                                  $cardDataVar = Array();
                                  $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                  $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                  $cardDataVar['variable_value'] = (isset($firstNames[$playerKey])) ? $firstNames[$playerKey] : NULL;
                                  $cardDataVar['updated_by_subject_list'] = 1;			
                                  mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                              subset_variable_id='$subsetVariableID',
                                                                              variable_value='{$cardDataVar['variable_value']}',
                                                                              updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                              }
						}
						
                        $cardVariable = null;
                        $cardVariableRows = null;
						$cardVariableRows = $cvTable->fetchByCard($card->id, 'player_lastname', ($playerKey + 1));
						$cardVariable = $cardVariableRows->current();
						if ($cardVariable)
						{
							if (!$cardVariable->ignore_subject_list_update)
							{
								if (isset($lastNames[$playerKey]))
								{
									$cardVariable->variable_value = $lastNames[$playerKey];
								}
								else
								{
									$cardVariable->variable_value = NULL; //like Ichiro
								}
								
								$cardVariable->updated_by_subject_list = 1;
								$cardVariable->save();
							}
						}
						else
						{					  
							  $subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'player_lastname', ($playerKey + 1));
                              if($subsetVariableID != false) {
        						  unset($cardDataVar);                              
                                  $cardDataVar = Array();
                                  $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                  $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                  $cardDataVar['variable_value'] = (isset($lastNames[$playerKey])) ? $lastNames[$playerKey] : NULL;
                                  $cardDataVar['updated_by_subject_list'] = 1;	    			
                                  mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                              subset_variable_id='$subsetVariableID',
                                                                              variable_value='{$cardDataVar['variable_value']}',
                                                                              updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                              }
                        }

                        $cardVariable = null;
                        $cardVariableRows = null;
						$cardVariableRows = $cvTable->fetchByCard($card->id, 'player_team', ($playerKey + 1));
						$cardVariable = $cardVariableRows->current();
						if ($cardVariable)
						{
							if (!$cardVariable->ignore_subject_list_update)
							{
								if (isset($teams[$playerKey]))
								{
									$cardVariable->variable_value = $teams[$playerKey];
								}
								else
								{
									$cardVariable->variable_value = $teams[0];
								}
								
								$cardVariable->updated_by_subject_list = 1;
								$cardVariable->save();
							}
						}
						else
						{
                              $subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'player_team', ($playerKey + 1));
                              if($subsetVariableID != false) {
        						  unset($cardDataVar);                              
                                  $cardDataVar = Array();
                                  $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                  $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                  $cardDataVar['variable_value'] = isset($teams[$playerKey]) ? $teams[$playerKey] : $teams[0];
                                  $cardDataVar['updated_by_subject_list'] = 1;	    			
                                  mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                              subset_variable_id='$subsetVariableID',
                                                                              variable_value='{$cardDataVar['variable_value']}',
                                                                              updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                              }
						}

                        $cardVariable = null;
                        $cardVariableRows = null;
						$cardVariableRows = $cvTable->fetchByCard($card->id, 'player_position', ($playerKey + 1));
						$cardVariable = $cardVariableRows->current();
						if ($cardVariable)
						{
							if (!$cardVariable->ignore_subject_list_update)
							{
								if (isset($positions[$playerKey]))
								{
									$cardVariable->variable_value = $positions[$playerKey];
								}
								else
								{
									$cardVariable->variable_value = $positions[0];
								}
								
								$cardVariable->updated_by_subject_list = 1;
								$cardVariable->save();
							}
						}
						else
						{                              
                              $subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'player_position', ($playerKey + 1));
                              if($subsetVariableID != false) {
        						  unset($cardDataVar);                              
                                  $cardDataVar = Array();
                                  $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                  $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                  $cardDataVar['variable_value'] = (isset($positions[$playerKey])) ? $positions[$playerKey] : $positions[0];
                                  $cardDataVar['updated_by_subject_list'] = 1;	    			
                                  mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                              subset_variable_id='$subsetVariableID',
                                                                              variable_value='{$cardDataVar['variable_value']}',
                                                                              updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                              }
						}
					
						//populate team_city, team_name, and team_mark card variables if we find the team in th eteams table
						if (isset($teams[$playerKey]))
						{
							$teamName = $teams[$playerKey];
						}
						else
						{
							$teamName = $teams[0];
						}
	
						//team mark is anything but letter, numbers, whitespace, and periods
						$teamMark = trim(preg_replace('/[A-Za-z0-9 \.]/', '', $teamName));
//todo: remove
//if (trim($cardData['card_number']) == '371')
//{
//	echo $teamName . ' :' . $teamMark;die();
//}
						if (strlen($teamMark))
						{
						    $cardVariable = null;
                            $cardVariableRows = null;
							$cardVariableRows = $cvTable->fetchByCard($card->id, 'team_mark', ($playerKey + 1));
							$cardVariable = $cardVariableRows->current();
							if ($cardVariable)
							{
								if (!$cardVariable->ignore_subject_list_update)
								{
									$cardVariable->variable_value = $teamMark;
									$cardVariable->updated_by_subject_list = 1;
									$cardVariable->save();
								}
							}
							else
							{
                              $subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'team_mark', ($playerKey + 1));
                              if($subsetVariableID != false) {
        						  unset($cardDataVar);                              
                                  $cardDataVar = Array();
                                  $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                  $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                  $cardDataVar['variable_value'] = $teamMark;
                                  $cardDataVar['updated_by_subject_list'] = 1;	    			
                                  mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                              subset_variable_id='$subsetVariableID',
                                                                              variable_value='{$cardDataVar['variable_value']}',
                                                                              updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                              }
							}
						}

						//team key is only letters and number
						$team = $teamsTable->fetchById(strtolower(preg_replace('/[^A-Za-z0-9]/', '', $teamName)));
						
						if ($team)
						{
						    $cardVariable = null;
                            $cardVariableRows = null;  
							$cardVariableRows = $cvTable->fetchByCard($card->id, 'team_city', ($playerKey + 1));
							$cardVariable = $cardVariableRows->current();
							if ($cardVariable)
							{
								if (!$cardVariable->ignore_subject_list_update)
								{
									$cardVariable->variable_value = $team->city;
									$cardVariable->updated_by_subject_list = 1;
									$cardVariable->save();
								}
							}
							else
							{
                              $subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'team_city', ($playerKey + 1));
                              if($subsetVariableID != false) {
        						  unset($cardDataVar);                              
                                  $cardDataVar = Array();
                                  $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                  $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                  $cardDataVar['variable_value'] = $team->city;
                                  $cardDataVar['updated_by_subject_list'] = 1;	    			
                                  mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                              subset_variable_id='$subsetVariableID',
                                                                              variable_value='{$cardDataVar['variable_value']}',
                                                                              updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                              }
							}
                            
                            $cardVariable = null;
                            $cardVariableRows = null;
							$cardVariableRows = $cvTable->fetchByCard($card->id, 'team_name', ($playerKey + 1));
							$cardVariable = $cardVariableRows->current();
							if ($cardVariable)
							{
								if (!$cardVariable->ignore_subject_list_update)
								{
									$cardVariable->variable_value = $team->name;
									$cardVariable->updated_by_subject_list = 1;
									$cardVariable->save();
								}
							}
							else
							{
                              $subsetVariableID = self::getSubsetVariableID($cardData['subset_id'], 'team_name', ($playerKey + 1));
                              if($subsetVariableID != false) {
        						  unset($cardDataVar);                              
                                  $cardDataVar = Array();
                                  $cardDataVar['card_id'] = $cardData['topps_card_id'];
                                  $cardDataVar['subset_variable_id'] = $subsetVariableID; 
                                  $cardDataVar['variable_value'] = $team->name;
                                  $cardDataVar['updated_by_subject_list'] = 1;	    			
                                  mysql_query("INSERT INTO card_variables SET card_id='{$card->id}',
                                                                              subset_variable_id='$subsetVariableID',
                                                                              variable_value='{$cardDataVar['variable_value']}',
                                                                              updated_by_subject_list='{$cardDataVar['updated_by_subject_list']}'");
                              }
							}
						}
						else
						{
							$errors[] = 'Team not found by name: ' . $teamName;
						}
					
					}
                    
                }
                
                }  
                
			}
		}
        
        }
    
     }
    
   }
   
   public static function getSubsetVariableID($subsetID, $subtype, $cardPosition) {
    
         $result = mysql_query("SELECT * FROM subset_variables WHERE subset_id='$subsetID' AND subtype='$subtype' AND card_position='$cardPosition' LIMIT 1");
         if(mysql_num_rows($result) > 0) {            
            $resObj = mysql_fetch_object($result);
            $id = $resObj->id;
            return $id;
         } else { 
            return false; 
         }
   }
         
}

$errors = VariableUpload::InsertToDB($sheetsArrayCleared, $sheetsWithUserDefinedColumns, $objPHPExcel, $theExcelDoc->excelFile, $id);
    
?>