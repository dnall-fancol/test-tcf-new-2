<?php 



	require_once('config.inc.php');
	require_once('class.API.php' );
	require_once('class.CropsterAPI.php' );
	require_once('class.CardImages.php');
	require_once('class.CardPanels.php');
	require_once('class.CropsterData.php');
	require_once("class.SocketServer.php");
	require_once('class.Cumulus_Queue_Actions.php');
	require_once('class.Users.php');
	require_once('class.SubsetPanels.php');
	require_once('class.SubsetPanelOptions.php');
	require_once('../api/dashCrons.php');



class Socket extends SocketServer{
	
	public $cropsterData;
	

	public function __construct() {
		
		global $dbCardFactory, $dbCumulusQueue, $socket_host, $socket_port;
		$this->host = $socket_host;
		$dbCardFactory->closeConnection();
		$dbCumulusQueue->closeConnection();
		parent::__construct();
	}

	protected function log($msg){ 
		$msg = "[" . date('Y-m-d H:i:s') . "] " . $msg;
		print($msg."\r\n");
		flush();
		
		$myFile = PATH_APPLICATION_BASE . "/CropsterSocket/socket.log";
		$fh = fopen($myFile, 'a') or die("can't open file");
		fwrite( $fh, $msg . "\r\n" );
		fclose($fh);
		parent::log( $msg );
	}
	
	

	public function onData( $data ){
			//$this->log( 'onData called ');
			//$this->log($data);
			
		global $dbCardFactory, $dbCumulusQueue, $dbCardFactoryParams, $dbCumulusQueueParams;
			$cars 				= new CumulusAssetRecords('cumulus_mirror_topps_production');
			$users 				= new Users( );
			$cardImages 		= new CardImages();
			$cardPanels 		= new CardPanels();
			$cropsterAPI 		= new CropsterAPI( );
			$cumulusQueueTable 	= new Cumulus_Queue_Actions( );
			
		if( $data['data']){
				if( !$dbCardFactory || !$dbCardFactory->isConnected() ){// reconnect if not connected
					//$this->log( '$dbCardFactory not connected');
					try{//connect to card factory db
						$dbCardFactory = Zend_Db::factory('Pdo_Mysql', $dbCardFactoryParams);
						$dbCardFactory->query("SET NAMES utf8");
						$dbCardFactory->query("SET CHARACTER SET utf8");
						Zend_Db_Table_Abstract::setDefaultAdapter($dbCardFactory);
						Zend_Registry::set('dbCardFactory', $dbCardFactory);
					}catch (Exception $e){
						error_log($e);
						//die('ERROR: Could not connect to Topps Card Factory database.');	
						$this->log( 'ERROR: Could not connect to Topps Card Factory database.   ' . $e->getMessage());
						$this->err = $e->getMessage();
						$response['cmd'] = 'DATAWRITEERROR';
						$response['data'] = 'ERROR: Could not connect to Topps Card Factory database.   ' . $e->getMessage();
						return $response;
					}
				}
				if( !$dbCumulusQueue || !$dbCumulusQueue->isConnected() ){// reconnect if not connected
					try{//connect to cumulus queue db
						$dbCumulusQueue = Zend_Db::factory('Pdo_Mysql', $dbCumulusQueueParams);
						$dbCumulusQueue->query('SET NAMES utf8');
						$dbCumulusQueue->query('SET CHARACTER SET utf8');
						Zend_Registry::set('dbCumulusQueue', $dbCumulusQueue);
					}catch (Exception $e){
						error_log($e);
						//die('ERROR: Could not connect to Cumulus Queue database.');
						$this->log( 'ERROR: Could not connect to Cumulus Queue database.   ' . $e->getMessage());
						$this->err = $e->getMessage();
						$response['cmd'] = 'DATAWRITEERROR';
						$response['data'] = 'ERROR: Could not connect to Cumulus Queue database.   ' . $e->getMessage();
						return $response;
					}
				}
			
			
			$aVars = $data['data'];
			
			
			
			
			for( $i = 0; $i< count($aVars);$i++ ){
		
	//			// validate data
	//			if( !$aVars[$i]['data'] ){
	//				//$this->log( 'data ' . $data['data']);
	//				$response['cmd'] = 'NODATA';
	//				$response['data'] = 'no data';
	//				//$this->broadCastCurrentUser( $response );
	//				return $response;
	//				
	//			}

	//			// validate image
	//			if( !$aVars[$i]['image'] ){
	//				//$this->log( 'image ' . $data['image']);
	//				$response['cmd'] = 'NODATA';
	//				$response['data'] = 'no image'; // need to change this to fit for not having images needs to be done on flex side at the same time
	//				//$this->broadCastCurrentUser( $response );
	//				return $response;
	//			}
				
				$cropsterData = new CropsterData( );
				$cropsterData->setDataByJson( $aVars[$i] );
				$cardImage = $cardImages->fetchById($cropsterData->cardID);
				
				
				
				
				
				
				
				
				
				
				
				// if image is hidden ignore new cropping data
				if($cardImage->hide_from_cropster){
					//$this->log( 'hidden so not saving data for '. $cropsterData->image_record_id );
					continue;
				}
				
				$cardPanel = $cardPanels->fetchById($cardImage->card_panel_id );
				// if image is locked ignore new cropping data
				if($cardImage->locked_for_retouching && !$this->isSession($cardPanel,$cropsterData) ){
					//$this->log(   'not in session but locked so skipping'  );
					continue;
				}
				
				// put cropster data in the cardimages table
				//lock the card image immediately upon saving for backward comp.
				try{
					//$this->log("user Id: " . $cropsterData->userId );
					if( $cropsterData->build >300){
						//$this->log( 'V3 detected' );

						$cardImageID = $cropsterAPI->saveCroptserData(   '<root>' . $cropsterData->toString( ) . '</root>', $cropsterData->userId );
						$cropsterAPI->lockCardImageForRetouching( $cardImageID );
					}else{
						//$this->log( 'V2 detected' );
						// use old API for V2
						$API = new API( );

						$cardImageID = $API->saveCroptserData(   '<root>' . $cropsterData->toString( ) . '</root>' );
						$API->lockCardImageForRetouching( $cardImageID );
					}
				}catch( Exception  $e){
					//$this->log( 'Error saving cropster data:   ' . $e->getMessage());
					$this->err = $e->getMessage();
					$response['cmd'] = 'DATAWRITEERROR';
					$response['data'] = 'Data not saved for ' .$cropsterData->image_record_id . $this->err;
					return $response;
				}
				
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
				
				$mySql = array(
								//'id' // auto-asigned
								'catalog_name' 		=> 'Topps_Production',
								'image_name' 		=> $cropsterData->image_record_id,
								'image_ext'	 		=> 'jpg',
								'action' 			=> 'cropster_update',
								'action_param_1' 	=> $cropsterData->image,
								//'last_message' 		=> 'testUserName_rex3_ms_rex3_'.$cropsterData->notes,
								'last_message' 		=> $msgStr,
								//'last_message' 		=> $cropsterData->userName . '_rex3_ms_rex3_'.$cropsterData->notes,
								'last_error' 		=> $cardImageID,
								'image_record_id' 	=> $car["RECORD_ID"]// cumulus record id
							);
	
				// insert into queue db thumbnail data for cumulus
				

				$cumulusQueueTable->saveCumulusThumb( $mySql );
				
				//			$response[ 'cmd'  ] = 'DATAWRITEERROR';
				//			$response[ 'data' ] = $this->err . 'Error saving cumulus thumbnail: ' .$e->getMessage();
				//			return $response;
				
				//		$this->log( 'image_record_id       ' . $cropsterData->image_record_id );
				//		$this->log( 'locked_for_retouching ' . $cardImage->locked_for_retouching );
				//		$this->log( 'hide_from_cropster    ' . $cardImage->hide_from_cropster  );

											// uncomment after better calculations are made for V3
											// put data in queue for resizing canvas
													
											//		//$cropsterData->image_record_id = 11TBB2_1219AF1
											//		 $projectCode = //'11TBB2'
											//		 $toppsCardId = // '1219'
											//		 $panelCode   = //'A'
											//		$subset_panels = new SubsetPanels( );
											//		$retVal = $subset_panels->fetchByProjectCodeToppsCardId( '11TBB2', '1219', 'A' );
											//		if( $retVal === $false ){
											//			//
											//		}else{
											//			echo "front $retVal[0]<br>";
											//			echo "back $retVal[1]";
											//			if( $cropsterData->resizeCanvas &&  ){
											//				//$this->log( 'resize canvas request in socket class ');
											//				$cumulusQueueTable = new Cumulus_Queue_Actions( );
											//				$mySql = array(
											//								//'id' // auto-asigned
											//								'catalog_name' 		=> 'Topps_Production',
											//								'image_name' 		=> $cropsterData->image_record_id,
											//								'image_ext'	 		=> 'psd',
											//								'action' 			=> 'cropster_resize',
											//								//'action_param_1' 	=>  $cropsterData->image,
											//								'last_message' 		=> $cropsterData->toString( ),
											//								'last_error' 		=> '',
											//								'image_record_id' 	=> $car["RECORD_ID"]// cumulus record id
											//							);
											//				$cumulusQueueTable->saveCumulusThumb( $mySql );
											//			}
											//		}
				}
	
				$cardImage = $cardImages->fetchById($cropsterData->cardID);
				$response['cmd'] = 'DATAWRITTEN';
				$cardPanel = $cardPanels->fetchById($cardImage->card_panel_id );
				
				if( $cropsterData->build >300){
					//$this->log( 'V3 detected '. $cardImage->card_panel_id );
					// determine if we are locking the front or the back of the panel
					// need to rework this to something more definitive ?
					if( strtoupper( substr( $cropsterData->image_record_id,12,1) ) == 'F' ){
						//$this->log( "cropster_lock_front  " );
						
						$cardPanel->cropped_by_front = $cropsterData->userId;
						$cardPanel->cropster_lock_front = 1;
						$cardPanel->cropped_date_front = date( 'Y-m-d H:i:s' );
					}else{
						//$this->log( "cropster_lock_back  "  );
						$cardPanel->cropped_by_back = $cropsterData->userId;
						$cardPanel->cropster_lock_back  = 1;
						$cardPanel->cropped_date_back = date( 'Y-m-d H:i:s' );
					}





					try{
						$cardPanel->save();
					}catch( Exception  $e){
						print_r($e);
					}
					$response['data'] = $cropsterData->image_record_id;
				}else{
					//$this->log( 'V2 detected' );
					if( strtoupper( substr( $cropsterData->image_record_id,12,1) ) == 'F' ){
						//$this->log( "cropster_lock_front  " );
						//	$cardPanel->cropster_lock_front = 1;
						$cardPanel->cropped_date_front = date( 'Y-m-d H:i:s' );
					}else{
						$cardPanel->cropped_date_back = date( 'Y-m-d H:i:s' );
					}
					try{
						$cardPanel->save();
						//$this->log( 'V2 save '  );
					}catch( Exception  $e){
						print_r($e);
					}
					$response['data'] = $cropsterData->image_record_id;
				}
				$dbCardFactory->closeConnection();
				$dbCumulusQueue->closeConnection();
			
			}
			
			//$this->log( 'saved ' . $cropsterData->card_panel_id );
			// add queue to dashboard refresh for this card panel
			DashCronAPI::add_card_panel_id_for_refresh($cropsterData->card_panel_id);
			
			
			$cardPanelOptionSettersTable 	= new CardPanelOptionSetters( );
			$cardPanelOptionSettersTable->setOptions( $cropsterData );
		$this->log( 'saved '  );
			return $response;
		}
	
		public function isSession($cardPanel,$cropsterData){
			if( strtoupper( substr( $cropsterData->image_record_id,12,1) ) == 'F' ){
				if( $cardPanel->cropped_by_front == $cropsterData->userId ){
					if( ( (time() - strToTime($cardPanel->cropped_date_front))/60/60 ) < 2   ){
						//$this->log( 'in session front '. ( (time() - strToTime($cardPanel->cropped_date_front))/60/60 ) );
						return 1;
					}
				}
			}else{
				if( $cardPanel->cropped_by_back == $cropsterData->userId ){
					if( ( (time() - strToTime($cardPanel->cropped_date_back))/60/60 ) < 2   ){
						//$this->log( 'in session back '. $cropsterData->image_record_id );
						return 1;
					}
				}
			}
			return 0;
		}




	//		$result = $cumulusQueueTable->fetchById(1);
	//		if( $result ){
	//			echo $result['id'] . '<br>';
	//		}
			
			/*
				['id']
				['catalog_name']
				['image_name']
				['action']
				['action_param_1']
				['last_message']
				['last_error']
				['date_modified']
			*/
			
			
			
			/*
			$projectId = NULL;
			
			if (!empty($_REQUEST['projectId'])){
				$projectId = $_REQUEST['projectId'];
			}
			
			$projectsTable = new Projects();
			$projects = $projectsTable->fetchActive();
			*/
			
			
			/*
			header('Content-Type: image/png');
			header('Content-Disposition: attachment; filename=TEST.PNG');
			echo base64_decode($_POST["image"]);
			*/
			
			
			
			
	//		echo 'done';

}










?>