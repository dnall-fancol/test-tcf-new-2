<?php
	require_once('class.CardPanels.php');
	require_once('class.CardPanelOptions.php');
	require_once('class.CardPanelOptionLists.php');
	require_once('class.SubsetPanelOptions.php');
	require_once('class.SubsetPanelOptionsLists.php');
	
	class CardPanelOptionGetters {
		
		public function getlistBySubsetPanelId( $subsetPanelId ) {
			$cardPanelOptionsTable = new CardPanelOptions();
			
			$cardPanelOptions = $cardPanelOptionsTable->fetchAllRecords();
			$panelOptions = array( );
			foreach( $cardPanelOptions as $cardPanelOption ){
				$panelOption = array( );
				$panelOption['cardPanelOptionId'] = $cardPanelOption->id;
				$panelOption['label']             = $cardPanelOption->label;
				$panelOption['getter_method']     = $cardPanelOption->getter_method;
				$panelOption['setter_method']     = $cardPanelOption->setter_method;
				$panelOption['node_name']         = $cardPanelOption->node_name;
				$panelOption['subsetPanelId']     = $subsetPanelId;
				$panelOption['options']           = $this->$cardPanelOption['getter_method']($cardPanelOptions, null, $subsetPanelId, $cardPanelOption->id);

				array_push( $panelOptions, $panelOption );
			}
			return $panelOptions;
		}
		
		
		public function getCardPanelOptionsForCropster( $cardPanel, $cardPanelOptionId, $selectedValueFront, $selectedValueBack, $addBlankValue = null ){
			
			
			$subsetPanelOptionsTable       = new SubsetPanelOptions();
			$subsetPanelOptionsListsTable  = new SubsetPanelOptionsLists();
			$cardPanelOptionsTable 		= new CardPanelOptions();
			$xml = new xmlWriter();
			$xml->openMemory();
				$xml->startElement('subset_panel_option');
					$cardPanelOption = $cardPanelOptionsTable->fetchById($cardPanelOptionId);
				
					$xml->writeAttribute('label', utf8_encode($cardPanelOption['label']    ));
					$xml->writeAttribute('node_name', utf8_encode($cardPanelOption['node_name']    ));
				
				
					$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide($cardPanel['subset_panel_id'], $cardPanelOptionId, "F");
					$xml->startElement('front');
						$xml->startElement('options');
							if( count( $subsetPanelOptions ) ){ // only add a blank value if we have any records at all
								if( $addBlankValue ){
									$xml->startElement('option');
										$xml->writeAttribute('subset_panel_options_id', 0   );
										$xml->writeAttribute('subset_panel_id',         0   );
										$xml->writeAttribute('card_panel_option_id',    0   );
										$xml->writeAttribute('card_panel_side',         'F' );
										$xml->writeAttribute('label',                   ""  );
										$xml->writeAttribute('value',                   ""  );
									$xml->endElement(); //option
								}
							}
							
							
							foreach($subsetPanelOptions as $subsetPanelOption ){
								$subsetPanelOptionsList = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption['id']);
								$xml->startElement('option');
									$xml->writeAttribute('subset_panel_options_id', utf8_encode($subsetPanelOption['id']    ));
									$xml->writeAttribute('subset_panel_id',         utf8_encode($subsetPanelOption['subset_panel_id'] ));
									$xml->writeAttribute('card_panel_option_id', 	utf8_encode($subsetPanelOption['card_panel_option_id']    ));
									$xml->writeAttribute('card_panel_side', 	    utf8_encode($subsetPanelOption['card_panel_side']    ));
									$xml->writeAttribute('label', 	    			utf8_encode($subsetPanelOptionsList['label']    ));
									$xml->writeAttribute('value', 	    			utf8_encode($subsetPanelOptionsList['value']    ));
									
									if($selectedValueFront){
										if( $selectedValueFront == utf8_encode($subsetPanelOptionsList['value'] )){
											$xml->writeAttribute('selected', 1);
										}else{
											$xml->writeAttribute('selected', 0);
										}
									}else{
										if( $subsetPanelOptionsList['default_selected'] == 1 ){
											$xml->writeAttribute('selected', 1);
										}else{
											$xml->writeAttribute('selected', 0);
										}
									}
									
									
								$xml->endElement(); //option
							}
						$xml->endElement(); //options
					$xml->endElement(); //front
							
					$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide($cardPanel['subset_panel_id'], $cardPanelOptionId, "B");
					$xml->startElement('back');
						$xml->startElement('options');
							if( count( $subsetPanelOptions ) ){
								if( $addBlankValue ){
									$xml->startElement('option');
										$xml->writeAttribute('subset_panel_options_id', 0   );
										$xml->writeAttribute('subset_panel_id',         0   );
										$xml->writeAttribute('card_panel_option_id',    0   );
										$xml->writeAttribute('card_panel_side',         'B' );
										$xml->writeAttribute('label',                   ""  );
										$xml->writeAttribute('value',                   ""  );
									$xml->endElement(); //option
								}
							}
							foreach($subsetPanelOptions as $subsetPanelOption ){
								$subsetPanelOptionsList = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption['id']);
								
								$xml->startElement('option');
									$xml->writeAttribute('subset_panel_options_id', utf8_encode($subsetPanelOption['id']    ));
									$xml->writeAttribute('subset_panel_id',         utf8_encode($subsetPanelOption['subset_panel_id'] ));
									$xml->writeAttribute('card_panel_option_id', 	utf8_encode($subsetPanelOption['card_panel_option_id']    ));
									$xml->writeAttribute('card_panel_side', 	    utf8_encode($subsetPanelOption['card_panel_side']    ));
									
									$xml->writeAttribute('label', 	    utf8_encode($subsetPanelOptionsList['label']    ));
									$xml->writeAttribute('value', 	    utf8_encode($subsetPanelOptionsList['value']    ));
									
									if($selectedValueBack){
										if( $selectedValueBack == utf8_encode($subsetPanelOptionsList['value'] )){
											$xml->writeAttribute('selected', 1);
										}else{
											$xml->writeAttribute('selected', 0);
										}
									}else{
										if( $subsetPanelOptionsList['default_selected'] == 1 ){
											$xml->writeAttribute('selected', 1);
										}else{
											$xml->writeAttribute('selected', 0);
										}
									}
									
									
								$xml->endElement(); //option
							}
						$xml->endElement(); //options
					$xml->endElement(); //back
					
					
					
					
					
					
					
				$xml->endElement(); //subset_panel_options
			
			return $xml->outputMemory();
		}
		
		
		public function callGetter( $cardPanel ){
			$cardPanelOptionsTable 		= new CardPanelOptions();
			$subsetPanelOptionsTable    = new SubsetPanelOptions();
			//$cardPanelOptionListsTable 	= new CardPanelOptionLists();;
			
			
			$xml = new xmlWriter();
			$xml->openMemory();
			
			
			$cardPanelOptions = $cardPanelOptionsTable->fetchAllRecords();
			foreach( $cardPanelOptions as $cardPanelOption ){
				$xml->writeRaw( $this->$cardPanelOption['getter_method'](	$cardPanelOptions, 
																			$cardPanel, 
																			$cardPanel->subset_panel_id, 
																			$cardPanelOption->id ) );

			}
			
			
			
//			$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySubsetPanelId( $cardPanel->subset_panel_id );
//			foreach( $subsetPanelOptions as $subsetPanelOption ){
//				
//			
//			}
//			
//			
//			$cardPanelOptions = $cardPanelOptionsTable->fetchById($subsetPanelOption['card_panel_option_id']);
//			$xml->startElement('subset_panel_option');
//			
//			
//				$xml->writeAttribute('subsetPanelOption', 				utf8_encode($subsetPanelOption['id']));
//				$xml->writeAttribute('cardPanelid', 			utf8_encode($cardPanel['id']) );
//			$xml->endElement(); //subset_panel_option
//			return $xml->outputMemory();
//			
//			
//			
//				$xml->writeAttribute('id', 				utf8_encode($subsetPanelOption['id']));
//				$xml->writeAttribute('label', 			utf8_encode($cardPanelOptions['label']) );
//				$xml->writeAttribute('getter_method', 	utf8_encode($cardPanelOptions['getter_method']));
//				$xml->writeAttribute('setter_method', 	utf8_encode($cardPanelOptions['setter_method']));
//				$xml->writeAttribute('node_name', 		utf8_encode($cardPanelOptions['node_name']));
//				$xml->writeRaw( $this->$cardPanelOptions['getter_method']($cardPanelOptions, $cardPanel) );
//			$xml->endElement(); //subset_panel_option
			return $xml->outputMemory();
		}
		
		
		
		public function getOrientation( $cardPanelOption, $cardPanel = null, $subsetPanelId = null, $cardPanelOptionId = null ){
			$subsetPanelOptionsTable       = new SubsetPanelOptions();
			$subsetPanelOptionsListsTable  = new SubsetPanelOptionsLists();
			$cardPanelOptionListsTable 	   = new CardPanelOptionLists();
			
			if( $cardPanel == null ){
				$aVars = array();
				$retVal = array();
				$valuesFront = array();
				$valuesBack = array( );
				
				$cpos = $cardPanelOptionListsTable->fetchByCardPanelOptionId($cardPanelOptionId);
				foreach( $cpos as $cpo ){
					$tmp = array( $cpo['id'], 0, $cpo['label'], $cpo['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide( $subsetPanelId, $cardPanelOptionId, "F" );
				
				foreach($subsetPanelOptions as $subsetPanelOption){
					$spol = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption->id);
					$tmp = array( $spol['id'], 1, $spol['label'], $spol['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				foreach( $aVars as $aVar ){
					$value = array();
					$value['id']        = $aVar[0];
					$value['selected']  = $aVar[1];
					$value['label']     = $aVar[2];
					$value['value']     = $aVar[3];
					array_push( $valuesFront,$value );
				}
				$retVal['front'] = $valuesFront;
				
				$aVars = array();
				foreach( $cpos as $cpo ){
					$tmp = array( $cpo['id'], 0, $cpo['label'], $cpo['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide( $subsetPanelId, $cardPanelOptionId, "B" );
				foreach($subsetPanelOptions as $subsetPanelOption){
					$spol = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption->id);
					$tmp = array( $spol['id'], 1, $spol['label'], $spol['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				foreach( $aVars as $aVar ){
					$value = array();
					$value['id']        = $aVar[0];
					$value['selected']  = $aVar[1];
					$value['label']     = $aVar[2];
					$value['value']     = $aVar[3];
					array_push( $valuesBack,$value );
				}
				$retVal['back'] = $valuesBack;
				return $retVal;
			}
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
			
						
			
			
			return $this->getCardPanelOptionsForCropster($cardPanel, $cardPanelOptionId, $cardPanel->orientation, $cardPanel->orientation );
			
		}

		public function getLogoPosition( $cardPanelOptions, $cardPanel = null, $subsetPanelId = null, $cardPanelOptionId = null ){
			$cardPanelOptionListsTable 	   = new CardPanelOptionLists();
			$subsetPanelOptionsTable       = new SubsetPanelOptions();
			$subsetPanelOptionsListsTable  = new SubsetPanelOptionsLists();
			
		
			if( $cardPanel == null ){
				$aVars = array();
				$retVal = array();
				$valuesFront = array();
				$valuesBack = array( );
				$cpos = $cardPanelOptionListsTable->fetchByCardPanelOptionId($cardPanelOptionId);
				foreach( $cpos as $cpo ){
					$tmp = array( $cpo['id'], 0, $cpo['label'], $cpo['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide( $subsetPanelId, $cardPanelOptionId, "F" );
				foreach($subsetPanelOptions as $subsetPanelOption){
					$spol = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption->id);
					$tmp = array( $spol['id'], 1, $spol['label'], $spol['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				foreach( $aVars as $aVar ){
					$value = array();
					$value['id']        = $aVar[0];
					$value['selected']  = $aVar[1];
					$value['label']     = $aVar[2];
					$value['value']     = $aVar[3];
					array_push( $valuesFront,$value );
				}
				$retVal['front'] = $valuesFront;
				
				
				$aVars = array();
				foreach( $cpos as $cpo ){
					$tmp = array( $cpo['id'], 0, $cpo['label'], $cpo['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide( $subsetPanelId, $cardPanelOptionId, "B" );
				foreach($subsetPanelOptions as $subsetPanelOption){
					$spol = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption->id);
					$tmp = array( $spol['id'], 1, $spol['label'], $spol['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}
				foreach( $aVars as $aVar ){
					$value = array();
					$value['id']        = $aVar[0];
					$value['selected']  = $aVar[1];
					$value['label']     = $aVar[2];
					$value['value']     = $aVar[3];
					array_push( $valuesBack,$value );
				}
				$retVal['back'] = $valuesBack;
				return $retVal;
			}

			return $this->getCardPanelOptionsForCropster($cardPanel, $cardPanelOptionId, $cardPanel->logo_position_front, $cardPanel->logo_position_back );
		}
		
		
		
	
		private function addToArray( $haystack, $needle ){
			for( $i = 0;$i< count($haystack);++$i ){
				if( $haystack[$i][2] == $needle[2] ){
					$haystack[$i][1] = 1;
					return $haystack;
				}
			}
			array_push( $haystack, $needle );
			return $haystack;
		}
		
		
	
		public function getFrameOverride( $cardPanelOptions, $cardPanel = null, $subsetPanelId = null, $cardPanelOptionId = null ){
			$subsetPanelOptionsTable       = new SubsetPanelOptions();
			$subsetPanelOptionsListsTable  = new SubsetPanelOptionsLists();

			if( $cardPanel == null ){
				$retVal = array();
				$valuesFront = array();
				$valuesBack = array( );
				
				// need to refactor this to use zend
		        $res = mysql_query("SELECT projects.code
	                                FROM subset_panels
	                                INNER JOIN subsets ON subsets.id = subset_panels.subset_id
	                                INNER JOIN components ON subsets.component_id = components.id
	                                INNER JOIN projects ON components.project_id = projects.id
	                                WHERE subset_panels.id='{$subsetPanelId}'
	                                LIMIT 1");
                           
				$result = mysql_fetch_object($res);

				
				$aVars = array();
				$aVars = $this->getFramesFromProjectCode( $result->code );
				$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide( $subsetPanelId, $cardPanelOptionId, "F" );
				foreach($subsetPanelOptions as $subsetPanelOption){
					$spol = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption->id);
					$tmp = array( $spol['id'], 1, $spol['label'], $spol['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
				}

				foreach( $aVars as $aVar ){
					$value = array();
					$value['id']        = $aVar[0];
					$value['selected']  = $aVar[1];
					$value['label']     = $aVar[2];
					$value['value']     = $aVar[3];
					array_push( $valuesFront,$value );
				}
				$retVal['front'] = $valuesFront;




				$aVars = array( );
			
				$aVars = $this->getFramesFromProjectCode( $result->code );
				$subsetPanelOptions = $subsetPanelOptionsTable->fetchBySPIandCPOIandSide( $subsetPanelId, $cardPanelOptionId, "B" );
				foreach($subsetPanelOptions as $subsetPanelOption){
					$spol = $subsetPanelOptionsListsTable->fetchBysubsetPanelOptionsId($subsetPanelOption->id);
					$tmp = array( $spol['id'], 1, $spol['label'], $spol['value'] );
					$aVars = $this->addToArray( $aVars, $tmp );
	
				}

				foreach( $aVars as $aVar ){
					$value = array();
					$value['id']        = $aVar[0];
					$value['selected']  = $aVar[1];
					$value['label']     = $aVar[2];
					$value['value']     = $aVar[3];
					array_push( $valuesBack,$value );
				}
				$retVal['back'] = $valuesBack;
				return $retVal;
			}
			//return $this->getCardPanelOptionsForCropster($cardPanel, $cardPanelOptionId,1);
	//		return $this->getValidFrameList( $cardPanel, 'frame_override_front' );
			return $this->getCardPanelOptionsForCropster($cardPanel, $cardPanelOptionId, $cardPanel->frame_override_front, $cardPanel->frame_override_back,1 );
		}


//		// should be able to remove this function since the new subset panel options framework should have this data already
//		private function getValidFrameList( $cardPanel, $side ){
//			$CardPanelsTable = new CardPanels();
//	//		$cardPanelId = 24185;
//			$result = $CardPanelsTable->getProjectCodeBycardPanelId( $cardPanel['id'] );
//			$projectCode = $result['code'];
//			$dir = PATH_CROPSTER_FRAMES . '\\' . $projectCode;
//			$xml = new xmlWriter();
//			$xml->openMemory();
//			$xml->startElement('options');
//				if ($handle = opendir($dir)) {
//					$xml->startElement('option');
//						$xml->writeAttribute('id', 0 );
//						$xml->writeAttribute('label', 'None' );
//						$xml->writeAttribute('value',  '' );
//	
//						if( $cardPanel[$side] ){
//							$xml->writeAttribute('selected', 0);
//						}else{
//							$xml->writeAttribute('selected', 1);
//						}
//					$xml->endElement(); //option
//					$files = scandir ($dir);
//					for( $i=0 ; $i< count( $files );++$i ){
//						switch (true){
//							case strpos($files[$i], "_M1.png"):
//							case strpos($files[$i], "_M2.png"):
//							case strpos($files[$i], "_M3.png"):
//							case strpos($files[$i], "_M4.png"):
//							case strpos($files[$i], "_M5.png"):
//							case strpos($files[$i], "_M6.png"):
//							case strpos($files[$i], "_M7.png"):
//							case strpos($files[$i], "_M8.png"):
//							case strpos($files[$i], "_M9.png"):
//								// do nothing
//								break;
//							case strpos($files[$i], "_BASE.png"):
//							case strpos($files[$i], "_FRAME.png"):
//								$path_info = pathinfo($files[$i]);
//								if( $path_info['extension'] == 'png' ){
//								
//									$xml->startElement('option');
//										$xml->writeAttribute('id',    $i );
//										$xml->writeAttribute('label', str_replace("_FRAME.png","",str_replace("_BASE.png", "",$files[$i])) );
//										$xml->writeAttribute('value', $files[$i] );
//										if( $cardPanel[$side] == $files[$i] ){
//											$xml->writeAttribute('selected', 1);
//										}else{
//											$xml->writeAttribute('selected', 0);
//										}
//									$xml->endElement(); //option
//								}
//								break;
//							default:
//						}
//				    }
//				}
//			$xml->endElement(); //options
//			return $xml->outputMemory();
//		}
	
		
		
		
		
        private function getFramesFromProjectCode( $projectCode ){
            $aVars = array();
            $dir = PATH_CROPSTER_FRAMES . '\\' . $projectCode;

            if (!is_dir($dir)) {
                mkdir($dir);
            }

            if ($handle = opendir($dir)) {
                $files = scandir ($dir);
                for( $i=0 ; $i< count( $files );++$i ){
                    switch (true){
                        case strpos($files[$i], "_M1.png"):
                        case strpos($files[$i], "_M2.png"):
                        case strpos($files[$i], "_M3.png"):
                        case strpos($files[$i], "_M4.png"):
                        case strpos($files[$i], "_M5.png"):
                        case strpos($files[$i], "_M6.png"):
                        case strpos($files[$i], "_M7.png"):
                        case strpos($files[$i], "_M8.png"):
                        case strpos($files[$i], "_M9.png"):
                                // do nothing
                            break;
                        case strpos($files[$i], "_BASE.png"):
                        case strpos($files[$i], "_FRAME.png"):
                            $path_info = pathinfo($files[$i]);
                            if( $path_info['extension'] == 'png' ){
                                $tmp = array( $i, 0, str_replace("_FRAME.png","",str_replace("_BASE.png", "",$files[$i])), $files[$i] );
                                $aVars = $this->addToArray( $aVars, $tmp );
                            }
                            break;
                        default:
                    }
                }
            }
            return $aVars;
        }







        public function format_list_for_td_display($subsetPanel) {
            $subset_panel_lists = $this->getlistBySubsetPanelId($subsetPanel->id);
            //echo "<pre>"; print_r($subset_panel_list); echo "</pre>"; exit();
            $front = "<td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_f'>";
            $back = "<td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_b'>";

            foreach($subset_panel_lists as $subset_panel_list) {
                foreach(array('front', 'back') as $side) {
                    if(count($subset_panel_list['options'][$side])) {
                        foreach($subset_panel_list['options'][$side] as $sd) {
                            if($sd['selected']) {
                                ${$side} .= "<span class='frame_option_val'>{$sd['label']}</span>";
                            }
                        }
                    }
                }
            }

            $front .= "</td>";
            $back .= "</td>";
            return $front . $back;
        }



        public static function displayError($error){
            header('Content-type: text/xml');
            header('Pragma: no-cache');

            echo self::getErrorXML($error);

            exit;
        }


        public static function getErrorXML($error){
            return '<?xml version="1.0" encoding="UTF-8" ?>
            <project>
                <error>1</error>
                <message>' . self::xmlencode($error) . '</message>
            </project>
            ';
        }
        public static function xmlencode($value){
            $value = str_replace('&', '&amp;', $value);
            $value = str_replace('<', '&lt;', $value);
            $value = str_replace('>', '&gt;', $value);
            $value = str_replace('"', '&quot;', $value);
            $value = str_replace("'", '&apos;', $value);

            return $value;
        }
	}
	
?>