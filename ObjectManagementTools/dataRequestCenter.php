<?php
	require_once('../login/loginChecker.php');
	require_once('includes/Data.php');
	require_once('../includes/config.inc.php');
	require_once('../includes/class.Subsets.php');
	require_once('../includes/class.Components.php');
	require_once('../includes/class.Projects.php');
	require_once('../includes/class.SubsetPanelOptions.php');
	require_once('../includes/class.CardPanelOptions.php');
	require_once('../includes/class.SubsetDataRequestTickets.php');
	
	$projectsClass = new Projects();
	$subsetsTable = new Subsets();
	$usersClass = new Users();
	$selected_component = "";
	$selected_subset = "";
	$projectId = "";
	$projects = $projectsClass->fetchActiveAndNotShipped();
	$project_array = array();
	$focus = '';
	
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	
	$UserType = 'Topps';
    $User = $usersClass->fetchById($_SESSION['Login']['UserID']);
	if($User->is_rex_user()){
		$UserType = 'Rex';
	}

	if(isset($_GET)){
		if(!empty($_GET['project'])){
			$_POST["project"] = $_GET['project'];
		}
		if(!empty($_GET['focus'])){
			$focus = $_GET['focus'];
		}
	}
	if(isset($_POST["project"])){
		$projectId = $_POST["project"];	
		$subDataTickets = new SubsetDataRequestTickets();
		$projectTickets = $subDataTickets->fetchByProjectId($projectId);
		$projectInfo = GetDbData::getProjectInfo($projectId);
		$GLOBALS['projectInfo'] = $projectInfo;
		$components = GetDbData::getComponents($projectId, 'name ASC');
		$subject_list = GetDbData::getLatestSubjectList($projectId);
	}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Data Request Center</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <!--<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>-->
		<script src="../ProofReviewCenter/js/jquery-1.5.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="ui/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1._arrows_enabled_.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
		<script type="text/javascript" src="../script/validation.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="drc/style.css"/>
		<link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
		<script type="text/javascript" src="../script/dataRequestCenter.js"></script>
		<script type="text/javascript" src="../Plugins/js/jquery.nanoscroller.js"></script>
		<link rel="stylesheet" href="../Plugins/css/nanoscroller.css">
	<script type="text/javascript" src="../Plugins/jqwidgets/jqwidgets/jqxcore.js"></script>
    <script type="text/javascript" src="../Plugins/jqwidgets/jqwidgets/jqxmenu.js"></script>
	<script type="text/javascript" src="../Plugins/jqwidgets/scripts/gettheme.js"></script>
	<link rel="stylesheet" href="../Plugins/jqwidgets/jqwidgets/styles/jqx.base.css" type="text/css" />
	
	<!--
	<script type="text/javascript" src="../script/show_dm_images_for_subset_drc.js?v=<?php echo strtotime("now"); ?>"></script>
	-->

	
	
	<!--<script type="text/javascript" src="../Plugins/jqwidgets/jqwidgets/scripts/jquery-1.10.2.min.js"></script>-->
		<script type="text/javascript">
			var selected_project = "<?php echo $projectId;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
			var user_id = "<?php echo $UserID;?>";
			var user_type = "<?php echo $UserType;?>";
			var ticketsSet = false;
			var ticketFocus ="<?php echo $focus;?>";
		</script>
	</head>
<body >
		<div style="display: none;">
			<div id="add_new_ticket_modal" class="add_new_ticket_modal">
				<!-----------first row------------>
				<div class="newticket_row1">
					<label>Project</label>
					<select name="projectNewTicket" id="projectNewTicket" style="display:inline-block;max-width:300px">
						<option value="">Select Project</option>
						<?php
							foreach($project_array as $project_id => $project_name)
							{
								echo "<option value=\"".$project_id."\"";
								if(isset($_POST) && !empty($_POST['project']) && $_POST["project"]==$project_id)
								{
									echo " selected";
								}
								echo ">".$project_name."</option>";
							}
						?>
					</select>
					<label style="padding-left:5px;">Subset</label>
					<div id="divSubsetMultiSelect" style="display:inline-block;">
						<select  name="subset" id="subset">
							<option value="">Select Subset</option>
						</select>
					</div>
					<label style="padding-left:5px;">Priority</label>
					<select id="newticket_priority">
						<option id="newNorm" value="3">Normal</option>
						<option id="newMed" value="2">Medium</option>
						<option id="newHigh" value="1">High</option>
					</select>
					<input class="button2 save_ticket_btn" type="submit" value="Save Ticket">
				</div>
				<!----------- end first row------------>
				<!----------- second row------------>
				<div class="newticket_row2">
					<!--left column-->
					<div class="newticket_left_col">
						<!--text-->
						<div class="newticket_text_container">
							<input class="nice_input title_input" placeholder="Title..."/><!--title-->
							<textarea class="nice_input message_input" placeholder="Message..."/></textarea><!--message-->
						</div>
						<!--sets-->
						<div class="set_missing_via_container">
							<div class="via_dataset_row">
								<h2>Set Missing Via Data Set: 
									<input class="nice_input dataset_input" type="number" placeholder="Data Set Id"/>
									<input class="nice_input stats_thres" maxlength="2" placeholder="Stats Threshold" type="number"/><!--title-->
									<a id="check_dataset" class="button2 dataset_submit" href="#">Submit</a>
									<img class="dataSetLoading" style="height:16px;width:16px;display:none" src="../images/spinner.gif">
									<span id="dataset_done" style="color:green;display:none">Done!</span>
									<span id="missingCount" style="color:#2D9AD3;text-transform:capitalize;font-weight:normal;display:none"></span>
								</h2>
							</div>
							<div class="via_input_row"><!--input field for missing data-->
								<div class="input_row_left">
									<h1>Set Missing Via Card List</h1>
									<textarea class="nice_input via_cardlist_input" placeholder="1001, 1002, 1003..."/></textarea><!--message-->
								</div>
								<div class="input_row_right">
									<a id="set_stats_bylist" var="stats" class="button2 var_stats" href="#">Set Stats</a>
									<a id="set_vitals_bylist" var="vitals" class="button2 var_vitals" href="#">Set Vitals</a>
									<a id="set_text_bylist" var="text" class="button2 var_text" href="#">Set Text</a>
								</div>
								<div class="input_row_right input_tools">
									<a id="get_card_missing_text_repo" class="button2" href="#">Set Text Via TCF</a>
									<img class="repoSetLoading" style="height:16px;width:16px;display:none" src="../images/spinner.gif">
									<!--<input id="exclude_text_input" class="nice_input" placeholder="Exclude text containing" />-->
									<span id="missingRepoCount" style="color:#2D9AD3;text-transform:capitalize;font-weight:normal;display:none"></span><!--title-->
									<!--<a id="get_card_missing_vitals_repo" class="button2" href="#">Set Vitals</a>
									<a id="get_card_missing_text_repo" class="button2" href="#">Set Text</a>-->
								</div>
							</div>
						</div>
					</div>
					<!--end left column-->
					<!--right column-->
					<div class="newticket_right_col" >
					<h2 class="form_header">Cards Missing Data</h2>
						<div class="add_cards_header">
							<table class="svt_checkbox_container" cellpadding="0" cellspacing="0" style="margin-bottom:0px;">
								<thead>
									<tr>
										<th>Card ID</th>
										<th>Stats</th>
										<th>Vitals</th>
										<th>Text</th>
									</tr>
									<tr class="add_all_row" style="display:none">
										<th style="vertical-align:middle"><img class="clear_checks" title="Clear All Checks" style="height:16px;width:16px;" src="../images/trash16.png"></th>
										<th><input type="checkbox" class="add_all_to_ticket" var="stats" value="1"></th>
										<th><input type="checkbox" class="add_all_to_ticket" var="vitals" value="1"></th>
										<th><input type="checkbox" class="add_all_to_ticket" var="text" value="1"></th>
									</tr>
								</thead>
							</table>
						</div>
						<div style="max-height:72%;overflow-y:auto;width:99.25%" class="svt_checkbox_container card_list">
							<div class="content clear_all">
								<table style="margin-top:0px;text-align:center;"  cellpadding="0" cellspacing="0">
									<tbody id="newTicketCardsList">
									</tbody>
								</table>
							</div>
						</div>
					</div>				
					<!--end right column-->				
				</div>
				<!----------- end second row------------>
			</div>
		</div>
		<a href="#card_requirement_list_container" class="show_req_cont"></a>
		<div style="display: none;">
			<div id="card_requirement_list_container"></div>
		</div>
		<a href="#ticket_requirement_container" class="manage_ticket_requirements"></a>
		<div style="display: none;">
			<div id="ticket_requirement_container">
				<div class="newticket_left_col" style="vertical-align: top;">
					<input class="button2 save_ticket_cards_btn update_req" type="submit" value="Update Requirments">
				</div>
				<br/>
				<div class="newticket_right_col update_req_cards" >
					<h2 class="form_header">Cards Missing Data</h2>
					<div class="add_cards_header">
						<table class="svt_checkbox_container" cellpadding="0" cellspacing="0" style="margin-bottom:0px;">
							<thead>
								<tr>
									<th>Card ID</th>
									<th>Stats</th>
									<th>Vitals</th>
									<th>Text</th>
								</tr>
								<tr class="add_all_row" style="display:none">
									<th style="vertical-align:middle"><img class="clear_checks" title="Clear All Checks" style="height:16px;width:16px;" src="../images/trash16.png"></th>
									<th><input type="checkbox" class="add_all_to_ticket" var="stats" value="1"></th>
									<th><input type="checkbox" class="add_all_to_ticket" var="vitals" value="1"></th>
									<th><input type="checkbox" class="add_all_to_ticket" var="text" value="1"></th>
								</tr>
							</thead>
						</table>
					</div>
					<div style="max-height:calc(100% - 36px);overflow-y:auto;width:99.25%" class="svt_checkbox_container card_list">
						<div class="content clear_all">
							<table style="margin-top:0px;text-align:center;"  cellpadding="0" cellspacing="0">
								<tbody id="manageTicketCardsList">
								</tbody>
							</table>
						</div>
					</div>
				</div>	
			</div>
		</div>
<div id="contatiner">
    <?php
        require_once('../includes/header.php');
        require_once('../includes/menu.php');

    ?>
	
<!-- START CONTENT -->
    
	<div id="content">
		
		<!-- START MAIN CONTENT -->
		
		<div id="main_content" class="fullwidth">
			
			<!----START SUBSET FILTER FORM---->
			
			<div style="background:white;width:98%;border-style:solid;border-width:1px;border-color:rgb(102, 102, 102);">
				<form name="dataRequestTicketFilter" method="post" action="dataRequestCenter.php" class="basic_filter" style="margin:10px;">
							<label>Project</label>
							<select name="project" id="project">
								<option value="">Select Project</option>
								<?php
									foreach($project_array as $project_id => $project_name)
									{
										echo "<option value=\"".$project_id."\"";
										if(isset($_POST) && !empty($_POST['project']) && $_POST["project"]==$project_id)
										{
											echo " selected";
										}
										echo ">".$project_name."</option>";
									}
								?>
							</select>
							<!--<label style="padding-left:5px;">Subset</label>
							<div id="divSubsetMultiSelect123" style="display:inline;">
								<select name="subset123" id="subset123">
									<option value="">Select Subset</option>
								</select>
							</div>-->
							<input type="submit" style="display:inline;margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Status" name="btnSubmit" id="btnSubmit" class="button2"/>
				</form>
			</div>
			<br/>
			<br/>
			
			<!----END SUBSET FILTER FORM---->
		
		<div id="cont"></div>
		
		<!----START PROJECT INFO---->
		<?php if(isset($_POST["project"])){
		
		echo '<h6><span id="projCodeLabel" style="font-size:25px">'.$projectInfo['code'].'</span></h6>
        <p class="project_info_1">
            <label>Name:</label> <span id="projNameLabel">'.$projectInfo['name'].'</span><br/>
            <label>Rex Coordinator:</label> <span id="projCoordinatorLabel">'.$Login->getSpecificUserInfo($projectInfo['production_coordinator'], 'Full Name').'</span>
            <label class="left30">Topps Coordinator:</label> <span id="projCoordinatorLabelTopps">'.$Login->getSpecificUserInfo($projectInfo['production_coordinator_topps'], 'Full Name').'</span>
			<label class="left30">Assoc PM:</label> <span id="associate_project_managerLabel">'.$Login->getSpecificUserInfo($projectInfo['associate_project_manager'], 'Full Name').'</span>
			<label class="left30">Latest Project SL:</label> <span id="projectSLLabel">'.$subject_list.'</span>
		</p>
		

		<!--		
		<p class="project_info_unmanaged" style="text-align:right;padding-right:15px;font-size:18px;">
		    <label >Latest Content Document:</label>
            <span>';
                $lastContentDoc = $projectInfo->getLastContentDocument();
                if($lastContentDoc) {
                    echo "<a target='_blank' href='{$lastContentDoc->getFileDownloadHREF()}'>{$lastContentDoc->getCreatedDisplay()}</a>";
                } else {
                    echo '<span style="color:red">Never</span> - ';
                }
                echo "<a style='text-decoration:none' title='Add new content document' id='new_doc' href='projectContentDocuments.php?projectId={$projectInfo->id}'><span style='color:green;font-weight:bold;'> Add New</span><img src='ui/add.png'/></a>";

        echo '</span>
        </p>-->';
		}
		?>


		<div id="newticket_div" style="width:115px">
			<p class="add_new_ticket" style="text-align:left;font-size:18px;cursor:pointer">
				<a href="#add_new_ticket_modal" class="add_ticket"><span style="color:green;font-weight:bold;">New Ticket</span><img src="ui/add.png"/></a>
			</p>
		</div>
		<!----END PROJECT INFO---->

		
		<!-- START TICKET CONTENT -->
		<?php
		if(isset($_POST["project"])){
		$project_subset_keys = array_keys($projectTickets);
		$i=0;
		foreach ($projectTickets as $subsetTickets){// => $subset_id){
		
			$sub_id = $project_subset_keys[$i];
			$subset = $subsetsTable->fetchById($sub_id);
			$sub_name = $subset->name;
			$dataRepoLink ='../DataRepository/dataRepositoryReport.php?project='.$projectId.'&component='.$subset->component_id.'-'.$sub_id.'&type=&sort_by=cardid&btnSubmit=Show+Status';
			
			echo'<script type="text/javascript">ticketsSet = true;</script>';
	
		/***************START SUBSET CONTENT********************/			
			echo'<div class="onecolumn" id="subset_'.$sub_id.'" sub_id="'.$sub_id.'">
					<div class="header ">
						<img class="header_name priority_icon toggle" src="../images/collapse_arrow16.png">
						<span style="font-size:18px;" class="header_name"><a title="Subset Details" class="subset_link" href="../Dashboard/DashSubsetDetails.php?subsetId='.$sub_id.'" target="_blank">'.$sub_name.'</a></span>
						<img id="subsetiddm_'.$sub_id.'" title="View design master preview" style="height:18px !important;width:27px !important;margin:5px 8px !important" src="../images/card.png" class="show_lightbox_dm_images"/>

						<span>
							<a style="text-decoration: none;" target="_blank" href="../Dashboard/SubjectListView.php?subsetId='.$sub_id.'">
								<img src="../images/SL.png" style="width: 16px;height:16px;vertical-align: text-bottom;" title="View the OSLE">
							</a>
						</span>
						
						<span style="padding-left:0px">
							<a class="back" target="_blank" href="../Dashboard/SubsetPickupCardsInfo.php?subset_id='.$sub_id.'" title="Pickup Card Info">
								<img style="height:16px !important;width:16px !important;" src="../images/import.png">
							</a>
						</span>
						
						
					</div>
					<br class="clear"/>
					<div class="content content_collapse">';	
		/***************START TICKET CONTENT********************/

				foreach($subsetTickets as $ticket){
				

					$dt_created = date( "m/d/y g:i A",strtotime($ticket['dt_created']));
					$dt_updated = date( "m/d/y g:i A",strtotime($ticket['dt_updated']));
					$dt_closed = date( "m/d/y g:i A",strtotime($ticket['dt_closed']));
					
					$dt_updated_span = '<span class="dt_stamp"><b>UPDATED:</b> '.$dt_updated.'</span>';
					$dt_closed_span = '<span class="dt_stamp"><b>CLOSED:</b> '.$dt_closed.'</span>';
					$is_closed_class = '';
					$is_pending_class = '';
					
					if($ticket['priority']==1){
						$priority_icon = '<img id="priority_'.$ticket['id'].'" priority="1" class="header_name priority_icon" src="../images/priority-red16.png" title="High Priority">';
					}else if($ticket['priority']==2){
						$priority_icon = '<img id="priority_'.$ticket['id'].'" priority="2" class="header_name priority_icon" src="../images/priority-yellow16.png" title="Medium Priority">';
					}else if($ticket['priority']==3){
						$priority_icon = '<img id="priority_'.$ticket['id'].'" priority="3" class="header_name priority_icon" src="../images/priority-white16.png" title="Normal Priority">';
					}
					
					
					if($dt_created == $dt_updated){
							$dt_updated_span = '';
					}

					if($ticket['status'] == 'P'){
							$dt_closed_span = '';
							$is_pending_class = 'ticket_pending';
					}else
					if($ticket['status'] == 'O'){
							$dt_closed_span = '';
					}else{
							$priority_icon = '<img id="priority_'.$ticket['id'].'" class="header_name priority_icon" title="Requirments Met - Ticket Closed" src="../images/priority-green16.png">';
							$is_closed_class = 'ticket_closed';
					}
					
					
					$ticket_context_menu = '
						<div ticket_id="'.$ticket['id'].'" title="Edit Ticket" class="ticket_context" style="vertical-align: middle;display:inline;float:left;margin-top:6px;margin-left:7px;text-align:center;height: 16px; width: 19px;">
							<img class="priority_icon menu_icon" src="../images/gear16.png">
							<div menu_id="'.'context_'.$ticket['id'].'" ticket_id="'.$ticket['id'].'" class="jqxMenu">
								<ul>
									<li>Set Priority
										<ul>
											<li priority="1" ticket_id="'.$ticket['id'].'" option="set_priority"><img class="priority_icon menu_icon" src="../images/priority-red16.png"><span>High</span></li>
											<li priority="2" ticket_id="'.$ticket['id'].'" option="set_priority"><img class="priority_icon menu_icon" src="../images/priority-yellow16.png"><span>Medium</span></li>
											<li priority="3" ticket_id="'.$ticket['id'].'" option="set_priority"><img class="priority_icon menu_icon" src="../images/priority-white16.png"><span>Normal</span></li>
										</ul>
									</li>
									<li>Change Status
										<ul>
											<li status="O" ticket_id="'.$ticket['id'].'" option="change_status"><img class="priority_icon menu_icon" src="../images/yellow_notepad.png"><span>Open</span></li>
											<li status="P" ticket_id="'.$ticket['id'].'" option="change_status"><img class="priority_icon menu_icon" src="../images/review.png"><span>Pending</span></li>
											<li status="C" ticket_id="'.$ticket['id'].'" option="change_status"><img class="priority_icon menu_icon" src="../images/close.png"><span>Closed</span></li>
										</ul>
									</li>
									<li option="notify_users" ticket_id="'.$ticket['id'].'"><img class="priority_icon menu_icon" src="../images/email.png"><span>Notify Users</span></li>
									<li option="delete_ticket" ticket_id="'.$ticket['id'].'"><img class="priority_icon menu_icon" src="../images/paper_x.png"><span>Delete Ticket</span></li>
								</ul>
							</div>
						</div>';
					
					
					echo'<div id="ticket_'.$ticket['id'].'" ticket_id="'.$ticket['id'].'" class="onecolumn">
							<div class="header subset_header '.$is_closed_class.''.$is_pending_class.'">
								<img class="header_name priority_icon toggle toggle_up" src="../images/collapse_arrow16.png">'.$priority_icon.$ticket_context_menu.'
								<span class="ticket_title">'.$ticket['title'].'</span>
								<div class="ticket_header_timestamps">
									<span class="dt_stamp"><b>OPENED:</b> '.$dt_created.'</span>
									'.$dt_updated_span.$dt_closed_span.'
									<!--<img class="show_lightbox_dm_images" src="../images/eye.png" >-->
								</div>
							</div>
							<br class="clear">
							<div  class="content content_collapse " >';
							
							
					echo'		<div class="left_ticket_column">	
									<div ticket_id="'.$ticket['id'].'" class="message_container nano" >
										<div class="content clear_all">
											<table cellpadding="0" cellspacing="0">
												<tbody id="ticket_messages_'.$ticket['id'].'">';
									
									/****** start messages loop ********/
									
									$messages = $subDataTickets->fetchMessages($ticket['id']);			
									//$mi=1;
									foreach($messages as $message){

										$posted_by = $usersClass->fetchById($message['updated_by']);
										$posted_by_name = $posted_by->first_name .' '. $posted_by->last_name;
										$dt_posted = date( "m/d/y g:i A",strtotime($message['dt_posted']));
										
										
										
										$messageRowClass = 'even_table_row';
										$message_header='';
										$header_icon='';
										if($message['type']=="xml_url_submitted"){
										
											$messageRowClass .= ' xml_supplied_row';
											$message_header='MISSING DATA FOUND ON XML SERVER';
											$header_icon='requirement_met_div';
										}else
										if($message['type']=="data_supplied"){
										
											$messageRowClass .= ' data_supplied_row';
											$message_header='MISSING DATA SUPPLIED: <span>Data is pending review</span>';
											$header_icon='pending_review_div';
										}
										
										if($message['type']=='initial_request')$messageRowClass = 'odd_table_row';

										$attachments = json_decode($message['attachments']);
										$attachmentHtml = '';
										if($attachments != null){
											if(count($attachments)>1){
															
												$attachmentHtml.= '<div class="attachment_list" align="right" style="display:inline;float:right;" >';
												$attachmentHtml.= '<ul><li><a title="Download All" style="display:inline-block" target="_blank" href="../UploadedFiles/DataRequestCenterAttachments/';
												$attachmentHtml.= 'dlMessageAttachment.php?tid='.$ticket['id'].'&mid='.$message['id'].'&allfiles=true">';
												$attachmentHtml.= '<img style="height:14px;width:14px;" src="../images/download.png"></a>';
												$attachmentHtml.= '<img style="height:16px;width:16px;cursor:default" src="../images/attachment.png">'.count($attachments).' Attachments<ul>';
												foreach($attachments as $attachment){
													$attachmentHtml.='<li><a class="attachment_link" target="_blank" href="../UploadedFiles/DataRequestCenterAttachments/';
													$attachmentHtml.= 'dlMessageAttachment.php?tid='.$ticket['id'].'&mid='.$message['id'].'&filename='.rawurlencode($attachment).'">';
													$attachmentHtml.= $attachment;
													$attachmentHtml.='</a></li>';
												}
												$attachmentHtml.=		'</ul></li></ul></div>';
											}else{
												$attachmentHtml.= '<div align="right" style="display:inline;float:right" >';
												$attachmentHtml.= '<a class="attachment_link" target="_blank" href="../UploadedFiles/DataRequestCenterAttachments/';
												$attachmentHtml.= 'dlMessageAttachment.php?tid='.$ticket['id'].'&mid='.$message['id'].'&filename='.rawurlencode($attachments[0]).'">';
												$attachmentHtml.= '<img style="height:16px;width:16px;" src="../images/attachment.png">';
												$attachmentHtml.= 'Attachment: <span>'.$attachments[0].'</span>';
												$attachmentHtml.= '</a>';
												$attachmentHtml.= '</div>';
											}
										}
										
										if(	$message['type']=="xml_url_submitted"
										||	$message['type']=="data_supplied"){
										echo'		<tr message_id="'.$message['id'].'" class="'.$messageRowClass.'">
														<td class="panel_code">
															'.$posted_by_name.' <span>@ '.$dt_posted.'</span>
															&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
															&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
															'.$message_header.'
															<div class="'.$header_icon.'">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div>
															<br/>
															<div class="ticket_message" align="left" >
																<pre>'.$message['message'].'</pre>
															</div>
														</td>
													</tr>';
										}else{
										echo'		<tr message_id="'.$message['id'].'" class="'.$messageRowClass.'">
														<td class="panel_code">
															'.$posted_by_name.' <span>@ '.$dt_posted.'</span>
															<!--<div align="right" style="display:inline;float:right;" >
															<a  style="text-decoration:none;color:#666666" href="#">
																<img style="height:16px;width:16px;" src="../images/attachment.png">
																Attachment: <span>14TBB1_vitals_base.txt</span>
																
															</a>
															</div>-->
															'.$attachmentHtml.'
															<br/>
															<div class="ticket_message" align="left" >
																<pre>'.$message['message'].'</pre>
															</div>
														</td>
													</tr>';
										}
										//$mi++;
									}
									/*********end messages loop********/
	
	
					echo'						</tbody>
											</table>
										</div>
									</div>';
					echo'			<div class="ticket_lower_div">
										<div class="ticket_lower_div_row">
											<div class="lower_ticket_column_comment">
												<div class="reply_div">
														<textarea ticket_id="'.$ticket['id'].'" placeholder="Reply to ticket..."></textarea>
															<div style="margin-left:20px;margin-right:20px;">
																<div class="upload_container">
																	<input type="file" class="add_attachment" id="upload_'.$ticket['id'].'" ticket_id="'.$ticket['id'].'" />
																</div>
																<img class="attLoading" style="height:16px;width:16px;display:none" src="../images/spinner.gif">
																<div style="float:right;">
																	<input id="btnReply_ticket_'.$ticket['id'].'" ticket_id="'.$ticket['id'].'" class="button2 reply_btn" type="submit" value="Reply">
																</div>
															</div>
														<div style="height:10px">&nbsp;</div>
												</div>
											</div>
											<div class="lower_ticket_column_xmldata">
												<div>
													<h2 class="form_header">Search Xml Server</h2>
													<table  cellpadding="0" cellspacing="0">
														<thead >
															<tr >
																<th><div style="padding:12px"><input id="xml_input_'.$ticket['id'].'" placeholder="Xml Server URL..." type="text" class="xml_input" ></div></th>
															</tr>
														</thead>
														<tbody>
															<tr>
																<td style="border-left:1px solid #E5E5E5" ticket_id="'.$ticket['id'].'"><input class="button2 xml_submit_btn" type="submit" value="Submit URL" ></td>
															</tr>
															<tr>
																<td class="linkTd">
																	<div>
																		<a href="'.$dataRepoLink.'" target="_blank"><input class="button2 search_repo" type="submit" value="Search CardFactory" ></a>
																	</div>
																</td>
															</tr>
														</tbody>
													</table>
												</div>
											</div>
										</div>
									</div>
								
								</div>
										  
								<div class="right_column">
									<h2 class="form_header">Cards Missing Data 
										<img ticket_id="'.$ticket['id'].'" class="get_requirement_list" title="Get Requirements List" src="../images/yellow_notepad.png">
									</h2>
									<table class="svt_checkbox_container" cellpadding="0" cellspacing="0" style="margin-bottom:0px">
										<thead>
											<tr>
												<th>Card ID</th>
												<th>Stats</th>
												<th>Vitals</th>
												<th>Text</th>
											</tr>
											<tr>
												<th style="vertical-align:middle"><img class="manage_ticket_cards" style="height:16px;width:16px;" src="../images/admin16.png"></th>
												<th><input type="checkbox" ticket_id="'.$ticket['id'].'" class="stats_all_fulfilled" value="1"></th>
												<th><input type="checkbox" ticket_id="'.$ticket['id'].'" class="vitals_all_fulfilled" value="1"></th>
												<th><input type="checkbox" ticket_id="'.$ticket['id'].'" class="text_all_fulfilled" value="1"></th>
											</tr>
										</thead>
									</table>
									<div id="card_list_'.$ticket['id'].'" style="max-height:475px;width:99.25%" class="svt_checkbox_container card_list nano">
										<div class="content clear_all">
											<table id="cards_missing_data_'.$ticket['id'].'" style="margin-top:0px"  cellpadding="0" cellspacing="0">
												<tbody>';
									/********start cards missing data loop*********/
									if($ticket['missing_data']){
										$cards_missing_data = json_decode($ticket['missing_data']);
										foreach($cards_missing_data as $card_info){
											/*****stats****/
											$stats_required = $card_info->stats->required;
											if($stats_required){
												$stats_check_disabled='';
												$stats_required_class='';
											}else{
												$stats_check_disabled='disabled="disabled"';
												$stats_required_class='hide_check';
											}
											$stats_met = $card_info->stats->fulfilled;
											if($stats_met){
												$stats_met_class='requirement_met';
												$stats_check_disabled='disabled="disabled"';
											}else{
												$stats_met_class='';
											}
											$stats_pending = $card_info->stats->pending;
											if($stats_pending){
												$stats_met_class='';
												$stats_pending_class='pending_review';
												$stats_check_disabled='disabled="disabled"';
											}else{
												$stats_pending_class='';
											}
											/*****vitals****/
											$vitals_required = $card_info->vitals->required;
											if($vitals_required){
												$vitals_check_disabled='';
												$vitals_required_class='';
											}else{
												$vitals_check_disabled='disabled="disabled"';
												$vitals_required_class='hide_check';
											}
											$vitals_met = $card_info->vitals->fulfilled;
											if($vitals_met){
												$vitals_met_class='requirement_met';
												$vitals_check_disabled='disabled="disabled"';
											}else{
												$vitals_met_class='';
											}
											$vitals_pending = $card_info->vitals->pending;
											if($vitals_pending){
												$vitals_met_class='';
												$vitals_pending_class='pending_review';
												$vitals_check_disabled='disabled="disabled"';
											}else{
												$vitals_pending_class='';
											}
											/*****text****/
											$text_required = $card_info->text->required;
											if($text_required){
												$text_required_class='';
												$text_check_disabled='';
											}else{
												$text_required_class='hide_check';
												$text_check_disabled='disabled="disabled"';
											}
											$text_met = $card_info->text->fulfilled;									
											if($text_met){
												$text_met_class='requirement_met';
												$text_check_disabled='disabled="disabled"';
											}else{
												$text_met_class='';
											}									
											$text_pending = $card_info->text->pending;
											if($text_pending){
												$text_met_class='';
												$text_pending_class='pending_review';
												$text_check_disabled='disabled="disabled"';
											}else{
												$text_pending_class='';
											}
										
											$tc_id = $card_info->ids->topps_card_id;
	
										echo'			<tr>
															<td class="tc_id_checkbox_label">'.$tc_id.'</td>';
										echo'				<td class="stats_checkbox '.$stats_required_class.' '.$stats_met_class.' '.$stats_pending_class.'"><input type="checkbox" '.$stats_check_disabled.' var="stats_fulfilled_'.$ticket['id'].'" tc_id="'.$tc_id.'" var_type="stats" value="1"></td>';
										echo'				<td class="vitals_checkbox '.$vitals_required_class.' '.$vitals_met_class.' '.$vitals_pending_class.'"><input type="checkbox" '.$vitals_check_disabled.' var="vitals_fulfilled_'.$ticket['id'].'" tc_id="'.$tc_id.'" var_type="vitals" value="1"></td>';
										echo'				<td class="text_checkbox '.$text_required_class.' '.$text_met_class.' '.$text_pending_class.'"><input type="checkbox" '.$text_check_disabled.' var="text_fulfilled_'.$ticket['id'].'" tc_id="'.$tc_id.'" var_type="text" value="1"></td>';
										echo'			</tr>';
										}
									}
									/********end cards missing data loop*********/
									echo'		</tbody>
											</table>
										</div>
									</div>
									<input class="button2 set_to_supplied_btn" ticket_id="'.$ticket['id'].'" type="submit" value="Set To Supplied">
								</div>
							</div>
						</div>';
				}	/************ end ticket loop **********/
					
			echo	'</div>
				</div>';
			$i++;
		}	/*******************end subset loop***************/
		}
		?>

		<!-- END TICKET CONTENT -->

		</div>
		
		<!-- END MAIN CONTENT -->
		
		<!-- START HIDDEN MODAL CONTENT -->



		<!-- END HIDDEN MODAL CONTENT -->
		
    </div>
<!-- END CONTENT -->


<script type="text/javascript" src="../script/show_dm_images_for_subset.js?v=<?php echo strtotime("now"); ?>"></script>
<script type="text/javascript" src="../script/variables_not_required_handlers.js?v=<?php echo strtotime("now"); ?>"></script>
<?php include('../includes/footer.php'); ?>