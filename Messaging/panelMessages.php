<?php

    require_once('../includes/config.inc.php');
    require_once('../includes/class.Projects.php');
    require_once('../includes/class.Subsets.php');
    require_once('../includes/class.SubsetPanels.php');
    require_once('../includes/class.Messages.php'); 
    require_once('../includes/class.Cards.php'); 
	require_once('../includes/class.Users.php');
    require_once('class.miscMessagingFunctions.php');   
    
    $subsetPanelId = mysql_real_escape_string($_GET['subsetPanelId']);
    
    $messagesTable = new Messages();    
    $subsetsTable = new Subsets();
    $projectsTable = new Projects();
    $subsetPanelsTable = new SubsetPanels();
    $cardsTable = new Cards();
	$usersTable = new Users();
	@session_start();
    $subsetPanel = $subsetPanelsTable->fetchById($subsetPanelId);
	$currentUserRow = $usersTable->fetchById($_SESSION['Login']['UserID']);
    
    $projectIdBreadCrumb = $projectsTable->getProjectIdBySubsetid($subsetPanel['subset_id']);
    $projectBreadCrumb = $projectsTable->fetchById($projectIdBreadCrumb);
    $subsetBreadCrumb = $subsetsTable->fetchById($subsetPanel['subset_id']);
        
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
        <a title="Back to <?php echo $subsetBreadCrumb->name; ?>" href="subsetMessages.php?subsetId=<?php echo $subsetBreadCrumb->id; ?>"><?php echo $subsetBreadCrumb->name; ?></a>
        <a title="Back to <?php echo $projectBreadCrumb->code; ?>" href="projectMessages.php?projectId=<?php echo $projectBreadCrumb->id; ?>"><?php echo $projectBreadCrumb->code; ?></a>
        <a title="Back to project list" href="projectList.php">Project List</a>         
    </div>

<div id="messaging_center">	

<div id="left_box">

    <h4 class="head"> <span class="noColor">Panel <?php echo $subsetPanel['panel_code']; ?> ::</span> Subset Panel Messages</h4>
    
<?php

    $postMessages = $messagesTable->fetchByPanelIncludeCards($subsetPanel['id']);
        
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
                $hasReply = "<span class=\"hasReply\">Has a reply posted " . date("m-d-Y", strtotime($replyRow['date_added'])) . ".</span>";
            else 
                $hasReply = '';
        }
        else
        {
            $hasReply = "<span class=\"isAddressed\">Has been addressed.</span>";
        }
        
        if($singleMessage->link_card_id != 0)
        {
            $card1 = $cardsTable->fetchById($singleMessage->link_card_id);
            $toppsCardId1 = "<span class=\"cardCode\">Card ID: " . $card1['topps_card_id'] . "</span>";
        }
        else
        {
            $toppsCardId1 = '';
        }
            
        echo "<div class=\"projectBox\">
                <h6>
                    <a href=\"message.php?messageId={$singleMessage['id']}&type=Subset Note\">
                        <span class=\"projectCode\">{$singleMessage->subject}</span>
                    </a>
                    {$toppsCardId1} 
                    
                </h6>
                <div class=\"latestMessage\">
                        Posted by <span class=\"messageSubject noHover\">" . Login::getSpecificUserInfo($singleMessage->user_id, 'Full Name') . "</span>  
                        on <span class=\"messageAuthor\">" . date("m-d-Y", strtotime($singleMessage->date_added)) . ".</span>
                        <span class=\"messageSubject noHover\">" . MiscMessaging::getMessagingTypeNameFromId($singleMessage->message_type_id) . ". {$hasReply}</span>
                </div>
              </div>";
    }
	
?>

<a href="message_send.php?subsetPanelId=<?php echo $subsetPanel->id; ?>" class="btn-icon btn-plus"><span></span>Add Message to Panel <?php echo $subsetPanel['panel_code']; ?></a>

</div>

</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT --> 
 
</div> 
<!-- END CONTEMT -->

<?php include('../includes/footer.php'); ?>