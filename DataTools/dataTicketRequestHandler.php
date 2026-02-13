<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Users.php');
	
	require_once('../includes/class.Projects.php');
	require_once('../includes/class.Components.php');
	require_once('../includes/class.Subsets.php');
	
	require_once('../includes/function.VitalsKeys.php');
	require_once('../includes/class.DataParsersSupport.php');
	require_once('../includes/class.SubsetVariables.php');
	require_once('../includes/class.SubsetDataRequestTickets.php');
	
	require_once('../includes/class.Cards.php');
	require_once('../includes/class.CardVariables.php');

	function validXmlTeamsUrl($url){
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_USERPWD, "toppscards:r00k13");
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		$output = curl_exec($ch);
		$info = curl_getinfo($ch);
		curl_close($ch);
		
		if($info['http_code'].''=='200'){
			return true;
		}else{
			return false;
		}
	}
	
	function getXmlData($url){
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_USERPWD, "toppscards:r00k13");
		curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		$output = curl_exec($ch);
		$info = curl_getinfo($ch);
		curl_close($ch);
		return $output;
	}
	
	function saveFileToProject($saveArray,$attachment=false){
		$destination_folder = '//192.168.14.202/main/t/topps/CARDS/';
		$destination_folder.= strtoupper($saveArray['project_code']);
		$destination_folder.= '/text_docs_received/DataRequestFiles/'.$saveArray['subset_folder'].'/';
		$destination_folder.= 'Ticket_'.$saveArray['ticket_id'].'/';

		if($attachment == true){
			$destination_folder.= $saveArray['user_name'].'_Attachment_'.date("mdy_hi")."/";
		}else{
			$destination_folder.= $saveArray['user_name'].'_'.$saveArray['folder_name']."_" .date("mdy_hi")."/";
		}
		
		mkdir($destination_folder,0,true);
		file_put_contents($destination_folder.$saveArray['file_name'],$saveArray['file_data']);
		return $destination_folder.$saveArray['file_name'];
	}

	function saveDirToProject($saveArray){
		$destination_folder = '//192.168.14.202/main/t/topps/CARDS/';
		$destination_folder.= strtoupper($saveArray['project_code']);
		$destination_folder.= '/text_docs_received/DataRequestFiles/'.$saveArray['subset_folder'].'/';
		$destination_folder.= 'Ticket_'.$saveArray['ticket_id'].'/';
		$destination_folder.= $saveArray['user_name'].'_'.$saveArray['folder_name']."_" .date("mdy_hi")."/";
		
		if(!is_dir($destination_folder)){
			mkdir($destination_folder,0,true);
		}

		foreach($saveArray['files'] as $file){
			$fileData = getXmlData($saveArray['url'].'/'.$file);
			file_put_contents($destination_folder.$file,$fileData);
		}
		return $destination_folder;
	}	
	
	function moveAttachmentsToRepo($attachments,$ticket_id,$message_id){
		$tempDir = "../ObjectManagementTools/drc/attachment_temp_storage/ticket_".$ticket_id;
		$destination_folder = "../UploadedFiles/DataRequestCenterAttachments/ticket_".$ticket_id;
		$destination_folder.= "/message_".$message_id;

		if(!is_dir($destination_folder)){
			mkdir($destination_folder,0,true);
		}	
		foreach($attachments as $file){
			$fileName = $file;
			$fileData = file_get_contents($tempDir."/".$fileName);
			file_put_contents($destination_folder."/".$fileName,$fileData);
			unlink($tempDir."/".$fileName);
		}
		if(is_dir($tempDir)){
			foreach (glob($tempDir."/*") as $file) {
				unlink($file);
			}
			rmdir($tempDir);
		}	
	}

	
	$subDataReqTickets = new SubsetDataRequestTickets();
	$messageTable = new SubsetDataRequestMessages();
	$usersClass = new Users();
	$projectsTable = new Projects();
	$subsetsClass = new Subsets();

	
	switch($_REQUEST["fetch"])
	{
		case "createNewTicket":
			$user_id 	=	$_REQUEST["user_id"];
			$project_id	=	$_REQUEST["project_id"];
			$subset_id	=	$_REQUEST["subset_id"];
			$priority	=	$_REQUEST["priority"];
			$title		=	urldecode($_REQUEST["title"]);
			$message	=	urldecode($_REQUEST["message"]);
			$missingVar	=	json_decode(urldecode($_REQUEST["missing_data"]));
			$missing_data = array();
			$sReqTic = 0;
			$vReqTic = 0;
			$tReqTic = 0;

			foreach($missingVar->cards as $card){
				$tcId 	= $card[0];
				$cardId = $card[1];
				$sReq 	= $card[2];
				$vReq	= $card[3];
				$tReq	= $card[4];
				
				if($sReq == 1)$sReqTic = 1;
				if($vReq == 1)$vReqTic = 1;
				if($tReq == 1)$tReqTic = 1;
				
				$missing_data[$tcId]= array(
					"ids"		=>	array(	"topps_card_id"	=>	$tcId,
											"card_id"		=>	$cardId),
					"stats"		=>	array(	"required"	=>	$sReq,
											"pending"	=>	0,
											"fulfilled"	=>	0),
					"vitals"	=>	array(	"required"	=>	$vReq,
											"pending"	=>	0,
											"fulfilled"	=>	0),
					"text"		=>	array(	"required"	=>	$tReq,
											"pending"	=>	0,
											"fulfilled"	=>	0)
				);
			}
			$requirements = array(
				"stats" 	=> array(	"required"	=>	$sReqTic,
										"fulfilled"	=>	0),
				"vitals" 	=> array(	"required"	=>	$vReqTic,
										"fulfilled"	=>	0),
				"text"		=> array(	"required"	=>	$tReqTic,
										"fulfilled"	=>	0)
			);
			$newTicket = array(
							"subset_id" 	=> $subset_id,
							"priority"		=> $priority,
							"ticket_title" 	=> $title,
							"message"		=> $message,
							"missing_data"	=> $missing_data,
							"user_id"		=> $user_id,
							"requirements"	=> $requirements
			);
			$createTicket = $subDataReqTickets->createSubsetDataRequestTicket($newTicket);
			echo rawurlencode($createTicket);
		break;
		case "addMessageToTicket":
			$ticket_id = $_REQUEST["ticket_id"];
			$message = urldecode($_REQUEST["message"]);
			$UserID = $_REQUEST["user_id"];
			$messageType = 'response';
			$attSet = false;
			if(isset($_REQUEST["attachments"])){
				$attachments = json_decode(urldecode($_REQUEST["attachments"]),true);
				$attJson = urldecode($_REQUEST["attachments"]);
				$attSet = true;
			}
			if(isset($_REQUEST["message_type"])){
				$messageType = $_REQUEST["message_type"];
			}
			
			if($attSet){
				$addMessage = $subDataReqTickets->addMessage($ticket_id,$message,$UserID,$messageType,$attJson);
				$message_id = $addMessage;
				moveAttachmentsToRepo($attachments,$ticket_id,$message_id);
			}else{
				$addMessage = $subDataReqTickets->addMessage($ticket_id,$message,$UserID,$messageType);
				$message_id = $addMessage;
			}
			
			$newMessage_array = $messageTable->fetchById($message_id)->toArray();
			$posted_by = $usersClass->fetchById($newMessage_array['updated_by']);
			$posted_by_name = $posted_by->first_name .' '. $posted_by->last_name;
			$dt_posted = date( "m/d/y g:i A",strtotime($newMessage_array['dt_posted']));
			
			$newMessage_array['posted_by'] = $posted_by_name;
			$newMessage_array['dt_posted'] = $dt_posted;
			
			echo rawurlencode(json_encode($newMessage_array));
		break;
		case "updateCardRequirements":
			$fromXml = false;
			if(isset($_REQUEST["fromxml"])&& $_REQUEST["fromxml"]=='true'){
				$fromXml = true;
			}
			$ticket_id = $_REQUEST["ticket_id"];
			$card_json = urldecode($_REQUEST["json"]);
			$UserID = $_REQUEST["user_id"];
			
			$newMessage = $subDataReqTickets->setMissingData($ticket_id,$card_json,$UserID,$fromXml);
			
			echo rawurlencode(json_encode($newMessage));
		break;
		case "checkXMLUrl":
			
			$ticket_id = $_REQUEST["ticket_id"];
			$project_code = $_REQUEST["project_code"];
			$isFile = $_REQUEST["isfile"];
			$url = $_REQUEST["url"];
			//$url = urldecode($_REQUEST["url"]);
			$url_parts = pathinfo($url);
			
			if(validXmlTeamsUrl($url)){
				
				$ticket = $subDataReqTickets->fetchById($ticket_id);
				$subset = $subsetsClass->fetchById($ticket->subset_id);
				$subset_folder = $subset->rampage_name;
				
				$user = $usersClass->fetchById($_REQUEST["user_id"]);
				$user_name = $user->first_name .'_'. $user->last_name;

				if($isFile == 'true'){
					$folderName= explode("/",$url_parts['dirname']);
					$folderName= $folderName[count($folderName)-1];
					$fileName = $url_parts['basename'];
					$fileExt = $url_parts['extension'];
					$file_data = getXmlData($url);
					$fileType = '';
					$fileManualReview = array();
					$dataFoundIds = array();
					
					$saveArray = array(
									'project_code' 	=> $project_code,
									'subset_folder'	=> $subset_folder,
									'ticket_id'		=> $ticket_id,
									'user_name'		=> $user_name,
									'file_data'		=> $file_data,
									'file_name'		=> $fileName,	
									'folder_name'	=> $folderName,
								);
					
					$localFile = saveFileToProject($saveArray);
					
					if(strtoupper($fileExt)=="TXT"){
						$cards_missing_data = json_decode($ticket->missing_data,true);

						$fileData = file_get_contents($localFile);
						$fileDataArray = DataParsersSupport::parseCSV2Array(trim($fileData));
						
						if(stripos($fileName,'vitals')){
							$fileType = 'vitals';
						}else if(stripos($fileName,'stats')){
							$fileType = 'stats';
						}else
						if(strlen(Vitals("HT",$fileDataArray[0]))>0
						|| strlen(Vitals("WT",$fileDataArray[0]))>0
						|| strlen(Vitals("BT",$fileDataArray[0]))>0
						|| strlen(Vitals("TH",$fileDataArray[0]))>0
						|| strlen(Vitals("DR",$fileDataArray[0]))>0
						|| strlen(Vitals("COL",$fileDataArray[0]))>0){
							$fileType = 'vitals';
						}else{
							$fileType = 'stats';
						}
						
						foreach($cards_missing_data as $card){
							$card_id = $card['ids']['topps_card_id'];
							if($fileType == 'vitals'){
								if($card['vitals']['required'] == true
								&& $card['vitals']['pending'] == false
								&& $card['vitals']['fulfilled'] == false){
									foreach($fileDataArray as $newCardData){
										if($newCardData['rex_id']==$card_id){
											$dataFoundIds[]=array('tc_id'=> $card_id,'vitals'=> 1,);
										}
									}
								}							
							}else{
								if($card['stats']['required'] == true
								&& $card['stats']['pending'] == false
								&& $card['stats']['fulfilled'] == false){
									foreach($fileDataArray as $newCardData){
										if($newCardData['rex_id']==$card_id){
											$dataFoundIds[]=array('tc_id'=> $card_id,'stats'=> 1,);
										}
									}
								}							
							}
						}
					}else{
						$fileManualReview[]=$fileName;
					}
					
					$output=array(
							'dataFound' 	=> $dataFoundIds,
							'reviewFile' 	=> $fileManualReview,
								);
					
					echo rawurlencode(json_encode($output));
					
				}else{
					$folderName= $url_parts['basename'];
					$url_data = urldecode(getXmlData($url));
					
					$fileNamePattern = '/(?<=href=").+\.[DOCTXTLSV]+(?=">)/i';
					preg_match_all($fileNamePattern, $url_data, $filesArray);
					$files = $filesArray[0];
			
					$saveArray = array(
									'project_code' 	=> $project_code,
									'subset_folder'	=> $subset_folder,
									'ticket_id'		=> $ticket_id,
									'user_name'		=> $user_name,
									'files'			=> $files,
									'folder_name'	=> $folderName,
									'url'			=> $url,
								);					

					$localDir = saveDirToProject($saveArray);
					$dataFoundIds = array();
					$fileManualReview = array();
					$cards_missing_data = json_decode($ticket->missing_data,true);
					
					foreach($files as $file){
						$fileExt = pathinfo($file);
						$fileExt = $fileExt['extension'];
						
						if(strtoupper($fileExt)=="TXT"){
							
							$fileData = file_get_contents($localDir."/".$file);
							$fileDataArray = DataParsersSupport::parseCSV2Array(trim($fileData));

							$fileType = '';							
							if(stripos($file,'vitals')){
								$fileType = 'vitals';
							}else if(stripos($file,'stats')){
								$fileType = 'stats';
							}else
							if(strlen(Vitals("HT",$fileDataArray[0]))>0
							|| strlen(Vitals("WT",$fileDataArray[0]))>0
							|| strlen(Vitals("BT",$fileDataArray[0]))>0
							|| strlen(Vitals("TH",$fileDataArray[0]))>0
							|| strlen(Vitals("DR",$fileDataArray[0]))>0
							|| strlen(Vitals("COL",$fileDataArray[0]))>0){
								$fileType = 'vitals';
							}else{
								$fileType = 'stats';
							}
							
							foreach($cards_missing_data as $card){
								$card_id = $card['ids']['topps_card_id'];
								if($fileType == 'vitals'){
									if($card['vitals']['required'] == true
									&& $card['vitals']['pending'] == false
									&& $card['vitals']['fulfilled'] == false){
										foreach($fileDataArray as $newCardData){
											if($newCardData['rex_id']==$card_id){
												$dataFoundIds[]=array('tc_id'=> $card_id,'vitals'=> 1,);
											}
										}
									}							
								}else{
									if($card['stats']['required'] == true
									&& $card['stats']['pending'] == false
									&& $card['stats']['fulfilled'] == false){
										foreach($fileDataArray as $newCardData){
											if($newCardData['rex_id']==$card_id){
												$dataFoundIds[]=array('tc_id'=> $card_id,'stats'=> 1,);
											}
										}
									}							
								}
							}
						}else{
							$fileManualReview[]=$file;
						}
					}
					$output=array(
							'dataFound' 	=> $dataFoundIds,
							'reviewFile' 	=> $fileManualReview,
								);
					
					echo rawurlencode(json_encode($output));
				}
			}else{
				echo 'false';
			}
		break;
		case "deleteTicket":
			$delete = $subDataReqTickets->deleteTicketById($_REQUEST["ticket_id"]);
			if($delete){
				echo 'true';
			}else{
				echo 'false';
			}
		break;
		case "setTicketPriority":
			$ticket = $subDataReqTickets->fetchById($_REQUEST["ticket_id"]);
			$ticket->priority = $_REQUEST["priority_level"];
			$ticket->save();
			
			if($ticket->priority == $_REQUEST["priority_level"]){
				echo 'true';
			}else{
				echo 'false';
			}
		break;
		case "setTicketStatus":
		
			$setStatus = $subDataReqTickets->setStatus($_REQUEST["ticket_id"],$_REQUEST["ticket_status"]);
			
			if($setStatus){
				echo 'true';
			}else{
				echo 'false';
			}
		break;
		case "subsetMultiSelect":
			$componentsClass = new Components();
			
			$response_string = "";
			$components = $componentsClass->fetchByProject($_REQUEST["id"]);
			foreach($components as $component)
			{
				$subsets = $subsetsClass->fetchByComponent($component->id);
				foreach($subsets as $subset)
				{
					$response_string .= $subset["id"]."~".$component->name." - ".$subset["name"]."|";
				}
			}
			$response_string = substr($response_string, 0, -1);
			
			if(isset($_REQUEST["srcdes"]) && $_REQUEST["srcdes"]!="")
			{
				$response_string = $_REQUEST["srcdes"]."|".$response_string;
			}
			
			echo rawurlencode($response_string);
		break;
		case "getSubsetCards":
			$response_string = "";
			$cardsClass = new Cards();
			$cards = $cardsClass->fetchBySubset($_REQUEST["subset_id"], TRUE);
			
			foreach($cards as $card)
			{
				$response_string .= $card->id."~".$card->topps_card_id."|";
			}
			$response_string = substr($response_string, 0, -1);
			echo rawurlencode($response_string);
		break;
		case "component":
			$components = new Components();
			
			$result = $components->fetchByProject($_REQUEST["id"]);
			$values_array = array();
			foreach($result as $component)
			{
				$subsets = $subsetsClass->fetchByComponent($component->id);
				foreach($subsets as $subset)
				{
					$key_value = $component->id."-".$subset->id;
					//echo $key_value."     ".$component->name." - ".$subset->name."<br>";
					$values_array[$key_value] = $component->name." - ".$subset->name;
				}
			}
			asort($values_array);
			//print_r($values_array);
			$response_string = "";
			foreach($values_array as $key => $value)
			{
				$response_string .= $key."~".$value."|";
			}
			$response_string = substr($response_string, 0, -1);
			//echo "<br>".$response_string;
			echo rawurlencode($response_string);
		break;
		case "storeAttachmentInTemp":
			$ticket_id = $_REQUEST["ticket_id"];
			$destination_folder = "../ObjectManagementTools/drc/attachment_temp_storage/ticket_".$ticket_id;
			$fileName = $_FILES['file']['name'];
			$fileData = file_get_contents($_FILES['file']['tmp_name']);
			
			if(!is_dir($destination_folder)){
				mkdir($destination_folder,0,true);
			}
			$placeInTemp = file_put_contents($destination_folder."/".$fileName,$fileData);
			
			echo file_exists($destination_folder."/".$fileName);
		break;
		case "removeAttachmentFromTemp":
			$ticket_id = $_REQUEST["ticket_id"];
			$fileName = urldecode($_REQUEST['fileName']);
			$destination_folder = "../ObjectManagementTools/drc/attachment_temp_storage/ticket_".$ticket_id;
			echo unlink($destination_folder."/".$fileName);
		break;
	}
?>