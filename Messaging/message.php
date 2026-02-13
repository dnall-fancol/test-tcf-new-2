<?php
	require_once('../login/loginChecker.php');
    header("Content-type: text/html; charset='utf-8'");
    require_once('../includes/config.inc.php');
    require_once('../includes/class.Projects.php');
    require_once('../includes/class.Subsets.php');
    require_once('../includes/class.SubsetPanels.php');
    require_once('../includes/class.Messages.php');
    require_once('../includes/class.Cards.php');
    require_once('../includes/class.Users.php');
    require_once('class.miscMessagingFunctions.php');

    if(!isset($_GET['messageId']) || empty($_GET['messageId']))
    {
        header("Location: projectList.php");
        exit();
    }

    $messageId = mysql_real_escape_string($_GET['messageId']);

    $messagesTable = new Messages();
    $projectsTable = new Projects();
    $subsetsTable = new Subsets();
    $subsetPanelsTable = new SubsetPanels();
    $cardsTable = new Cards();
	$usersTable = new Users();

    $message = $messagesTable->fetchById($messageId);
	if($message->in_response_to != 0)
	{
		header("Location: message.php?messageId={$message->in_response_to}");
	}
	@session_start();
	$userSendingMessage = $usersTable->fetchById($_SESSION['Login']['UserID']);
	// if message labeled rex only and the user is not from rex we redirect
  	if($message->rex_only == 1 && strpos($userSendingMessage->company, 'Rex') === false)
	{
		header("Location: projectList.php");
	}

    if(!$message)
    {
        header("Location: projectList.php");
    }

    if($message->message_type == 'Project Note')
    {
        $type = $projectsTable->fetchById($message->link_project_id);
    }
    else if($message->message_type == 'Subset Note')
    {
        $type = $subsetsTable->fetchById($message->link_subset_id);
    }
    else if($message->message_type == 'Subset Panel Note')
    {
        $type = $subsetPanelsTable->fetchById($message->link_subset_panel_id);
    }
    else if($message->message_type == 'Card Note')
    {
        $type = $subsetPanelsTable->fetchById($message->link_subset_panel_id);
    }
    else if($message->message_type == 'Files Sent')
    {
        $filesSentTypeName = $messagesTable->fetchFSTypeNameFromFSTypeId($message->message_sub_category_id);
    }
    else if($message->message_type == 'Scheduling')
    {
        $scheduleDate = $messagesTable->fetchDateFromSchedulingType($message->message_sub_category_id);
    }

    if($message->in_response_to != '0')
    {
        header("Location: message.php?messageId={$message->in_response_to}");
    }

    $childrenMessages = $messagesTable->fetchResponses($messageId);

    if($UserID == $message->user_id) {
        $is_message_creator = true;
    } else {
        $is_message_creator = false;
    }

    if($UserID == $message->assigned_to) {
        $is_assigned_message = true;
    } else {
        $is_assigned_message = false;
    }

    $assigned_name = Login::getSpecificUserInfo($message->assigned_to, 'Full Name');

    if($message->followup != '0000-00-00 00:00:00' && date(strtotime($message->followup)) > date('now')) {
        $followup = date('m-d-Y g:i A', strtotime($message->followup));
        $followup_full = date('m-d-Y', strtotime($message->followup));
        $followup_time = date('g:i', strtotime($message->followup));
    } else { $followup = false; }

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF:: Messaging Center</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="//ajax.googleapis.com/ajax/libs/jquery/1.4/jquery.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <link rel="stylesheet" href="css/form.css" type="text/css" media="screen" title="custom" charset="utf-8" />
	    <script src="../ProofReviewCenter/js/attention_box-min.js"></script>
	    <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script type="text/javascript" src="../script/date.js"></script>
        <script type="text/javascript" src="../script/jquery.datePicker.js"></script>
        <link rel="stylesheet" href="../css/datePicker.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <style type="text/css">
        .openProject { border-bottom: none; color: #067EBD; text-decoration: none; }
        .openProject:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
        #main_content { min-height: 350px;}
        h4 { margin-bottom: 25px !important; }
        #attachments {
			margin-top: 20px;
            display: block;
		}
		#attachments_list li {
            margin-bottom: 5px;
            margin-top: 5px;
            background-color: #FFF;
            padding: 6px;
            border: 3px #ccc solid;
            width: 150px;
            -moz-border-radius: 6px;
            border-radius: 6px;
        }
        #attachments_list li.li-no-frame {
            border: none;
            width: auto;
            background-color: #f5f5f5;
        }
        .attachment_anchor img {
            width: 150px;
        }
		#replies_wrapper {
			margin-left: 50px;
			margin-top: 30px !important;
		}
		#assignSelect {
			max-width: 130px !important;
			padding: 0px 0px 0px 2px;
		}
		#add_cc_user:hover {
			cursor: pointer;
		}
        .recipient_holder {
            cursor: pointer;
            margin-top: 3px;
            font-size: 12px !important;
        }
        #set_followup {
            color: #067EBD;
        }
        #set_followup:hover {
            text-decoration: none;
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

<!-- START MAIN CONTENT -->
    <div id="main_content" class="fullwidth">

    <?php include('message_menu.php'); ?>

    <div id="currentTypeName">
            <?php if($message->message_type == 'Project Note') { ?>
                <a title="Back to <?php echo $type['name']; ?>" href="projectMessages.php?projectId=<?php echo $type['id']; ?>"><?php echo $type['name']; ?></a>
            <?php } ?>
            <?php if($message->message_type == 'Subset Note') { ?>
                <a title="Back to category" href="subsetMessages.php?subsetId=<?php echo $type['id']; ?>"><?php echo $type['name']; ?></a>
            <?php } ?>
            <?php if($message->message_type == 'Subset Panel Note') { ?>
                <a title="Back to category" href="panelMessages.php?subsetPanelId=<?php echo $type['id']; ?>">Back to panel: <?php echo $type['panel_code']; ?></a>
            <?php } ?>
            <?php if($message->message_type == 'Card Note') { ?>
                <a title="Back to category" href="panelMessages.php?subsetPanelId=<?php echo $type['id']; ?>">Back to panel: <?php echo $type['panel_code']; ?></a>
            <?php } ?>
    </div>

<div id="messaging_center">

<div id="left_box" style="width: 600px !important;">

    <h4 class="head">
    <?php echo stripslashes(ucfirst($message->subject)); ?>
    <span class="noColor">
	<?php

	    if($UserID == 24 || $UserID == 12 || $is_message_creator)
	    {
			echo "<a href='messageEdit.php?messageId={$messageId}'><img style='margin-left: 10px; height: 12px;' title='Edit message' src='../ObjectManagementTools/ui/edit.png'/></a>";
	    }

	?>
    </span>

    </h4>

    <div class="postedByDate">
		<?php

			if($message->link_project_id != '0')
				echo "<b>" . $messagesTable->fastLookup('projects', 'code', $message->link_project_id) . "</b> ";

			if($message->link_subset_id != '0')
				echo ":: <b>" . $messagesTable->fastLookup('subsets', 'name', $message->link_subset_id) . "</b> ";

			if($message->link_project_id != '0' || $message->link_subset_id != '0')
				echo "<br/>";

			echo MiscMessaging::getMessagingTypeNameFromId($message->message_type_id);
		?>
			<?php if(isset($filesSentTypeName)) echo '- ' . $filesSentTypeName;
                  else if (isset($scheduleDate)) echo '- ' . $scheduleDate; ?>
			created by <span class="messageSubject noHover"><?php echo Login::getSpecificUserInfo($message->user_id, 'Full Name'); ?></span>
    		on <span class="messageAuthor"><?php echo date("m-d-Y  g:i A", strtotime($message->date_added)); ?></span>
	</div>

    <span class="messageBody"><?php echo MiscMessaging::cleanDisplayInput($message->message); ?>

	<?php

		$attachments = MiscMessaging::getMessageAttachments($message->id);

		if(count($attachments) > 0)
		{
			echo "<div id=\"attachments\">";
			echo "<b style='margin-bottom: 5px; display: block;'>Attachments</b>";
            $imageTypesToDisplay = array('jpeg', 'jpg', 'png', 'gif');
            echo "<ul id='attachments_list'>";
			foreach($attachments as $key => $val)
			{
                $pathInfo = pathinfo(PATH_APPLICATION_BASE.'Messaging\\uploads\\'.$val['attachment']);
                if($pathInfo && !empty($pathInfo['extension']) && in_array($pathInfo['extension'], $imageTypesToDisplay)) {
                    echo "<li><a href='uploads/{$attachments[$key]['attachment']}' class='attachment_anchor'
                        target='_blank'><img src='uploads/{$attachments[$key]['attachment']}'/></a></li>";
                } else {
                    echo "<li class='li-no-frame'><a href='uploads/{$attachments[$key]['attachment']}' class='attachment_anchor'
                        target='_blank'>{$attachments[$key]['attachment']}</a></li>";
                }
			}
            echo "</ul>";
			echo "</div>";
		}

	?>

    </span>


<?php

    if(isset($childrenMessages))
    {
		echo "<div id='replies_wrapper'>";
        foreach($childrenMessages as $row)
        {
?>

            <div class="postedByDate" style="margin-top: 20px !important;">

			<?php
				if($row->subject == 'Assignment Changed')
				{
					$subWording = 'Assignment changed by ';
				}
				else if($row->subject == 'Message Closed Change Note')
				{
					$subWording = 'Message closed by ';
				}
				else if($row->subject == 'Message Opened Change Note')
				{
					$subWording = 'Message opened by ';
				}
				else
				{
					$subWording = 'Reply posted by ';
				}
			?>

				<b><?php echo $subWording; ?><span class="messageSubject noHover">
				<?php echo Login::getSpecificUserInfo($row->user_id, 'Full Name'); ?></span>
            	on <span class="messageAuthor"><?php echo date("m-d-Y  g:i A", strtotime($row->date_added)); ?></b></span>



				<?php

			    if($UserID == 24 || $UserID == 12 || $UserID == $row->user_id)
			    {
					echo "<a href='messageEdit.php?messageId={$row['id']}'><img style='margin-left: 10px; height: 12px;' title='Edit message' src='../ObjectManagementTools/ui/edit.png'/></a>";
			    }

			    ?>
			</div>

            <span class="messageBody">

		<?php echo MiscMessaging::cleanDisplayInput($row['message']); ?>

		<?php
			$attachments = Array();
			$attachments = MiscMessaging::getMessageAttachments($row->id);

			if(count($attachments) > 0)
			{
				echo "<div id=\"attachments\">";
                echo "<b style='margin-bottom: 5px; display: block;'>Attachments</b>";
                $imageTypesToDisplay = array('jpeg', 'jpg', 'png', 'gif');

                echo "<ul id='attachments_list'>";
                foreach($attachments as $key => $val)
                {
                    $pathInfo = pathinfo(PATH_APPLICATION_BASE.'Messaging\\uploads\\'.$val['attachment']);
                    if($pathInfo && !empty($pathInfo['extension']) && in_array($pathInfo['extension'], $imageTypesToDisplay)) {
                        echo "<li><a href='uploads/{$attachments[$key]['attachment']}' class='attachment_anchor'
                                    target='_blank'><img src='uploads/{$attachments[$key]['attachment']}'/></a></li>";
                    } else {
                        echo "<li class='li-no-frame'><a href='uploads/{$attachments[$key]['attachment']}' class='attachment_anchor'
                                target='_blank'>{$attachments[$key]['attachment']}</a></li>";
                    }
                }
                echo "</ul>";
				echo "</div>";
			}
		?>
	    </span>
<?php   }

	echo "</div>";
    }

?>

<br />

<div id="messageButtons" style="margin-top: 25px !important; clear: both;">

<?php if ($message->is_addressed == '0') { ?>
<a href="message_send.php?inResponseTo=<?php echo $messageId; ?>" title="Response to Message" class="btn-icon btn-plus"><span></span>Respond</a>
<?php } ?>
<?php if(!$messagesTable->checkIfUserRelatedToMessage($messageId, $_SESSION['Login']['UserID']) && $message->is_addressed == '0') { ?>
    <a id="msg_subscribe" href="javascript:;" title="Subscribe to Message" class="btn-icon btn-star"><span></span>Subscribe</a>
<?php } ?>
<?php

    if($message->is_addressed == '1')
    {
        echo "<button id=\"addressedStatus\" title=\"Click to re-open this message\" class=\"btn-icon btn-green btn-check addressed\"><span></span>Message Closed</button>";
    }
    else
    {
        echo "<button id=\"addressedStatus\" title=\"Click to close this message\"  class=\"btn-icon btn-red btn-cross notAddressed\"><span></span>Close Message</button>";
    }

?>
</div>
</div>

<div id="right_box" class="border_left" style="width: 200px !important;">

    <!--<h4 class="head" style="margin-bottom: 10px !important;">Message Actions</h4>

    <a class="rightMenuLink" href="#" title="">Reply</a>
    <a class="rightMenuLink" href="#" title="">Forward</a>-->


    <h4 class="head" style="margin-bottom: 10px !important; color: #666;">Created By</h4>
    <p><?php echo Login::getSpecificUserInfo($message->user_id, 'Full Name'); ?></p>

    <?php  if($message->is_addressed == '1') { ?>
	 <h4 class="head" style="margin-bottom: 10px !important; color: #666;">Message Closed</h4>
	 <p>Closed by: <?php echo Login::getSpecificUserInfo($message->addressed_by_id, 'Full Name'); ?> <br /> on <?php echo date("m/d/Y g:i A", strtotime($message->addressed_date)); ?></p>
    <?php } ?>

    <!--<h4 class="head" style="margin-bottom: 10px !important;">Currently Assigned To</h4>

    <?php
        echo "<p id=\"assignedToPara\">{$assigned_name}</p>";
    ?>-->

    <?php if($message->is_addressed == '0') { ?>
    <h4 class="head" style="margin-bottom: 10px !important; color: #666;">Assignment</h4>
    <select id="assignSelect">
        <?php

            $users = $usersTable->fetchAllActiveUsers();
            foreach($users as $user)
            {
                if($user->id == $message->assigned_to)
                    echo "<option selected value=\"{$user->id}\">{$user->first_name} {$user->last_name}</option>";
                else
                    echo "<option value=\"{$user->id}\">{$user->first_name} {$user->last_name}</option>";
            }
        ?>
    </select>

    <?php if(!$followup) { ?>
	    <a href="javascript:;" title="Send Email Reminder" id="send_email_reminder"><img style="padding-top: 6px;" alt="Sender Email Reminder" src="images/point_left.png"/></a>
    <?php } ?>


	<?php
        if($is_assigned_message) {
            $f_str = ($followup) ? $followup_full: 'Select a followup date';
            echo "<div id='follow_up_holder'><h4 class=\"head\" style=\"margin-bottom: 10px !important; color: #666;\">Followup</h4>";
                echo "<input style='padding: 1px;' value='{$f_str}' name='followup' id='followup_date' class='date-pick' />";
                echo "<select id='followup_time'>";
                    $selected = ($followup && $followup_time == '8:00') ? 'selected': ''; echo "<option {$selected} value='8am'>8 AM</option>";
                    $selected = ($followup && $followup_time == '12:00') ? 'selected': ''; echo "<option {$selected} value='12pm'>Noon</option>";
                    $selected = ($followup && $followup_time == '3:00') ? 'selected': ''; echo "<option {$selected} value='3pm'>3 PM</option>";
                    $selected = ($followup && $followup_time == '5:00') ? 'selected': ''; echo "<option {$selected} value='5pm'>5 PM</option>";
                echo "</select><a href='javascript:;' id='set_followup'>Save Followup</a>";
            echo "</div>";
        } else {
            if($followup) { echo "<div id='follow_up_holder'><h4 class=\"head\" style=\"margin-bottom: 10px !important; color: #666;\">Followup</h4>
                                    This message currently has a followup date ({$followup}) assigned to it by {$assigned_name}.
                                  </div>"; }
        }
    ?>

    <h4 class="head" style="margin-bottom: 10px !important; color: #666;">CC'd Users <img id="add_cc_user" src="../ObjectManagementTools/ui/add.png"></h4>
	<?php
		$row = null;

		if($message->link_project_id != '0')
			$resCCedUsers = $messagesTable->getAllUsersSubscribedToMessage($message);
		else
			$resCCedUsers = $messagesTable->getMessageSubscribers($message->id);

		$ccedUserList = Array();
		echo "<ul>";
		while($row = mysql_fetch_assoc($resCCedUsers))
		{
			$ccedUserList[] = $row['recipient_id'];
			$currentUserRowIsRex = $usersTable->fetchById($row['recipient_id']);
			if(is_object($currentUserRowIsRex) && $message->rex_only == 1 && strpos($currentUserRowIsRex->company, 'Rex') === false)
			{
				continue;
			}
			echo "<li id='recipient_{$row['recipient_id']}' class='recipient_holder'>" . Login::getSpecificUserInfo($row['recipient_id'], 'Full Name') . "</li>";
		}
        echo "</ul>";
	?>
	<select id="ccSelect" style="display: none;">
		<option value=""></option>
        <?php
            foreach($users as $user)
            {
				if(!in_array($user->id, $ccedUserList))
				{
					echo "<option value=\"{$user->id}\">{$user->first_name} {$user->last_name}</option>";
				}
            }
        ?>
    </select>


    <?php } ?>

</div>

</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT -->

</div>
<!-- END CONTEMT -->

<script type="text/javascript">

    $(document).ready(function() {

        var f_time = '';
        var f_date = '';

       $("#addressedStatus").live("click", function() {

	    var closingNote = "";

            if($(this).hasClass('notAddressed'))
            {
                var changeTo = '1';
                var word = 'close';
            }
            else
            {
                var changeTo = '0';
                var word = 're-open';
            }

	    if(word == 'close' || word == 're-open')
	    {
			AttentionBox.showMessage("Please provide a note for reference.",
			{
		    	modal  : true,
			    buttons :
			    [
				{ caption : "Cancel", cancel: true, important: true },
				{ caption : "Save" }
			    ],
			    inputs :
			    [
				{caption: "Note", value: "", required: true}
			    ],
			    callback: function(action, inputs)
			    {
				if (action != "CANCELLED")
				{
				    closingNote = inputs[0].value;

				    $.ajax({
					type: "POST",
					url: "class.miscMessagingFunctions.php",
					dataType: "html",
					data: "changeStatus=" + changeTo + "&messageId=<?php echo $messageId; ?>&closingNote=" + closingNote + "",
					success: function() {
					    window.location = "message.php?messageId=<?php echo $messageId; ?>";
					}
				   });
				}
		    }
		});

		//var checkChangeStatus = true;
	    }
            /*else
	    {
		var checkChangeStatus = confirm("Please confirm that you wish to " + word + " this message.");
	    }

            if(checkChangeStatus)
            {
                $.ajax({
                    type: "POST",
                    url: "class.miscMessagingFunctions.php",
                    dataType: "html",
                    data: "changeStatus=" + changeTo + "&messageId=<?php echo $messageId; ?>&closingNote=" + closingNote + "",
                    success: function() {
                        window.location = "message.php?messageId=<?php echo $messageId; ?>";
                    }
               });
           }*/

       });

	   $("#add_cc_user").live("click", function() {

			$("#ccSelect").fadeIn();
	   });

	   $("#ccSelect").live("change", function() {

	   		var userIdToCC = $(this).val();
			$.ajax({
                type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "html",
                data: "messageId=<?php echo $messageId; ?>&addUserAsCC=" + userIdToCC + "",
                success: function(userName) {

                    $("#ccSelect").fadeOut();
					$("#ccSelect").before(userName + "<br/>");
                }
           });
	   });

       $("#msg_subscribe").live("click", function() {

                $.ajax({
                    type: "POST",
                    url: "class.miscMessagingFunctions.php",
                    dataType: "html",
                    data: "subscribe=<?php echo $messageId; ?>",
                    success: function() {

                        $("#msg_subscribe").fadeOut();
                    }
               });

       });

	   $("#send_email_reminder").live("click", function() {

			$.ajax({
				type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "html",
                data: "sendEmailReminder=<?php echo $messageId; ?>",
                success: function() {

                    $("#send_email_reminder").replaceWith("<p>Reminder sent</p>");
                }
			});
	   });

       $("#assignSelect").live("change", function() {

            var newAssignedToId = $(this).val();
            var newAssignedToName = $("#assignSelect option:selected").text();

            var assignIt = confirm("Please confirm assignment to " + newAssignedToName + ".");

            if(assignIt)
            {
                $("#assignedToPara").empty().append(newAssignedToName);

                $.ajax({
                   type: "POST",
                    url: "class.miscMessagingFunctions.php",
                    dataType: "html",
                    data: "changeAssignment=" + newAssignedToId + "&messageId=<?php echo $messageId; ?>",
                    success: function() {

                        window.location = "message.php?messageId=<?php echo $messageId; ?>";
                    }
                });
            }
       });

       <?php if($is_message_creator) { ?>
       $('.recipient_holder').live('click', function() {
             var recipient_id = $(this).attr('id').split('_').pop();
             var that = this;
             $.ajax({
                type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "text",
                data: "remove_recipient="+recipient_id+"&messageId=<?php echo $messageId; ?>",
                success: function(data) {
                    if(data == 'user_subscribed_self') {
                        alert('This user has requested to be subscribed to this issue. You cannot unsubscribe this user.');
                    } else {
                        $(that).fadeOut();
                    }
                }
             });
       });

       $(".recipient_holder").hover(
            function () {
                $(this).append("<img src='../images/delete.png' style='width: 9px;' />");
            },
            function () {
                $(this).find("img").remove();
            }
        );
       <?php } ?>

        $('#set_followup').live('click', function() {
            check_followup();
        });

        function check_followup() {
            f_time = $('#followup_time').val();
            f_date = $('#followup_date').val();

            if(f_time != '' && f_date != '') {
                f_date = f_date.replace(/\//g, '-');
                var f_date_ = f_date + ' ' + f_time;
                save_followup(f_date_);
            }
        }

        function save_followup(f_date_) {
            $.ajax({
                type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "html",
                data: "add_followup_date="+f_date_+"&messageId=<?php echo $messageId; ?>",
                success: function(d) {
                    //alert(d);
                    window.location = window.location;
                }
             });
        }

    });

    Date.firstDayOfWeek = 0;
    Date.format = 'mm-dd-yyyy';
    $(function()
    {
        $('.date-pick').datePicker()
    });

</script>

<?php include('../includes/footer.php'); ?>