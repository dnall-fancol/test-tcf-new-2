<?php

//allow only exceptions to preserve XML
//ALSO BELOW - just in case it was set in includes
error_reporting(0);

try
{
	require_once('../includes/config.inc.php');
	require_once('../includes/class.DataParsers.php');
	require_once('../includes/class.CompositionDataSets.php');
	require_once('../includes/class.CompositionDataRecords.php');
	require_once('../includes/class.API.php');
	require_once('../includes/class.CardPanels.php');
	require_once('../includes/CumulusCIPFuncs.php');
	
	//allow only exceptions to preserve XML
	//just in case it was set in includes
	error_reporting(0);

// error_reporting(E_ALL);
// ini_set('display_errors', 1);

	$dbCompositionData = Zend_Db::factory('Pdo_Mysql', $dbCompositionDataParams);
	$dbCompositionData->query("SET NAMES 'utf8'");
	$dbCompositionData->query("SET CHARACTER SET 'utf8'");
	Zend_Registry::set('dbCompositionData', $dbCompositionData);
	
	$api = new API();
	
	$projectId = null;
	$componentIds = array();
	$subsetIds = array();
    $boardNums = array();
	$panelCodes = array();
	$cardIds = array();
	$toppsCardIds = array();
	$setProductionLockFront = 0;
	$setProductionLockBack = 0;
	$setAltLockFront = 0;
	$setAltLockBack = 0;
	$excludeApprovedFront = 0;
	$excludeApprovedBack = 0;
	$includeDoNotCompose = 0;
	$returnDataSet = 0;
	$imageNames = array();

	if (isset($_REQUEST['projectId']))
	{
		if (is_scalar($_REQUEST['projectId'])
		&& is_numeric($_REQUEST['projectId']))
		{
			$projectId = $_REQUEST['projectId'];
		}
		else
		{
			throw new Exception("Invalid parameter: projectId (must be a number)");
		}
	}
	
	if (isset($_REQUEST['componentIds']))
	{
		$componentIds = (array) $_REQUEST['componentIds'];
	}
	
	if (isset($_REQUEST['subsetIds']))
	{
		$subsetIds = (array) $_REQUEST['subsetIds'];
	}
	
	if (isset($_REQUEST['boardNums']))
	{
		$boardNums = (array) $_REQUEST['boardNums'];
	}
	
	if (isset($_REQUEST['panelCodes']))
	{
		$panelCodes = (array) $_REQUEST['panelCodes'];
	}
	
	if (isset($_REQUEST['cardIds']))
	{
		$cardIds = (array) $_REQUEST['cardIds'];
	}
	
	if (isset($_REQUEST['toppsCardIds']))
	{
		$toppsCardIds = (array) $_REQUEST['toppsCardIds'];
	}
	
	if(!empty($_REQUEST["excludeApprovedFront"]))
	{
		$excludeApprovedFront = 1;
	}

	if(!empty($_REQUEST["excludeApprovedBack"]))
	{
		$excludeApprovedBack = 1;
	}

	if (!empty($_REQUEST['setProductionLockFront']))
	{
		$setProductionLockFront = 1;
	}

	if (!empty($_REQUEST['setProductionLockBack']))
	{
		$setProductionLockBack = 1;
	}

	if (!empty($_REQUEST['setAltLockFront']))
	{
		$setAltLockFront = 1;
	}

	if (!empty($_REQUEST['setAltLockBack']))
	{
		$setAltLockBack = 1;
	}

	if (!empty($_REQUEST['includeDoNotCompose']))
	{
		$includeDoNotCompose = 1;
	}

	if (!empty($_REQUEST['returnDataSet']))
	{
		$returnDataSet = 1;
	}

	
	$select = $dbCardFactory->select()->distinct()
//										 ->from("card_variables")
//										 ->join("card_panels", 
//												"card_panels.id = card_variables.card_panel_id", 
//												array("board","logo_position_front", "logo_position_back", "frame_override_front", "frame_override_back"))
										 ->from("card_panels")
										 ->join("cards", 
												"cards.id = card_panels.card_id", 
												array("card_id" => "id", 
													  "topps_card_id"))
										 ->joinLeft("card_subjects", 
												"card_subjects.card_panel_id = card_panels.id", 
												array("subject_number", 
													  "plate_number",
													  "card_number", 
													  "first_name", 
													  "last_name", 
													  "team" => "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(team, '', '™'), '', '™'), 'Â', ''), 'Ã', ''), '¢', '')", 
													  "position", 
													  "card_title", 
													  "legal", 
													  "form", 
													  "orientation",
													  "rex_var_1",
													  "rex_var_2",
													  "rex_var_3",
													  "rex_var_4",
													  "rex_var_5",
													  "rex_var_6",
													  "rex_var_7",
													  "rex_var_8",
													  "rex_var_9",
													  "rex_var_10",
													  "rex_var_11",
													  "rex_var_12",
													  "rex_var_13",
													  "rex_var_14",
													  "rex_var_15",
													  "rex_var_16",
													  "rex_var_17",
													  "rex_var_18",
													  "rex_var_19",
													  "rex_var_20",
													  "rex_var_21",
													  "rex_var_22",
													  "rex_var_23",
													  "rex_var_24",
													  "rex_var_25",
													  "pickup_image_front",
													  "pickup_image_back",
													  "pickup_variable_front",
													  "pickup_variable_back",
													  "pickup_card_front",
													  "pickup_card_back"))
										 ->join("subsets", 
												"subsets.id = cards.subset_id", 
												array("subset_id" => "id", 
													  "subset_name" => "name", 
													  "subset_code" => "code"))
										 ->join("components", 
												"components.id = subsets.component_id", 
												array("component_id" => "id", 
													  "component_name" => "name"))
										 ->join("projects", 
												"projects.id = components.project_id", 
												array("project_id" => "id", 
													  "project_code" => "code", 
													  "project_name" => "name"))
										 ->join("subset_panels", 
												"subset_panels.id = card_panels.subset_panel_id", 
												array("panel_code", "num_images_front", "num_images_back"))
//										 ->join("subset_variables", 
//												"subset_variables.id = card_variables.subset_variable_id", 
//												array("variable_name" => "name", 
//													  "source_table", 
//													  "source_field", 
//													  "source_position", 
//													  "source_plate" => "plate_number", 
//													  "composition_data_target_field", 
//													  "is_csv", 
//													  "data_parser_method",
//													  "data_parser_definition"))
										 /*use left join for images, as we may not always have them*/
										 ->joinLeft("card_images", 
												"card_images.card_panel_id = card_panels.id", 
												array("card_panel_side", 
													  "image_position",
													  "image_name",
													  "pickup_image"))
										 ->where("cards.active") 
										 ->where("not card_subjects.inactive"); 
	
	//project id is a must have if we are going to also (potentially) filter on topps card id						 
	if ($projectId)
	{
		$select->where("projects.id = ?", $projectId);
	}
	else
	{
		throw new Exception("Missing required parameter: projectId");
	}
	
	if (count($componentIds))
	{
		$select->where("components.id IN (?)", $componentIds);
	}
	
	if (count($subsetIds))
	{
		$select->where("subsets.id IN (?)", $subsetIds);
	}
	
	if (count($boardNums))
	{
		$select->where("card_panels.board IN (?)", $boardNums);
	}
	
	if (count($panelCodes))
	{
		$select->where("subset_panels.panel_code IN (?)", $panelCodes);
	}
	
	if (count($cardIds))
	{
		$select->where("cards.id IN (?)", $cardIds);
	}
										 
	if (count($toppsCardIds))
	{
		$select->where("cards.topps_card_id IN (?)", $toppsCardIds);
	}
	
	if (!$includeDoNotCompose)
	{
		$select->where("TRIM(cards.do_not_compose) = ''");
	}
	
	//set sort order for data set creation
	$select->order("Topps_Card_ID ASC");				 

//$select->where("cards.topps_card_id between 4101 and 4125");
//$select->where("cards.topps_card_id between 4126 and 4150");
//echo $select->__toString();die();

	$rows = $dbCardFactory->fetchAll($select);

//echo '<pre>';print_r($rows);die();
	
	if (!count($rows))
	{
		throw new Exception('No records were found for the supplied parameters.');
	}
	
	$dataMatrix = array();
	
	foreach ($rows as $row)
	{
		set_time_limit(30);
		$include = true;	//include by default unless excluded below

		if ($excludeApprovedFront)
		{
			//get cps front status
			$cpsFront = CardPanelSide::get_card_panel_side($row['id'], 'F');
			//assert back status
			if (empty($cpsFront->status))
			{
				throw new Exception("Unable to get status for FRONT of card panel with ID: " . $row['card_panel_id']);	
			}

			//dont include if $excludeApprovedFront is false and front is approved
			if ($cpsFront->status == 'A')
			{
				$include = false;	
			}
		}

		if ($excludeApprovedBack)
		{
			//get cps back status
			$cpsBack = CardPanelSide::get_card_panel_side($row['id'], 'B');
			//assert back status		
			if (empty($cpsBack->status))
			{
				throw new Exception("Unable to get status for BACK of card panel with ID: " . $row['card_panel_id']);	
			}
			
			
			//dont include if $excludeApprovedBack is false and back is approved
			if ($cpsBack->status == 'A')
			{
				$include = false;	
			}
		}
		
	
		//if $include is true then include it in $dataMatrix
		if ($include)
		{
			//set some default data common to the card
			$dataMatrix[$row['card_id']]['topps_card_id'] = $row['topps_card_id'];
			$dataMatrix[$row['card_id']]['project_id'] = $row['project_id'];
			$dataMatrix[$row['card_id']]['project_code'] = $row['project_code'];
			$dataMatrix[$row['card_id']]['project_name'] = $row['project_name'];
			$dataMatrix[$row['card_id']]['component_id'] = $row['component_id'];
			$dataMatrix[$row['card_id']]['component_name'] = $row['component_name'];
			$dataMatrix[$row['card_id']]['subset_id'] = $row['subset_id'];
			$dataMatrix[$row['card_id']]['subset_code'] = $row['subset_code'];
			$dataMatrix[$row['card_id']]['subset_name'] = $row['subset_name'];
			
			//set up the card panel data
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['panel_code'] = $row['panel_code'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['board'] = $row['board'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['logo_position_front'] = $row['logo_position_front'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['logo_position_back'] = $row['logo_position_back'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['frame_override_front'] = $row['frame_override_front'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['frame_override_back'] = $row['frame_override_back'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['num_images_front'] = $row['num_images_front'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['num_images_back'] = $row['num_images_back'];
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['card_subjects'][$row['subject_number']][$row['plate_number']] = $row;
		
			//images will have an assumed source_plate(plate_number) of 1
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['card_images'][$row['card_panel_side'] . $row['image_position']][1] = $row;
			
			//get any defined card_variables for this panel
			$cvQuery = "SELECT card_variables.*, `subset_variables`.`name` AS `variable_name`, 
							`subset_variables`.`source_table`, `subset_variables`.`source_field`, `subset_variables`.`source_position`, `subset_variables`.`plate_number` AS `source_plate`, 
							`subset_variables`.`composition_data_target_field`, `subset_variables`.`is_csv`, `subset_variables`.`data_parser_method`, `subset_variables`.`data_parser_definition`
						FROM card_variables 
						INNER JOIN subset_variables ON card_variables.subset_variable_id = subset_variables.id 
						WHERE card_variables.card_panel_id = " . $row['id'];
			
			//perform query
			$cvRows = $dbCardFactory->query($cvQuery);
			
			//init arrays to hold variables
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['card_variables'] = array();
			$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['variable_values'][1][1] = array();
			
			//add variables to arrays id any exist
			foreach ($cvRows as $cvRow)
			{
				
				$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['card_variables'][$cvRow['id']] = $cvRow;
				/*
				The variable values array will act like a source table. Therefore, since we will be looking for a source position when we grab the data, 
				then we will expect the source to be 1 if the source table is "variable_values".
				also, source_plate (plate_number) will be expected to be 1
				*/
				$dataMatrix[$row['card_id']]['card_panels'][$row['id']]['variable_values'][1][1][$cvRow['variable_name']] = $cvRow['variable_value'];
			}
			array_push($imageNames, $dataMatrix[$row['card_id']]["card_panels"][$row['id']]["card_subjects"][1][1]["image_name"]);
		}
	}
	
// echo '<pre>';print_r($dataMatrix);die();
	$insertData = array();
	
	/************ START Stats_1_Tagged ****************/
		$imageNames = array_values(array_unique($imageNames));
		$gatherer = new CumulusCIPImageInfoGatherer($imageNames);
		$gatherer->search();

		/**
		 * Or use the result array directly
		 */
		$results = $gatherer->getResults();
		$version_hist = '';
		$imageResult = array();
		$card_name = '';
		foreach($results as $item){
			$uniform_change = 0;
			$version_hist = '';
			$card_name = '';
			$versions = (array)$item->versions;
			$preserved = array_reverse($versions, true);
			foreach($preserved as $version){
				$card_name = substr($version->getCumulusCIPSearchInfo()->getSearchedName(), 0, -1);
				if (!(strpos($version->getComment(), 'PU:') === false)) {       
					if($imageResult[$card_name] == ''){
						$imageResult[$card_name] = 'PU';
					}elseif($imageResult[$card_name] == 'PU'){
						continue;
					}elseif($imageResult[$card_name] == 'RT'){
						$imageResult[$card_name] = 'PU:RT';
						continue;
					}
				}else if(!(strpos($version->getComment(), 'Uniform Change') === false)){
					if($imageResult[$card_name] == ''){
						$imageResult[$card_name] = 'RT';
					}elseif($imageResult[$card_name] == 'RT'){
						continue;
					}elseif($imageResult[$card_name] == 'PU'){
						$imageResult[$card_name] = 'PU:RT';
						continue;
					}
				}
			}
		}

	/******************** END ************************/

	foreach ($dataMatrix as $cardId => $card)
	{
		set_time_limit(30);

		foreach ($card['card_panels'] as $cardPanelId => $cardPanel)
		{
			$insertData[$cardPanelId] = array();
			
			//set up some general default values
			$insertData[$cardPanelId]['Card_ID'] = $cardId;
			$insertData[$cardPanelId]['Card_Panel_ID'] = $cardPanelId;
			$insertData[$cardPanelId]['Card_Panel_Code'] = $cardPanel['panel_code'];
			$insertData[$cardPanelId]['Topps_Card_ID'] = $card['topps_card_id'];
			$insertData[$cardPanelId]['Project_ID'] = $card['project_id'];
			$insertData[$cardPanelId]['Project_Code'] = $card['project_code'];
			$insertData[$cardPanelId]['Project_Name'] = $card['project_name'];
			$insertData[$cardPanelId]['Component_ID'] = $card['component_id'];
			$insertData[$cardPanelId]['Component_Name'] = $card['component_name'];
			$insertData[$cardPanelId]['Subset_ID'] = $card['subset_id'];
			$insertData[$cardPanelId]['Subset_Code'] = $card['subset_code'];
			$insertData[$cardPanelId]['Subset_Name'] = $card['subset_name'];
			$insertData[$cardPanelId]['Board'] = $cardPanel['board'];
			$insertData[$cardPanelId]['Logo_Position_Front'] = $cardPanel['logo_position_front'];
			$insertData[$cardPanelId]['Logo_Position_Back'] = $cardPanel['logo_position_back'];
			
			//set up some default values from subject 1
			if (isset($cardPanel['card_subjects'][1][1]))
			{
				$insertData[$cardPanelId]['Card_Number'] = $cardPanel['card_subjects'][1][1]['card_number'];
				$insertData[$cardPanelId]['Legal'] = $cardPanel['card_subjects'][1][1]['legal'];
				$insertData[$cardPanelId]['Card_Panel_Orientation'] = $cardPanel['card_subjects'][1][1]['orientation'];
				$insertData[$cardPanelId]['Form'] = $cardPanel['card_subjects'][1][1]['form'];
				$insertData[$cardPanelId]['Subject_1_First_Name'] = $cardPanel['card_subjects'][1][1]['first_name'];
				$insertData[$cardPanelId]['Subject_1_Last_Name'] = $cardPanel['card_subjects'][1][1]['last_name'];
				$insertData[$cardPanelId]['Subject_1_Position'] = $cardPanel['card_subjects'][1][1]['position'];
				$insertData[$cardPanelId]['Subject_1_Team'] = $cardPanel['card_subjects'][1][1]['team'];
				$insertData[$cardPanelId]['Team_1_City'] = DataParsers::getTeamCity($cardPanel['card_subjects'][1][1]['team']);
				$insertData[$cardPanelId]['Team_1_Name'] = DataParsers::getTeamName($cardPanel['card_subjects'][1][1]['team']);
				$insertData[$cardPanelId]['Team_1_Mark'] = DataParsers::getTeamMark($cardPanel['card_subjects'][1][1]['team']);
			}
			
			//set up some default values from subject 2 if there is one
			if (isset($cardPanel['card_subjects'][2][1]))
			{
				$insertData[$cardPanelId]['Subject_2_First_Name'] = $cardPanel['card_subjects'][2][1]['first_name'];
				$insertData[$cardPanelId]['Subject_2_Last_Name'] = $cardPanel['card_subjects'][2][1]['last_name'];
				$insertData[$cardPanelId]['Subject_2_Position'] = $cardPanel['card_subjects'][2][1]['position'];
				$insertData[$cardPanelId]['Subject_2_Team'] = $cardPanel['card_subjects'][2][1]['team'];
				$insertData[$cardPanelId]['Team_2_City'] = DataParsers::getTeamCity($cardPanel['card_subjects'][2][1]['team']);
				$insertData[$cardPanelId]['Team_2_Name'] = DataParsers::getTeamName($cardPanel['card_subjects'][2][1]['team']);
				$insertData[$cardPanelId]['Team_2_Mark'] = DataParsers::getTeamMark($cardPanel['card_subjects'][2][1]['team']);
			}
			
			//set up some default values from subject 3 if there is one
			if (isset($cardPanel['card_subjects'][3][1]))
			{
				$insertData[$cardPanelId]['Subject_3_First_Name'] = $cardPanel['card_subjects'][3][1]['first_name'];
				$insertData[$cardPanelId]['Subject_3_Last_Name'] = $cardPanel['card_subjects'][3][1]['last_name'];
				$insertData[$cardPanelId]['Subject_3_Position'] = $cardPanel['card_subjects'][3][1]['position'];
				$insertData[$cardPanelId]['Subject_3_Team'] = $cardPanel['card_subjects'][3][1]['team'];
				$insertData[$cardPanelId]['Team_3_City'] = DataParsers::getTeamCity($cardPanel['card_subjects'][3][1]['team']);
				$insertData[$cardPanelId]['Team_3_Name'] = DataParsers::getTeamName($cardPanel['card_subjects'][3][1]['team']);
				$insertData[$cardPanelId]['Team_3_Mark'] = DataParsers::getTeamMark($cardPanel['card_subjects'][3][1]['team']);
			}
			
			//set up some default values from subject 4 if there is one
			if (isset($cardPanel['card_subjects'][4][1]))
			{
				$insertData[$cardPanelId]['Subject_4_First_Name'] = $cardPanel['card_subjects'][4][1]['first_name'];
				$insertData[$cardPanelId]['Subject_4_Last_Name'] = $cardPanel['card_subjects'][4][1]['last_name'];
				$insertData[$cardPanelId]['Subject_4_Position'] = $cardPanel['card_subjects'][4][1]['position'];
				$insertData[$cardPanelId]['Subject_4_Team'] = $cardPanel['card_subjects'][4][1]['team'];
				$insertData[$cardPanelId]['Team_4_City'] = DataParsers::getTeamCity($cardPanel['card_subjects'][4][1]['team']);
				$insertData[$cardPanelId]['Team_4_Name'] = DataParsers::getTeamName($cardPanel['card_subjects'][4][1]['team']);
				$insertData[$cardPanelId]['Team_4_Mark'] = DataParsers::getTeamMark($cardPanel['card_subjects'][4][1]['team']);
			}
			
			//set up some default values from subject 5 if there is one
			if (isset($cardPanel['card_subjects'][5][1]))
			{
				$insertData[$cardPanelId]['Subject_5_First_Name'] = $cardPanel['card_subjects'][5][1]['first_name'];
				$insertData[$cardPanelId]['Subject_5_Last_Name'] = $cardPanel['card_subjects'][5][1]['last_name'];
				$insertData[$cardPanelId]['Subject_5_Position'] = $cardPanel['card_subjects'][5][1]['position'];
				$insertData[$cardPanelId]['Subject_5_Team'] = $cardPanel['card_subjects'][5][1]['team'];
				$insertData[$cardPanelId]['Team_5_City'] = DataParsers::getTeamCity($cardPanel['card_subjects'][5][1]['team']);
				$insertData[$cardPanelId]['Team_5_Name'] = DataParsers::getTeamName($cardPanel['card_subjects'][5][1]['team']);
				$insertData[$cardPanelId]['Team_5_Mark'] = DataParsers::getTeamMark($cardPanel['card_subjects'][5][1]['team']);
			}
			
			//set up some default values from subject 6 if there is one
			if (isset($cardPanel['card_subjects'][6][1]))
			{
				$insertData[$cardPanelId]['Subject_6_First_Name'] = $cardPanel['card_subjects'][6][1]['first_name'];
				$insertData[$cardPanelId]['Subject_6_Last_Name'] = $cardPanel['card_subjects'][6][1]['last_name'];
				$insertData[$cardPanelId]['Subject_6_Position'] = $cardPanel['card_subjects'][6][1]['position'];
				$insertData[$cardPanelId]['Subject_6_Team'] = $cardPanel['card_subjects'][6][1]['team'];
				$insertData[$cardPanelId]['Team_6_City'] = DataParsers::getTeamCity($cardPanel['card_subjects'][6][1]['team']);
				$insertData[$cardPanelId]['Team_6_Name'] = DataParsers::getTeamName($cardPanel['card_subjects'][6][1]['team']);
				$insertData[$cardPanelId]['Team_6_Mark'] = DataParsers::getTeamMark($cardPanel['card_subjects'][6][1]['team']);
			}
			
			//set default front image values based on num_images_front values on subset panel (up to 6)
			$num_images_front = 6;
			if ($cardPanel['num_images_front'] <= 6)
			{
				$num_images_front = $cardPanel['num_images_front'];	
			}
			if ($num_images_front > 0)
			{
				for ($i = 1; $i <= $num_images_front; $i++)
				{
					$insertData[$cardPanelId]['Image_F' . $i] = $card['project_code'] . '_' . $card['topps_card_id'] . $cardPanel['panel_code'] . 'F' . $i;
					$images_name = $card['project_code'] . '_' . $card['topps_card_id'] . $cardPanel['panel_code'] . 'F' . $i;
				}
				$insertData[$cardPanelId]['Stats_1_Tagged'] = $imageResult[$card['project_code'] . '_' . $card['topps_card_id'] . $cardPanel['panel_code'] . 'F'];
			}
			
			//set default back image values based on num_images_back values on subset panel (up to 6)
			$num_images_back = 6;
			if ($cardPanel['num_images_back'] <= 6)
			{
				$num_images_back = $cardPanel['num_images_back'];	
			}
			if ($num_images_back > 0)
			{
				for ($i = 1; $i <= $num_images_back; $i++)
				{
					$insertData[$cardPanelId]['Image_B' . $i] = $card['project_code'] . '_' . $card['topps_card_id'] . $cardPanel['panel_code'] . 'B' . $i;
				}
				$insertData[$cardPanelId]['Stats_1_Tagged'] = $imageResult[$card['project_code'] . '_' . $card['topps_card_id'] . $cardPanel['panel_code'] . 'B'];
			}
			
// echo '<pre>';print_r($insertData);
// echo '<pre>';print_r($cardPanel);
// die();
	
			foreach ($cardPanel['card_variables'] as $cardVariableId => $cardVariable)
			{
				$parsedValue = '';

				if (strlen(trim($cardVariable['source_table'])))
				{
					//make sure to check if this is set, as sometimes a card in a subset may not have the same aount of subjects as another card int he same subset
					if (isset($cardPanel[$cardVariable['source_table']][$cardVariable['source_position']][$cardVariable['source_plate']][$cardVariable['source_field']]))
					{
						$parsedValue = $cardPanel[$cardVariable['source_table']][$cardVariable['source_position']][$cardVariable['source_plate']][$cardVariable['source_field']];
					}
					else if (trim($cardVariable['source_table']) == "card_panels")	//special case since panel data is stored on this $cardPanel var
					{
						$parsedValue = $cardPanel[$cardVariable['source_field']];
					}
				}
				else
				{
					$parsedValue = $cardVariable['variable_value'];
				}
	
				if (strlen(trim($cardVariable['data_parser_definition'])))
				{
//only works in PHP 5.3
					// $dataParserFunction = function($parsedValue, $cardVariableId)
					// {
					// 	eval($cardVariable['data_parser_definition']);
					// };

					$dataParserFunction = create_function('$data, $cardVariableId', $cardVariable['data_parser_definition']);
					
					$parsedValue = $dataParserFunction($parsedValue, $cardVariableId);
					
					unset($dataParserFunction);
				}
				else
				if (strlen(trim($cardVariable['data_parser_method'])))
				{
					$parsedValue = DataParsers::$cardVariable['data_parser_method']($parsedValue, $cardVariableId);
				}
				
				$insertData[$cardPanelId][$cardVariable['composition_data_target_field']] = $parsedValue;
			}
		}
	}

//echo '<pre>';print_r($insertData);die();
	if ($returnDataSet) {
		try {
			$xml = new xmlWriter();
			$xml->openMemory();
			
			$xml->startDocument('1.0', 'UTF-8');
			$xml->startElement('root');
				$xml->startElement('compositionDataSet');
				$xml->writeAttribute('id', utf8_encode($dataSetId));
				$xml->endElement(); //compositionDataSet
				$xml->writeElement('error', '0');
				$xml->startElement('message');
				foreach ($insertData as $messageData) {
					$xml->startElement('cardPanel');
					foreach ($messageData as $key => $val) {
						$xml->writeElement($key, $val);
					}
					$xml->endElement(); //cardPanel
				}
				$xml->endElement(); //message
			$xml->endElement(); //root

			header('Content-type: text/xml');
			header('Pragma: no-cache');
			echo $xml->outputMemory();      
			die();  
		}
		catch (Exception $e)
		{
			$api->displayError($e->getMessage());
		}
	}
	
	
	$compositionDataSets = new CompositionDataSets();
	$compositionDataRecords = new CompositionDataRecords();
	$compositionDataSets->getAdapter()->beginTransaction();
	
	$compositionDataSetsExt = new CompositionDataSets(Zend_Registry::get('dbCompositionData'));
	$compositionDataRecordsExt = new CompositionDataRecords(Zend_Registry::get('dbCompositionData'));
	$compositionDataSetsExt->getAdapter()->beginTransaction();

	try
	{
		$dataSetId = $compositionDataSets->insert(array('production_lock_front' => $setProductionLockFront, 
														'production_lock_back' => $setProductionLockBack,
														'production_lock_front_alt' => $setAltLockFront,
														'production_lock_back_alt' => $setAltLockBack));
		
		$dataSetId = $compositionDataSetsExt->insert(array('id' => $dataSetId,
														'production_lock_front' => $setProductionLockFront, 
														'production_lock_back' => $setProductionLockBack,
														'production_lock_front_alt' => $setAltLockFront,
														'production_lock_back_alt' => $setAltLockBack));
		
		foreach ($insertData as $newRow)
		{
			$newRow['Data_Set_ID'] = $dataSetId;
			
			$queryMax = $dbCardFactory->quoteInto("SELECT MAX(Data_Version) AS Max_Data_Version FROM composition_data_records WHERE Card_Panel_ID = ?", $newRow['Card_Panel_ID']);
			$rowMax = $dbCardFactory->fetchRow($queryMax);
			$newRow['Data_Version'] = $rowMax['Max_Data_Version'] + 1;
		
			$newRow['Record_ID'] = $compositionDataRecords->insert($newRow);
			$newRow['Record_ID'] = $compositionDataRecordsExt->insert($newRow);

//$compositionDataSets->getAdapter()->commit();die($dataSetId);
		}
		
		//if we are to set either production lock side on the card panels
		if ($setProductionLockFront
		|| $setProductionLockBack 
		|| $setAltLockFront 
		|| $setAltLockBack)
		{
			//instantiate card panel table object
			$cardPanels = new CardPanels();
			//get card panel ids from the insert data indexes
			$cardPanelIds = array_keys($insertData);
			//build the where condition
			$productionLockWhere = $cardPanels->getAdapter()->quoteInto("id IN (?)", $cardPanelIds);
			//initialize the update data array
			$productionLockData = array();
			//add front to data array if necessary
			if ($setProductionLockFront)
			{
				$productionLockData['production_lock_front'] = 1;
			}
			//add back to data array if necessary
			if ($setProductionLockBack)
			{
				$productionLockData['production_lock_back'] = 1;
			}
			//add ALT front to data array if necessary
			if ($setAltLockFront)
			{
				$productionLockData['production_lock_front_alt'] = 1;
			}
			//add ALT back to data array if necessary
			if ($setAltLockBack)
			{
				$productionLockData['production_lock_back_alt'] = 1;
			}
			//perform update
			$cardPanels->update($productionLockData, $productionLockWhere);
		}
	
		$compositionDataSets->getAdapter()->commit();
		$compositionDataSetsExt->getAdapter()->commit();
	}
	catch (Exception $e)
	{
		$compositionDataSets->getAdapter()->rollback();
		$compositionDataSetsExt->getAdapter()->rollback();
		throw $e;
	}
	
	$xml = new xmlWriter();
	$xml->openMemory();
	
	$xml->startDocument('1.0', 'UTF-8');
	$xml->startElement('root');
		$xml->startElement('compositionDataSet');
		$xml->writeAttribute('id', utf8_encode($dataSetId));
		$xml->endElement(); //compositionDataSet
		$xml->writeElement('error', '0');
		$xml->writeElement('message', '');
	$xml->endElement(); //root

	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $xml->outputMemory();        
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}

?>