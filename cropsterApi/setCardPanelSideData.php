<?php

@file_put_contents('../logs/setCardPanelSideData.txt', "\n[" . date('YmdHis') . "]\n" . print_r($_REQUEST, 1), FILE_APPEND);

require_once('../includes/config.inc.php');
require_once('../includes/class.CropsterAPI.php' );
require_once('../includes/class.CardImages.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CropsterData.php');
require_once('../includes/class.Cumulus_Queue_Actions.php');
require_once('../includes/class.Users.php');
require_once('../api/dashCrons.php');
require_once('../includes/function.createExternalRequest.php');
require_once('../includes/class.Projects.php' );

$response['error'] = 0;
$response['message'] = "";

try
{
	$cpsData = "";
	if (empty($_REQUEST['cpsData'])) {
		throw new Exception('Missing required parameter: cpsData');
	}
	$cpsData = json_decode($_REQUEST['cpsData'], true);
	if (!setCardPanelSideData($cpsData)) {
		throw new Exception('Saving failed.');
	}
}
catch (Exception $e)
{
	$response['error'] = 1;
	$response['message'] = $e->getMessage();
}

header("Access-Control-Allow-Origin: *");
header('application/json');
echo json_encode($response);


function setCardPanelSideData( $cpsData ){
	global $dbCardFactory, $dbCumulusQueue, $dbCardFactoryParams, $dbCumulusQueueParams;
		$cars 				= new CumulusAssetRecords('cumulus_mirror_topps_production');
		$users 				= new Users( );
		$cardImages 		= new CardImages();
		$cardPanels 		= new CardPanels();
		$cropsterAPI 		= new CropsterAPI( );
		$cumulusQueueTable 	= new Cumulus_Queue_Actions( );
        $ciHistories = new CardImageHistories();
		
	if( $cpsData){
		for( $i = 0; $i< count($cpsData);$i++ ){
			// for interop
			$cpsData[$i]['buildNumber'] = 2020.1;
			$cpsData[$i]['resizeCanvas'] = 0;
			$cpsData[$i]['transparentBounds']['top'] = 0;
			$cpsData[$i]['transparentBounds']['bottom'] = 0;
			$cpsData[$i]['transparentBounds']['left'] = 0;
			$cpsData[$i]['transparentBounds']['right'] = 0;
			$cpsData[$i]['cardID'] = $cpsData[$i]['card_image_id'];

			$cropsterData = new CropsterData( );
			$cropsterData->setDataByJson( array('data' => $cpsData[$i]) );
			$cardImage = $cardImages->fetchById($cropsterData->cardID);
			// if image is hidden ignore new cropping data

            $ciHistories->quickCreate(
                'Set Crop Data',
                $cardImage->image_name,
                $cardImage->id,
                null,
                array(
                    'cropsterDataStr' => $cropsterData->toString(),
                    'user' => $cropsterData->userName
                )
            );

			if($cardImage->hide_from_cropster){
				continue;
			}
			
			$cardPanel = $cardPanels->fetchById($cardImage->card_panel_id );
			// if image is locked ignore new cropping data
			if($cardImage->locked_for_retouching){ //} && !$this->isSession($cardPanel,$cropsterData) ){
//todo: uncomment
//				continue;
			}
			
			// put cropster data in the cardimages table
			//lock the card image immediately upon saving for backward comp.
			$cardImageID = $cropsterAPI->saveCroptserData(   '<root>' . $cropsterData->toString( ) . '</root>', $cropsterData->userId );
			$cropsterAPI->lockCardImageForRetouching( $cardImageID );
			
			// get record ID for cumulus
			$select = $cars->select()
						   ->where($cars->getColumnName("NameNoExt") . ' = ?', $cropsterData->image_record_id)
						   ->where($cars->getColumnName("originals") . ' = 1');
			$car = $cars->fetchRow($select);
			$userRow = $users->fetchByUserName($cropsterData->userName );
			
			//get cropster notes
			$cropster_notes = $cropsterData->notes;
			//add timestamp to cropster notes when saving to card image record
			if (strlen(trim($cropster_notes)))
			{
				$cropster_notes .= ' (' . date('m/d/Y g:i A') . ')';
			}
			
			$msgStr  = "<notes>$cropster_notes</notes>";
			$msgStr .= "<user>$cropsterData->userName</user>";
			$msgStr .= "<build>$cropsterData->build</build>";
			
			// if we do not have a cumulus image id, then use record id = 0
			if( !isset($car["RECORD_ID"]) ){
				$car["RECORD_ID"] = 0;
			}

			// set image type by data tag if one exists
			$encodedImage = $cropsterData->image;
			$imageType = 'jpg';
			if (substr($encodedImage, 0, 23) == 'data:image/jpeg;base64,') {
				$encodedImage = substr($encodedImage, 23);
			} else if (substr($encodedImage, 0, 22) == 'data:image/png;base64,') {
				$encodedImage = substr($encodedImage, 22);
				$imageType = 'png';
			}

			$projectCode = substr($cropsterData->image_record_id, 0, 6);
            $project = new Projects();
            $projectData = $project->fetchByCode($projectCode);

			if($projectData['dam_system'] == 'CUMULUS'){

                $mySql = array(
                    //'id' // auto-asigned
                    'catalog_name' 		=> 'CROPSTER',//-- old: Topps_Production
                    'image_name' 		=> $cropsterData->image_record_id,
                    'image_ext'	 		=> $imageType,
                    'action' 			=> 'cropster_update',
                    'action_param_1' 	=> $encodedImage,
                    //'last_message' 		=> 'testUserName_rex3_ms_rex3_'.$cropsterData->notes,
                    'last_message' 		=> $msgStr,
                    //'last_message' 		=> $cropsterData->userName . '_rex3_ms_rex3_'.$cropsterData->notes,
                    'last_error' 		=> $cardImageID,
                    'image_record_id' 	=> $car["RECORD_ID"]// cumulus record id
                );

                $cumulusQueueTable->saveCumulusThumb( $mySql );
				
            } elseif ($projectData['dam_system'] == '4ALL') {

                $binaryImage = base64_decode($encodedImage);
                $filePath = '\\\\192.168.14.197\\VaultRoot\\4AP_ERQ\\temp\\cropster\\'.$cropsterData->image_record_id.'_'.date('YmdHis').'.'.$imageType;

                try {
                    file_put_contents($filePath, $binaryImage);

                    if(file_exists($filePath)){
                        $data = array(
                            'file_path' => str_replace('\\', '\\\\', $filePath),
                            'image_name' => $cropsterData->image_record_id,
                            'user' => $cropsterData->userName,
                        );

                        if (!empty($cropster_notes)) {
                            $data['notes'] = $cropster_notes;
                        }

                        createExternalRequest(
                            'FourAllUploadCropsterImage',
                            $data,
                            $cropsterData->userName,
                            null,
                            null,
                            1
                        );
                    }
                } catch (Exception $e) {
                    error_log($e->getMessage());
                    return false;
                }

            }
		}

		$cardPanel = $cardPanels->fetchById($cardImage->card_panel_id );
		
		// determine if we are locking the front or the back of the panel
		// need to rework this to something more definitive ?
		if( strtoupper( substr( $cropsterData->image_record_id,12,1) ) == 'F' ){
			$cardPanel->cropped_by_front = $cropsterData->userId;
			$cardPanel->cropster_lock_front = 1;
			$cardPanel->cropped_date_front = date( 'Y-m-d H:i:s' );
		}else{
			$cardPanel->cropped_by_back = $cropsterData->userId;
			$cardPanel->cropster_lock_back  = 1;
			$cardPanel->cropped_date_back = date( 'Y-m-d H:i:s' );
		}

		$dbCardFactory->closeConnection();
		$dbCumulusQueue->closeConnection();
	
	}

	// add queue to dashboard refresh for this card panel
	DashCronAPI::add_card_panel_id_for_refresh($cropsterData->card_panel_id);

	$cardPanelOptionSettersTable 	= new CardPanelOptionSetters( );
	$cardPanelOptionSettersTable->setOptions( $cropsterData );

	return true;
}
