<?php
	require_once('config.inc.php');
	require_once('class.Users.php');
	require_once('class.DataRepository.php');
	require_once('class.XmlTeamsServer.php');
	
	require_once('class.Cards.php');
	require_once('class.CardPanels.php');
	require_once('class.CardSubjects.php');
	require_once('class.CardVariables.php');
	
	require_once('class.Subsets.php');
	require_once('class.SubsetPanels.php');
	require_once('class.SubsetVariables.php');

	require_once('class.PickupHelper.php');
	require_once('class.PickupCardHelper.php');

	
class Subset_Composition_Data_Summary
{

	public $subset;
	public $subsetId;
	public $subsetPanels;
	public $subsetVariables;
	public $projectId;
	public $projectCode;
	public $componentId;
	public $variableTypes;
	public $availableXmlData;
	public $error;

	
	public function __construct($id) {
		$this->subsetId	= $id;
		$this->getSubset();
		$this->getSubsetPanels();
		$this->getSubsetVariables();
		$this->getSubsetParentIds();
		$this->getVariableTypes();
		//$this->getSubsetXmlServerData();
	}
	
	public function getSubset(){
		$subsetClass	= new Subsets();
		$this->subset	= $subsetClass->fetchById($this->subsetId);
		
		if($this->subset instanceof Subset){
			$this->subset = $this->subset->toArray();
		}else{
			throw new Exception('Subset not found in database.');
		}
	}
	
	public function getSubsetPanels(){
		$subsetPanelsClass	= new SubsetPanels();
		$subsetPanels		= $subsetPanelsClass->fetchPanelsBySubsetId($this->subsetId)->toArray();
		$this->subsetPanels = $this->setFieldToKey($subsetPanels,'id');
	}

	public function getSubsetVariables(){
		$subsetVariablesClass	= new SubsetVariables();
		$subsetVariables		= $subsetVariablesClass->fetchBySubset($this->subsetId)->toArray();
		$this->subsetVariables	= $this->setFieldToKey($subsetVariables,'id');
	}	
	
	public function getSubsetParentIds(){
		$subsetIdDetails = mysql_query("SELECT co.id as component_id,
												pr.id as project_id,
												pr.code as project_code
									   FROM subsets su
									   INNER JOIN components co ON su.component_id = co.id
									   INNER JOIN projects pr ON co.project_id = pr.id
									   WHERE su.id = '{$this->subsetId}'
									   LIMIT 1");
		$row = mysql_fetch_assoc($subsetIdDetails);
		$this->projectId	= $row['project_id'];
		$this->projectCode	= $row['project_code'];
		$this->componentId	= $row['component_id'];
	}
	
	public function getVariableTypes(){
		$dataRepo = new DataRepository();
		$this->variableTypes = $this->setFieldToKey($dataRepo->fetchVariableTypes()->toArray(),'id');
	}
	
	public function getSubsetCardDataCollection(){
		$result					= array();
		$cardsClass 			= new Cards();

		$cards = $cardsClass->fetchBySubset($this->subsetId, false, false, array('topps_card_id ASC'))->toArray();
		
		$cardCount = count($cards);
		for($i=0; $i<$cardCount; $i++)
		{
			$result = $result + $this->getCardDataCollection($cards[$i]);
		}	
		return $result;
	}
	
	public function getCardDataCollection($card){
	
		$result					= array();
		$cardId					= (string)$card['id'];
		$cardPanelsClass		= new CardPanels();
		$cardSubjectsClass		= new CardSubjects();
		$cardVariablesClass		= new CardVariables();
		
		$cardPanels 	= $cardPanelsClass->fetchByCardId($cardId);
		$result[$cardId]= $card;
		
		$repoData = $this->getRepoData($card['topps_card_id']);
		$result[$cardId]['idle_repo_data'] = $repoData;
		
		foreach($cardPanels as $cPanel){
			
			$cPanelId		= (string)$cPanel->id;
			$sPanelId		= (string)$cPanel->subset_panel_id;
			
			$result[$cardId]['panels'][$cPanelId]=$cPanel->toArray();
			
			/******************************************************************************************************/
			
			$cPanelSubjects	= $cardSubjectsClass->fetchByCardPanelId($cPanelId);
			$cPanelSubjects = $this->setFieldToKey($cPanelSubjects->toArray(),'subject_number');
			
			$result[$cardId]['panels'][$cPanelId]['subjects'] = $cPanelSubjects;
			$result[$cardId]['panels'][$cPanelId]['has_pu_variable_back'] = $this->checkPanelPuVarBack($cPanelSubjects);
			
			$cPanelVariables = $cardVariablesClass->fetchByCardPanelId($cPanelId);
			foreach($cPanelVariables as $variable){
				$varId = (string)$variable->id;
				
				$result[$cardId]['panels'][$cPanelId]['variables'][$varId] = $variable->toArray();							/***************************testing***********************/
				//$test = $variable->toArray();
				//$test['variable_value']='';
				//$result[$cardId]['panels'][$cPanelId]['variables'][$varId] = $test;	
			}
		}
		return $result;
	}
	
	public function getPuVarData($puVarValue){
		$result = array();
		
		$puId		= $this->parseToppsCardId($puVarValue);
		$cardsClass = new Cards();
		
		if($puId['project_code']==null)$puId['project_code'] = $this->projectCode;
		
		$sourceCard = $cardClass->fetchByToppsCardId($puId['project_code'],$puId['topps_card_id'],true);
		
		$sourceCardData = reset($this->getCardDataCollection($sourceCard));
		
		
		
		//if($sourceCardData['panels']['']
	}
	
	public function getRepoData($tcId){
		$tcId			= $this->parseToppsCardId($tcId);
		$dataRepo		= new DataRepository();
		$projectClass	= new Projects();
		$project		= $projectClass->fetchByCode($tcId['project_code']);

		//$suppliedData	= $dataRepo->fetchByToppsCardIdAndProjectId($project->id,$tcId['topps_card_id'],false)->toArray();      /***************************testing***********************/
		$suppliedData	= $dataRepo->fetchByToppsCardIdAndProjectId($project->id,$tcId['topps_card_id'],false)->toArray();
		if(count($suppliedData)>0)
			return $suppliedData;
		else
			return null;
	}

	public function getSubsetXmlServerData(){
		$xmlServer = new XmlTeamsServer();
		$this->availableXmlData = $xmlServer->getAvailableSubsetData($this->subsetId);
	}
	
	public function matchDataToVariable(){
		
	}
	
	public function variableValueHTML($var){
		$subsetVar = $this->subsetVariables[$var['subset_variable_id']];

		if($var['variable_value'] !=''){
			if($subsetVar['is_csv']==1){
				
				$value_array = DataParsersSupport:: parseCSV2Array($var['variable_value']);
				
				$header	= '<tr><th>'.implode('</th><th>',array_keys($value_array[0])).'</th></tr>';
				$rows 	= '';
				foreach($value_array as $line_array)
				{
					$rows  .= '<tr><td>'.implode('</td><td>',$line_array).'</td></tr>';
				}
				return '<table class="csv_variable_table" cellspacing="0" cellpadding="0">'.$header.$rows.'</table>';
			}else{
				return $var['variable_value'];
			}
		}else{
			return '<div class="empty_variable">Data for this variable has not been parsed yet</div>';
		}
	}
	
	public function getPuCardStatus($cPanelId,$side){
		$result			= array();
		$cps			= CardPanelSide::get_card_panel_side($cPanelId, $side);
		$pu_card_backs	= $cps->check_pickup($side, 'card');
		$pu_card_backs	= $pu_card_backs[0];

		if($pu_card_backs instanceof CardPanelSide){
			$status_str = $pu_card_backs->status_str;
			if($pu_card_backs->latest_proof_set_page) {
				if($pu_card_backs->latest_proof_set_page['date_checked_in']
				&& strpos($pu_card_backs->latest_proof_set_page['date_checked_in'], '0000') !== false) {
				
					$latest_t = strtotime($pu_card_backs->latest_proof_set_page['date_checked_in']);
					if($latest_t) {
						$latest_dt = date('m/d/Y', $latest_t);
						$status_str .= " ".$latest_dt;
					}
				}
			}
			if(!$pu_card_backs->card_active) {
				$status_str .= "Inactive";
			}

			$pu_card_backs=(array)$pu_card_backs;
			$pu_card_backs['status_summary'] = $status_str;
		}
		return $pu_card_backs;
	}
	
	public function parseToppsCardId($pu, $currentProject = null){
        $pu_card_str		= strtoupper(trim($pu));
        $pu_card_arr		= explode('_', $pu_card_str);
        $pu_card_arr_count	= count($pu_card_arr);
		if($currentProject == null)$currentProject = $this->projectCode;
        $pu_info_arr = array(
            'project_code'	=> null,
            'topps_card_id'	=> null,
            'panel_code'	=> null,
            'panel_side'	=> null
        );

        if($pu_card_arr_count == 1) {
            $len_tcid = strlen($pu_card_arr[0]);
			
			if($len_tcid > 4){
                $pu_info_arr['topps_card_id']	= substr($pu_card_arr[0], 0, 4);
                $pu_info_arr['panel_code']		= substr($pu_card_arr[0], 4, 1);
                $pu_info_arr['panel_side']		= substr($pu_card_arr[0], 5, 1);
				if(strtoupper($pu_info_arr['panel_side']) != 'F'
				|| strtoupper($pu_info_arr['panel_side']) != 'B') $pu_info_arr['panel_side'] = null;
			}else
			if($len_tcid == 4) {
                $pu_info_arr['topps_card_id']	= $pu_card_arr[0];
            }
			
			if($pu_info_arr['project_code']==null)$pu_info_arr['project_code'] = $currentProject;
        
		}else
		if($pu_card_arr_count == 2){
            $len_proj = strlen($pu_card_arr[0]);
			$len_tcid = strlen($pu_card_arr[1]);			
			
            if($len_proj == 6) $pu_info_arr['project_code'] = $pu_card_arr[0];
			
            if($len_tcid > 4){
                $pu_info_arr['topps_card_id']	= substr($pu_card_arr[1], 0, 4);
                $pu_info_arr['panel_code']		= substr($pu_card_arr[1], 4, 1);
                $pu_info_arr['panel_side']		= substr($pu_card_arr[1], 5, 1);
				if($pu_info_arr['panel_side'] != 'F'
				&& $pu_info_arr['panel_side'] != 'B'){
					$pu_info_arr['panel_side'] = null;
				}
            }else
			if($len_tcid == 4) $pu_info_arr['topps_card_id'] = $pu_card_arr[1];
        }
		return $pu_info_arr;
    }
	
	public function checkPanelPuVarBack($cPanelSubjects){
		$result=array();
		foreach($cPanelSubjects as $subject){
			if(trim($subject['pickup_variable_back'])=='')continue;
			$result[$subject['subject_number']] = $subject['pickup_variable_back'];
		}
		if(count($result)<1)return null;
		return $result;
	}
	
	/************************************************
	
		Misc Data Functions
	
	*************************************************/
	
	public function setFieldToKey($objects, $field, $unset = false){
		$result = array();
		foreach($objects as $object){
			if(array_key_exists($field,$object)){
				$result[$object[$field]] = $object;
			}else
			if(!$unset){
				$result[] = $object;
			}
		}
		return $result;
	}
	
	public function arrayColumn($array,$key){
		$result=array();
		foreach($array as $subArray){$result[]=$subArray[$key];}
		return $result;
	}
	
	

}

?>
