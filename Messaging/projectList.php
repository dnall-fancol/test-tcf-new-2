<?php

    require_once('../includes/config.inc.php');
    require_once('../includes/class.Projects.php');
    require_once('../includes/class.Messages.php');
	require_once('../includes/class.Users.php');
	require_once('class.userPreferences.php');
	@session_start(); 

	$userPrefs = new MessagingUserPreferences($_SESSION['Login']['UserID']);
	$usersTable = new Users();
	$currentUserRow = $usersTable->fetchById($_SESSION['Login']['UserID']);
	
	if(isset($_GET['clearFilters']))
	{
		$userPrefs->project_list_prefs = "";
		$userPrefs->updateUserPrefs();
		header("Location: projectList.php");
	}
	else if(!isset($_REQUEST['showMyProjects']) && !isset($_REQUEST['showAllProjects']))
	{
		if($userPrefs->project_list_prefs != "")
		{
			header("Location: {$userPrefs->project_list_prefs}");
		}
	}
	else
	{
		$userPrefs->project_list_prefs = "http://" . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
		$userPrefs->updateUserPrefs();
	}
    
    $projectsTable = new Projects();
    $messagesTable = new Messages();

	if(isset($_GET['showMyProjects']))
	{
		$showMyProjects = $projectsTable->getUsersMyProjects($_SESSION['Login']['UserID']);
	}
	else
	{
		$showMyProjects = null;
	}

	if(isset($_REQUEST['showAllProjects']))
	{
		$projects = $projectsTable->fetchAll();
		$showAllProjects = '1';
	}
	else
	{
		$projects = $projectsTable->fetchActiveAndNotShipped("code ASC");
		$showAllProjects = '0';
	}
	
	if(strpos(strtolower($currentUserRow->company), 'rex') !== false)
	{
		$toppsUserBool = false;
	}
	else
	{
		$toppsUserBool = true;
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
        .rightLink { color: #a1a1a1; text-decoration: none; }    
        .rightLink:hover { text-decoration: underline; }  
        .latest {
			width: 550px !important;
		}
		.extraMessages {
			display: none;
		}
		.showMoreMessages {
			cursor: pointer;
		}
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

<?php  include('../includes/menu.php'); ?>
  
<!-- START CONTENT --> 
    <div id="content"> 
         
<!-- START MAIN CONTEMT --> 
    <div id="main_content" class="fullwidth"> 
    
    <?php include('message_menu.php'); ?>

<div id="messaging_center">	

<h4 style="margin-bottom: 25px !important; padding-top: 10px; clear: both; display: block;">Open Message List by Project 

	<input style="margin-left: 70px;" type="checkbox" <?php if(isset($_GET['showAllProjects'])) echo "checked='checked'"; ?> id="showAllProjects"/> 
		<span style="font-size: 11px; font-weight: 300;">Include inactive projects</span>
	<input style="margin-left: 20px;" type="checkbox" <?php if(isset($_GET['showMyProjects'])) echo "checked='checked'"; ?> id="showMyProjects"/> 
		<span style="font-size: 11px; font-weight: 300;">Show my projects</span>
	
<span style="float: right;"><a class="rightLink" href="overheadMessagesView.php">Overview</a></span></h4>

<table cellpadding="0" cellspacing="0" id="msgingProjects"> 
          <thead> 
            <tr> 
              <th>Code</th> 
              <th>Name</th> 
              <th>Latest Message</th>
            </tr> 
          </thead> 
          <tbody id="table_body">
      	  <?php 

		    foreach($projects as $project)
		    {
				if($toppsUserBool && $project['code'] != '11ODBB')
					continue;
					
				if($showMyProjects)
				{
					if(!in_array($project['id'], $showMyProjects))
						continue;
				}
				
		        $postMessageProj = null;
		
				if(strpos($currentUserRow->company, 'Rex') === false)
					$userIsTopps = true;
				else
					$userIsTopps = false;

				$messageCount = $messagesTable->getNumberOfMessagesInType($project['id'], 'Project Note', $userIsTopps);

				if($messageCount > 0)
					$numMessagesInProject = " ({$messageCount}) ";
				else
					$numMessagesInProject = " ";

		        echo "<tr id=\"{$project['id']}\">
		                <td>
		                    <a title=\"{$project['code']}\" href=\"projectMessages.php?projectId={$project['id']}\">
		                        <span class=\"projectCode\">{$project['code']}</span>
								$numMessagesInProject
		                    </a>
		                </td>
						<td>
		                    <a title=\"{$project['code']}\" href=\"projectMessages.php?projectId={$project['id']}\"> 
		                        <span class=\"projectName\">{$project['name']}</span>
		                    </a>
		                </td>";

						echo "<td class=\"latest\">";
		               /* if(isset($postMessageProj) && $postMessageProj) 
		                {
		                    echo "<a href=\"message.php?messageId={$postMessageProj->id}\" class=\"messageSubject\">" . substr($postMessageProj->subject, 0, 55) . "..." . "</a> 
		 						  on " . date("m-d-Y g:i A", strtotime($postMessageProj->date_added)) . "	
		                          by <span class=\"messageAuthor\">" . Login::getSpecificUserInfo($postMessageProj->user_id, 'Full Name') . "</span>";
		                }*/
						echo "</td>";
		        echo "</tr>";
		    }

		?>
		</tbody>
</table>


</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTEMT -->

<script type="text/javascript">

$(document).ready(function() {
	
	getLatestMessages();
});

function getLatestMessages()
{
	$.ajax({
           type: "POST",
           url: "class.miscMessagingFunctions.php",
           data: "getLatestMessages=<?php echo $showAllProjects; ?>",
           dataType: "json",
           success: function(json) {
            	var i = 0;
				console.log(json);
				if(json != "")
				{
					$.each(json, function(index, value) {
						var projectId = index;
						
						$.each(value, function() {
							
							var extraInfo = $("<span class=\"extraMessages\"></span>");

							if(i==1)
							{
								$("#" + projectId + " .latest").append("<img class=\"showMoreMessages\" title='View Latest' style='height: 12px;' src=\"../images/grey_plus.png\"/>");
							}

							if(i==0)
							{
								$("#" + projectId + " .latest").append("" + this.subset_name + " <a href=\"message.php?messageId=" + this.id + "\" class=\"messageSubject\">" + this.subject + "</a> " + this.date_added + " <span class=\"messageAuthor\">" + this.user_name + "</span>");
							}
							else
							{
								$(extraInfo).append("<br/>" + this.subset_name + " <a href=\"message.php?messageId=" + this.id + "\" class=\"messageSubject\">" + this.subject + "</a> " + this.date_added + " <span class=\"messageAuthor\">" + this.user_name + "</span>");
								$("#" + projectId + " .latest").append(extraInfo);
							}

							i++;
						});
						i = 0;
					});
               }
           }
     });
}

$("#showMyProjects").live("click", buildFilterString);
$("#showAllProjects").live("change", buildFilterString);

function buildFilterString()
{
	if($("#showMyProjects").is(":checked") && $("#showAllProjects").is(":checked"))
	{
		window.location = "projectList.php?showMyProjects=1&showAllProjects=1";
	}
	else if($("#showMyProjects").is(":checked"))
	{
		window.location = "projectList.php?showMyProjects=1";
	}
	else if($("#showAllProjects").is(":checked"))
	{
		window.location = "projectList.php?showAllProjects=1";
	}
	else
    {
		window.location = "projectList.php?clearFilters=1"; 
    }
}

$(".showMoreMessages").live("click", function() {
	
	var projectId = $(this).parent().parent().attr('id');
	var currentExtraMessages = $(this).parent().children(".extraMessages");
	
	if($(currentExtraMessages).is(":hidden"))
	{
		$(currentExtraMessages).fadeIn();
	}
	else
	{
		$(currentExtraMessages).fadeOut();
	}
});

</script>

<?php include('../includes/footer.php'); ?>