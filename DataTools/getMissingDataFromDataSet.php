<?php

	require_once("../includes/config.inc.php");

	$dataSetId = NULL;
	$display = array();
	$projectCode = "";
	$projectName = "";
	$subsetsFound = array();
	$statsLineCountThres = 0;
	$subsetGet = '';
	$subsetFound = '';

	if (!empty($_REQUEST["datasetid"])){
		$dataSetId = $_REQUEST["datasetid"];
	}
	if (!empty($_REQUEST["threshold"])){
		$statsLineCountThres = $_REQUEST["threshold"];
	}
	if (!empty($_REQUEST["subset"])){
		$subsetGet = $_REQUEST["subset"];
	}
	
	if (!$dataSetId){
		throw new Exception("Missing required parameter: dataSetId");	
	}
	require_once("../includes/class.CompositionDataSets.php");
	$CompositionDataSets = new CompositionDataSets();
	$CompositionDataSet = $CompositionDataSets->fetchByID($dataSetId);

	if (!$CompositionDataSet){
		throw new Exception("Composition Data Set not found with ID: " . $dataSetId);	
	}
	$dataSetRecords = $CompositionDataSet->getRecords();

	//echo '<pre>';print_r($dataSetRecords);die('</pre>');

	$statslineCount = array();
	$statslineCountExempt = array();
	$puCardExempt = array();
	
	
	foreach ($dataSetRecords as $recordKey => $dataSetRecord){
		if (!strlen($projectCode)){
			$projectCode = $dataSetRecord["Project_Code"];	
		}
		
		if (!strlen($projectName)){
			$projectName = $dataSetRecord["Project_Name"];	
		}
		
		if (!in_array($dataSetRecord["Subset_Name"], $subsetsFound)){
			$subsetsFound[] = $dataSetRecord["Subset_Name"];
		}
		
		require_once("../includes/class.CardVariables.php");
		$CardVariables = new CardVariables();
		$cardPanelVariables = $CardVariables->fetchByCardPanelId($dataSetRecord["Card_Panel_ID"]);
		//echo '<pre>';print_r($cardPanelVariables);die('</pre>');
		$display["cardList"][$dataSetRecord["Topps_Card_ID"]]["hasMissing"] = 0;
		
		/***************************************************************
							check stats line count threshold
		****************************************************************/
		try{
			if($dataSetRecord['Pickup_Side_B']!=null){
				if($dataSetRecord['Pickup_Side_B']!=""){
					$puCardExempt[] = $dataSetRecord['Topps_Card_ID'];
				}
			}
			
			
			if($statsLineCountThres>0){
				if($dataSetRecord['Stats_1_Line_Count']!=null){
					if($dataSetRecord['Stats_1_Line_Count']>$statsLineCountThres){
						$statslineCountExempt[]= $dataSetRecord['Topps_Card_ID'];
						//$statslineCount[]= $dataSetRecord['Stats_1_Line_Count'];
					}
				}else{
					throw new Exception("No Stats_Line_Count defined in dataset.");
					
				}
			}
			


			
		}

		catch(Exception $e){
			//echo 'Message: ' .$e->getMessage();
			echo 'null';
			die('');
		}
		$subsetFound = $dataSetRecord["Subset_ID"];
		if($subsetGet!=$subsetFound){
			echo 'mismatch';
			die('');
		}

		/****************************************************************/
		
		foreach ($cardPanelVariables as $cardPanelVariable)	{
			$subsetVariable = getSubsetVariable($cardPanelVariable["subset_variable_id"]);
			//echo '<pre>';print_r($subsetVariable);die('</pre>');
			
			//skip sourced vars
			if (strlen(trim($subsetVariable["source_field"]))){
				continue;
			}
			
			$displayVariable["name"] = $subsetVariable["name"];
			$displayVariable["composition_data_target_field"] = $subsetVariable["composition_data_target_field"];
			$displayVariable["value"] = $dataSetRecord[$subsetVariable["composition_data_target_field"]];
			$displayVariable["missing"] = 0;
			$displayVariable["reason_empty"] = "";
			
			if (trim($dataSetRecord[$subsetVariable["composition_data_target_field"]]) == ""){
				if (strlen(trim($cardPanelVariable["reason_empty"]))){
					$displayVariable["reason_empty"] = $cardPanelVariable["reason_empty"];
				}else{
					$displayVariable["missing"] = 1;
					$display["cardList"][$dataSetRecord["Topps_Card_ID"]]["hasMissing"] = 1;
					
					if (!isset($display["missingVariableList"][$displayVariable["name"]][$dataSetRecord["Topps_Card_ID"]])){
						$display["missingVariableList"][$displayVariable["name"]][$dataSetRecord["Topps_Card_ID"]] = $dataSetRecord["Topps_Card_ID"];
					}
				}
			}
			$display["cardList"][$dataSetRecord["Topps_Card_ID"]]["panels"][$dataSetRecord["Card_Panel_Code"]]["variables"][$cardPanelVariable["id"]] = $displayVariable;
		}
	}

	function getSubsetVariable($subsetVariableId){
		static $retrievedSubsetVariables = array();
		if (!isset($retrievedSubsetVariables[$subsetVariableId])){
			require_once("../includes/class.SubsetVariables.php");
			$SubsetVariables = new SubsetVariables();
			$SubsetVariable = $SubsetVariables->fetchById($subsetVariableId);
			
			if (!$SubsetVariable){
				throw new Exception("Subset Variable could not be read with ID: " . $subsetVariableId);
			}
			$retrievedSubsetVariables[$subsetVariableId] = $SubsetVariable;
		}
		return $retrievedSubsetVariables[$subsetVariableId];
	}

	
	/**************************************
				Clean Required Text list
	***************************************/
	
	foreach ($statslineCountExempt as $exemptCard){
		unset($display["missingVariableList"]['Body Copy'][$exemptCard]);
	}
	
	
	foreach ($puCardExempt as $exemptCard){
		unset($display["missingVariableList"]['Body Copy'][$exemptCard]);
		unset($display["missingVariableList"]['Stats'][$exemptCard]);
		unset($display["missingVariableList"]['Vitals'][$exemptCard]);
	}
	
	
	
	/***************************************/
	if(array_key_exists('Body Copy',$display["missingVariableList"])){
		$display["missingVariableList"]['Text'] = $display["missingVariableList"]['Body Copy'];
		unset($display["missingVariableList"]['Body Copy']);
	}
	
	echo rawurlencode(json_encode($display["missingVariableList"]));
	
	
	/*
	echo '<pre>';
	//echo print_r($display["missingVariableList"]);//."\n".print_r($statslineCountExempt)."\n".print_r($statslineCount);
	echo print_r($statslineCount);
	echo '</pre>';
	*/

?>
