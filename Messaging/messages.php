<?php

    require_once('../login/loginChecker.php');
    require_once('../includes/class.Messages.php');
 	require_once('../includes/class.Users.php');
    
    $currentByUserId = $_SESSION['Login']['UserID'];
    $messagesTable = new Messages();     
    $usersTable = new Users();
    $projectsTable = new Projects();
	$users = $usersTable->fetchAllUsers();
	
	$userSendingMessage = $usersTable->fetchById($currentByUserId);
    
    if(isset($_GET['showClosed']))
	    $showClosed = true;
    else
	    $showClosed = false;
	
    $messages = $messagesTable->getUserMessages($currentByUserId, $showClosed);   
    $subscriptions = $messagesTable->getUserSubscriptions($currentByUserId, $showClosed);  
    $messagesSent = $messagesTable->getUserSentMessages($currentByUserId, $showClosed);    
    $messagesClosed = $messagesTable->getUserClosedMessages($currentByUserId);
    $message_types_res = mysql_query("SELECT * FROM message_types ORDER BY name");
    $projects = $projectsTable->fetchActiveAndNotShipped('code');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF:: Messaging Center</title>        
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
	<script src="../ProofReviewCenter/js/attention_box-min.js"></script>
	<link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <style type="text/css">
        .openProject { border-bottom: none; color: #067EBD; text-decoration: none; }
        .openProject:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
        #main_content { min-height: 350px;}
		#inbox a {
			color: #067EBD;
			text-decoration: none;
		}
		#inbox a:hover {
			border-bottom: 1px dotted #067EBD;
		}
        #search_messages { padding: 1px 5px; max-width: 50px; }
        #created_date__filter_input { width: 70px; }
        #dropdown_filters span { margin-right: 15px; }
        #dropdown_filters_button { float: right; color: #067EBD; text-decoration: none; font-weight: 300; font-size: 12px; margin-top: 18px; }
        #dropdown_filters_button:hover { text-decoration: underline; }
        #dropdown_filters {
            display: none;
            padding-left: 20px;
            padding-top: 15px;
            padding-bottom: 20px;
            margin-bottom: 20px;
            margin-top: 5px;
            box-shadow: 0 0 8px 2px #888;
            z-index: 12;
            background-color: #f5f5f5;
        }
        #filters_container {
            display: none;
        }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">
    <?php include('message_menu.php'); ?>
    <a href="javascript:;" id="dropdown_filters_button">Filters</a>
<div id="messaging_center">
<div id="messaging_box_menu">
<div id="dropdown_filters">
    <span>Created By</span>
    <select id="created_by__filter_select">
        <option value=""></option>
        <?php
            foreach($users as $user) {
                echo "<option value=\"{$user['id']}\">{$user['first_name']} {$user['last_name']}</option>";
            }
        ?>
    </select>
    <br/>
    <span>Assigned To</span>
    <select id="assigned_to__filter_select">
        <option value=""></option>
        <?php
            foreach($users as $user) {
                echo "<option value=\"{$user['id']}\">{$user['first_name']} {$user['last_name']}</option>";
            }
        ?>
    </select>
    <br/>
    <span>Message Type</span>
    <select id="message_type__filter_select">
        <option value=""></option>
        <?php
            while($message_type_row = mysql_fetch_assoc($message_types_res)) {
                echo "<option value=\"{$message_type_row['id']}\">{$message_type_row['name']}</option>";
            }
        ?>
    </select>
    <br/>
    <span>Project</span>
    <select id="project__filter_select">
        <option value=""></option>
        <?php
            foreach($projects as $project) {
                echo "<option value=\"{$project['id']}\">{$project['code']}</option>";
            }
        ?>
    </select>
    <br/>
    <span>Status</span>
    <select id="current_status__filter_select">
        <option value=""></option>
        <option value="open">Open</option>
        <option value="addressed">Addressed</option>
    </select>
    <br/>
    <span>Created Date</span>
    <input type="text" id="created_date__filter_input"/>
    <br/>
    <span>Has Text</span>
    <input type="text" id="has_text__filter_input"/>
    <br/>
    <span>Include replies?</span>
    <input type="checkbox" id="include_replies__filter_checkbox"/>
    <br/>
    <a href="javascript:;" class="button2" id="search_messages">Search</a>
</div>
<a id="assignments_button" href="javascript:;">My Assignments</a> |
<a id="subscriptions_button" href="javascript:;">My Inbox &amp; Subscriptions</a> |
<a id="sent_button" href="javascript:;">My Sent Messages</a> |
<a id="closed_button" href="javascript:;">My Recently Closed Messages</a>
</div>
<div id="inbox">
<div id="filters_container">
<h4 class="head" style="display: block; clear: both; padding-top: 15px;">Search Results</h4>
    <div class="viewList">
        <table cellpadding="0" cellspacing="0" id="filters_table">
            <thead>
                <tr>
                    <th width="70">From</th>
                    <th width="100">Type</th>
                    <th>Subject</th>
		            <th width="60">Project</th>
                    <th width="80">Assignment</th>
                    <th width="110">Date</th>
                </tr>
            </thead>
            <tbody id="filters_container_body"></tbody>
        </table>
    </div>
</div>
<div id="assignments_container"> 
<h4 class="head" style="display: block; clear: both; padding-top: 15px;">My Assignments</h4>
    <div class="viewList">        
        <?php if(mysql_num_rows($messages) > 0) { ?> 
        <table cellpadding="0" cellspacing="0" id="inbox_messages"> 
            <thead> 
                <tr> 
                    <th width="70">From</th> 
                    <th width="100">Type</th> 
                    <th>Subject</th>
		            <th width="60">Project</th>
                    <th width="220">Actions</th> 
                    <th width="110">Date</th>                     
                </tr> 
            </thead> 
            <tbody id="inbox_body">
            <?php while($message = mysql_fetch_assoc($messages)) { ?>
                <tr id="assign_<?php echo $message['id']; ?>" class="new author">
                    <?php
                        $fullNameArr = explode(' ', Login::getSpecificUserInfo($message['user_id'], 'Full Name'));
						$abbrvName = $fullNameArr[0][0] . '. ' . $fullNameArr[1];

                        echo "<td class=\"from\">$abbrvName</td>";
                    ?>
                    <td class="type <?php echo str_replace(' ', '', $message['name']); ?>"><?php echo $message['name']; ?></td>
                    <td class="subject"><a href="message.php?messageId=<?php echo $message['id']; ?>"><?php echo $message['subject']; ?></a></td>
		            <td class="project"><?php echo $messagesTable->fastLookup('projects', 'code', $message['link_project_id']); ?></td>
                    <td class="actions">
                        <a href="message.php?messageId=<?php echo $message['id']; ?>">
						  <img title="Reply" class="msg_reply" src="images/reply.png"/>
                        </a>
                        <img title="Close Message" style="width: 14px;" class="msg_close" src="../images/delete.png"/>
						
						<?php if($message['assigned_to'] == $currentByUserId) { ?>
							<select id="changeAssignment">
								<option value="">Reassign Message</option>
								<?php 
									foreach($users as $user) 
									{
										echo "<option value=\"{$user['id']}\">{$user['first_name']} {$user['last_name']}</option>";
									}
								?>
							</select>
						<?php } ?>
					</td>
                    <td class="date"><?php echo date("m/d/Y g:i A", strtotime($message['date_added'])); ?></td>
                </tr>
            <?php } ?>
      		</tbody>
        </table>
        <?php 
           } else { echo "You currently have no assignments."; }
        ?>     
    </div>
</div>
  
<div id="subscriptions_container">   
<h4 class="head" style="display: block; clear: both; padding-top: 15px;">My Inbox &amp; Subscriptions</h4>
    <div class="viewList">  
        <?php if(mysql_num_rows($subscriptions) > 0) { ?>      
        <table cellpadding="0" cellspacing="0" id="inbox_subscriptions"> 
            <thead> 
                <tr> 
                    <th width="70">From</th> 
                    <th width="100">Type</th> 
                    <th>Subject</th>
		            <th width="60">Project</th>
                    <th width="80">Actions</th> 
                    <th width="80">Assignment</th>
                    <th width="110">Date</th>                     
                </tr> 
            </thead> 
            <tbody id="inbox_subscriptions_body">
            <?php $message = null; 
            
                  while($message = mysql_fetch_assoc($subscriptions)) { 
					
					if($message['rex_only'] == 1 && strpos($userSendingMessage->company, 'Rex') === false) 
					{ 
						continue;
					}
			?>
                <tr id="<?php echo $message['id']; ?>" class="new author">
                
                    <?php

						$fullNameArr = explode(' ', Login::getSpecificUserInfo($message['user_id'], 'Full Name'));
						$abbrvName = $fullNameArr[0][0] . '. ' . $fullNameArr[1];
                        
                        echo "<td class=\"from\">$abbrvName</td>";
                        
                    ?>
                    <td class="type <?php echo str_replace(' ', '', $message['name']); ?>"><?php echo $message['name']; ?></td>
                    <td class="subject"><a href="message.php?messageId=<?php echo $message['id']; ?>"><?php echo $message['subject']; ?></a></td>
		    <td class="project"><?php echo $messagesTable->fastLookup('projects', 'code', $message['link_project_id']); ?></td>
                    <td class="actions"><a href="message.php?messageId=<?php echo $message['id']; ?>">
						<img title="Reply" class="msg_reply" src="images/reply.png"/></a>
						<img title="Hide Message" class="msg_hide" src="../images/icons/trash.png"/>
						
					</td>
                    <td class="assigned_to"><?php echo Login::getSpecificUserInfo($message['assigned_to'], 'Full Name'); ?></td>
                    <td class="date"><?php echo date("m/d/Y g:i A", strtotime($message['date_added'])); ?></td>
                </tr>
                
            <?php } 
                ?>
      		</tbody>
        </table> 
        
        <?php 
           } else { echo "Your inbox is currently empty. You can subscribe to messages by viewing them and clicking the 'Subscribe' button."; }
        ?>   
    </div>
</div> 

<div style="display: none;" id="closed_container">     
<h4 class="head" style="display: block; clear: both; padding-top: 15px;">My Recently Closed Messages</h4>
    <div class="viewList">        
        <?php if(mysql_num_rows($messagesClosed) > 0) { ?>   
        <table cellpadding="0" cellspacing="0" id="inbox_messages_closed"> 
            <thead> 
                <tr> 
                    <th width="70">From</th> 
                    <th width="150">Type</th>
                    <th>Subject</th>
		    		<th width="60">Project</th>
                    <th width="110">Date</th>                     
                </tr> 
            </thead> 
            <tbody id="inbox_body">
            <?php while($messageClosed = mysql_fetch_assoc($messagesClosed)) { 
					
					if($messageClosed['rex_only'] == 1 && strpos($userSendingMessage->company, 'Rex') === false) 
					{ 
						continue;
					}
					
				?>
                <tr id="sent_<?php echo $messageClosed['id']; ?>" class="new author">
                
                    <?php

						$fullNameArr = explode(' ', Login::getSpecificUserInfo($messageClosed['user_id'], 'Full Name'));
						$abbrvName = $fullNameArr[0][0] . '. ' . $fullNameArr[1];
                        
                        echo "<td class=\"from\">$abbrvName</td>";
                        
                    ?>
                    <td class="type <?php echo str_replace(' ', '', $messageClosed['name']); ?>"><?php echo $messageClosed['name']; ?></td>
                    <td class="subject"><a href="message.php?messageId=<?php echo $messageClosed['id']; ?>"><?php echo $messageClosed['subject']; ?></a></td>
		    		<td class="project"><?php echo $messagesTable->fastLookup('projects', 'code', $messageClosed['link_project_id']); ?></td>
                    <td class="date"><?php echo date("m/d/Y g:i A", strtotime($messageClosed['date_added'])); ?></td>
                </tr>
            <?php } ?>
      		</tbody>
        </table>  
        <?php 
           } else { echo "You have no recently closed messages."; }
        ?>   
    </div>
</div> 

<div style="display: none;" id="sent_container">     
<h4 class="head" style="display: block; clear: both; padding-top: 15px;">My Sent Messages</h4>
    <div class="viewList">        
        <?php if(mysql_num_rows($messagesSent) > 0) { ?>   
        <table cellpadding="0" cellspacing="0" id="inbox_messages_sent"> 
            <thead> 
                <tr> 
                    <th width="70">From</th> 
                    <th width="150">Type</th>
                    <th>Subject</th>
		    <th width="60">Project</th>
		    <th width="80">Assignment</th>
                    <th width="50">Reply</th> 
                    <th width="110">Date</th>                     
                </tr> 
            </thead> 
            <tbody id="inbox_body">
            <?php while($messageSent = mysql_fetch_assoc($messagesSent)) { ?>
                <tr id="sent_<?php echo $messageSent['id']; ?>" class="new author">
                
                    <?php

						$fullNameArr = explode(' ', Login::getSpecificUserInfo($messageSent['user_id'], 'Full Name'));
						$abbrvName = $fullNameArr[0][0] . '. ' . $fullNameArr[1];
                        
                        echo "<td class=\"from\">$abbrvName</td>";
                        
                    ?>
                    <td class="type <?php echo str_replace(' ', '', $messageSent['name']); ?>"><?php echo $messageSent['name']; ?></td>
                    <td class="subject"><a href="message.php?messageId=<?php echo $messageSent['id']; ?>"><?php echo $messageSent['subject']; ?></a></td>
		    <td class="project"><?php echo $messagesTable->fastLookup('projects', 'code', $messageSent['link_project_id']); ?></td>
		    <td class="assigned_to"><?php echo Login::getSpecificUserInfo($messageSent['assigned_to'], 'Full Name'); ?></td>
                    <td class="actions"><a href="message.php?messageId=<?php echo $messageSent['id']; ?>"><img class="msg_reply" src="images/reply.png"/></a></td>
                    <td class="date"><?php echo date("m/d/Y g:i A", strtotime($messageSent['date_added'])); ?></td>
                </tr>
            <?php } ?>
      		</tbody>
        </table>  
        <?php 
           } else { echo "You have not posted any messages. Try clicking 'Compose' above."; }
        ?>   
    </div>
</div>
    
</div>

</div> <!-- END MESSAGING CENTER -->
<br />
<input type="checkbox" <?php if($showClosed == true) echo "checked='checked'"; ?> id="showClosed"/> Show closed messages

    </div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTEMT -->

<script type="text/javascript">
	
    $(document).ready(function() {
        
       $("#inbox_messages").tablesorter();  
       $("#inbox_messages_sent").tablesorter();
       
       $("#showClosed").live("click", function() {
	    
	    if($("#showClosed").is(":checked"))
	    {
		window.location = "messages.php?showClosed=1";
	    }
	    else
	    {
		window.location = "messages.php";
	    }
	});
        
       $("#assignments_button").click(function() {
        
           $("#subscriptions_container").fadeOut(); 
           $("#sent_container").fadeOut(); 
		   $("#closed_container").fadeOut(); 		
           $("#assignments_container").fadeIn();
           $('#filters_container').fadeOut();
       });
       
       $("#subscriptions_button").click(function() {
        
           $("#assignments_container").fadeOut(); 
           $("#sent_container").fadeOut(); 
		   $("#closed_container").fadeOut(); 	
           $("#subscriptions_container").fadeIn();
           $('#filters_container').fadeOut();
       });
       
       $("#sent_button").click(function() {
        
           $("#assignments_container").fadeOut(); 
           $("#subscriptions_container").fadeOut(); 
		   $("#closed_container").fadeOut(); 	
           $("#sent_container").fadeIn();
           $('#filters_container').fadeOut();
       });

	   $("#closed_button").click(function() {

           $("#assignments_container").fadeOut(); 
           $("#subscriptions_container").fadeOut();
		   $("#sent_container").fadeOut(); 	
		   $("#closed_container").fadeIn();
           $('#filters_container').fadeOut();
       });	
       
       $(".msg_close").live("click", function() {
            
            var messageIdArr = $(this).parent().parent().attr('id').split('_');
            var messageId = messageIdArr[1];
            
            /*$.ajax({
                    type: "POST",
                    url: "class.miscMessagingFunctions.php",
                    dataType: "html",
                    data: "changeStatus=1&messageId=" + messageId + "",
                    success: function() {
                        $("#assign_" + messageId + "").fadeOut();
                    }
            });*/
	    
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
				data: "changeStatus=1&messageId=" + messageId + "&closingNote=" + closingNote + "",
				success: function() {
				    $("#assign_" + messageId + "").fadeOut();
				}
			   });
			}
		    }
		});
       });
       
       $(".msg_hide").live("click", function() {
            
            var messageId = $(this).parent().parent().attr('id');
            
            $.ajax({
                type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "html",
                data: "hideMessage=" + messageId + "",
                success: function(msg) {
                    
                    if(msg == 'currentlyAssigned')
                    {
                        alert('You cannot hide a message that is currently assigned to you.');
                    }
                    else
                    {
                        $("#" + messageId + "").fadeOut();
                    }
                }
            });
       });

		
		$("#changeAssignment").bind("change", function() {
			
			var changeToUserId = $(this).val();
			var messageIdArr = $(this).parent().parent().attr('id').split('_');
            var messageId = messageIdArr[1];
            			
			$.ajax({
                type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "html",
                data: "changeAssignment=" + changeToUserId + "&messageId=" + messageId + "",
                success: function(msg) {
                    
                    
                }
            });
		});
		
    });

    $('#search_messages').click(function() {
        var req = '';
        req += 'created_by='+$('#created_by__filter_select').val();
        req += '&assigned_to='+$('#assigned_to__filter_select').val();
        req += '&message_type='+$('#message_type__filter_select').val();
        req += '&project='+$('#project__filter_select').val();
        req += '&current_status='+$('#current_status__filter_select').val();
        req += '&created_date='+$('#created_date__filter_input').val();
        req += '&has_text='+$('#has_text__filter_input').val();

        var include_replies = ($('#include_replies__filter_checkbox').is('checked')) ? 'true' : '';
        req += '&include_replies='+include_replies;

        $.ajax({
            type: "POST",
            url: "APIMessageFind.php",
            dataType: "json",
            data: req,
            success: function(data) {
                //console.log(data); return;
                var table_body = $('#filters_container_body');
                table_body.empty();

                $("#assignments_container").fadeOut();
                $("#subscriptions_container").fadeOut();
                $("#sent_container").fadeOut();
                $("#closed_container").fadeOut();
                $('#filters_container').fadeIn();

                $.each(data, function() {
                    if(!this.assigned_user) this.assigned_user = '';
                    if(!this.project_code) this.project_code = '';

                    var tr = $('<tr/>')
                        .append('<td>'+this.from_user+'</td>')
                        .append('<td>'+this.message_type+'</td>')
                        .append('<td><a target="_blank" href="message.php?messageId='+this.id+'">'+this.subject+'</a></td>')
                        .append('<td>'+this.project_code+'</td>')
                        .append('<td>'+this.assigned_user+'</td>')
                        .append('<td>'+this.date_added+'</td>');

                    table_body.append(tr);
                });
            }
        });
    });

    $('#dropdown_filters_button').click(function() {
        var that_button = $(this);
        var that_filters_wrap = $('#dropdown_filters');

        if(that_filters_wrap.is(':visible')) {
            that_filters_wrap.fadeOut();
            return;
        }

        that_filters_wrap.fadeIn();
    });
    
</script>

<?php include('../includes/footer.php'); ?>