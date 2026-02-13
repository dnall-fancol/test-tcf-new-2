<?php

    require_once('../login/loginChecker.php');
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
        
    $message = $messagesTable->fetchById($messageId);    
    
    if(!$message)
    {
        header("Location: projectList.php");
    }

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
        label { color: #666; }
        </style>
        <!--[if IE 7]>	
            <link rel="stylesheet" href="css/ie7.css" type="text/css" media="screen" title="ie8" charset="utf-8" />
	   <![endif]-->
	</head>
<body>

     <!-- START CONTAINER -->    
 <div id="contatiner"> 
 
 <?php require_once('../includes/header.php'); ?>

<?php require_once('../includes/menu.php'); ?>
  
<!-- START CONTENT --> 
    <div id="content"> 
         
<!-- START MAIN CONTEMT --> 
    <div id="main_content" class="fullwidth"> 
    
    <?php require_once('message_menu.php'); ?>
    

<div id="messaging_center">	

<div id="left_box" style="width: 600px !important;">

    <h4 class="head"> 
        <?php echo stripslashes(ucfirst($message->subject)); ?>
    </h4>
    
    <div class="postedByDate">Posted by <span class="messageSubject noHover"><?php echo Login::getSpecificUserInfo($message->user_id, 'Full Name'); ?></span>  
    on <span class="messageAuthor"><?php echo date("m-d-Y  g:i A", strtotime($message->date_added)); ?></span></div>

		 <label style="margin-top: -1px;">Project</label>
		 <select id="projectSelect">
            <?php 
				$project = $projectsTable->fetchById($message->link_project_id);
				if($project)
 					echo "<option selected value =\"{$message->link_project_id}\">{$project->code}</option>";
				else
					echo "<option selected value =\"0\">Select project</option>";
					
				$projects = $projectsTable->fetchActive('code');
				
				foreach($projects as $projectList)
				{
					echo "<option value =\"{$projectList->id}\">{$projectList->code}</option>";
				}
					
  			?>	
         </select>

		 <label id="subsetLabel">Subset</label>
		 <select id="subsetSelect">
            <?php 
				$subset = $subsetsTable->fetchById($message->link_subset_id);
				if($subset)
 					echo "<option selected value =\"{$message->link_subset_id}\">{$subset->name}</option>";
				else
					echo "<option selected value =\"0\">Select subset</option>";
  			?>
         </select>

	<div style="clear: both; padding-top: 10px;"></div>
	<label>Subject</label>
	<input style="display: block; width: 450px;" type="text" value="<?php echo MiscMessaging::cleanDisplayInput($message->subject); ?>" id="messageSubject"/>
    <br />
	<label>Message</label><br/>
    <textarea id="message" name="message" style="width: 470px; height: 150px;"><?php echo MiscMessaging::cleanDisplayInput($message->message); ?></textarea>	
    
    <a style="margin-top: 25px;" href="javascript:;" id="editMessage" class="btn-icon btn-plus"><span></span>Edit Message</a>

</div>

</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTEMT -->

<script type="text/javascript">
    
    $("#editMessage").live("click", function() {
       
       $("#editMessage").fadeOut("fast");
        
       var newMessage = $("#message").val();
	   var newSubject = $("#messageSubject").val();
	   var projectId = $("#projectSelect").val();
	   var subsetId = $("#subsetSelect").val();
        
       $.ajax({
                type: "POST",
                url: "class.miscMessagingFunctions.php",
                dataType: "html",
                data: "editMessage=<?php echo $messageId; ?>&message=" + encodeURIComponent(newMessage) + "&newSubject=" + newSubject + "&projectId=" + projectId + "&subsetId=" + subsetId + "",
                success: function(msg) {
                    //alert(msg);
                    window.location = "message.php?messageId=<?php echo $messageId; ?>";
                }
            }); 
    });

	   function getSubsetsFromProject(projectId)
       {
            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                dataType: "html",
                data: "getSubsetsFromProject=1&projectId=" + projectId + "",
                success: function(msg) {
                                        
                    $("#subsetSelect").append(msg);
                }
            }); 
			
			$("#subsetLabel").show();
			$("#subsetSelect").show();
       }

	$("#projectSelect").live("change", function() {
		
		var projectId = $(this).val();
		$("#subsetSelect").text("");
		getSubsetsFromProject(projectId);
		
		if($("#subsetSelect").text() == '')
		{
			$("#subsetSelect").append("<option value='0'>Select subsets</option>");
		}
	});

	$(document).ready(function() {
		
		<?php if($message->link_project_id != 0) { ?>
			
			getSubsetsFromProject(<?php echo $message->link_project_id; ?>);
			
	    <?php } ?>
		
	});
    
</script>

<?php require_once('../includes/footer.php'); ?>