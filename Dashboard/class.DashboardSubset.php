<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../includes/class.ProofSets.php');
require_once('class.DashboardMain.php');
require_once('class.IndividualCardSubject.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardVariables.php');
require_once('../includes/class.CardImages.php');

class DashboardSubset 
{   
    public $subsetDivsBody;
    public $subsetId;
    public $viewType;
    public $proofSetsToReview;
    public $projectCode;
    
    public function __construct($subsetId, $viewType) 
    {  
        $this->subsetId = $subsetId;
        $this->viewType = $viewType;
        $this->proofSetsToReview = DashboardMain::getProofSetsToReview();
        $this->projectCode = DashboardMain::getProjectFromSubset($this->subsetId);
        
        if($this->viewType == 'Subset Summary View')
        {
            $cardSubjectsList = DashboardMain::getCardSubjectsList($this->subsetId, ' GROUP BY card_subjects.plate_number, cards.id');
            $this->setSummaryViewVariables($cardSubjectsList);
        } 
        else if($this->viewType == 'Subset Panel View')
        {
            $cardSubjectsList = DashboardMain::getCardSubjectsList($this->subsetId, " ");
            $this->setSummaryViewVariables($cardSubjectsList);
        }   
        else if($this->viewType == 'Subset Panel Side View')
        {
            $cardSubjectsList = DashboardMain::getCardSubjectsList($this->subsetId, " ");
            $this->setSummaryViewVariables($cardSubjectsList);
        }                     
    }
    
    public function setSummaryViewVariables($cardSubjectsList)
    {
        $cardSubjectInfoArr = Array();
        $panelCodesArr = Array();
        
        $cardSubjectInfoArr['subsetId'] = $this->subsetId;
        
        while($cardSubjectRow = mysql_fetch_assoc($cardSubjectsList))
        {
            if($cardSubjectRow['subject_number'] != '1' && $cardSubjectRow['subject_number'] != '')
                continue;
            
            $cardSubjectInfoArr['cardId'] = $cardSubjectRow['cardId'];
            $cardSubjectInfoArr['panel_code'] = $cardSubjectRow['panel_code'];
            
            if(!in_array($cardSubjectInfoArr['panel_code'], $panelCodesArr))
                $panelCodesArr[] = $cardSubjectInfoArr['panel_code'];
            
            $cardSubjectInfoArr['topps_card_id'] = $cardSubjectRow['topps_card_id'];
            $cardSubjectInfoArr['card_number'] = $cardSubjectRow['card_number'];
            $cardSubjectInfoArr['plate_number'] = $cardSubjectRow['plate_number'];
            $cardSubjectInfoArr['subject_number'] = $cardSubjectRow['subject_number'];
            $cardSubjectInfoArr['first_name'] = $cardSubjectRow['first_name'];
            $cardSubjectInfoArr['last_name'] = $cardSubjectRow['last_name'];
            $cardSubjectInfoArr['team'] = $cardSubjectRow['team'];
            $cardSubjectInfoArr['position'] = $cardSubjectRow['position'];
            $cardSubjectInfoArr['card_title'] = $cardSubjectRow['card_title'];
            $cardSubjectInfoArr['legal'] = $cardSubjectRow['legal'];
            $cardSubjectInfoArr['cardSubjectId'] = $cardSubjectRow['cardSubjectId'];
            
            $teamsArr = explode("/", $cardSubjectInfoArr['team']);
            
            $cardSubjectInfoArr['team'] = '';
            
            if(!empty($teamsArr[0]))
                $cardSubjectInfoArr['team'] .= str_replace('?', '', utf8_encode("{$teamsArr[0]}")); 
             
            $cardSubjectInfoArr['team'] = preg_replace('/[^a-zA-Z0-9\s]/', '', $cardSubjectInfoArr['team']);               
            
            $firstNamesArr = explode("/", $cardSubjectInfoArr['first_name']);
            $lastNamesArr = explode("/", $cardSubjectInfoArr['last_name']);
            
            $cardSubjectInfoArr['subject1Info'] = '';
            
            if(!empty($firstNamesArr[0]) && !empty($lastNamesArr[0]))
                $cardSubjectInfoArr['subject1Info'] .= "{$firstNamesArr[0]} {$lastNamesArr[0]}";
            else
                $cardSubjectInfoArr['subject1Info'] .= "{$cardSubjectInfoArr['card_title']}";
                            
            if($this->viewType == 'Subset Summary View')
            {
                $cardSubjectInfoArr['status'] = $this->checkStatus($cardSubjectInfoArr['topps_card_id']); 
                $cardSubjectInfoArr['varStatus'] = $this->getVariableStatus($cardSubjectInfoArr['cardId']);
                
                $cardSubjectInfoArr['vitals'] = $cardSubjectInfoArr['varStatus']['vitals'];
                $cardSubjectInfoArr['text'] = $cardSubjectInfoArr['varStatus']['text'];
                $cardSubjectInfoArr['stats'] = $cardSubjectInfoArr['varStatus']['stats'];
                
                $cardSubjectInfoArr['imageStatus'] = $this->getImageStatus($cardSubjectInfoArr['cardId']);
                                
                echo $this->buildCardSubjectRowSummary($cardSubjectInfoArr); 
            } 
            else if($this->viewType == 'Subset Panel View')
            {                                    
                $cardSubjectInfoArr['status'] = $this->checkStatus($cardSubjectInfoArr['topps_card_id'], $cardSubjectInfoArr['panel_code']);    
                
                $cardSubjectInfoArr['varStatus'] = $this->getVariableStatus($cardSubjectInfoArr['cardId'], $cardSubjectInfoArr['panel_code']);
                
                $cardSubjectInfoArr['vitals'] = $cardSubjectInfoArr['varStatus']['vitals'];
                $cardSubjectInfoArr['text'] = $cardSubjectInfoArr['varStatus']['text'];
                $cardSubjectInfoArr['stats'] = $cardSubjectInfoArr['varStatus']['stats'];
                
                $cardSubjectInfoArr['imageStatus'] = $this->getImageStatus($cardSubjectInfoArr['cardId'], $cardSubjectInfoArr['panel_code']);
                                
                echo $this->buildCardSubjectRowSummaryPanelView($cardSubjectInfoArr);
            }
            else if($this->viewType == 'Subset Panel Side View')
            {                          
                $cardSubjectInfoArr['side'] = 'F';
                $statusResponse = $this->checkStatus($cardSubjectInfoArr['topps_card_id'], $cardSubjectInfoArr['panel_code'], $cardSubjectInfoArr['side']);   
                
                if(is_array($statusResponse))
                {
                    $cardSubjectInfoArr['status'] = $statusResponse[0];
                    $cardSubjectInfoArr['round'] = $statusResponse[1];
                }
                else
                {
                    $cardSubjectInfoArr['status'] = $statusResponse;
                    $cardSubjectInfoArr['round'] = DashboardMain::getNumberOfRevisionCard($cardSubjectInfoArr['topps_card_id'], $this->projectCode, $cardSubjectInfoArr['side'], $cardSubjectInfoArr['panel_code']);
                }     
                
                $cardSubjectInfoArr['varStatus'] = $this->getVariableStatus($cardSubjectInfoArr['cardId'], $cardSubjectInfoArr['panel_code']);
                
                $cardSubjectInfoArr['vitals'] = $cardSubjectInfoArr['varStatus']['vitals'];
                $cardSubjectInfoArr['text'] = $cardSubjectInfoArr['varStatus']['text'];
                $cardSubjectInfoArr['stats'] = $cardSubjectInfoArr['varStatus']['stats'];
                
                $cardSubjectInfoArr['imageStatus'] = $this->getImageStatus($cardSubjectInfoArr['cardId'], $cardSubjectInfoArr['panel_code'], 'F');           
                                                
                echo $this->buildCardSubjectRowSummaryPanelSideView($cardSubjectInfoArr);

                if (isset($cardSubjectRow['cardTypeBackRequired'])
                    && !$cardSubjectRow['cardTypeBackRequired']) {
                    continue;
                }
                
                $cardSubjectInfoArr['side'] = 'B';
                $statusResponseB = $this->checkStatus($cardSubjectInfoArr['topps_card_id'], $cardSubjectInfoArr['panel_code'], $cardSubjectInfoArr['side']); 
                
                if(is_array($statusResponse))
                {
                    $cardSubjectInfoArr['status'] = $statusResponseB[0];
                    $cardSubjectInfoArr['round'] = $statusResponseB[1];
                }
                else
                {
                    $cardSubjectInfoArr['status'] = $statusResponseB;
                    $cardSubjectInfoArr['round'] = DashboardMain::getNumberOfRevisionCard($cardSubjectInfoArr['topps_card_id'], $this->projectCode, $cardSubjectInfoArr['side'], $cardSubjectInfoArr['panel_code']);
                }
                
                $cardSubjectInfoArr['imageStatus'] = $this->getImageStatus($cardSubjectInfoArr['cardId'], $cardSubjectInfoArr['panel_code'], 'B');  
                
                echo $this->buildCardSubjectRowSummaryPanelSideView($cardSubjectInfoArr);
            }
        }
        
        $panelCodesStr = implode("/", $panelCodesArr);
        echo "~~~~~$panelCodesStr";        
    }
    
    public function getImageStatus($cardId, $panelCode = null, $panelSide = null)
    {
       $cardImagesStatus = '';
       
       $subsetPanelsClass = new SubsetPanels();
	   $cardPanelClass = new CardPanels();
	   $cardImagesClass = new CardImages();
       
	   $cardPanels = $cardPanelClass->fetchByCardId($cardId);
       
       $imagesReceivedCard = 0;
       $imagesNotReceivedCard = 0;
       $imagesExist = null;
       
	   foreach($cardPanels as $cardPanel)
	   {
	       $subsetPanelDetail = $subsetPanelsClass->fetchById($cardPanel->subset_panel_id);
           
		   $cardImages = $cardImagesClass->fetchByPanelId($cardPanel->id);
           
           $currentPanelCode = $subsetPanelDetail['panel_code'];
           
           if($panelCode != null)
           {
                if($currentPanelCode != $panelCode)
                    continue;
           }
								
		   foreach($cardImages as $cardImage)
		   {
		        if($panelSide != null)
                {
                    if($cardImage['card_panel_side'] != $panelSide)
                    continue;
                }  
                
                    if($cardImage["image_received"] != '')
                    {                    
                        $cardimagesStatus = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
                        $imagesReceivedCard++;
                    }
                    else
                    {
                        $cardimagesStatus = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                        $imagesNotReceivedCard++;
                    }
                    
                    $imagesExist = 1;		  
		   }
        }
        
        if($this->viewType == 'Subset Summary View')
        {
                if($imagesReceivedCard == 0)
                    $cardimagesStatus = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                else if($imagesNotReceivedCard > 0)
                    $cardimagesStatus = "<img width='20' title='Some Received' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                else
                    $cardimagesStatus = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";          
        }        
        else if($this->viewType == 'Subset Panel View')
        {
                if($imagesReceivedCard == 0)
                    $cardimagesStatus = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                else if($imagesNotReceivedCard > 0)
                    $cardimagesStatus = "<img width='20' title='Some Received' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                else
                    $cardimagesStatus = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";          
        }
        
        if(!isset($cardimagesStatus) || empty($cardimagesStatus))
            $cardimagesStatus = "<img width='20' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
        
        return $cardimagesStatus;        
    }
    
    public function getVariableStatus($cardId, $panelCode = null)
    {
       $cardVarsStatusesArr = array();
       $cardVarsStatusesArr['vitals'] = '';
       $cardVarsStatusesArr['text'] = '';
       $cardVarsStatusesArr['stats'] = '';
       
       $subsetPanelsClass = new SubsetPanels();
	   $cardPanelClass = new CardPanels();
	   $cardVariablesClass = new CardVariables();
	   $cardImagesClass = new CardImages();
	   $subsetVariablesClass = new SubsetVariables();
       
	   $cardPanels = $cardPanelClass->fetchByCardId($cardId);
       
       $vitalsReceivedCard = 0;
       $vitalsNotReceivedCard = 0;
       $vitalsExist = null;
           
       $textReceivedCard = 0;
       $textNotReceivedCard = 0;
       $textExist = null;
           
       $statsReceivedCard = 0;
       $statsNotReceivedCard = 0;
       $statsExist = null;
       
	   foreach($cardPanels as $cardPanel)
	   {
	       $subsetPanelDetail = $subsetPanelsClass->fetchById($cardPanel->subset_panel_id);
           // total number of subset variables for this card
		   $subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($cardPanel->subset_panel_id);
           // total number of missing subset variables for this card
		   //$missing_count = $subsetVariablesClass->fetchMissingCountWithSourceNull($cardPanel->subset_panel_id, $cardPanel->id);
           
           $currentPanelCode = $subsetPanelDetail['panel_code'];
           
           if($panelCode != null)
           {
                if($currentPanelCode != $panelCode)
                    continue;
           }
								
		   foreach($subsetVariables as $subsetVariable)
		   {
		        $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel->id, $subsetVariable->id);
              
		        if($subsetVariable->name == 'Vitals')
                {
                    if($cardVariable["variable_value"] != '')
                    {                    
                        $cardVarsStatusesArr['vitals'] = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
                        $vitalsReceivedCard++;
                    }
                    else
                    {
                        $cardVarsStatusesArr['vitals'] = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                        $vitalsNotReceivedCard++;
                    }
                    
                    $vitalsExist = 1;
                }
                else if($subsetVariable->name == 'Stats')
                {
                    if($cardVariable["variable_value"] != '')
                    {
                        $cardVarsStatusesArr['stats'] = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
                        $statsReceivedCard++;
                    }   
                    else
                    {
                        $cardVarsStatusesArr['stats'] = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                        $statsNotReceivedCard;
                    } 
                    
                    $statsExist = 1;          
                }
                else
                {
                    if($cardVariable["variable_value"] != '')
                    {
                        $cardVarsStatusesArr['text'] = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
                        $textReceivedCard++;
                    }
                    else
                    {
                        $cardVarsStatusesArr['text'] = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                        $textNotReceivedCard++;
                    }
                    
                    $textExist = 1;
                } 			  
		   }
        }
        
        if($this->viewType == 'Subset Summary View')
        {
            if($vitalsExist)
            {
                if($vitalsReceivedCard == 0)
                    $cardVarsStatusesArr['vitals'] = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                else if($vitalsNotReceivedCard > 0)
                    $cardVarsStatusesArr['vitals'] = "<img width='20' title='Some Received' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                else
                    $cardVarsStatusesArr['vitals'] = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
            }
            else if(!$vitalsExist && $textExist)
            {
                $cardVarsStatusesArr['vitals'] = "<img width='20' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
            }
            else
            {
                $cardVarsStatusesArr['vitals'] = "<img width='20'  title='Pending Setup' src='../ProofReviewCenter/img/greyCircle.png'/>";
            }
            
            if($textExist)
            {   
                if($textReceivedCard == 0)
                    $cardVarsStatusesArr['text'] = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                else if($textNotReceivedCard > 0)
                    $cardVarsStatusesArr['text'] = "<img width='20' title='Some Received' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                else
                    $cardVarsStatusesArr['text'] = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
            }
            else if(!$textExist && $vitalsExist)
            {
                $cardVarsStatusesArr['text'] = "<img width='20' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
            }
            else
            {
                $cardVarsStatusesArr['text'] = "<img width='20'  title='Pending Setup' src='../ProofReviewCenter/img/greyCircle.png'/>";
            }
                
            if($statsExist)
            {    
                if($statsReceivedCard == 0)
                    $cardVarsStatusesArr['stats'] = "<img width='20' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
                else if($statsNotReceivedCard > 0)
                    $cardVarsStatusesArr['stats'] = "<img width='20' title='Some Received' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                else
                    $cardVarsStatusesArr['stats'] = "<img width='20' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
            }
            else if(!$statsExist && $textExist)
            {
                $cardVarsStatusesArr['stats'] = "<img width='20' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
            }
            else
            {
                $cardVarsStatusesArr['stats'] = "<img width='20' title='Pending Setup' src='../ProofReviewCenter/img/greyCircle.png'/>";
            }
        }
        
        if(!$vitalsExist && $textExist)
            $cardVarsStatusesArr['vitals'] = "<img width='20' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
        
        if(!$textExist && $vitalsExist)
            $cardVarsStatusesArr['text'] = "<img width='20' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
        
        if(!$statsExist && $textExist)
            $cardVarsStatusesArr['stats'] = "<img width='20' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
        
        if(!isset($cardVarsStatusesArr['vitals']) || empty($cardVarsStatusesArr['vitals']))
            $cardVarsStatusesArr['vitals'] = "<img width='20'  title='Pending Setup' src='../ProofReviewCenter/img/greyCircle.png'/>";
        
        if(!isset($cardVarsStatusesArr['text']) || empty($cardVarsStatusesArr['text']))
            $cardVarsStatusesArr['text'] = "<img width='20'  title='Pending Setup' src='../ProofReviewCenter/img/greyCircle.png'/>";
            
        if(!isset($cardVarsStatusesArr['stats']) || empty($cardVarsStatusesArr['stats']))
            $cardVarsStatusesArr['stats'] = "<img width='20'  title='Pending Setup' src='../ProofReviewCenter/img/greyCircle.png'/>";
        
        return $cardVarsStatusesArr;        
    }
    
    private function checkStatus($toppsCardId, $panelId = null, $side = null)
    {   
        if($this->viewType == 'Subset Panel Side View')
        {
            $resApp = DashboardMain::getProofSetInfo($toppsCardId, $this->projectCode, " AND proof_set_pages.card_panel_side='$side' AND proof_set_pages.card_panel_code='$panelId' ORDER BY proof_set_pages.id DESC LIMIT 1");
        }
        else 
        {
            $resApp = DashboardMain::getProofSetInfo($toppsCardId, $this->projectCode, 'ORDER BY proof_set_pages.id DESC LIMIT 1');
        }        
                       
        if( mysql_num_rows($resApp) > 0)
        {     
            $statusesForCardArr = array();
            $sidesInProofArray = array();
            
            while($rowCard = mysql_fetch_assoc($resApp))
            {
                if($this->viewType == 'Subset Summary View')
                {
                    if($rowCard['status'] == 'A')
                    {
                        $statusesForCardArr[] = 'Approved';
                    } 
                    /*else if($rowCard['status'] == 'R') 
                    {
                        return 'Rejected';
                    }*/
                    else if($rowCard['status'] == 'P') 
                    {
                        $statusesForCardArr[] = 'Pending Review';
                    }
                    else
                    {
                        if(DashboardMain::checkIfPendingContent($toppsCardId, $this->subsetId))
                            $statusesForCardArr[] = 'Pending Content';
                        else
                            $statusesForCardArr[] = 'Pending Composition';
                    } 
                }  
                else if($this->viewType == 'Subset Panel View')
                {
                    if($rowCard['status'] == 'A'  && $rowCard['card_panel_code'] == $panelId)
                    {
                        $statusesForCardArr[] = 'Approved';
                    }
                    /*else if($rowCard['status'] == 'R'  && $rowCard['card_panel_code'] == $panelId) 
                    {
                        return 'Rejected';
                    }*/
                    else if($rowCard['status'] == 'P'   && $rowCard['card_panel_code'] == $panelId) 
                    {
                        $statusesForCardArr[] = 'Pending Review';
                    }
                    else
                    {
                        if(DashboardMain::checkIfPendingContent($toppsCardId, $this->subsetId))
                            $statusesForCardArr[] = 'Pending Content';
                        else
                            $statusesForCardArr[] = 'Pending Composition';
                    } 
                }
                else if($this->viewType == 'Subset Panel Side View')
                {
                    if($rowCard['status'] == 'A' && $rowCard['card_panel_code'] == $panelId && $rowCard['card_panel_side'] == $side)
                    {
                        return 'Approved';
                    }
                    else if($rowCard['status'] == 'R' && $rowCard['card_panel_code'] == $panelId && $rowCard['card_panel_side'] == $side) 
                    {
                        return 'Pending Revised Composition';
                    }
                    else if($rowCard['status'] == 'P' && $rowCard['card_panel_code'] == $panelId && $rowCard['card_panel_side'] == $side) 
                    {
                        return 'Pending Review';
                    }
                    else
                    {
                        if(DashboardMain::checkIfPendingContent($toppsCardId, $this->subsetId))
                            return 'Pending Content';
                        else
                            return 'Pending Composition';
                    } 
                } 
                
                $sidesInProofArray[] = $rowCard['card_panel_side'];                               
            }
            
            if(in_array('F', $sidesInProofArray) && in_array('B', $sidesInProofArray))
            {
               // if both the front and back of a card has been evaluated we will contnue with excecution
            }
            else
            {
                // if only one side has been reviewed then the entire card is pending composition
                if(DashboardMain::checkIfPendingContent($toppsCardId, $this->subsetId))
                    return 'Pending Content';
                else
                    return 'Pending Composition';
            }
            
            if(in_array('Pending Content', $statusesForCardArr))
                return 'Pending Content';
            else if(in_array('Pending Composition', $statusesForCardArr))
                return 'Pending Composition';
            else if(in_array('Pending Review', $statusesForCardArr))
                return 'Pending Review';
            else if(in_array('Approved', $statusesForCardArr))
                return 'Approved';   
            else
                return 'Pending Composition';         
        }
        else
        {        
            if($this->viewType == 'Subset Panel Side View')
            {
                if(DashboardMain::checkIfPendingContent($toppsCardId, $this->subsetId))
                    return array('Pending Content', 0);
                else
                    return array('Pending Composition', 0);
            }
            else
            {
                if(DashboardMain::checkIfPendingContent($toppsCardId, $this->subsetId))
                    return 'Pending Content';
                else
                    return 'Pending Composition';
            }  
        }  
    }
        
    public function buildCardSubjectRowSummaryPanelSideView($cardSubjectInfoArr)
    {
        $subsetDivsBody = '';
            
            $subsetDivsBody .= "<tr id=\"cardSubject_{$cardSubjectInfoArr['cardSubjectId']}_row\">";
            
                if(DashboardMain::checkIfCardInAProof($cardSubjectInfoArr['topps_card_id'], $this->projectCode, $cardSubjectInfoArr['panel_code'], $cardSubjectInfoArr['side']))
                    $cardId = "<a href='#' class='openPageHistoryDetail' id='pageHistory_{$cardSubjectInfoArr['topps_card_id']}_{$cardSubjectInfoArr['subsetId']}_{$cardSubjectInfoArr['panel_code']}_{$cardSubjectInfoArr['side']}'>{$cardSubjectInfoArr['topps_card_id']}</a>";
                else
                    $cardId = $cardSubjectInfoArr['topps_card_id'];
                    
                if($cardSubjectInfoArr['side'] == 'F')
                    $cardSubjectInfoArr['side'] = 'FR';
                else if($cardSubjectInfoArr['side'] == 'B')
                    $cardSubjectInfoArr['side'] = 'BK';
                                        
                $subsetDivsBody .= "
                        <td>{$cardId}-{$cardSubjectInfoArr['panel_code']}-{$cardSubjectInfoArr['side']}</a></td>
                        <td>{$cardSubjectInfoArr['plate_number']}</td>
                        <td>:{$cardSubjectInfoArr['round']}</td>
                        <td>{$cardSubjectInfoArr['card_number']}</td>
                        <td>{$cardSubjectInfoArr['subject1Info']}</td>
                        <td>{$cardSubjectInfoArr['team']}</td>
                        <td>{$cardSubjectInfoArr['position']}</td>
                        <td>{$cardSubjectInfoArr['legal']}</td>
                        <td>{$cardSubjectInfoArr['status']}</td>
                        <td>{$cardSubjectInfoArr['vitals']}</td> 
                        <td>{$cardSubjectInfoArr['text']}</td> 
                        <td>{$cardSubjectInfoArr['stats']}</td>
                        <td>{$cardSubjectInfoArr['imageStatus']}</td>";                           
                
          		$subsetDivsBody .= "</tr>";
        
        return $subsetDivsBody;        
    }
    
    public function buildCardSubjectRowSummaryPanelView($cardSubjectInfoArr)
    {
        $subsetDivsBody = '';
            
            $subsetDivsBody .= "<tr id=\"cardSubject_{$cardSubjectInfoArr['cardSubjectId']}_row\">";
            
                if(DashboardMain::checkIfCardInAProof($cardSubjectInfoArr['topps_card_id'], $this->projectCode, $cardSubjectInfoArr['panel_code']))
                    $cardId = "<a href='#' class='openPageHistoryDetail' id='pageHistory_{$cardSubjectInfoArr['topps_card_id']}_{$cardSubjectInfoArr['subsetId']}_{$cardSubjectInfoArr['panel_code']}'>{$cardSubjectInfoArr['topps_card_id']}</a>";
                else
                    $cardId = $cardSubjectInfoArr['topps_card_id'];
                                        
                $subsetDivsBody .= "
                        <td>{$cardId}-{$cardSubjectInfoArr['panel_code']}</td>
                        <td>{$cardSubjectInfoArr['plate_number']}</td>
                        <td>{$cardSubjectInfoArr['card_number']}</td>
                        <td>{$cardSubjectInfoArr['subject1Info']}</td>
                        <td>{$cardSubjectInfoArr['team']}</td>
                        <td>{$cardSubjectInfoArr['position']}</td>
                        <td>{$cardSubjectInfoArr['legal']}</td>
                        <td>{$cardSubjectInfoArr['status']}</td>
                                                
                        <td>{$cardSubjectInfoArr['vitals']}</td> 
                        <td>{$cardSubjectInfoArr['text']}</td> 
                        <td>{$cardSubjectInfoArr['stats']}</td>
                        <td>{$cardSubjectInfoArr['imageStatus']}</td>";                           
                
          		$subsetDivsBody .= "</tr>";
        
        return $subsetDivsBody;        
    }
   
    public function buildCardSubjectRowSummary($cardSubjectInfoArr)
    {
        $subsetDivsBody = '';
            
            $subsetDivsBody .= "<tr id=\"cardSubject_{$cardSubjectInfoArr['cardSubjectId']}_row\">";
                        
            if(DashboardMain::checkIfCardInAProof($cardSubjectInfoArr['topps_card_id'], $this->projectCode))
                $cardId = "<a href='#' class='openPageHistoryDetail' id='pageHistory_{$cardSubjectInfoArr['topps_card_id']}_{$cardSubjectInfoArr['subsetId']}'>{$cardSubjectInfoArr['topps_card_id']}</a>";
            else
                $cardId = $cardSubjectInfoArr['topps_card_id'];
                                                
                $subsetDivsBody .= "
                        <td>{$cardId}</td>
                        <td>{$cardSubjectInfoArr['card_number']}</td>
                        <td>{$cardSubjectInfoArr['subject1Info']}</td>
                        <td>{$cardSubjectInfoArr['team']}</td>
                        <td>{$cardSubjectInfoArr['position']}</td>
                        <td>{$cardSubjectInfoArr['legal']}</td>
                        <td>{$cardSubjectInfoArr['status']}</td>
                                                
                        <td>{$cardSubjectInfoArr['vitals']}</td> 
                        <td>{$cardSubjectInfoArr['text']}</td> 
                        <td>{$cardSubjectInfoArr['stats']}</td>
                        <td>{$cardSubjectInfoArr['imageStatus']}</td>";                           
             
          		$subsetDivsBody .= "</tr>";
        
        return $subsetDivsBody;        
    }                            
}

if(isset($_REQUEST['loadDashboardSubset']))
    $dashSubset = new DashboardSubset($_REQUEST['subsetId'], $_REQUEST['viewType']);
    
?>