<?php

    require_once('../includes/config.inc.php');
    require_once('../includes/class.Projects.php');
    require_once('../includes/class.Subsets.php');
	require_once('../includes/class.Users.php');
    require_once('../includes/class.Messages.php'); 
    require_once('../includes/class.SubsetPanels.php'); 
    require_once('class.miscMessagingFunctions.php');   
    
    $subsetId = mysql_real_escape_string($_GET['subsetId']);
    
    $messagesTable = new Messages();    
    $subsetsTable = new Subsets();
    $subsetPanelsTable = new SubsetPanels();
    $projectsTable = new Projects();
	$usersTable = new Users();
	@session_start();
    $projectIdBreadCrumb = $projectsTable->getProjectIdBySubsetid($subsetId);
    $projectBreadCrumb = $projectsTable->fetchById($projectIdBreadCrumb);
	$currentUserRow = $usersTable->fetchById($_SESSION['Login']['UserID']);
    
    $subset = $subsetsTable->fetchById($subsetId);
    $subsetPanels = $subsetPanelsTable->fetchPanelsBySubsetId($subsetId, 'panel_code');    
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF:: Messaging Center</title>        
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script> 
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <link rel="stylesheet" href="css/form.css" type="text/css" media="screen" title="custom" charset="utf-8" />
        <style type="text/css">
        .openProject { border-bottom: none; color: #067EBD; text-decoration: none; }
        .openProject:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
        #main_content { min-height: 350px;}
        h4 { margin-bottom: 25px !important; }      
     	.subscribe img { width: 18px; position: absolute; }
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
        <a title="Back to <?php echo $projectBreadCrumb->code; ?>" href="projectMessages.php?projectId=<?php echo $projectBreadCrumb->id; ?>"><?php echo $projectBreadCrumb->code; ?></a>
        <a title="Back to project list" href="projectList.php">Project List</a>         
    </div>

<div id="messaging_center">	

<div id="left_box">

    <h4 class="head"> <span class="noColor"><?php echo $subset['name']; ?> ::</span> Subset Messages
	
		<!--<?php if(MiscMessaging::checkIfUserSubscribed($subsetId, 'subset') === true) { ?>
			<a href="javascript:;" class="subscribe" title="Unsubscribe from subset" id="subset_unsubscribe_<?php echo $subsetId; ?>"><img src="images/on_star.png"/></a>
		<?php } else { ?>
			<a href="javascript:;" class="subscribe" title="Subscribe to subset" id="subset_subscribe_<?php echo $subsetId; ?>"><img src="images/off_star.gif"/></a>
		<?php } ?>-->
	
	</h4>
    
<?php

    $postMessages = $messagesTable->fetchBySubsetOnly($subset['id']);
        
    foreach($postMessages as $singleMessage)
    {        
		if($singleMessage['rex_only'] == 1 && strpos($currentUserRow->company, 'Rex') === false)
		{
			continue;
		}
		
        if($singleMessage['is_addressed'] != 1)
        {
            $replyRow = $messagesTable->hasReply($singleMessage['id']);
        
            if($replyRow) 
                $hasReply = "<span class=\"hasReply\">Replied on: " . date("m-d-Y g:i A", strtotime($replyRow['date_added'])) . ".</span>";
            else 
                $hasReply = '';
        }
        else
        {
            $hasReply = "<span class=\"isAddressed\">Has been addressed.</span>";
        }
        
            
        echo "<div class=\"projectBox\">
                <h6>
                    <a href=\"message.php?messageId={$singleMessage['id']}\">
                        <span class=\"projectCode\">{$singleMessage->subject}</span> 
                    </a>
                </h6>
                <div class=\"latestMessage\">
                        By <span class=\"messageSubject noHover\">" . Login::getSpecificUserInfo($singleMessage->user_id, 'Full Name') . "</span>  
                        on <span class=\"messageAuthor\">" . date("m-d-Y g:i A", strtotime($singleMessage->date_added)) . ".</span>
                        <span class=\"messageSubject noHover\">" . MiscMessaging::getMessagingTypeNameFromId($singleMessage->message_type_id) . ". {$hasReply}</span>
                </div>
              </div>";
    }
	
?>
<br/>
<a href="message_send.php?subsetId=<?php echo $subsetId; ?>" class="add_to_button">Add Message to <?php echo $subset['name']; ?></a>

</div>

<div id="right_box" class="border_left">

    <h4 class="head"><span class="noColor">Subset Panel Categories</span></h4>
    
    <?php 
    
        foreach($subsetPanels as $subsetPanel)
        {
            $postMessage = $messagesTable->fetchLatestForSubsetPanel($subsetPanel['id']);

			if(strpos($currentUserRow->company, 'Rex') === false)
				$userIsTopps = true;
			else
				$userIsTopps = false;

			$messageCount = $messagesTable->getNumberOfMessagesInType($subsetPanel['id'], 'Subset Panel Note', $userIsTopps);
            
            echo "<div class=\"subsetBox\">
                    <h6>
                        <a title=\"{$subsetPanel['panel_code']}\" href=\"panelMessages.php?subsetPanelId={$subsetPanel['id']}\">
                            <span class=\"subsetCode\">{$subsetPanel['panel_code']}</span>
                        </a>
                    </h6>";

				if($messageCount > 0)
					echo "<span class=\"messageStat\">Open Messages: $messageCount</span>";
					
                if($postMessage)
                {
				  	if($postMessage->rex_only == 1 && strpos($currentUserRow->company, 'Rex') === false)
					{
						
					}
					else
					{
                  		echo "<div class=\"latestMessage\">
		                        Latest: <a href=\"message.php?messageId={$postMessage->id}\" class=\"messageSubject\">{$postMessage->subject}</a>  
		                        by <span class=\"messageAuthor\">" . Login::getSpecificUserInfo($postMessage->user_id, 'Full Name') . "</span>
		                    </div>";
				    }
                }
                else
                {
                    echo "<div class=\"latestMessage\">
                        <span class=\"messageSubject noHover noColor\">No messages have been added to this panel.</span> 
                    </div>";
                }
                 echo "</div>";
        }
        
    ?>

</div>

</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTEMT -->

<script type="text/javascript">

$(document).ready(function() {

	$(".subscribe").live("click", function() {
		
		var sub_button_obj = this;
		var id_arr = $(this).attr('id').split("_");
		var category_type = id_arr[0];
		var subscription_type = id_arr[1];
		var category_id = id_arr[2];
        			
		$.ajax({
            type: "POST",
            url: "class.miscMessagingFunctions.php",
            dataType: "html",
            data: "subscribe_category=" + category_type + "&sub_or_unsub=" + subscription_type + "&category_id=" + category_id + "",
            success: function() {
                
                if(subscription_type == 'subscribe')
					$(sub_button_obj).find("img:first").attr("src", 'images/on_star.png').parent().attr("id", category_type + '_unsubscribe_' + category_id + '').attr("title", 'Unsubscribe').end();
				else if(subscription_type == 'unsubscribe')
					$(sub_button_obj).find("img:first").attr("src", 'images/off_star.gif').parent().attr("id", category_type + '_subscribe_' + category_id + '').attr("title", 'Subscribe').end();
            }
        });
	});	
	
});

</script>

<?php include('../includes/footer.php'); ?>