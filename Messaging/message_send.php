<?php
	require_once('../login/loginChecker.php');
	header("Content-type: text/html; charset='utf-8'");
    require_once('../includes/config.inc.php');
    require_once('../includes/class.Users.php');
    require_once('../includes/class.Projects.php');
    require_once('../includes/class.Subsets.php');
    require_once('../includes/class.SubsetPanels.php');
    require_once('../includes/class.Messages.php');
    require_once('class.miscMessagingFunctions.php');

    $projectsTable = new Projects();
    $subsetsTable = new Subsets();
    $subsetPanelsTable = new SubsetPanels();
    $messagesTable = new Messages();

    $project = null;
    $subset = null;
    $message = null;
    $message_types_map = array();

    $show_as_popup = (isset($_GET['show_as_popup'])) ? true : false;

    if(isset($_GET['inResponseTo']))
    {
        $inResponseTo = $_GET['inResponseTo'];
        $message = $messagesTable->fetchById($inResponseTo);
        $typeId = $message->message_category_id;

		if(!empty($message->link_subset_id)) {
			$projectToGetStr = $projectsTable->fetchById($message->link_project_id);
			$subsetToGetStr = $subsetsTable->fetchById($message->link_subset_id);
			$insideStr = " {$projectToGetStr['code']} - {$subsetToGetStr['name']} ";
		} else if(!empty($message->link_project_id)) {
			$projectToGetStr = $projectsTable->fetchById($message->link_project_id);
			$insideStr = " {$projectToGetStr['code']} ";
		} else {
			$insideStr = " ";
		}
    }

    if(isset($_GET['projectId']))
    {
        $projectId = $_GET['projectId'];
        $project = $projectsTable->fetchById($projectId);
        $type = 'Project Note';
        $typeId = $projectId;
        $message_type_id = $messagesTable->fetchMessageTypeIdFromName($type);
        $projectManagersArray = Array();

		$projectManagersArray['production_coordinator_rex'] = $project->production_coordinator;
        $projectManagersArray['production_coordinator_topps'] = $project->production_coordinator_topps;
        $projectManagersArray['assistant_brand_manager'] = $project->assistant_brand_manager;
        $projectManagersArray['art_director'] = $project->art_director;
        $projectManagersArray['lead_designer'] = $project->lead_designer;
        $projectManagersArray['subject_list_editor'] = $project->subject_list_editor;
        $projectManagersArray['code'] = $project->code;
        $projectManagersArray['id'] = $project->id;
    }
    else if(isset($_GET['subsetId']))
    {
        $subsetId = $_GET['subsetId'];
        $subset = $subsetsTable->fetchById($subsetId);
        $type = 'Subset Note';
        $typeId = $subsetId;
        $message_type_id = $messagesTable->fetchMessageTypeIdFromName($type);
        $projectManagersArray = $projectsTable->fetchManagersBySubset($subsetId);
    }
    else if(isset($_GET['subsetPanelId']))
    {
        $subsetPanelId = $_GET['subsetPanelId'];
        $subsetPanel = $subsetPanelsTable->fetchById($subsetPanelId);
        $type = 'Subset Panel Note';
        $typeId = $subsetPanelId;
        $message_type_id = $messagesTable->fetchMessageTypeIdFromName($type);
        $projectManagersArray = $projectsTable->fetchManagersBySubsetPanel($subsetPanelId);
    }

    $messagingTypesRes = MiscMessaging::getMessagingTypes();

    if(isset($_REQUEST['referer_override'])) {
        $FromURL = trim($_REQUEST['pageURL']);
    } else if(isset($_SERVER['HTTP_REFERER']) && !isset($_GET['inResponseTo'])) {
        $furl = trim($_SERVER['HTTP_REFERER']);
        if(!empty($furl)
            && stripos($furl, "/Messaging/messages.php") === false) {
            $FromURL = $furl;
        }
    }

	if(isset($_GET['filterToBugMessageType']))
	{
		$filterToBugMessageType = true;
		$rexDevelopers = Array("1" => "dnall@collectfanatics.com", "12" => "vsita@collectfanatics.com", "24" => "krio@collectfanatics.com");
	}
	else
	{
		$filterToBugMessageType = false;
	}

    $usersTable = new Users();
    $users = $usersTable->fetchAllActiveUsers();
	@session_start();
	$userSendingMessage = $usersTable->fetchById($_SESSION['Login']['UserID']);
    $shownUsers = Array();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF:: Messaging Center</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <link rel="stylesheet" href="css/form.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
		<link href="css/fileuploader.css" rel="stylesheet" type="text/css">
        <script src="../ProofReviewCenter/js/attention_box-min.js"></script>
		<script src="fileuploader.js" type="text/javascript"></script>
        <style type="text/css">
        .openProject { border-bottom: none; color: #067EBD; text-decoration: none; }
        .openProject:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
        #main_content { min-height: 350px;}
        .userExtraAdd:hover, .messageSubject:hover, .emailInList:hover, .assignToUser:hover, .ccUser:hover { cursor: pointer; }
		.ccUser, .assignToUser { margin: 0; padding: 0;}
		.ccUser { margin-left: 4px;}
        #projectSelect, #subsetSelect, #panelSelect, #cardId {
             margin-top: 5px !important;
        }
		#file-uploader-demo1 {
			display: block;
			clear: both;
		}
        <?php if($show_as_popup) { ?>
            #right_box { width: 220px !important; }
            #left_box { width: 500px !important; }
            #content { width: 810px !important; }
            #contatiner { width: 850px !important; }
            #subsetSelect { max-width: 430px !important; }
        <?php } ?>
        </style>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css" type="text/css" />
        <!--[if IE 7]>
            <link rel="stylesheet" href="css/ie7.css" type="text/css" media="screen" title="ie8" charset="utf-8" />
	   <![endif]-->
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php if(!$show_as_popup) include('../includes/menu.php'); ?>
<div id="content">
<div id="main_content" class="fullwidth">
<?php if(!$show_as_popup) include('message_menu.php'); ?>
<div id="messaging_center">
<?php

    if(isset($projectManagersArray) && count($projectManagersArray) > 0)
    {
        if($subset)
            $subStr = " in {$projectManagersArray['code']} {$subset['name']}";
        else
            $subStr = " in {$projectManagersArray['code']}";
    }

    if($message)
        echo "<h4 style=\"clear: both; display: block;\">Reply to: <span class=\"messageSubject\">{$message->subject}</span> <span style='float: right;'>{$insideStr}</span></h4>";
    else if(isset($projectManagersArray))
        echo "<h4 style=\"clear: both; display: block;\">Compose a Message $subStr</h4>";
	else
		echo "<h4 style=\"clear: both; display: block;\">Compose a Message</h4>";
?>

<div id="left_box">

    <form action="" method="post" id="form" class="stn-form">

			<?php if(isset($inResponseTo)) { ?>

				<div class="full clearfix border_t">
					<p class="f_half left">
						<label style="display: inline;">CC</label>
						<br/>
						<?php
							$row = null;

							if($message->link_project_id != '0')
								$resCCedUsers = $messagesTable->getAllUsersSubscribedToMessage($message);
							else
								$resCCedUsers = $messagesTable->getMessageSubscribers($message->id);

							$ccedUserList = Array();

							while($row = mysql_fetch_assoc($resCCedUsers))
							{
								$ccedUserList[] = $row['recipient_id'];
								$currentUserRowIsRex = $usersTable->fetchById($row['recipient_id']);
								if(is_object($currentUserRowIsRex) && $message->rex_only == 1 && strpos($currentUserRowIsRex->company, 'Rex') === false)
								{
									continue;
								}
								echo Login::getSpecificUserInfo($row['recipient_id'], 'Full Name') . "<br/>";
							}
						?>
						<small class="recipientsKnowledge" style="font-size: 12px;">
							 If needed, CC additional recipients by searching to the right.
						</small>
						<span id="recipientsList"></span>
					</p>
				</div>

			<?php } ?>

            <?php if(!isset($inResponseTo)) { ?>
            <div class="full clearfix border_t">
    			 <p class="f_half left">
    			 <label>Assigned To <span class="required">*</span></label>
    			 <span id="assignedTo"></span>
    			</p>
                </div>

            <div class="full clearfix border_t">
                <p class="f_half left">
                    <label style="display: inline;">CC<span class="required">*</span></label> <small class="recipientsKnowledge">Add <?php if(isset($inResponseTo)) echo "additional"; ?> recipients by searching to the right. <?php if(isset($inResponseTo)) echo "(Not required)"; ?></small><br />
                    <span id="recipientsList"></span>
                </p>
			</div>

			<div id="include_coordinators_box" style="display: <?php if(!isset($projectManagersArray)) { echo 'none'; } ?>; margin-bottom: 10px !important;">
				Include coordinators?
					<input style="display: inline;" type="checkbox" <?php //if(!$filterToBugMessageType) echo "checked"; ?> id="include_coordinators">
			</div>

            <?php } ?>



            <div class="full clearfix border_t" <?php if(isset($inResponseTo)) { ?> style="display: none;" <?php } ?>>
							<p class="f_half left">
								<label for="subject" style="display: inline;">Subject <span class="required">*</span></label>
								<input type="text" name="subject" id="subject" class="short" tabindex="1" <?php if(isset($inResponseTo)) { echo "value=\"Reply: {$message->subject}\""; } ?> style="width: 350px; display: inline; margin-left: 15px;" />
							</p>

						</div>

<?php  if(!isset($inResponseTo)) { ?>

          <div id="pertainingToDiv" class="field" style="width: 150px; float: left;">

				<label style="display: inline;" for="type">Message Type</label><br />
				<select id="message_type_id">
                    <option value="">Select Type</option>
                    <?php
                        while($messagingTypeRow = mysql_fetch_assoc($messagingTypesRes)) {
                            $message_types_map[$messagingTypeRow['id']] = $messagingTypeRow;
                            if($messagingTypeRow['name'] != 'Project Note'
								&& $messagingTypeRow['name'] != 'Subset Note'
								&& $messagingTypeRow['name'] != 'Subset Panel Note'
								&& $messagingTypeRow['name'] != 'Card Note')
							{
								if(($filterToBugMessageType && $messagingTypeRow['name'] == 'Issue Report') || (isset($_REQUEST['force_to_message_type_name']) && $_REQUEST['force_to_message_type_name'] == $messagingTypeRow['name']))
								{
									echo "<option selected value=\"{$messagingTypeRow['id']}\">{$messagingTypeRow['name']}</option>";
								}
								else
								{
									echo "<option value=\"{$messagingTypeRow['id']}\">{$messagingTypeRow['name']}</option>";
								}
							}
                        }
                    ?>
				</select>

			</div>


                 <div style="display: none; margin-top: 10px;" id="nagStartDateBox" class="full clearfix border_t">
    			 <p class="f_half left">
    			 <label>Email Reminder Start Date <span class="required">*</span></label>
    			 <select id="nag_start_date">
						<option value="0">Select</option>
                        <option value="1">In 1 Day</option>
                        <option value="2">In 2 Days</option>
                        <option value="3">In 3 Days</option>
                        <option value="4">In 4 Days</option>
                        <option value="5">In 5 Days</option>
                        <option value="6">In 6 Days</option>
                        <option value="7">In 1 Week</option>
				</select><br />
                 <small>How many days from today should reminder emails be dispatched?</small>
    			</p>
                </div>

                <div style="<?php if(!isset($project) && !isset($subsetId) && !isset($subsetPanelId) && !$filterToBugMessageType) { echo " display: none; "; } ?> float: left; width: 100px;" id="projectPickerBox" class="full clearfix border_t">
        			 <p class="f_half left">
        			 <label style="margin-top: -1px;">Project</label>

        			 <select id="projectSelect">
                        <?php if(isset($projectManagersArray)) { echo "<option selected value =\"{$projectManagersArray['id']}\">{$projectManagersArray['code']}</option>"; } ?>
                     </select>
        			 </p>
                </div>

                <div style="<?php if(!isset($subsetId) && !isset($subsetPanelId)) { echo " display: none; "; } ?> float: left; width: 110px;" id="subsetPickerBox" class="full clearfix border_t">
        			 <p class="f_half left">
        			 <label style="margin-top: -1px;">Subset</label>

        			 <select id="subsetSelect">
                        <option value="0">Subset</option>
                        <?php if(isset($subsetId)) { echo "<option selected value =\"{$subsetId}\">{$subset->name}</option>"; } ?>
                        <?php if(isset($subsetPanelId)) { echo "<option selected value =\"{$projectManagersArray['subset_id']}\">{$projectManagersArray['subset_name']}</option>"; } ?>
                     </select>
        			 </p>
                </div>

                <div style="<?php if(!isset($subsetPanelId)) { echo " display: none; "; } ?> float: left; width: 110px;" id="panelPickerBox" class="full clearfix border_t">
        			 <p class="f_half left">
        			 <label style="margin-top: -1px;">Panel</label>

        			 <select id="panelSelect">
                        <?php if(isset($subsetPanelId)) { echo "<option selected value =\"{$subsetPanelId}\">{$subsetPanel->panel_code}</option>"; } ?>
                        <option value="0">Panel</option>
                     </select>
        			 </p>
                </div>

            <?php if(isset($subsetPanelId)) { ?>
                <div style="float: left; width: 110px;" class="full clearfix border_t">
    			    <p class="f_half left">
    				<label style="margin-top: -1px;" for="subject">Card ID</label>
    				<input type="text" name="cardId" id="cardId" class="short" style="width: 60px;" /><br />
    				</p>

    			</div>
            <?php } ?>
            <br />
            <div style="display: none; clear: left;" id="fileTypesBox" class="full clearfix border_t">
    			 <p class="f_half left">
    			 <label style="margin-top: -1px;">Select File Type</label>
    			 <select id="fileTypesSelect">
				</select>
    			</p>
                </div>

                <div style="display: none; clear: left;" id="schedulingTimeBox" class="full clearfix border_t">

    			 <label style="margin-top: -1px;">Select Scheduling Time</label>
    			 <div id="schedulingTimeBoxPicker">
				 </div>

                </div>

<?php } ?>


            <div style="padding-top: 5px !important; display: block; clear: left;" id="messageDiv" class="field">
				<label style="padding-bottom: 10px !important;" for="message">Message<em class="required">*</em></label>
				<textarea id="message" name="message" style="width: 470px; height: 150px;"></textarea>
			</div>

			<div id="file-uploader-demo1" style="display: block; margin-top: 20px !important;" >
				<noscript>
					<p>Please enable JavaScript to use file uploader.</p>
				</noscript>
			</div>

			<?php if(isset($_REQUEST['inResponseTo'])) { ?>
				<a style="margin-top: 5px;" href="javascript:;" id="submitMessage" class="btn-icon btn-plus"><span></span>Post Reply</a>
				<a style="margin-top: 5px;" href="javascript:;" id="replyAndClose" class="btn-icon btn-minus btn-grey"><span></span>Post Reply & Close</a>
				<br/><br/><span style="padding-left: 7px; padding-right: 7px;"><b>Or Reassign on reply: </b></span>
				<select id="replyAndReassign">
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
			<?php } else { ?>
				<?php if(strpos($userSendingMessage->company, 'Rex') !== false) { ?>
					Rex Private? <input type="checkbox" name="rexOnly" id="rexOnly" style="display: inline;"/><br/><br/>
				<?php } ?>
				<a style="margin-top: 5px;" href="javascript:;" id="submitMessage" class="btn-icon btn-plus"><span></span>Submit Message</a>
			<?php } ?>

			<?php

			    if(isset($inResponseTo))
			    {
			        $previousMessages = $messagesTable->fetchMessagesRelatedTo($inResponseTo);
			        echo "<div style=\"width: 500px !important; overflow: auto; margin-top: 15px !important;\">";
			        echo "<h3 style='font-size: 13px; margin-bottom: 5px;'>Previous Messages</h3>";
			        foreach($previousMessages as $previousMessage)
			        {
			?>

			    <h4 class="head" style="font-size: 11px;"> <span class="noColor"><?php echo MiscMessaging::getMessagingTypeNameFromId($previousMessage->message_type_id); ?> ::</span> <?php echo $previousMessage->subject; ?></h4>

			    <div class="postedByDate" style="margin: 1px 0 5px 0 !important;">Posted by <span class="messageSubject noHover"><?php echo Login::getSpecificUserInfo($previousMessage->user_id, 'Full Name'); ?></span>
			    on <span class="messageAuthor"><?php echo date("m-d-Y", strtotime($previousMessage->date_added)); ?></span></div>

			    <span class="messageBody"><?php echo MiscMessaging::cleanDisplayInput($previousMessage->message) ; ?></span>

			<?php } echo "</div>"; } ?>


	</form>

</div>

<div id="right_box">

		<?php
                    if(isset($projectManagersArray) && count($projectManagersArray) > 0)
                    {
                        if($subset)
                            $subStr = "{$subset['name']}";
                        else
                            $subStr = "";
                        //echo "<p style='padding-top: 25px;'>In project: <span class=\"messageSubject\">{$projectManagersArray['code']}</span></p>";
                        //echo "<p style='padding-top: 10px;'>Review and add project managers for <b>{$projectManagersArray['code']} $subStr</b> by clicking below.";
                        echo "<ul class=\"managersList\">";
			if(!empty($projectManagersArray['production_coordinator_rex'])) echo "<li><span id=\"manager_{$projectManagersArray['production_coordinator_rex']}\" style='padding-top: 5px;' class=\"userExtraAdd\">Rex Coordinator: <span id=\"" . Login::getSpecificUserInfo($projectManagersArray['production_coordinator_rex'], 'email') . "\" class=\"messageSubject\">" . Login::getSpecificUserInfo($projectManagersArray['production_coordinator_rex'], 'Full Name') . "</span></span></li>";
                        if(!empty($projectManagersArray['production_coordinator_topps'])) echo "<li><span id=\"manager_{$projectManagersArray['production_coordinator_topps']}\" style='padding-top: 5px;' class=\"userExtraAdd\">Topps Coordinator: <span id=\"" . Login::getSpecificUserInfo($projectManagersArray['production_coordinator_topps'], 'email') . "\" class=\"messageSubject\">" . Login::getSpecificUserInfo($projectManagersArray['production_coordinator_topps'], 'Full Name') . "</span></span></li>";
                        if(!empty($projectManagersArray['assistant_brand_manager'])) echo "<li><span id=\"manager_{$projectManagersArray['assistant_brand_manager']}\" class=\"userExtraAdd\">Asst. Brand Manager: <span id=\"" . Login::getSpecificUserInfo($projectManagersArray['assistant_brand_manager'], 'email') . "\" class=\"messageSubject\">" . Login::getSpecificUserInfo($projectManagersArray['assistant_brand_manager'], 'Full Name') . "</span></span></li>";
                        if(!empty($projectManagersArray['art_director'])) echo "<li><span id=\"manager_{$projectManagersArray['art_director']}\" class=\"userExtraAdd\">Art Director: <span id=\"" . Login::getSpecificUserInfo($projectManagersArray['art_director'], 'email') . "\" class=\"messageSubject\">" . Login::getSpecificUserInfo($projectManagersArray['art_director'], 'Full Name') . "</span></span></li>";
                        if(!empty($projectManagersArray['lead_designer'])) echo "<li><span id=\"manager_{$projectManagersArray['lead_designer']}\" class=\"userExtraAdd\">Designer 1: <span id=\"" . Login::getSpecificUserInfo($projectManagersArray['lead_designer'], 'email') . "\" class=\"messageSubject\">" . Login::getSpecificUserInfo($projectManagersArray['lead_designer'], 'Full Name') . "</span></span></li>";
                        if(!empty($projectManagersArray['subject_list_editor'])) echo "<li><span id=\"manager_{$projectManagersArray['subject_list_editor']}\" class=\"userExtraAdd\">Editor: <span id=\"" . Login::getSpecificUserInfo($projectManagersArray['subject_list_editor'], 'email') . "\" class=\"messageSubject\">" . Login::getSpecificUserInfo($projectManagersArray['subject_list_editor'], 'Full Name') . "</span></span></li>";
                        echo "</ul>";
                        //echo "</p>";
                    }
                ?>

<table cellpadding="0" cellspacing="0" id="recipientsTable" >
                      <thead>
                        <tr>
                          <th>Name</th>
                          <th>Email</th>
						  <th></th>
                        </tr>
                      </thead>
                      <tbody id="table_body">
                        <?php foreach($users as $user) {

                                if(in_array($user['email'], $shownUsers))
                                    continue;
                                else
                                    $shownUsers[] = $user['email'];
                        ?>
                            <tr class="user" id="<?php echo $user['id']; ?>">
                                  <td><?php echo $user['first_name'] . " " . $user['last_name']; ?></td>
                                  <td class="email"><a class="addRecipient" href="javascript:;"><?php echo $user['email']; ?></a></td>
								  <td>
									  <?php if(!isset($inResponseTo)) { ?><img class="assignToUser" title="Assign to user" src="images/point_left.png"/><?php } ?>
									  <img class="ccUser" title="CC user" src="images/cc_user.png" />
								  </td>
                            </tr>
                        <?php } ?>
            		  </tbody>
            </table>
</div>
</div>
</div>
</div>
<script type="text/javascript">

    var recipientsArray = new Array();
    var assignedTo = "";
    var message_type_idText = "";
	var attachmentsArr = new Array();
	var pasted = false;
    var from_url = <?php echo (isset($FromURL) && !empty($FromURL)) ? "'{$FromURL}'" : 'null'; ?>;
    var message_types_map = <?php echo json_encode($message_types_map); ?>;

	<?php if(isset($_REQUEST['inResponseTo'])) { ?>

	$("#replyAndClose").live("click", function() {

		var closingNote = $("#message").val();
		$("#replyAndClose").fadeOut("fast");
		$("#submitMessage").fadeOut("fast");
		$("#replyAndReassign").fadeOut("fast");

	    $.ajax({
			type: "POST",
			url: "class.miscMessagingFunctions.php",
			dataType: "html",
			data: "changeStatus=1&messageId=<?php echo $_GET['inResponseTo']; ?>&closingNote=" + encodeURIComponent(closingNote) + "",
			success: function(response) {
				//alert(response);
			    window.location = "message.php?messageId=<?php echo $_GET['inResponseTo']; ?>";
			}
	   });
	});

	$("#replyAndReassign").live("change", function() {

		var closingNote = $("#message").val();
		var assignTo = $("#replyAndReassign").val();

		if(closingNote.length <= 5)
		{
			alert('Please enter a new message.');
			return;
		}

		$("#replyAndReassign").fadeOut("fast");
		$("#submitMessage").fadeOut("fast");
		$("#replyAndClose").fadeOut("fast");

	    $.ajax({
			type: "POST",
			url: "class.miscMessagingFunctions.php",
			dataType: "html",
			data: "replyAndReassign=" + assignTo + "&messageId=<?php echo $_GET['inResponseTo']; ?>",
			success: function() {
				$("#submitMessage").click();
			}
	   });
	});

	<?php } ?>

	$(document).ready(function() {

		function createUploader(){
            var uploader = new qq.FileUploader({
                element: document.getElementById('file-uploader-demo1'),
                action: 'upload.php',
				onComplete: function(id, fileName, responseJSON) {
                    //console.log(responseJSON);
                    if(responseJSON.success === true) {
                        attachmentsArr.push(responseJSON["fileName"]);
                    } else {
                        alert('There was an error adding this attachment. Please try again.');
                    }
				}
            });
        }

        window.onload = createUploader;

       <?php if(isset($subsetId)) { ?>
            getSubsetsFromProject(<?php echo $projectManagersArray['id']; ?>);
       <?php } ?>

       $.ajax({
            type: "POST",
            dataType: "json",
            url: "class.miscMessagingFunctions.php",
            data: "getActiveProjects=1",
            success: function(projectsjson) {

                $("#projectSelect").append("<option value=\"0\">Project</option>");
                $.each(projectsjson, function() {

                    $("#projectSelect").append("<option value=\"" + this['id'] + "\">" + this['code'] + "</option>");
                });
            }
       });

       $("#projectSelect").live("change", function() {

            var projectId = $(this).val();
            $("#subsetSelect").empty();
			$("#include_coordinators_box").fadeIn();
            getSubsetsFromProject(projectId);
            $("#subsetPickerBox").fadeIn();

			$.ajax({
                type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "json",
                data: "getCoordinatorsAndSubscribers=" + projectId + "",
                success: function(json) {
                    //alert(json);
					$(".managersList").fadeOut().remove();

					var managersList = "<ul class=\"managersList\">";

						if(json['production_coordinator_rex']['fullName'] != "") managersList += "<li><span id=\"manager_" + json['production_coordinator_rex']['id'] + "\" style='padding-top: 5px;' class=\"userExtraAdd\">Rex Coordinator: <span id=\"" + json['production_coordinator_rex']['email'] + "\" class=\"messageSubject\">" + json['production_coordinator_rex']['fullName'] + "</span></span></li>";
                        if(json['production_coordinator_topps']['fullName'] != "") managersList += "<li><span id=\"manager_" + json['production_coordinator_topps']['id'] + "\" style='padding-top: 5px;' class=\"userExtraAdd\">Topps Coordinator: <span id=\"" + json['production_coordinator_topps']['email'] + "\" class=\"messageSubject\">" + json['production_coordinator_topps']['fullName'] + "</span></span></li>";
                        if(json['assistant_brand_manager']['fullName'] != "") managersList += "<li><span id=\"manager_" + json['assistant_brand_manager']['id'] + "\" class=\"userExtraAdd\">Asst. Brand Manager: <span id=\"" + json['assistant_brand_manager']['email'] + "\" class=\"messageSubject\">" + json['assistant_brand_manager']['fullName'] + "</span></span></li>";
                        if(json['art_director']['fullName'] != "") managersList += "<li><span id=\"manager_" + json['art_director']['id'] + "\" class=\"userExtraAdd\">Art Director: <span id=\"" + json['art_director']['email'] + "\" class=\"messageSubject\">" + json['art_director']['fullName'] + "</span></span></li>";
                        if(json['lead_designer']['fullName'] != "") managersList += "<li><span id=\"manager_" + json['lead_designer']['id'] + "\" class=\"userExtraAdd\">Designer 1: <span id=\"" + json['lead_designer']['email'] + "\" class=\"messageSubject\">" + json['lead_designer']['fullName'] + "</span></span></li>";
                        if(json['subject_list_editor']['fullName'] != "") managersList += "<li><span id=\"manager_" + json['subject_list_editor']['id'] + "\" class=\"userExtraAdd\">Editor: <span id=\"" + json['subject_list_editor']['email'] + "\" class=\"messageSubject\">" + json['subject_list_editor']['fullName'] + "</span></span></li>";


					var i = 0;
					$.each(json['subscribers'], function(index, value) {
						if(i == 0) { managersList += "<li style='margin-top: 10px;'><b>Auto Subscribers</b></li>"; }
						managersList += "<li>" + json["subscribers"][index]["fullName"] + "</li>";
						i++;
					});

					managersList += "</ul>";

					$("#right_box").prepend(managersList);
                }
            });

        });

       function getSubsetsFromProject(projectId)
       {
            $("#subsetSelect").append("<option value=\"0\">Subset</option>");

            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                dataType: "html",
                data: "getSubsetsFromProject=1&projectId=" + projectId + "",
                success: function(msg) {

                    $("#subsetSelect").append(msg);
                }
            });
       }

       recipientsArray = new Array();
       assignedTo = "";
       message_type_idText = "";

       $("#schedulingTimeBoxPicker").datepicker();

       $("#submitMessage").live("click", function() {

			$("#submitMessage").fadeOut("fast");
			$("#replyAndClose").fadeOut("fast");
			$("#replyAndReassign").fadeOut("fast");

            var subject = $("#subject").val();
            var nag_start_date = "";
            var cardId = "";

            if(subject.length == 0) { alert("Please enter a subject."); $("#submitMessage").fadeIn("fast"); return; }

            var message_type_id = '<?php if(isset($message) && $message) { echo $message->message_type_id; } ?>';

            <?php if (isset($message_type_id)) { // coming from a specific project/subset page ?>

                message_type_id = '<?php echo $message_type_id; ?>';

                <?php if($type == 'Subset Panel Note') { ?>

                    var cardId = $("#cardId").val();

                    if(cardId != "")
                    {
                        checkCardId(cardId);

                        if(cardIdCheck == false)
                        {
                            alert("The Card ID provided does not exist.");
			                $("#submitMessage").fadeIn("fast");
                            return;
                        }
                    }

                <?php } ?>


            <?php }

                  if(!isset($inResponseTo)) { // coming from a general page ?>

                message_type_id = $("#message_type_id").val();
                message_type_idText = $("#message_type_id option:selected").text();
                if(message_type_idText == 'Select Module' || message_type_idText == 'Select Type' || message_type_idText == "") { alert("Please select a message type."); $("#submitMessage").fadeIn("fast"); return; }

                <?php if(!isset($message_type_id)) { ?>

                    var nag_start_date = $("#nag_start_date").val();

                <?php } ?>


            <?php } ?>

           var projectSelect = $("#projectSelect").val();

            var message = $("#message").val();

            if(message_types_map && message_type_id && message_types_map[message_type_id] && message_types_map[message_type_id]['name'] == 'Request For Text') {
                if(!projectSelect || projectSelect == 0) {
                    alert("Please provide a project to request text for.");
                    $("#submitMessage").fadeIn("fast");
                    return;
                }
                message = message + "<br/><br/><a target='_blank' href='<?php echo URL_APPLICATION_BASE; ?>DataRepository/dataRepository.php?request_for_text_message_id=-REQUESTidHOLDER-&projectId="+projectSelect+"'>Upload Text</a>";
            } else if(from_url) {
                message = message + "<br/><br/><a href='"+from_url+"'>Page where issue originated</a>";
            }

            var recipientsStr = "";

            $.each(recipientsArray, function(key, val) {
                recipientsStr = recipientsStr + '__glue__' + val;
            });

            <?php
                if(isset($typeId))
                    echo "var typeId = \"{$typeId}\"";
                else
                    echo "var typeId = '0'";
            ?>

            if(message_type_idText == 'Project Note')
            {
                typeId = projectSelect;
            }
            else if(message_type_idText == 'Files Sent')
            {
                typeId = $("#fileTypesSelect").val();
            }
            else if(message_type_idText == 'Scheduling')
            {
                typeId = $("#schedulingTimeBoxPicker").datepicker({ dateFormat: 'yy-mm-dd' }).val();
            }

			<?php if(!isset($inResponseTo)) { // coming from a general page ?>
                if(assignedTo == "") { alert("Please assign this message to an individual."); $("#submitMessage").fadeIn("fast"); return; }
            <?php } ?>

            var subsetSelect = $("#subsetSelect").val();
            var panelSelect = $("#panelSelect").val();

			var attachmentsStr = "";

			$.each(attachmentsArr, function() {

				attachmentsStr += this + "__glue__";
			});

			if($("#rexOnly").is(":checked"))
			{
				var rexOnly = '1';
			}
			else
			{
				var rexOnly = '0';
			}

			if($("#include_coordinators").is(":checked"))
			{
				var include_coordinators = '1';
			}
			else
			{
				var include_coordinators = '0';
			}

			<?php if(isset($message) && $message && $message->rex_only == 1) { echo "rexOnly = '1';"; } ?>

            $.ajax({
                type: "POST",
                dataType: "html",
                url: "message_send_process.php",
                data: "subject=" + encodeURIComponent(subject) + "&message_type_id=" + encodeURIComponent(message_type_id) + "&message=" + encodeURIComponent(message) + "<?php if(isset($inResponseTo)) echo "&inResponseTo={$inResponseTo}"; ?>&recipients=" + encodeURIComponent(recipientsStr) + "&message_category_id=" + encodeURIComponent(typeId) + "&assignedTo=" + encodeURIComponent(assignedTo) + "&nag_start_date=" + encodeURIComponent(nag_start_date) + "&cardId=" + cardId + "&projectSelect=" + encodeURIComponent(projectSelect) + "&subsetSelect=" + encodeURIComponent(subsetSelect) + "&panelSelect=" + encodeURIComponent(panelSelect) + "&attachments=" + encodeURIComponent(attachmentsStr) + "&rexOnly=" + encodeURIComponent(rexOnly) + "&include_coordinators=" + encodeURIComponent(include_coordinators) + "",
                success: function(msg) {
                    //alert(msg); return;
                    <?php if($show_as_popup) { ?>
                        window.close();
                    <?php } ?>
					window.location = "message.php?messageId=" + msg + "";
                }
           });

       });

       function checkCardId(cardId) {

             $.ajax({
                type: "POST",
                dataType: "html",
                async: false,
                url: "class.miscMessagingFunctions.php",
                data: "checkCardId=" + cardId + "&subsetPanelId=<?php if(isset($subsetPanelId)) echo $subsetPanelId; ?>",
                success: function(msg) {
                    //alert(msg);
                    if(msg == 'exists')
                    {
                        cardIdCheck = true;
                    }
                    else
                    {
                        cardIdCheck = false;
                    }
                }
            });
       }

        $(".userExtraAdd").live("click", function() {
           var userIdArr = $(this).attr('id').split('_');
           var userId = userIdArr[1];
           var recipientEmail = $(this).children('.messageSubject').attr('id');
           assignOrRecipient(userId, recipientEmail);
        });

        $(".addRecipient").live("click", function() {
            var recipientToAddId = $(this).parent().parent().attr('id');
            var recipientToAddEmail = $(this).parent().parent().children('.email').children('.addRecipient').html();
            assignOrRecipient(recipientToAddId, recipientToAddEmail);
        });

		$(".assignToUser").live("click", function() {
            var recipientToAddId = $(this).parent().parent().attr('id');
            var recipientToAddEmail = $(this).parent().parent().children('.email').children('.addRecipient').html();
            assignToUser(recipientToAddId, recipientToAddEmail);
			$("#recipientsTable_filter").find("input:text").val('').focus();
        });

		$(".ccUser").live("click", function() {
            var recipientToAddId = $(this).parent().parent().attr('id');
            var recipientToAddEmail = $(this).parent().parent().children('.email').children('.addRecipient').html();
            ccUser(recipientToAddId, recipientToAddEmail);
			$("#recipientsTable_filter").find("input:text").val('').focus();
        });

        function assignOrRecipient(recipientToAddId, recipientToAddEmail)
        {
            AttentionBox.showMessage("Assign message to this individual or add as a recipient?",
            {
                modal  : true,
                buttons :
                [
					{ caption : "Assign To" },
                    { caption : "Add CC" },
                    { caption : "Cancel", cancel: true, important : true }
                ],
                callback: function(actionType)
                {
                    if(actionType == 'Assign To')
                    {
                        assignToUser(recipientToAddId, recipientToAddEmail);
                    }
                    else if(actionType == 'Add CC')
                    {
                        ccUser(recipientToAddId, recipientToAddEmail);
                    }
                }
            });

			$("#recipientsTable_filter").find("input:text").val('').focus();
        }

		function assignToUser(recipientToAddId, recipientToAddEmail)
		{
			$("#assignedTo").empty().append("<span class='emailAssigned' id='idInAssignedList_" + recipientToAddId + "'>" + recipientToAddEmail + "</span>");
            assignedTo = recipientToAddId;

            $(".recipientsAssignedKnowledge").fadeOut();

            if($.inArray(recipientToAddId, recipientsArray) == -1)
            {
                $("#recipientsList").append("<span class='emailInList' id='idInList_" + recipientToAddId + "'>" + recipientToAddEmail + "</span>");
                recipientsArray.push(recipientToAddId);

                if(recipientsArray.length == 1)
                {
                    $(".recipientsKnowledge").fadeOut();
                }
            }
		}

		function ccUser(recipientToAddId, recipientToAddEmail)
		{
			if($.inArray(recipientToAddId, recipientsArray) == -1)
            {
                $("#recipientsList").append("<span class='emailInList' id='idInList_" + recipientToAddId + "'>" + recipientToAddEmail + "</span>");
                recipientsArray.push(recipientToAddId);

                if(recipientsArray.length == 1)
                {
                    $(".recipientsKnowledge").fadeOut();
                }
            }
		}

		<?php
			if($filterToBugMessageType)
			{
				foreach($rexDevelopers as $devUserId => $devUserEmail)
				{
					echo "ccUser({$devUserId}, '{$devUserEmail}');";
				}

				echo "assignToUser(24, 'krio@collectfanatics.com');";
			}
			else if(isset($_REQUEST['force_assign_to_user']) && $_REQUEST['force_assign_to_user'])
			{
			    $forceToUser = $usersTable->fetchById($_REQUEST['force_assign_to_user']);
			    if($forceToUser) {
			        echo "assignToUser({$forceToUser->id}, '{$forceToUser->email}');";
			    }
			}
		?>

        $("#message_type_id").live("change", function() {

            var message_type_id = $(this).val();
            var message_type_name = $('#message_type_id option:selected').text();

            $("#nagStartDateBox").fadeOut();
            $("#projectPickerBox").fadeOut();
            $("#fileTypesBox").fadeOut();
            $("#schedulingTimeBox").fadeOut();


            if(message_type_name == 'Files Sent')
            {
                $.ajax({
                    type: "POST",
                    dataType: "json",
                    url: "class.miscMessagingFunctions.php",
                    data: "getFilesSentTypes=1",
                    success: function(filetypesjson) {

                        $.each(filetypesjson, function() {

                            $("#fileTypesSelect").append("<option value=\"" + this['id'] + "\">" + this['name'] + "</option>");
                        });
                    }
               });

                $("#fileTypesBox").fadeIn();
            }
            else if(message_type_name == 'Scheduling')
            {
                $("#schedulingTimeBox").fadeIn();
            }
            else
            {
                $.ajax({
                    type: "POST",
                    dataType: "html",
                    url: "class.miscMessagingFunctions.php",
                    data: "getNagSetBy=" + message_type_id + "",
                    success: function(msgS) {

                        var nag_set_by = msgS;

                        if(nag_set_by == "user")
                        {
                            //$("#nagStartDateBox").fadeIn();
                        }
                    }
               });
            }

            $("#projectPickerBox").fadeIn();
        });

        $(".emailInList").live("click", function() {
           $(this).fadeOut();
           var userIdArr = $(this).attr('id').split('_');
           var userId = userIdArr[1];

           recipientsArray = jQuery.grep(recipientsArray, function(value) {
               return value != userId;
           });
        });

        $(".emailAssigned").live("click", function() {

        	var userIdArr = $(this).attr('id').split('_');
            var userId = userIdArr[1];
            $(this).remove();

            assignedTo = "";
         });

         $('#recipientsTable').dataTable( {
                		//"aaSorting": [],
                        "aaSorting": [[0,'asc'], [1,'asc']],
                        "iDisplayLength": 7,
                        "aoColumns": [
                        { "bVisible": false },
                        null,
						null
                		],
                        "bAutoWidth": false
       });
    });
</script>
<?php include('../includes/footer.php'); ?>