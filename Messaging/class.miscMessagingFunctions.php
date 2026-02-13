<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Messages.php');
require_once('../includes/class.Projects.php');
require_once('../Messaging/class.sendMessage.php');
require_once('../includes/class.Login.php');
require_once('class.userPreferences.php');

@session_start();

    class MiscMessaging
    {
        public static function changeStatus($changeTo, $messageId, $closingNote = null, $closed_by_user_id = null)
        {
			$emailsSentAlready = Array();
            $closed_by_user_id = ($closed_by_user_id) ? $closed_by_user_id : $_SESSION['Login']['UserID'];

            mysql_query("UPDATE messages
						 SET is_addressed='{$changeTo}', addressed_by_id='{$closed_by_user_id}', addressed_date=NOW()
						 WHERE id='{$messageId}' OR in_response_to='{$messageId}'");

            $messagesTable = new Messages();
                $message = $messagesTable->fetchById($messageId);

            $sendMessageTo = Array();

            $userPrefs = new MessagingUserPreferences($message->assigned_to);
            if($userPrefs->assigned_me_on_close)
                $sendMessageTo[] = $message->assigned_to;

            $sendMessageTo[] = $message->user_id;

            $res = mysql_query("SELECT recipient_id FROM message_user_relations WHERE message_id='{$messageId}' AND is_hidden='0'");

            while($row = mysql_fetch_assoc($res))
            {
                if($closed_by_user_id != $row['recipient_id'])
                {
                    $userPrefs = new MessagingUserPreferences($row['recipient_id']);
                    if($userPrefs->my_subscriptions_on_close && !in_array($row['recipient_id'], $sendMessageTo))
                        $sendMessageTo[] = $row['recipient_id'];
                }
            }

            if($message->link_subset_id != 0)
            {
                $projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . " - ";
                $projectCodeSubject .= $messagesTable->fastLookup('subsets', 'name', $message->link_subset_id) . " - ";
            }
            else if($message->link_project_id != 0)
                $projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . " - ";
            else
                $projectCodeSubject = '';

            if($changeTo == 0)
            {
                $statusStr = "Opened";
            }
            else
            {
                $statusStr = "Closed";
            }

            if(!empty($closingNote))
            {
                $closingNote = mysql_real_escape_string($closingNote);
                mysql_query("INSERT INTO messages SET subject='Message {$statusStr} Change Note', message='{$closingNote}', is_addressed='1', in_response_to='{$messageId}',
                                  has_been_responded_to='0', date_added=NOW(), user_id='{$closed_by_user_id}', message_type_id='{$message->message_type_id}',
                                  message_category_id='{$message->message_category_id}', message_sub_category_id='{$message->message_sub_category_id}',
                                  addressed_by_id='{$closed_by_user_id}', addressed_date=NOW(), assigned_to='0'");
            }

            $mainEmailBody = '';

            if($message->link_project_id != '0')
                $mainEmailBody .= " Project: " . $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . "";

            if($message->link_subset_id != '0')
                $mainEmailBody .= " Subset: " . $messagesTable->fastLookup('subsets', 'name', $message->link_subset_id) . "";

            $messageBody = self::cleanDisplayInput($message->message);
            $sentByInfo = date("m/d/Y g:i A", strtotime($message->date_added));
            $sentByInfo .= " - " . self::getSpecificUserInfo($message->user_id, 'Full Name');

            $mainEmailBody .= "<br /> {$sentByInfo} <br/> {$messageBody}<hr />";

            $latestSentByInfo = '';
            $latestMessageBody = self::getLatestMessageResponse($message->id);
            $messageResponse = self::getLatestMessageResponse($message->id, true);
            $latestSentByInfo .= "" . date("m/d/Y g:i A", strtotime($messageResponse->date_added));
            $latestSentByInfo .= " - " . self::getSpecificUserInfo($messageResponse->user_id, 'Full Name');

            if(count($sendMessageTo) > 0)
            {
                $sendMessage = new SendMessage($closed_by_user_id, $sendMessageTo,
                    "$projectCodeSubject {$statusStr} Message: {$message->subject}",
                    "A message you are currently subscribed to has had its status updated to {$statusStr}. <br /> This is a reminder - action on your part is not necessary. <br /> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$message->id}\">Click here to view and/or alter it.</a>", $message->id);
            }

            if(isset($message->link_project_id) && $message->link_project_id != 0)
            {
                $sendToUsers = MiscMessaging::sendMailForProjectManagers($message->link_project_id, 'my_project_on_close');

                foreach($sendToUsers as $sendToKey => $sendToVal)
                {
                    if(is_array($sendMessageTo) && in_array($sendToVal, $sendMessageTo))
                        unset($sendToUsers[$sendToKey]);
                }

                if(isset($message->link_subset_id) && $message->link_subset_id != 0)
                {
                    $sendToUsersSubs1 = MiscMessaging::sendMailForCategorySubscribers($message->link_subset_id, 'subset');
                    $sendToUsersSubs2 = MiscMessaging::sendMailForCategorySubscribers($message->link_project_id, 'project');
                    $sendToUsersSubs = array_merge($sendToUsersSubs1, $sendToUsersSubs2);
                    $sendToUsersSubs = array_unique($sendToUsersSubs);
                }
                else
                {
                    $sendToUsersSubs = MiscMessaging::sendMailForCategorySubscribers($message->link_project_id, 'project');
                }

                if(count($sendToUsersSubs) > 0)
                {
                    foreach($sendToUsersSubs as $sendUsersToKey => $sendToUsersVal)
                    {
                        if($sendToUsersVal == $message->assigned_to
                            || $sendToUsersVal == $message->user_id
                            || (is_array($sendToUsers) && in_array($sendToUsersVal, $sendToUsers)))
                            unset($sendToUsersSubs[$sendUsersToKey]);
                    }
                }
            }
        }

	public static function getLatestMessageResponse($messageId, $getId = false)
	{
		$messagesTable = new Messages();
		$message = $messagesTable->hasReply($messageId);

		if($getId)
			return $message;

		if($message)
			return self::cleanDisplayInput($message->message);
		else
			return 'None found.';
	}

	public static function getLatestMessages($showAllMessages)
	{
		$messagesTable = new Messages();
		$subsetsTable = new Subsets();
		$usersTable = new Users();
		$projectsTable = new Projects();
		@session_start();
		$messagesArr = Array();
		$i = 0;
		$currentUserRow = $usersTable->fetchById($_SESSION['Login']['UserID']);

		if($showAllMessages == '1')
			$projects = $projectsTable->fetchAll();
		else
			$projects = $projectsTable->fetchActive("code ASC");

		foreach($projects as $project)
		{
			$messages = $messagesTable->fetchLatestForProjectList($project['id'], '5');

			while($message = mysql_fetch_assoc($messages))
			{
				if($message['rex_only'] == 1 && strpos($currentUserRow->company, 'Rex') === false)
				{
					continue;
				}

				if($message['link_subset_id'] != '0')
				{
					$subset = $subsetsTable->fetchById($message['link_subset_id']);
					$subsetName = $subset->name;
				}
				else
				{
					$subsetName = '';
				}

				$messagesArr[$project['id']][$i]['id'] = $message['id'];

				if(strlen($message['subject']) >= 46)
					$messagesArr[$project['id']][$i]['subject'] = substr($message['subject'], 0, 46) . "...";
				else
						$messagesArr[$project['id']][$i]['subject'] = $message['subject'];

				$unameArr = explode(" ", self::getSpecificUserInfo($message['user_id'], 'Full Name'));
				$firstName = $unameArr[0];
				$lastName = $unameArr[1];
				$fname = $firstName[0] . ". " . $lastName;

				$messagesArr[$project['id']][$i]['user_name'] = $fname;
				$messagesArr[$project['id']][$i]['date_added'] = date("m/d/Y g:i A", strtotime($message['date_added']));
				$messagesArr[$project['id']][$i]['subset_name'] = $subsetName;
				$i++;
			}
			$i = 0;
		}

		echo json_encode($messagesArr);
		return;
	}

        public static function changeAssignment($changeTo, $messageId)
        {
            mysql_query("UPDATE messages SET assigned_to='{$changeTo}', followup='0000-00-00 00:00:00' WHERE id='{$messageId}'");
            mysql_query("INSERT INTO message_logs SET date_changed=NOW(), subject='assignment', changed_by_user='{$_SESSION['Login']['UserID']}', change_to='{$changeTo}'");

            $usersTable = new Users();
            $user = $usersTable->fetchById($changeTo);
            $newAssignedToName = $user['first_name'] . ' ' . $user['last_name'];

            $messagesTable = new Messages();
            $message = $messagesTable->fetchById($messageId);


            $messageTypeNameStr = $messagesTable->getMessagingTypeNameFromId($message->message_type_id);

		if($message->link_subset_id != 0)
		{
			$projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . " - ";
			$projectCodeSubject .= $messagesTable->fastLookup('subsets', 'name', $message->link_subset_id) . " - ";
		}
	    else if($message->link_project_id != 0)
			$projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . " - ";
	    else
			$projectCodeSubject = '';

		$mainEmailBody = '';

		if($message->link_subset_id != '0')
			$mainEmailBody .= " Project: " . $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . "";

		if($message->link_subset_id != '0')
			$mainEmailBody .= " Subset: " . $messagesTable->fastLookup('subsets', 'name', $message->link_subset_id) . "";

		$messageBody = self::cleanDisplayInput($message->message);
		$sentByInfo = date("m/d/Y g:i A", strtotime($message->date_added));
		$sentByInfo .= " - " . self::getSpecificUserInfo($message->user_id, 'Full Name');

		$mainEmailBody .= "<br /><br /> {$sentByInfo} <br/> {$messageBody}<hr />";

		$latestMessageBody = self::getLatestMessageResponse($message->id);
		$latestSentByInfo = '';
		$messageResponse = self::getLatestMessageResponse($message->id, true);
		$latestSentByInfo .= "" . date("m/d/Y g:i A", strtotime($messageResponse->date_added));
		$latestSentByInfo .= " - " . self::getSpecificUserInfo($messageResponse->user_id, 'Full Name');

			$userPrefs = new MessagingUserPreferences($changeTo);
			if($userPrefs->assigned_me_on_reassignment_me)
			{
            	$sendMessage = new SendMessage($_SESSION['Login']['UserID'], $changeTo, "$projectCodeSubject New Assignment {$messageTypeNameStr}: {$message->subject}", "You have been assigned a message in the Topps Card Factory. <br /> If you need to reassign the message please do so. <br />  <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$messageId}\">Click here to view it.</a>", $messageId);
			}

		mysql_query("INSERT INTO messages SET date_added=NOW(), subject='Assignment Changed', user_id='{$_SESSION['Login']['UserID']}', message='Assignment changed to {$newAssignedToName}', is_addressed='0', in_response_to='$messageId', has_been_responded_to='0', assigned_to='0', addressed_by_id='0', message_type_id='{$message->message_type_id}', message_category_id='{$message->message_category_id}'");

        }

		public static function sendEmailReminder($messageId)
        {
            $res = mysql_query("SELECT assigned_to FROM messages WHERE id='$messageId'");
            $obj = mysql_fetch_object($res);
            $assignedToId = $obj->assigned_to;
			$requestorId = $_SESSION['Login']['UserID'];
			$requestorFullName = self::getSpecificUserInfo($requestorId, 'Full Name');

			$messageTable = new Messages();
			$message = $messageTable->fetchById($messageId);
			$mainEmailBody = self::cleanDisplayInput($message->message);
			$assignedToFullName = self::getSpecificUserInfo($assignedToId, 'Full Name');

			$sendMessage = new SendMessage($requestorId, $assignedToId, "Message Update Request: {$message->subject}", "Your response for this message is being requested by: {$requestorFullName}. <br />  <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$messageId}\">Click here to view it.</a>", $messageId);

			mysql_query("INSERT INTO messages SET subject='Reminder sent to {$assignedToFullName}', message='Reminder sent to {$assignedToFullName}.', is_addressed='0',
							  in_response_to='{$messageId}',
						      has_been_responded_to='0', date_added=NOW(), user_id='{$_SESSION['Login']['UserID']}', message_type_id='{$message->message_type_id}',
						      message_category_id='{$message->message_category_id}', message_sub_category_id='{$message->message_sub_category_id}',
						      addressed_by_id='0', addressed_date=NOW(), assigned_to='0'");

            echo $obj->nag_set_by;
        }

        public static function getMessagingTypes()
        {
            return mysql_query("SELECT * FROM message_types");
        }

        public static function getMessagingTypeNameFromId($id)
        {
            $res = mysql_query("SELECT name FROM message_types WHERE id='$id'");
            $obj = mysql_fetch_object($res);

            return $obj->name;
        }

        public static function getNagSetBy($id)
        {
            $res = mysql_query("SELECT nag_set_by FROM message_types WHERE id='$id'");
            $obj = mysql_fetch_object($res);

            echo $obj->nag_set_by;
        }

        public static function checkCardId($cardId, $subsetPanelId)
        {
            $res = mysql_query("SELECT subset_id FROM subset_panels WHERE id='$subsetPanelId'");
            $obj = mysql_fetch_object($res);
            $subsetId = $obj->subset_id;

            $projectId = self::getProjectIdBySubsetId($subsetId);

            $cardsTable = new Cards();
            $card = $cardsTable->fetchByToppsCardId($projectId, $cardId);

            if($card)
                echo 'exists';
            else
                echo 'doesntexist';
        }

        public static function getProjectIdBySubsetId($subsetId)
        {
            $res = mysql_query("SELECT
                                    projects.id
                               FROM
                                    subsets
                               INNER JOIN
                                    components ON subsets.component_id = components.id
                               INNER JOIN
                                    projects ON components.project_id = projects.id
                               WHERE
                                    subsets.id='{$subsetId}'
                               LIMIT 1");

            $obj = mysql_fetch_object($res);
            return $obj->id;
        }

        public static function checkIfUserHasMessages()
        {
            $res = mysql_query("SELECT messages.id
                               FROM messages
                               WHERE messages.assigned_to='{$_SESSION['Login']['UserID']}'
                                 AND messages.is_addressed=0
								 AND messages.in_response_to=0
								 AND messages.followup='0000-00-00 00:00:00'
                               LIMIT 1");

            if(mysql_num_rows($res) > 0)
                echo 'hasMessages';
			else
				echo 'none';
        }

        public static function hideMessage($messageId)
        {
            $currentUID = $_SESSION['Login']['UserID'];

            $res = mysql_query("SELECT assigned_to FROM messages WHERE id='$messageId'");
            $obj = mysql_fetch_object($res);
            $assignedTo = $obj->assigned_to;

            if($currentUID == $assignedTo)
            {
                echo 'currentlyAssigned';
                return false;
            }

            //mysql_query("UPDATE message_user_relations SET is_hidden='1' WHERE message_id='{$messageId}' AND recipient_id='{$currentUID}'");

            mysql_query("DELETE FROM message_user_relations WHERE message_id='{$messageId}' AND recipient_id='{$currentUID}'");
        }

        public static function subscribeToMessage($messageId)
        {
            $currentUID = $_SESSION['Login']['UserID'];
            $res = mysql_query("SELECT id FROM message_user_relations WHERE recipient_id='{$currentUID}' AND message_id='{$messageId}'");

            if(mysql_num_rows($res) > 0)
                return false;

            mysql_query("INSERT INTO message_user_relations SET date_added=NOW(), recipient_id='{$currentUID}', message_id='{$messageId}'");
        }

        public static function getActiveProjects()
        {
            $projectsTable = new Projects();
            $projects = $projectsTable->fetchActive('code ASC');

            $i = 0;

            foreach($projects as $project)
            {
                $projs[$i]['id'] = $project->id;
                $projs[$i]['code'] = $project->code;

                $i++;
            }

            echo json_encode($projs);
        }

        public static function getFilesSentTypes()
        {
            $fileTypes = mysql_query("SELECT
                                        message_types_files_sent.id,
                                        message_types_files_sent.name
                                      FROM
                                        message_types_files_sent");

            $fileType = Array();
            $i = 0;

            while($type = mysql_fetch_assoc($fileTypes))
            {
                $fileType[$i]['id'] = $type['id'];
                $fileType[$i]['name'] = $type['name'];

                $i++;
            }

            echo json_encode($fileType);
        }

	public static function cleanDisplayInput($input)
	{
	    $input = str_replace(array('\n', "\'", '\"', chr(145), chr(146), chr(147), chr(148), chr(151)),
						    array("<br/>", "'", '"', "'", "'", '"', '"', '-'),
						    $input);

	    return $input;
	}

	public static function editMessage($messageId, $newMessage, $newSubject, $projectId, $subsetId)
    {
	    $newMessage = mysql_real_escape_string(strip_tags($newMessage, '<p><b><em><a><br /><br><u>'));
            mysql_query("UPDATE messages SET message='{$newMessage}', subject='{$newSubject}', link_project_id='{$projectId}', link_subset_id='{$subsetId}' WHERE id='$messageId'");
	    //echo mysql_error();
    }

	public function getSpecificUserInfo($id, $specificInfoColumn)
    {
        $res = mysql_query("SELECT * FROM users WHERE id='$id'");
        $obj = mysql_fetch_object($res);

        if(is_object($obj))
        {
            if($specificInfoColumn == 'Full Name')
            {
                return $obj->first_name . " " . $obj->last_name;
            }
            else
            {
                return $obj->$specificInfoColumn;
            }
        }
        else
        {
            return "";
        }
    }

	public static function getCoordinatorsArray($projectId, $getSubscribers = null)
	{
		$projectsTable = new Projects();
        $project = $projectsTable->fetchById($projectId);
        $projectManagersArray = Array();

		$projectManagersArray['production_coordinator_rex']['id'] = $project->production_coordinator;
		$projectManagersArray['production_coordinator_rex']['email'] = self::getSpecificUserInfo($project->production_coordinator, 'email');
		$projectManagersArray['production_coordinator_rex']['fullName'] = self::getSpecificUserInfo($project->production_coordinator, 'Full Name');

		$projectManagersArray['production_coordinator_topps']['id'] = $project->production_coordinator_topps;
		$projectManagersArray['production_coordinator_topps']['email'] = self::getSpecificUserInfo($project->production_coordinator_topps, 'email');
		$projectManagersArray['production_coordinator_topps']['fullName'] = self::getSpecificUserInfo($project->production_coordinator_topps, 'Full Name');

		$projectManagersArray['assistant_brand_manager']['id'] = $project->assistant_brand_manager;
		$projectManagersArray['assistant_brand_manager']['email'] = self::getSpecificUserInfo($project->assistant_brand_manager, 'email');
		$projectManagersArray['assistant_brand_manager']['fullName'] = self::getSpecificUserInfo($project->assistant_brand_manager, 'Full Name');

		$projectManagersArray['art_director']['id'] = $project->art_director;
		$projectManagersArray['art_director']['email'] = self::getSpecificUserInfo($project->art_director, 'email');
		$projectManagersArray['art_director']['fullName'] = self::getSpecificUserInfo($project->art_director, 'Full Name');

		$projectManagersArray['lead_designer']['id'] = $project->lead_designer;
		$projectManagersArray['lead_designer']['email'] = self::getSpecificUserInfo($project->lead_designer, 'email');
		$projectManagersArray['lead_designer']['fullName'] = self::getSpecificUserInfo($project->lead_designer, 'Full Name');

		$projectManagersArray['subject_list_editor']['id'] = $project->subject_list_editor;
		$projectManagersArray['subject_list_editor']['email'] = self::getSpecificUserInfo($project->subject_list_editor, 'email');
		$projectManagersArray['subject_list_editor']['fullName'] = self::getSpecificUserInfo($project->subject_list_editor, 'Full Name');

        $projectManagersArray['code'] = $project->code;
        $projectManagersArray['id'] = $project->id;
		$projectManagersArray['subscribers'] = Array();

		if($getSubscribers)
		{
			$res = mysql_query("SELECT DISTINCT users.id, CONCAT(users.first_name, ' ', users.last_name) as full_name, users.email
								FROM message_user_category_subscriptions
								INNER JOIN users ON message_user_category_subscriptions.user_id = users.id
								WHERE message_user_category_subscriptions.category_id='{$projectId}'
								   AND message_user_category_subscriptions.category_type='project'");
			$i = 0;
			while($row = mysql_fetch_assoc($res))
			{
				$projectManagersArray['subscribers'][$i]['id'] = $row['id'];
				$projectManagersArray['subscribers'][$i]['email'] = $row['email'];
				$projectManagersArray['subscribers'][$i]['fullName'] = $row['full_name'];
				$i++;
			}
		}
		return $projectManagersArray;
	}

	public static function getMessageAttachments($messageId)
	{
		$attachments = Array();
		$res = mysql_query("SELECT * FROM message_attachments WHERE message_id='{$messageId}'");
		$i = 0;

		while($row = mysql_fetch_assoc($res))
		{
			$attachments[$i]['attachment'] = $row['attachment'];
			$attachments[$i]['date'] = date('m/d/Y g:i A', strtotime($row['date_added']));

			$i++;
		}

		return $attachments;
	}

	public static function sendMailForProjectManagers($projectId, $actionType)
	{
		$res = mysql_query("SELECT production_coordinator, production_coordinator_topps, assistant_brand_manager, art_director, lead_designer, subject_list_editor
							FROM projects WHERE id='$projectId'");
		$row = mysql_fetch_assoc($res);
		$sendTo = Array();

		foreach($row as $managerKey => $managerVal)
		{
			$userPrefs = new MessagingUserPreferences($managerVal);

			if($userPrefs->$actionType)
			{
				$sendTo[] = $managerVal;
			}
		}

		return $sendTo;
	}

	public static function getProjectSubscribers($projectId)
	{
		return self::sendMailForCategorySubscribers($projectId, 'project');
	}

	public static function sendMailForCategorySubscribers($category_id, $category_type)
	{
		$res = mysql_query("SELECT DISTINCT user_id FROM message_user_category_subscriptions WHERE category_id='{$category_id}' AND category_type='{$category_type}'");
		$sendTo = Array();

		while($row = mysql_fetch_assoc($res))
		{
			$sendTo[] = $row['user_id'];
		}

		return $sendTo;
	}

	public static function checkIfUserSubscribed($id, $type)
	{
		$currentUID = $_SESSION['Login']['UserID'];
		$res = mysql_query("SELECT * FROM message_user_category_subscriptions WHERE user_id='$currentUID' AND category_id='{$id}' AND category_type='{$type}'");

		if(mysql_num_rows($res) > 0)
			return true;
		else
			return false;
	}

	public static function getProjectsUserSubscribed($currentUID)
	{
		$projectsSubbedTo = Array();
		$res = mysql_query("SELECT
								message_user_category_subscriptions.category_id
							FROM
								message_user_category_subscriptions
							WHERE
								user_id='$currentUID'
							   AND category_type='project'");

		while($row = mysql_fetch_assoc($res))
		{
			$projectsSubbedTo[] = $row['category_id'];
		}
		return $projectsSubbedTo;
	}

	public static function addUserAsCC($userId, $messageId)
	{
		mysql_query("INSERT INTO message_user_relations SET recipient_id='{$userId}', message_id='{$messageId}'");
		$res = mysql_query("SELECT CONCAT(first_name, ' ', last_name) AS name FROM users WHERE id='{$userId}'");
		$row = mysql_fetch_assoc($res);
		echo $row['name'];
	}

	public static function subscribeToCategory($sub_or_unsub, $category_type, $category_id)
	{
		$currentUID = $_SESSION['Login']['UserID'];

		if($sub_or_unsub == 'subscribe')
			$res = mysql_query("INSERT INTO message_user_category_subscriptions SET user_id='$currentUID', category_id='{$category_id}', category_type='{$category_type}'");
		else
			mysql_query("DELETE FROM message_user_category_subscriptions WHERE user_id='$currentUID' AND category_id='{$category_id}' AND category_type='{$category_type}'");

	}

	public static function getSystemMessages($projectId)
	{
		$systemMessages = Array();
		$projectsTable = new Projects();
		$projectRow = $projectsTable->fetchById($projectId);

		$getSubjectListUpdatesRes = mysql_query("SELECT file_name, notes, updated, user_id FROM subject_lists
												 WHERE project_id='{$projectId}' AND updated BETWEEN DATE_SUB(NOW(), INTERVAL 1 DAY) AND NOW()
												 ORDER BY updated");
		$i = 0;

		while($getSubListRow = mysql_fetch_assoc($getSubjectListUpdatesRes))
		{
			$systemMessages[$i]["type"] = "Subject List Update";
			$systemMessages[$i]["date"] = date("m-d-Y", strtotime($getSubListRow['updated']));

			if($getSubListRow['user_id'] != "")
			{
				$uploadedBy = "by " . self::getSpecificUserInfo($getSubListRow['user_id'], 'Full Name');
			}
			else
			{
				$uploadedBy = "";
			}

			$systemMessages[$i]["info"] = "New subject list {$getSubListRow['file_name']} uploaded {$uploadedBy} to the Card Factory. <br/><a class='subListLink' href='http://toppscardfactory.rex3.com/Excel_V2/recentUploads.php#{$projectId}'>Click here to see updates</a>";

			if($getSubListRow['notes'] != "")
				$systemMessages[$i]["info"] .= "<br />Attached note: " . $getSubListRow['notes'] . " ";

			$i++;
		}

		$getSubsetUpdatesRes = mysql_query("SELECT
												subsets.name, subsets.dt_updated
											FROM
												subsets
											INNER JOIN
												components ON subsets.component_id = components.id
											WHERE
												components.project_id='{$projectId}' AND subsets.dt_updated BETWEEN DATE_SUB(NOW(), INTERVAL 1 DAY) AND NOW()
											ORDER BY
												subsets.dt_updated");

		while($getSubsetRow = mysql_fetch_assoc($getSubsetUpdatesRes))
		{
			$systemMessages[$i]["type"] = "Subset Information Update";
			$systemMessages[$i]["date"] = date("m-d-Y", strtotime($getSubsetRow['dt_updated']));
			$systemMessages[$i]["info"] = "New Subset: " . $getSubsetRow['name'] . " ";

			$i++;
		}

		/*$getCardUpdatesRes = mysql_query("SELECT
												COUNT(proof_set_pages.id) AS total_published
											FROM
												proof_set_pages
											WHERE
												proof_set_pages.project_code='{$projectRow['code']}' AND proof_set_pages.dt_updated BETWEEN DATE_SUB(NOW(), INTERVAL 1 DAY) AND NOW()");*/

		$getCardUpdatesRes = mysql_query("SELECT COUNT(DISTINCT proof_set_pages.topps_card_id) AS total_published
			  							  FROM proof_set_pages
										  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
									      WHERE proof_set_pages.project_code='{$projectRow['code']}'
										  AND date(proof_sets.date_published)=date(date_sub(now(),interval 1 day))");

		while($getCardRow = mysql_fetch_assoc($getCardUpdatesRes))
		{
			$systemMessages[$i]["type"] = "Recent Cards Published";
			$systemMessages[$i]["date"] = date("m-d-Y", strtotime("-1 day"));
			$systemMessages[$i]["info"] = "Total Published Yesterday: " . $getCardRow['total_published'] . " ";

			$i++;
		}

		$getCardUpdatesRes = null;
		$getCardRow = null;
		/*$getCardUpdatesRes = mysql_query("SELECT
												COUNT(proof_set_pages.id) AS total_approved
											FROM
												proof_set_pages
											WHERE
												proof_set_pages.project_code='{$projectRow['code']}'
												AND proof_set_pages.status='A'
												AND proof_set_pages.dt_updated BETWEEN DATE_SUB(NOW(), INTERVAL 1 DAY) AND NOW()");*/

		$getCardUpdatesRes = mysql_query("SELECT COUNT(DISTINCT proof_set_pages.topps_card_id) AS total_approved
										  FROM proof_set_pages
										  WHERE proof_set_pages.project_code='{$projectRow['code']}'
											AND proof_set_pages.status='A'
											AND date(proof_set_pages.dt_updated)=date(date_sub(now(),interval 1 day))");

		while($getCardRow = mysql_fetch_assoc($getCardUpdatesRes))
		{
			$systemMessages[$i]["type"] = "Recent Cards Approved";
			$systemMessages[$i]["date"] = date("m-d-Y", strtotime("-1 day"));
			$systemMessages[$i]["info"] = "Total Approved Yesterday: " . $getCardRow['total_approved'] . " ";

			$i++;
		}

		return $systemMessages;
	}

	public static function saveExpandedProject($isProjOpen, $projectCode)
	{
		$res = mysql_query("SELECT overview_project_expanded FROM message_preferences WHERE user_id='{$_SESSION['Login']['UserID']}'");

		if(mysql_num_rows($res) > 0)
		{
			$row = mysql_fetch_assoc($res);
			$expandedCodesArr = explode(",", $row["overview_project_expanded"]);
		}
		else
		{
			$expandedCodesArr = Array();
		}

		if($isProjOpen == "1")
		{
			$expandedCodesArr[] = $projectCode;
		}
		else
		{
			if(in_array($projectCode, $expandedCodesArr))
			{
				$keyOfProject = array_search($projectCode, $expandedCodesArr);
				unset($expandedCodesArr[$keyOfProject]);
			}
		}

		$expandedCodesArr = array_unique($expandedCodesArr);
		$expandedCodesStr = implode(",", $expandedCodesArr);
		$expandedCodesStr .= ",";
		mysql_query("UPDATE message_preferences SET overview_project_expanded='{$expandedCodesStr}' WHERE user_id='{$_SESSION['Login']['UserID']}'");
		//echo "$isProjOpen - $projectCode";
	}

    public static function unsubscribe_from_message($message_id, $user_id) {
        mysql_query("DELETE FROM message_user_relations WHERE message_id='{$message_id}' AND recipient_id='{$user_id}'");
        if(mysql_affected_rows() == 0) {
            echo 'user_subscribed_self';
        }
    }

    public static function add_followup_date($messageId, $followup_date) {
        $messagesTable = new Messages();
        $message = $messagesTable->fetchById($messageId);
        $assigned_name = Login::getSpecificUserInfo($message->assigned_to, 'Full Name');

        $ar = explode('-', $followup_date);
        $new_m = $ar[0];
        $new_d = $ar[1];
        $ar[1] = $new_m;
        $ar[0] = $new_d;
        $followup_date = implode('-', $ar);
        $followup_date_ = date('m-d-Y g:i A', strtotime($followup_date));
        $followup_date = date('Y-m-d H:i:00', strtotime($followup_date));

        mysql_query("UPDATE messages SET followup='{$followup_date}' WHERE id={$messageId}");
        mysql_query("INSERT INTO message_logs SET date_changed=NOW(), subject='followup set', changed_by_user='{$_SESSION['Login']['UserID']}', change_to='{$followup_date}'");
		mysql_query("INSERT INTO messages SET date_added=NOW(), subject='Followup', user_id='{$_SESSION['Login']['UserID']}', message='{$assigned_name} asks that you check back on {$followup_date_}.', is_addressed='0', in_response_to='$messageId', has_been_responded_to='0', assigned_to='0', addressed_by_id='0', message_type_id='{$message->message_type_id}', message_category_id='{$message->message_category_id}'");


	    $sendMessageTo = Array();
		$sendMessageTo[] = $message->user_id;

		if($message->link_subset_id != 0) {
			$projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . " - ";
			$projectCodeSubject .= $messagesTable->fastLookup('subsets', 'name', $message->link_subset_id) . " - ";
		}
	    else if($message->link_project_id != 0)
			$projectCodeSubject = $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . " - ";
	    else
			$projectCodeSubject = '';

        $sendMessage = new SendMessage($_SESSION['Login']['UserID'], $sendMessageTo, "$projectCodeSubject Check-back added to: {$message->subject}", "{$assigned_name} asks that you check back on {$followup_date_}. <br/> <br /> <a href=\"http://toppscardfactory.rex3.com/Messaging/message.php?messageId={$message->id}\">Click here to view and/or alter your message.</a>", $message->id);

    }

    }

    if(isset($_REQUEST['changeStatus']))
    {
		if(isset($_REQUEST['closingNote']) && !empty($_REQUEST['closingNote']))
		    $closingNote = $_REQUEST['closingNote'];
		else
		    $closingNote = null;

        if(isset($_REQUEST['closed_by_user_id']) && !empty($_REQUEST['closed_by_user_id']))
            $closed_by_user_id = $_REQUEST['closed_by_user_id'];
        else
            $closed_by_user_id = null;

        MiscMessaging::changeStatus($_REQUEST['changeStatus'], $_REQUEST['messageId'], $closingNote, $closed_by_user_id);
    }
	else if(isset($_REQUEST['replyAndReassign']))
    {
		$userToAssignTo = $_REQUEST['replyAndReassign'];
		$messageInResponseTo = $_REQUEST['messageId'];

		MiscMessaging::changeAssignment($userToAssignTo, $messageInResponseTo);
    }
    else if(isset($_POST['changeAssignment']))
    {
        MiscMessaging::changeAssignment($_POST['changeAssignment'], $_POST['messageId']);
    }
    else if(isset($_POST['getNagSetBy']))
    {
        MiscMessaging::getNagSetBy($_POST['getNagSetBy']);
    }
    else if(isset($_POST['checkCardId']))
    {
        MiscMessaging::checkCardId($_POST['checkCardId'], $_POST['subsetPanelId']);
    }
    else if(isset($_POST['checkIfUserHasMessages']))
    {
        MiscMessaging::checkIfUserHasMessages();
    }
    else if(isset($_POST['hideMessage']))
    {
        MiscMessaging::hideMessage($_POST['hideMessage']);
    }
    else if(isset($_POST['subscribe']))
    {
        MiscMessaging::subscribeToMessage($_POST['subscribe']);
    }
    else if(isset($_POST['getActiveProjects']))
    {
        MiscMessaging::getActiveProjects();
    }
    else if(isset($_POST['getFilesSentTypes']))
    {
        MiscMessaging::getFilesSentTypes();
    }
    else if(isset($_POST['editMessage']))
    {
        MiscMessaging::editMessage($_POST['editMessage'], $_POST['message'], $_POST['newSubject'], $_POST['projectId'], $_POST['subsetId']);
    }
	else if(isset($_POST['getCoordinators']))
    {
        echo json_encode(MiscMessaging::getCoordinatorsArray($_POST['getCoordinators']));
    }
	else if(isset($_REQUEST['getCoordinatorsAndSubscribers']))
    {
        MiscMessaging::getCoordinatorsArray($_REQUEST['getCoordinatorsAndSubscribers'], true);
    }
	else if(isset($_POST['sendEmailReminder']))
    {
        MiscMessaging::sendEmailReminder($_POST['sendEmailReminder']);
    }
	else if(isset($_POST['sub_or_unsub']))
    {
        MiscMessaging::subscribeToCategory($_POST['sub_or_unsub'], $_POST['subscribe_category'], $_POST['category_id']);
    }
	else if(isset($_POST['getSystemMessages']))
    {
        MiscMessaging::getSystemMessages($_POST['getSystemMessages']);
    }
	else if(isset($_POST['getLatestMessages']))
    {
        MiscMessaging::getLatestMessages($_POST['getLatestMessages']);
    }
	else if(isset($_POST['saveExpandedProject']))
    {
        MiscMessaging::saveExpandedProject($_POST['saveExpandedProject'], $_POST['projectCode']);
    }
	else if(isset($_POST['addUserAsCC']))
    {
        MiscMessaging::addUserAsCC($_POST['addUserAsCC'], $_POST['messageId']);
    }
    else if(isset($_POST['remove_recipient']))
    {
        MiscMessaging::unsubscribe_from_message($_POST['messageId'], $_POST['remove_recipient']);
    }
    else if(isset($_POST['add_followup_date']))
    {
        MiscMessaging::add_followup_date($_POST['messageId'], $_POST['add_followup_date']);
    }
?>