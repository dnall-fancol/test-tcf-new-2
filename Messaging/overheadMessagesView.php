<?php

    require_once('../includes/config.inc.php');
    require_once('../includes/class.Projects.php');
	require_once('../includes/class.Components.php');
    require_once('../includes/class.Messages.php');
	require_once('class.userPreferences.php');
	@session_start();

    $messagesTable = new Messages();
	$componentsTable = new Components();
    $filters = Array();
    
	if(isset($_GET['showMyProjects']) && !empty($_GET['showMyProjects']))
		$showMyProjects = $_SESSION['Login']['UserID'];
	else
		$showMyProjects = false;
	
	foreach($_GET as $filterColumn => $filterId)
	{
		$filters[$filterColumn] = $filterId;
	}
	
	$userPrefs = new MessagingUserPreferences($_SESSION['Login']['UserID']);
	
	if(!$userPrefs->hasPrefsInDb)
		$userPrefs->updateUserPrefs();
	
	if(isset($_GET['clearFilters']))
	{
		$userPrefs->overview_prefs = "";
		$userPrefs->updateUserPrefs();
		header("Location: overheadMessagesView.php");
	}
	else if(count($filters) == 0)
	{
		if($userPrefs->overview_prefs != "")
		{
			header("Location: {$userPrefs->overview_prefs}");
		}
	}
	else
	{
		$userPrefs->overview_prefs = "http://" . $_SERVER['SERVER_NAME'] . $_SERVER['REQUEST_URI'];
		$userPrefs->updateUserPrefs();
	}

	$messagesTree = $messagesTable->buildProjectMessagesTreeArray($filters, $showMyProjects);
	
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Active Project Messages</title>        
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
        #list_wrapper a { text-decoration: none; color: #666 }    
        #list_wrapper a:hover { border-bottom: 1px dotted #067EBD } 
        select { display: block; margin-top: 15px; color: #666; }
		li > a.send_reminder {
			font-size: 10px;
			font-color: #ccc;
		}
        
        .projectCode, .subsetName, .panelName, .cardName { cursor: n-resize; }
        
        #list_wrapper {
            width: 485px;
            float: left;
        }
        
        #filter_wrapper {
            float: right;
            width: 270px;
        }
        
        #list_wrapper {
            padding: 3px 0px;
        }
        
        #list_wrapper > ul {
            margin-left: 10px; 
            margin-bottom: 8px;
        }   
        
        #list_wrapper > ul > li {
            margin-bottom: 5px;  
            margin-top: 5px;             
        } 
        
        #list_wrapper li {
            background: no-repeat 0px 1px url(images/project-list.png); 
            padding-left: 20px; 
            margin-top: 5px;            
        }
        
        #list_wrapper > ul > li:hover {
            background-color: #d6e8f4;
        } 
        
        #list_wrapper > ul > ul {
            margin-left: 20px;   
            display: none;    
        }  
        
        #list_wrapper > ul > ul > li {
            margin-bottom: 5px;  
            margin-top: 5px;
        }
        
        #list_wrapper > ul > ul > ul {
            margin-left: 20px;
            display: none;          
        }  
        
        #list_wrapper > ul > ul > ul > ul {
            margin-left: 20px; 
            display: none;            
        }  
        
        #list_wrapper > ul > ul > ul > ul > ul {
            margin-left: 20px; 
            display: none;         
        }  
        
        .message {
            background: no-repeat 0px 1.5px url(images/message-list.png) !important; 
        }
		
		.closed  a {
			color: #f99 !important;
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

<h4 style="margin-bottom: 25px !important; padding-top: 10px; clear: both; display: block;">Active Project Messages</h4>

<div id="filter_wrapper">
    <h5 style="margin-bottom: 3px; margin-left: 2px;">Filters</h5>
    
    <select id="assigned_to">
        <option value="0">Filter By User Assignment</option>
        <?php
	
	    if(isset($_GET['is_addressed']))
		$usersWithAssignments = $messagesTable->getUsersWithAssignments(true);
	    else
		$usersWithAssignments = $messagesTable->getUsersWithAssignments();
		
            
            while($row = mysql_fetch_assoc($usersWithAssignments))
            {
                if(isset($_GET['assigned_to']) && $row['id'] == $_GET['assigned_to'])
                {
                    echo "<option selected value=\"{$row['id']}\">{$row['first_name']} {$row['last_name']}</option>";
                }
                else 
                {
                    echo "<option value=\"{$row['id']}\">{$row['first_name']} {$row['last_name']}</option>";   
                }
            }
        ?>
    </select>
    
    <select id="user_id">
        <option value="0">Filter By Creator</option>
        <?php
            
            $row = null;
	    
	    if(isset($_GET['is_addressed']))
		$usersCreatedBy = $messagesTable->getUsersCreatedBy(true);
	    else
		$usersCreatedBy = $messagesTable->getUsersCreatedBy();
            
            while($row = mysql_fetch_assoc($usersCreatedBy))
            {
                if(isset($_GET['user_id']) && $row['id'] == $_GET['user_id'])
                {
                    echo "<option selected value=\"{$row['id']}\">{$row['first_name']} {$row['last_name']}</option>";
                }
                else 
                {
                    echo "<option value=\"{$row['id']}\">{$row['first_name']} {$row['last_name']}</option>";   
                }
            }
        ?>
    </select>

	<select id="link_project_id">
        <option value="0">Filter By Project</option>
        <?php
            
            $row = null;
	    
	    if(isset($_GET['is_addressed']))
			$projectsWithMessages = $messagesTable->getProjectsWithMessages(true);
	    else
			$projectsWithMessages = $messagesTable->getProjectsWithMessages();
            
            while($row = mysql_fetch_assoc($projectsWithMessages))
            {
                if(isset($_GET['link_project_id']) && $row['id'] == $_GET['link_project_id'])
                {
                    echo "<option selected value=\"{$row['id']}\">{$row['code']}</option>";
                }
                else 
                {
                    echo "<option value=\"{$row['id']}\">{$row['code']}</option>";   
                }
            }
        ?>
    </select>
    
    <input type="checkbox" <?php if(isset($_GET['is_addressed'])) echo "checked='checked'"; ?> id="showClosed"/> Include closed messages
	<br/>
	<input type="checkbox" <?php if(isset($_GET['showMyProjects'])) echo "checked='checked'"; ?> id="showMyProjects"/> Show my projects
	<br/>
	<!--<input type="checkbox" <?php if(isset($_GET['subscribed_by']) && $_GET['subscribed_by'] == $_SESSION['Login']['UserID']) echo "checked='checked'"; ?> id="show_subscriptions"/> Show my subscriptions-->
	<a href="javascript:;" class="expand_all">Expand All</a>
	|
	<a href="javascript:;" class="collapse_all">Collapse All</a>
	<br/>
	<a href="javascript:;" id="clearFilters">Clear Filters</a>
</div>

<div id="list_wrapper">
    
    <ul id="projectsList">
        
        <?php
            
            foreach($messagesTree as $projectIdKey => $projectHolderVal)
            {
                $projectCode = $messagesTable->fastLookup('projects', 'code', $projectIdKey);
				$projectName = $messagesTable->fastLookup('projects', 'name', $projectIdKey);
                echo "<li class=\"projectCode\" id=\"projectCode_{$projectCode}\">{$projectCode} - {$projectName}</li>";
                
                foreach($messagesTree[$projectIdKey] as $projectContainerKey => $projectContainerVal)
                {
                    echo "<ul class=\"{$projectCode}\">";
                    
                    if($projectContainerKey != 'Messages')      
              		{
						$componentName = ' ';
						$componentName = $componentsTable->fetchNameBySubset($projectContainerKey) . ' - ';
						
                        echo "<li id=\"subset_{$projectContainerKey}\" class=\"subsetName\">{$componentName}" . $messagesTable->fastLookup('subsets', 'name', $projectContainerKey) . "</li>";
					}	
                                                            
                    foreach($messagesTree[$projectIdKey][$projectContainerKey] as $projectMessageContainerKey => $projectMessageContainerVal)
                    {
                        // VIEW PROJECT MESSAGES
                        if($projectContainerKey == 'Messages') 
                        {
							if($messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey]['is_addressed'] == '1')
								$closed = 'closed';
							else
								$closed = '';
										
                            echo "<li class=\"message {$closed}\"><a href=\"message.php?messageId={$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey]['message_id']}\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey]['subject']}</a> <a href=\"javascript:;\" class=\"send_reminder\" id=\"reminderFor_{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey]['message_id']}\" title=\"Send Reminder\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey]['username']}</a></li>";
                        } 
                        else // VIEW PROJECT SUBSETS
                        {
                            echo "<ul class=\"subset_{$projectContainerKey}\">";
                            
                            if($projectMessageContainerKey != 'Messages')   
                                echo "<li id=\"panel_{$projectMessageContainerKey}\" class=\"panelName\">" . $messagesTable->fastLookup('subset_panels', 'panel_code', $projectMessageContainerKey) . "</li>";
                            
                            foreach($messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey] as $subsetMessageContainerKey => $subsetMessageContainerVal)
                            {
                                // VIEW SUBSET MESSAGES
                                if($projectMessageContainerKey == 'Messages') 
                                {
									if($messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey]['is_addressed'] == '1')
										$closed = 'closed';
									else
										$closed = '';
										
                                    echo "<li class=\"message {$closed}\"><a href=\"message.php?messageId={$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey]['message_id']}\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey]['subject']}</a> <a href=\"javascript:;\" class=\"send_reminder\" id=\"reminderFor_{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey]['message_id']}\" title=\"Send Reminder\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey]['username']}</a></li>";
                                } 
                                else // VIEW SUBSET PANELS
                                {
                                    echo "<ul class=\"panel_{$projectMessageContainerKey}\">";
                                    
                                    if($subsetMessageContainerKey != 'Messages')   
                                        echo "<li id=\"card_{$subsetMessageContainerKey}\" class=\"cardName\">" . $messagesTable->fastLookup('cards', 'topps_card_id', $subsetMessageContainerKey) . "</li>";
                                    
                                    foreach($messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey] as $panelMessageContainerKey => $panelMessageContainerVal)
                                    {
                                        // VIEW PANEL MESSAGES
                                        if($subsetMessageContainerKey == 'Messages') 
                                        {
											if($messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey]['is_addressed'] == '1')
												$closed = 'closed';
											else
												$closed = '';
								
                                            echo "<li class=\"message {$closed}\"><a href=\"message.php?messageId={$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey]['message_id']}\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey]['subject']}</a> <a href=\"javascript:;\" class=\"send_reminder\"   id=\"reminderFor_{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey]['message_id']}\" title=\"Send Reminder\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey]['username']}</a></li>";
                                        } 
                                        else // VIEW PANEL CARDS
                                        {
                                            echo "<ul class=\"card_{$subsetMessageContainerKey}\">";
                                            
                                            foreach($messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey] as $cardMessageContainerKey => $cardMessageContainerVal)
                                            {
                                                // VIEW CARD MESSAGES
                                                if($panelMessageContainerKey == 'Messages') 
                                                {
													if($messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey][$cardMessageContainerKey]['is_addressed'] == '1')
														$closed = 'closed';
													else
														$closed = '';
												
                                                    echo "<li class=\"message {$closed}\"><a href=\"message.php?messageId={$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey][$cardMessageContainerKey]['message_id']}\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey][$cardMessageContainerKey]['subject']}</a> <a href=\"javascript:;\" class=\"send_reminder\"   id=\"reminderFor_{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey][$cardMessageContainerKey]['message_id']}\" title=\"Send Reminder\">{$messagesTree[$projectIdKey][$projectContainerKey][$projectMessageContainerKey][$subsetMessageContainerKey][$panelMessageContainerKey][$cardMessageContainerKey]['username']}</a></li>";
                                                } 
                                            }
                                            echo "</ul>";                                        
                                        }
                                    }
                                    echo "</ul>";
                                }
                            }                        
                            echo "</ul>";
                        }
                    }
                    echo "</ul>";
                }
            }
        ?>
        
    </ul>
    
</div>

</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTENT -->

	<?php
	
	    if(isset($_GET['assigned_to']))
	    {
		$assigned_toStr = "&assigned_to={$_GET['assigned_to']}";
	    }
	    else { $assigned_toStr = ''; }
	    
	    if(isset($_GET['user_id']))
	    {
		$user_idStr = "&user_id={$_GET['user_id']}";
	    }
	    else { $user_idStr = ''; }
	    
	    if(isset($_GET['is_addressed']))
	    {
		$is_addressedStr = "&is_addressed={$_GET['is_addressed']}";
	    }
	    else { $is_addressedStr = ''; }
	
		if(isset($_GET['link_project_id']))
	    {
		$link_project_idStr = "&link_project_id={$_GET['link_project_id']}";
	    }
	    else { $link_project_idStr = ''; }
	
		if(isset($_GET['showMyProjects']))
	    {
		$showMyProjectsStr = "&showMyProjects={$_GET['showMyProjects']}";
	    }
	    else { $showMyProjectsStr = ''; }
	
	?>

<script type="text/javascript">
	
    $(document).ready(function() {
	
		projOpen = false;
        subsetOpen = false;
        panelOpen = false;
        cardOpen = false;
		projOpenStr = "";
	
	
	
	$(".expand_all").live("click", function() {
		
		$("#list_wrapper ul").children().slideDown();
	});
	
	$(".collapse_all").live("click", function() {
		
		$("#list_wrapper #projectsList > ul").slideUp();
	});
	
	$(".send_reminder").live("click", function() {
		
		var messageIdArr = $(this).attr('id').split("_");
		var messageId = messageIdArr[1];
		
		$.ajax({
			type: "POST",
            url: "class.miscMessagingFunctions.php",
            dataType: "html",
            data: "sendEmailReminder=" + messageId + "",
            success: function() {
                
                $("#reminderFor_" + messageId + "").text("Reminder sent");
            }
		});
	});
	
	var assigned_toStr = "";
	var user_idStr = "";
	var is_addressedStr = "";
	var link_project_idStr = "";
	var showMyProjectsStr = "";
	
        $("#assigned_to").live("change", function() {
            
           var userId = $(this).val();
           
           if(userId == 0)
           {
                window.location = "overheadMessagesView.php?<?php echo $is_addressedStr; echo $user_idStr; echo $link_project_idStr; echo $showMyProjectsStr; ?>"; 
           }
           else
           {
                window.location = "overheadMessagesView.php?assigned_to=" + userId + "<?php echo $is_addressedStr; echo $user_idStr; echo $link_project_idStr; echo $showMyProjectsStr; ?>"; 
           }
        });
        
        $("#user_id").live("change", function() {
            
           var userId = $(this).val();
           
           if(userId == 0)
           {
                window.location = "overheadMessagesView.php?<?php echo $is_addressedStr; echo $assigned_toStr; echo $link_project_idStr; echo $showMyProjectsStr; ?>"; 
           }
           else
           {
                window.location = "overheadMessagesView.php?user_id=" + userId + "<?php echo $is_addressedStr; echo $assigned_toStr; echo $link_project_idStr; echo $showMyProjectsStr; ?>"; 
           }
        });

		$("#link_project_id").live("change", function() {
            
           var projectId = $(this).val();
           
           if(projectId == 0)
           {
                window.location = "overheadMessagesView.php?<?php echo $is_addressedStr; echo $assigned_toStr; echo $user_idStr; echo $showMyProjectsStr; ?>"; 
           }
           else
           {
                window.location = "overheadMessagesView.php?link_project_id=" + projectId + "<?php echo $is_addressedStr; echo $assigned_toStr;  echo $user_idStr; echo $showMyProjectsStr; ?>"; 
           }
        });

		$("#show_subscriptions").live("click", function() {
			
			if($("#show_subscriptions").is(":checked"))
			{
				window.location = "overheadMessagesView.php?<?php echo "subscribed_by=" . $_SESSION['Login']['UserID']; ?>";
			}
			else
		    {
				window.location = "overheadMessagesView.php"; 
		    }
		});
		
		$("#showMyProjects").live("click", function() {
			
			if($("#showMyProjects").is(":checked"))
			{
				window.location = "overheadMessagesView.php?showMyProjects=1<?php echo $assigned_toStr; echo $user_idStr; echo $link_project_idStr; echo $is_addressedStr; ?>";
			}
			else
		    {
				window.location = "overheadMessagesView.php?<?php echo $assigned_toStr; echo $user_idStr; echo $link_project_idStr; echo $is_addressedStr; ?>"; 
		    }
		});
	
	$("#showClosed").live("click", function() {
	    
	    if($("#showClosed").is(":checked"))
	    {
			window.location = "overheadMessagesView.php?is_addressed=1<?php echo $assigned_toStr; echo $user_idStr; echo $link_project_idStr; echo $showMyProjectsStr; ?>";
	    }
	    else
	    {
			window.location = "overheadMessagesView.php?<?php echo $assigned_toStr; echo $user_idStr; echo $link_project_idStr; echo $showMyProjectsStr; ?>"; 
	    }
	});
	
	$("#clearFilters").live("click", function() {
	    
	    window.location = "overheadMessagesView.php?clearFilters=1"; 
	});
	
        $("#projectsList > ul").children().slideUp('fast');
    
        $(".projectCode").live("click", function() {
           
		   var projectCodeArr = $(this).attr('id').split('_');	
           var projectCode = projectCodeArr[1];

		   if($(this).hasClass("open"))
		   {
			  $(this).removeClass("open");
			  var isOpen = true;
		   }
		   else
		   {
			  $(this).addClass("open");	
			  var isOpen = false;
		   }
           
           projectCodeClick(projectCode, isOpen, false);
        });

		function projectCodeClick(projectCode, isOpen, isAuto)
		{
			   if(isOpen == false)
	           {     
	                $("." + projectCode + "").slideDown('fast'); 
	                projOpen = true;
					projOpenStr = "1";
					
					if(isAuto == true)
						$("#projectCode_" + projectCode + "").addClass("open");	
	           }
	           else
	           {
	                $("." + projectCode + "").slideUp('fast');
	                projOpen = false;
					projOpenStr = "0";
	           }
				
				if(isAuto == false)
				{
					//alert(projOpenStr + projectCode);
					$.ajax({
		                type: "POST",
		                dataType: "text",
		                url: "class.miscMessagingFunctions.php",
		                data: "saveExpandedProject=" + projOpenStr + "&projectCode=" + projectCode + "",
		                success: function(res) {
		                    //alert(res);
		                }
		             });
				}
		}
        
        $(".subsetName").live("click", function() {
           
           var subset_id = $(this).attr('id');  
           
           if($(this).hasClass('open') == false)
           {     
                $("." + subset_id + "").slideDown('fast'); 
                subsetOpen = true;
				$(this).addClass('open');
           }
           else
           {
                $("." + subset_id + "").slideUp('fast'); 
                subsetOpen = false;
				$(this).removeClass('open');
           } 
        });
        
        $(".panelName").live("click", function() {
           
           var panel_id = $(this).attr('id');
           
           if(panelOpen == false)
           {     
                $("." + panel_id + "").slideDown('fast'); 
                panelOpen = true;
           }
           else
           {
                $("." + panel_id + "").slideUp('fast');  
                panelOpen = false;
           }
        });
        
        $(".cardName").live("click", function() {
           
           var card_id = $(this).attr('id'); 
           
           if(cardOpen == false)
           {     
                $("." + card_id + "").slideDown('fast');
                cardOpen = true;
           }
           else
           {
                $("." + card_id + "").slideUp('fast');
                cardOpen = false;
           } 
        });

		<?php
		if(isset($userPrefs->overview_project_expanded))
		{
			foreach($userPrefs->overview_project_expanded as $projectCode)
			{
				if(!empty($projectCode))
					echo "projectCodeClick(\"{$projectCode}\", false, true);";
			}
		}	

		?>

    });
        
</script>

<?php include('../includes/footer.php'); ?>