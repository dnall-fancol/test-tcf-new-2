<?php
	
    require_once('../includes/config.inc.php');
    require_once('../includes/class.Users.php');
    require_once('../includes/class.Messages.php');
    require_once('../includes/class.Cards.php');
    require_once('class.miscMessagingFunctions.php');
    require_once('class.sendMessage.php');
	require_once('class.userPreferences.php');
    
    @session_start();
    $messagesTable = new Messages();
    $cardsTable = new Cards();
	$sendToUsers = Array();
    
    $insertData['subject'] = $_POST['subject'];
    $is_request_for_text = false;
    
    $insertData['message'] = MiscMessaging::cleanDisplayInput($_POST['message']);
    $insertData['message'] = mysql_real_escape_string(strip_tags($insertData['message'], '<p><b><em><a><br /><br><br/><u>'));
    
    $insertData['message_type_id'] = $_POST['message_type_id'];

	$insertData['include_coordinators'] = $_POST['include_coordinators'];
	$overrideForProjectManagerExclude = null;
    
    $insertData['is_addressed'] = 0;
    $insertData['addressed_by_id'] = 0;
    
    if(isset($_POST['assignedTo']) && !empty($_POST['assignedTo']))
        $insertData['assigned_to'] = $_POST['assignedTo'];
    else
        $insertData['assigned_to'] = 0;

    if(isset($_POST['inResponseTo']) && !empty($_POST['inResponseTo']))
        $insertData['in_response_to'] = $_POST['inResponseTo'];
    else
        $insertData['in_response_to'] = 0;

	$insertData['rex_only'] = $_POST['rexOnly'];
    
    $insertData['has_been_responded_to'] = 0;

    if(isset($_POST['user_id']) && !empty($_POST['user_id'])) {
        $insertData['user_id'] = $_POST['user_id'];
    } else {
        $insertData['user_id'] = $_SESSION['Login']['UserID'];
    }

    $insertData['date_added'] = new Zend_Db_Expr('NOW()');
    
    $insertData['message_category_id'] = $_POST['message_category_id'];
    $msgTypeId = $_POST['message_category_id'];
    
    if(isset($_POST['cardId']) && $_POST['cardId'] != '')
    {
        $newMessageTypeId = $messagesTable->fetchMessageTypeIdFromName('Card Note');
        $categoryIdRow = $cardsTable->fetchCardByToppsIdAndSubsetPanel($_POST['cardId'], $insertData['message_category_id']);
        $newCategoryId = $categoryIdRow['id'];
        
        $insertData['message_type_id'] = $newMessageTypeId;
        $insertData['message_category_id'] = $newCategoryId;
        $insertData['message_sub_category_id'] = $msgTypeId;
        
        $insertData['link_card_id'] = $insertData['message_category_id'];
    }
    
    if($insertData['message_type_id'] == $messagesTable->fetchMessageTypeIdFromName('Scheduling'))
    {
        $scheduleDate = date("Y-m-d", strtotime($insertData['message_category_id']));
        
        mysql_query("INSERT INTO messaging_schedule_dates SET schedule_date='$scheduleDate'");
        $insertData['message_sub_category_id'] = mysql_insert_id();
        $insertData['message_category_id'] = '0';
    }
    else if($insertData['message_type_id'] == $messagesTable->fetchMessageTypeIdFromName('Files Sent'))
    {
        $insertData['message_sub_category_id'] = $insertData['message_category_id'];
        $insertData['message_category_id'] = '0';
    }
    else if($insertData['message_type_id'] == $messagesTable->fetchMessageTypeIdFromName('Request For Text')) {
        $is_request_for_text = true;
    }

    if($_POST['projectSelect'] != '0' && $_POST['projectSelect'] != 'undefined')
    {
        $insertData['link_project_id'] = $_POST['projectSelect'];
    }
    
    if($_POST['subsetSelect'] != '0' && $_POST['subsetSelect'] != 'undefined')
    {
        $insertData['link_subset_id'] = $_POST['subsetSelect'];
    }
    
    if($_POST['panelSelect'] != '0' && $_POST['panelSelect'] != 'undefined')
    {
        $insertData['link_subset_panel_id'] = $_POST['panelSelect'];
    }

    if(isset($_POST['auto_close'])
        && !empty($_POST['auto_close'])) {
        $insertData['is_addressed'] = 1;
        $insertData['addressed_by_id'] = $insertData['user_id'];
        $insertData['addressed_date'] = new Zend_Db_Expr('NOW()');
    }

    $insertId = $messagesTable->insert($insertData);

    if($is_request_for_text) {
        $insertData['message'] = str_replace('-REQUESTidHOLDER-', $insertId, $insertData['message']);
        $new_message_row = $messagesTable->fetchByIdZ($insertId);
        $new_message_row['message'] = $insertData['message'];
        $new_message_row->save();
    }

    if(isset($_POST['proof_group_milestone_id'])
        && !empty($_POST['proof_group_milestone_id'])
        && is_numeric($_POST['proof_group_milestone_id'])) {
        $pgmId = (int)$_POST['proof_group_milestone_id'];

        if ($pgmId) {
            mysql_query("UPDATE proofgroup_milestones SET message_id={$insertId} WHERE id={$pgmId}");
        }
    }
    
    $messageTypeNameStr = $messagesTable->getMessagingTypeNameFromId($insertData['message_type_id']);

	if(isset($insertData['link_subset_id']) && $insertData['link_subset_id'] != 0)
	{
		$projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $insertData['link_project_id']) . " - ";
		$projectCodeSubject .= $messagesTable->fastLookup('subsets', 'name', $insertData['link_subset_id']) . " - ";
	}
    else if(isset($insertData['link_project_id']) && $insertData['link_project_id'] != 0)
		$projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $insertData['link_project_id']) . " - ";
    else
		$projectCodeSubject = '';
	
	$mainEmailBody = '';
		
	if(isset($insertData['link_subset_id']) && $insertData['link_subset_id'] != '0')
		$mainEmailBody .= " Subset: " . $messagesTable->fastLookup('subsets', 'name', $insertData['link_subset_id']) . ""; 
	
	if($messageTypeNameStr != '')
		$mainEmailBody .= "<br /> Message Type: $messageTypeNameStr";
		
		
	$messageBody = MiscMessaging::cleanDisplayInput($insertData['message']);
	
	$sentByInfo = date("m/d/Y g:i A");
	$sentByInfo .= " - " . MiscMessaging::getSpecificUserInfo($insertData['user_id'], 'Full Name');
	
	$mainEmailBody .= "<br /><br/> {$sentByInfo} <br/> {$messageBody}<hr />";
        
    if($insertData['in_response_to'] != 0)
    {
        $insertDataResponse['has_been_responded_to'] = 1;
        $where = $messagesTable->getAdapter()->quoteInto('id = ?', $insertData['in_response_to']); 
        $messagesTable->update($insertDataResponse, $where); 
        $messageRespondingTo = $messagesTable->fetchById($insertData['in_response_to']);
		$mainEmailBodyOriginal = MiscMessaging::cleanDisplayInput($messageRespondingTo->message);
		
		$sentByInfo = date("m/d/Y g:i A", strtotime($messageRespondingTo->date_added));
		$sentByInfo .= " - " . MiscMessaging::getSpecificUserInfo($messageRespondingTo->user_id, 'Full Name');
		
		$userPrefs = new MessagingUserPreferences($messageRespondingTo->assigned_to);
		
		if($userPrefs->assigned_me_on_edit)
		{
			$sendMessage = new SendMessage($insertData['user_id'], $messageRespondingTo->assigned_to, "$projectCodeSubject Message Created {$insertData['subject']}", "A message you are currently assigned to has been updated. <br/> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertData['in_response_to']);
		}
		
		if($messageRespondingTo->assigned_to != $messageRespondingTo->user_id)
		{
			$sendMessage = new SendMessage($insertData['user_id'], $messageRespondingTo->user_id, "$projectCodeSubject Message Created {$insertData['subject']}", "A message you created has been updated.<br/> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertData['in_response_to']);
		}
		
		if(isset($messageRespondingTo->link_project_id) && $messageRespondingTo->link_project_id != 0)
		{
			$sendToUsers = MiscMessaging::sendMailForProjectManagers($messageRespondingTo->link_project_id, 'my_project_on_update');
			
			if(isset($messageRespondingTo->link_subset_id) && !empty($messageRespondingTo->link_subset_id) && $messageRespondingTo->link_subset_id != 0)
			{
				$sendToUsersSubs1 = MiscMessaging::sendMailForCategorySubscribers($messageRespondingTo->link_subset_id, 'subset');
				$sendToUsersSubs2 = MiscMessaging::sendMailForCategorySubscribers($messageRespondingTo->link_project_id, 'project');
				$sendToUsersSubs = array_merge($sendToUsersSubs1, $sendToUsersSubs2);
				$sendToUsersSubs = array_unique($sendToUsersSubs);
			}
			else
			{
				$sendToUsersSubs = MiscMessaging::sendMailForCategorySubscribers($messageRespondingTo->link_project_id, 'project');
			}
				
			if(count($sendToUsersSubs) > 0)
			{
				foreach($sendToUsersSubs as $sendUsersToKey => $sendToUsersVal)
				{
					if($sendToUsersVal == $messageRespondingTo->assigned_to || $sendToUsersVal == $messageRespondingTo->user_id)
						unset($sendToUsersSubs[$sendUsersToKey]);
				}
				
				$sendMessage = new SendMessage($insertData['user_id'], $sendToUsersSubs, "$projectCodeSubject Message Created {$insertData['subject']}", "You are currently subscribed to a project where a message has been updated. <br /> This is a reminder - action on your part is not necessary. You can edit your email preferences in the Card Factory. <br/> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertData['in_response_to']);
				
			}
			
			foreach($sendToUsers as $sendToKey => $sendToVal)
			{
				if($sendToVal == $messageRespondingTo->assigned_to || in_array($sendToVal, $sendToUsersSubs) || $sendToVal == $messageRespondingTo->user_id)
					unset($sendToUsers[$sendToKey]);
			}
			
			if($messageRespondingTo->include_coordinators == '1')
			{
				$sendMessage = new SendMessage($insertData['user_id'], $sendToUsers, "$projectCodeSubject Message Created {$insertData['subject']}", "You are currently listed as a manager for a project message that has been updated. <br /> This is a reminder - action on your part is not necessary. You can edit your email preferences in the Card Factory.<br/> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertData['in_response_to']);
		 	}
			else
			{
				$overrideForProjectManagerExclude = true;
			}
		}
		
		if(!isset($sendToUsers)) { $sendToUsers = Array(); }
		if(!isset($sendToUsersSubs)) { $sendToUsersSubs = Array(); }
		
		$res = mysql_query("SELECT recipient_id FROM message_user_relations WHERE message_id='{$insertData['in_response_to']}' AND is_hidden='0'");
		$sendMessageToRecipients = Array();
	    while($row = mysql_fetch_assoc($res))
	    {
			if(!in_array($row['recipient_id'], $sendToUsers)
				&& !in_array($row['recipient_id'], $sendToUsersSubs)
				&& $row['recipient_id'] != $messageRespondingTo->user_id
				&& $row['recipient_id'] != $messageRespondingTo->assigned_to)
			{
				$sendMessageToRecipients[] = $row['recipient_id'];
			}
	    }
	
		$sendMessage = new SendMessage($insertData['user_id'], $sendMessageToRecipients, "$projectCodeSubject Message Updated {$insertData['subject']}", "You are currently listed as a recipient to a message that has been updated. <br /> This is a reminder - action on your part is not necessary. You can edit your email preferences in the Card Factory. <br/> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertData['in_response_to']}\">Click here to view it.</a>", $insertData['in_response_to']);
    }
    else
    {
		$userPrefs = new MessagingUserPreferences($insertData['assigned_to']);
		
		if($userPrefs->assigned_me_on_create)
		{
        	$sendMessage = new SendMessage($insertData['user_id'], $insertData['assigned_to'], "$projectCodeSubject New Assignment: $messageTypeNameStr - {$insertData['subject']}", "You have been assigned a message in the Topps Card Factory. <br /> If you need to reassign the message please do so. <br /> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertId);
		}
		
		if(isset($insertData['link_project_id']) && $insertData['link_project_id'] != 0)
		{
			$sendToUsers = MiscMessaging::sendMailForProjectManagers($insertData['link_project_id'], 'my_project_on_create');
			
			foreach($sendToUsers as $sendToKey => $sendToVal)
			{
				if($sendToVal == $insertData['assigned_to'])
					unset($sendToUsers[$sendToKey]);
			}
			
			if($insertData['include_coordinators'] == '1')
			{
				
				$sendMessage = new SendMessage($insertData['user_id'], $sendToUsers, "$projectCodeSubject New Message: {$insertData['subject']}", "You are currently listed as a manager for a project message that has been created. <br /> This is a reminder - action on your part is not necessary. <br /> You can change your email preferences in the Card Factory.<br/> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertId);
			}
			else
			{
				$overrideForProjectManagerExclude = true;
			}
			
			if(isset($insertData['link_subset_id']) && $insertData['link_subset_id'] != 0)
			{
				$sendToUsersSubs1 = MiscMessaging::sendMailForCategorySubscribers($insertData['link_subset_id'], 'subset');
				$sendToUsersSubs2 = MiscMessaging::sendMailForCategorySubscribers($insertData['link_project_id'], 'project');
				$sendToUsersSubs = array_merge($sendToUsersSubs1, $sendToUsersSubs2);
				$sendToUsersSubs = array_unique($sendToUsersSubs);
			}
			else
			{
				$sendToUsersSubs = MiscMessaging::sendMailForCategorySubscribers($insertData['link_project_id'], 'project');
			}
				
			if(count($sendToUsersSubs) > 0)
			{
				foreach($sendToUsersSubs as $sendUsersToKey => $sendToUsersVal)
				{
					if($sendToUsersVal == $insertData['assigned_to'] || in_array($sendToUsersVal, $sendToUsers))
					{
						unset($sendToUsersSubs[$sendUsersToKey]);
					}	
				}
				
				$sendMessage = new SendMessage($insertData['user_id'], $sendToUsersSubs, "$projectCodeSubject New Message: {$insertData['subject']}", "A message has been added to a project you are currently subscribed to. <br /> This is a reminder - action on your part is not necessary. <br /> You can change your email preferences in the Card Factory.<br/> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertId);
			}
		}
    }
     
    $recipientArr = explode('__glue__', $_POST['recipients']);    
    
        foreach($recipientArr as $recipientId)
        {
            if(!empty($recipientId) && is_numeric($recipientId))
            {
				if(isset($insertData['in_response_to']) && $insertData['in_response_to'] != 0 && $insertData['in_response_to'] != '')
				{
					// if user is already a recipient then don't add them again or send them emails
					$resCheckUser = mysql_query("SELECT recipient_id FROM message_user_relations 
												 WHERE recipient_id='{$recipientId}' AND message_id='{$insertData['in_response_to']}' 
												 LIMIT 1");
												
					if(mysql_num_rows($resCheckUser) > 0)
					{
						continue;
					}
					
					mysql_query("INSERT INTO message_user_relations SET date_added=NOW(), recipient_id='$recipientId', message_id='{$insertData['in_response_to']}'");
				}
				else
                {
					// if user is already a recipient then don't add them again or send them emails
					$resCheckUser = mysql_query("SELECT recipient_id FROM message_user_relations 
												 WHERE recipient_id='{$recipientId}' AND message_id='{$insertId}' 
												 LIMIT 1");
												
					if(mysql_num_rows($resCheckUser) > 0)
					{
						continue;
					}
					
					mysql_query("INSERT INTO message_user_relations SET date_added=NOW(), recipient_id='$recipientId', message_id='{$insertId}'");
				}	
                
                if($recipientId != $insertData['assigned_to'])
				{
					$userPrefs = new MessagingUserPreferences($recipientId);

					if($userPrefs->my_subscriptions_on_create)
					{
                        if(!isset($sendToUsers)) { $sendToUsers = Array(); }
		                if(!isset($sendToUsersSubs)) { $sendToUsersSubs = Array(); }
						if(!in_array($recipientId, $sendToUsers) && !in_array($recipientId, $sendToUsersSubs))
						{
							if(isset($insertData['in_response_to']) && $insertData['in_response_to'] != 0 && $insertData['in_response_to'] != '')
			                {
								$sendMessage = new SendMessage($insertData['user_id'], $recipientId, "$projectCodeSubject New Message: {$insertData['subject']}", "You have been listed as a message recipient in the Topps Card Factory. <br /> This is a reminder - action on your part is not necessary. <br /> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertData['in_response_to']}\">Click here to view it.</a>", $insertData['in_response_to']);
							}
							else
							{
								$sendMessage = new SendMessage($insertData['user_id'], $recipientId, "$projectCodeSubject New Message: {$insertData['subject']}", "You have been listed as a message recipient in the Topps Card Factory. <br /> This is a reminder - action on your part is not necessary. <br /> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$insertId}\">Click here to view it.</a>", $insertId);
							}
						}
					}
				}
            }
        }
		
		if(isset($_POST['attachments']))
		{
			$attachmentsArr = explode('__glue__', $_POST['attachments']);    

	        foreach($attachmentsArr as $attachmentName)
	        {
	            if(!empty($attachmentName))
	            {
	                mysql_query("INSERT INTO message_attachments SET date_added=NOW(), attachment='{$attachmentName}', message_id='{$insertId}', user_id='{$insertData['user_id']}'");
	            }         
	        }
		}
		
		
	    if(isset($_SESSION['Login']) && (!isset($insertData['in_response_to']) || $insertData['in_response_to'] == 0 || $insertData['in_response_to'] == ''))
		{
			$resCheckUser = mysql_query("SELECT recipient_id FROM message_user_relations 
										 WHERE recipient_id='{$_SESSION['Login']['UserID']}' AND message_id='{$insertId}' 
										 LIMIT 1");
										
			if(mysql_num_rows($resCheckUser) == 0)
			{
				mysql_query("INSERT INTO message_user_relations SET date_added=NOW(), recipient_id='{$_SESSION['Login']['UserID']}', message_id='{$insertId}'");
			}
		}
		
    //echo mysql_error();            
    echo $insertId;
?>