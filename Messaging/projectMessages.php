<?php
	require_once('../login/loginChecker.php');
    require_once('../includes/config.inc.php');
    require_once('../includes/class.Projects.php');
    require_once('../includes/class.Subsets.php');
	require_once('../includes/class.Users.php');
    require_once('../includes/class.Messages.php');
	require_once('../includes/class.SystemMessagesTicker.php');
    require_once('class.miscMessagingFunctions.php');
 	require_once('class.userPreferences.php');

    $projectId = mysql_real_escape_string($_GET['projectId']);

    $messagesTable = new Messages();
    $projectsTable = new Projects();
    $project = $projectsTable->fetchById($projectId);
    $subsetsTable = new Subsets();
	$usersTable = new Users();
    $subsets = $subsetsTable->fetchByProject($projectId, "components.name ASC", true);
	//@sesion_start();
	$currentByUserId = $_SESSION['Login']['UserID'];
    $userPrefs = new MessagingUserPreferences($currentByUserId);
	$currentUserRow = $usersTable->fetchById($_SESSION['Login']['UserID']);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF:: Messaging Center</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
		<script src="subscribe.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <link rel="stylesheet" href="css/form.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <style type="text/css">
        .openProject { border-bottom: none; color: #067EBD; text-decoration: none; }
        .openProject:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
        #main_content { min-height: 350px;}
        h4 { margin-bottom: 25px !important; }
        .subsetCode { font-size: 10px !important; }
		.messageStat { width: 120px; float: none; }
		.subscribe img { width: 18px; position: absolute; }
		.subListLink {
			color: #B3B3B3 !important;
		}
        </style>
        <!--[if IE 7]>
            <link rel="stylesheet" href="css/ie7.css" type="text/css" media="screen" title="ie8" charset="utf-8" />
	   <![endif]-->
	</head>
<body>

     <!-- START CONTAINER -->
 <div id="contatiner">

 <?php include('../includes/header.php'); ?>

<?php include('../includes/menu.php'); ?>

<!-- START CONTENT -->
    <div id="content">

<!-- START MAIN CONTEMT -->
    <div id="main_content" class="fullwidth">

    <?php include('message_menu.php'); ?>

    <div id="currentTypeName">
        <a title="Back to project list" href="projectList.php">Project List</a>
    </div>

<div id="messaging_center">

<div id="left_box">

    <h4 class="head">
		<span class="noColor"><?php echo $project['code']; ?> ::</span> Project Messages

		<!--<?php if(MiscMessaging::checkIfUserSubscribed($projectId, 'project') === true) { ?>
			<a href="javascript:;" class="subscribe" title="Unsubscribe from project" id="project_unsubscribe_<?php echo $projectId; ?>"><img src="images/on_star.png"/></a>
		<?php } else { ?>
			<a href="javascript:;" class="subscribe" title="Subscribe to project" id="project_subscribe_<?php echo $projectId; ?>"><img src="images/off_star.gif"/></a>
		<?php } ?>-->
	</h4>

<?php

    $postMessages = $messagesTable->fetchByProjectOnly($project['id'], true);

	if(count($postMessages) == 0)
	{
		echo "<p id=\"no_messages\">There are currently no project messages. <a href=\"message_send.php?projectId={$projectId}\">Click here to add one</a></p>";
	}

    foreach($postMessages as $singleMessage)
    {
	    if($singleMessage['rex_only'] == 1 && strpos($currentUserRow->company, 'Rex') === false)
		{
			continue;
		}

        $replyRow = $messagesTable->hasReply($singleMessage['id']);

        if($replyRow)
            $hasReply = "<span class=\"hasReply\">Reply: " . date("m-d-Y g:i A", strtotime($replyRow['date_added'])) . "</span>";
        else
            $hasReply = '';

		if($singleMessage->link_subset_id != 0)
		{
			$subsetName = $messagesTable->fastLookup('subsets', 'name', $singleMessage->link_subset_id);

			if(strlen($subsetName) > 22)
			{
				$subsetInfo = ' ' . substr($subsetName, 0 , 22) . '..';
			}
			else
			{
				$subsetInfo = ' ' . $subsetName;
			}
		}
		else
		{
			$subsetInfo = ' ' . MiscMessaging::getMessagingTypeNameFromId($singleMessage->message_type_id);
		}

        echo "<div class=\"projectBox\">
                <h6>
                    <a href=\"message.php?messageId={$singleMessage['id']}\">
                        <span class=\"projectCode\">{$singleMessage->subject}</span>
                    </a>
                </h6>
                <div class=\"latestMessage\">
                        By <span class=\"messageSubject noHover\">" . Login::getSpecificUserInfo($singleMessage->user_id, 'Full Name') . "</span>
                        on <span class=\"messageAuthor\">" . date("m-d-Y g:i A", strtotime($singleMessage->date_added)) . "</span>
                        <span class=\"messageSubject noHover\">{$subsetInfo} {$hasReply}</span>
                </div>
              </div>";
    }

?>
<br/>
<a href="message_send.php?projectId=<?php echo $projectId; ?>" class="add_to_button">Add Message to <?php echo $project['code']; ?></a>

</div>

<div id="right_box" class="border_left">

    <h4 class="head" style="margin-bottom: 5px !important;"><span class="noColor">Subset Categories</span></h4>

    <?php

     if(!is_array($subsets))
     {
		$previousComponent = '';

        while($subset = mysql_fetch_assoc($subsets))
        {
            $postMessage = $messagesTable->fetchLatestForProjectMessages($subset['id']);

         	if(strpos($currentUserRow->company, 'Rex') === false)
				$userIsTopps = true;
			else
				$userIsTopps = false;

			$messageCount = $messagesTable->getNumberOfMessagesInType($subset['id'], 'Subset Note', $userIsTopps);

			if($previousComponent != $subset['component_name'])
				echo "<span style='padding-top: 10px; display: block;'>{$subset['component_name']}</span>";

			if($messageCount > 0)
			{
				$messageCount = "({$messageCount})";
				$numMsgStr = "Currently Open Messages: $messageCount";
			}
			else
			{
				$messageCount = '';
				$numMsgStr = 'No Messages';
			}


            echo "<div class=\"subsetBox\">
                    <h6>
                        <a title=\"{$numMsgStr}\" href=\"subsetMessages.php?subsetId={$subset['id']}\">
                            <span class=\"subsetCode\">{$subset['name']} {$messageCount}</span>
                        </a>
                    </h6>";


                if($postMessage)
                {
					if($postMessage->rex_only == 1 && strpos($currentUserRow->company, 'Rex') === false)
					{

					}
					else
					{
						echo "<div class=\"latestMessage\">
	                        Latest: <a href=\"message.php?messageId={$postMessage->id}&type=Subset Note\" class=\"messageSubject\">{$postMessage->subject}</a>
	                        <!--<br/>By: <span class=\"messageAuthor\">" . Login::getSpecificUserInfo($postMessage->user_id, 'Full Name') . "</span>-->
	                    </div>";
					}
                }
                else
                {
                    echo "";
                }


                 echo "</div>";

				$previousComponent = $subset['component_name'];
        }

    }

    ?>

</div>

</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT -->

</div>
<!-- END CONTENT -->

<?php include('../includes/footer.php'); ?>