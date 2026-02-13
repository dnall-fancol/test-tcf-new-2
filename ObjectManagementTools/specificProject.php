<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Project Admin</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js?v4=6"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="ui/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>

		<script type="text/javascript" src="../script/validation.js"></script>
        <style type="text/css">
            .attention-box { z-index: 21 !important; }
            .variable_type_select { margin-left: 0px !important; }
            .frame_link {
                color: #666;
                text-decoration: none;
                font-size: smaller;
            }
            .frame_link:hover {
                text-decoration: underline;
                cursor: pointer;
            }
            #content p span a {
                text-decoration: underline;
                color: #666;
            }
            #content p span a:hover {
                text-decoration: none;
            }
            .subset_link { text-decoration: none; color: #666; }
            .subset_link:hover { border-bottom: 1px dotted #666; cursor: pointer; }
            .subset_header { background-image: url(ui/bg_window_header2.png) !important; }
            .multi_subset_header { background-image: url(ui/bg_window_header2multi.png) !important; }
            .header_name { float: left; padding-top: 6px; }
            .edit_project h4 { font-size: 13px; }
            .cropster_frame_options_wrap table { height: auto; width: auto; margin-right: 15px; margin-left: 15px; }
            table thead tr th { font-size: 10px; }
            .frame_option_val { font-size: 10px; display: block; }
            .attention-box select { max-height: 58px; padding: 1px 2px; font-size: 11px !important; font-weight:300 !important; }
            .attention-box input[type="text"] { padding: 1px 2px; font-size: 11px; }
            .attention-box label { font-size: 11px !important; font-weight: 600 !important; padding-bottom: 2px !important; }
            .attention-box .input-container input { margin-bottom: 0px; }
            .comp_not_req_front_th, .comp_not_req_front, .comp_not_req_back_th, .comp_not_req_back {
                display: none;
            }
            #new_doc img { margin-left: 6px; width: 14px; }
            span.subset_type:hover { cursor: pointer; }
            div#fancybox-inner {
                overflow: auto !important;
            }
            .red-label { color: red; }
        </style>
		<link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
	</head>
<body>
 <div id="contatiner">
    <?php
        require_once('../includes/header.php');
        require_once('../includes/menu.php');
        require_once('../includes/class.ImagePlates.php');
        require_once('../includes/class.Vendors.php');
        require_once('includes/Data.php');

		require_once('../includes/class.SubsetPanelOptions.php');
		require_once('../includes/class.CardPanelOptions.php');
        require_once('../includes/class.CardPanelOptionGetters.php');

        $projectId = mysql_real_escape_string($_GET['projectId']);
        $focus_panel = (isset($_GET['focus_panel'])) ? $_GET['focus_panel'] : null;
        $usersClass = new Users();

        $projectInfo = GetDbData::getProjectInfo($projectId);
        $GLOBALS['projectInfo'] = $projectInfo;
		$projectCategoryName = GetDbData::getProjectCategoryName($projectInfo['project_category_id']);
		$projectDivisionName = GetDbData::getProjectDivisionName($projectInfo['project_division_id']);
        $components = GetDbData::getComponents($projectId, 'name ASC');
    	$subject_list = GetDbData::getLatestSubjectList($projectId);

        $impoDeliveryLocationsT = new ImpoDeliveryLocations();
        $impoDeliveryLocations = $impoDeliveryLocationsT->fetchAllImpoDeliveryLocations();

        $vendorsTable = new Vendors();
        $retouch_vendors = $vendorsTable->fetchAll();
        $print_vendors = $vendorsTable->fetchAllPrintVendors();

        if(!empty($projectInfo['retouch_vendor']))
            $retouch_vendor = $vendorsTable->fetchById($projectInfo['retouch_vendor']);
        else
            $retouch_vendor = null;

        if(!empty($projectInfo['print_vendor']))
            $print_vendor = $vendorsTable->fetchById($projectInfo['print_vendor']);
        else
            $print_vendor = null;

        if(!empty($projectInfo['impo_delivery_location_id']))
            $impoDeliveryLocation = $impoDeliveryLocationsT->fetchById($projectInfo['impo_delivery_location_id']);
        else
            $impoDeliveryLocation = null;

        $varTypesTable = new VariableTypes();
        $variableTypes = $varTypesTable->fetchAll();

        $plates = new ImagePlates();
        $allPlates = $plates->fetchAllImagePlates();

        function frame_name($fr) {
            $nm = str_ireplace('_', ' ', $fr);
            $nm = "<span class='frame_link'>{$nm}</span>";
            if(!empty($fr)) $nm .= " <a target='_blank' href='../CropsterFrames/{$GLOBALS['projectInfo']['code']}/{$fr}'><img src='../images/eye.png'/></a>";
            return $nm;
        }
    ?>
<!-- START CONTENT -->
    <div id="content">
        <div id="main_content" class="fullwidth">
        <span id="add_component" class="add_component"><img src="ui/add.png" title="Add Component"/> Add Component</span>
            <h6>
                Project: <span id="projCodeLabel"><?php echo $projectInfo['code']; ?></span> <a href="#edit_project"
                                                                                                class="edit_proj"><img
                            src="ui/edit.png" title="Edit Project"/></a><a style="margin-right: 5px;"
                                                                           id="add_message_box" title="Add Message"
                                                                           class="back"
                                                                           href="../Messaging/message_send.php?projectId=<?php echo $projectId; ?>"><img
                            style="height: 16px;" title="Add Message" src="../images/messages_center.png"/></a>

                <a style="margin-right: 5px;" id="coarse-var-setup-link" title="Coarse Variable Setup" class="back"
                        href="subsetCoarseVariableSetup.php?projectId=<?php echo $projectId; ?>"><img
                            style="height: 16px;" src="../images/coarse-var-setup.png"/></a>

                <a style="margin-right: 5px;" id="form-setup-link" title="Form Setup" class="back" target="_blank"
                   href="../Forms/manage.php?projectId=<?php echo $projectId; ?>">
                    <img style="height: 16px;" src="../images/grid.png"/></a>
            </h6>
        <p class="project_info_1">
            <label>Name:</label> <span id="projNameLabel"><?php echo $projectInfo['name']; ?></span><label class="left30 red-label">Tier:</label> <span id="tierLabel" class="red-label"><?php echo ($projectInfo['tier'] === null) ? 'Not Set' : $projectInfo['tier']; ?></span><label class="left30 red-label">CAP Routing:</label> <span id="cleanProofing" class="red-label"><?php echo ($projectInfo['clean_proofing']) ? 'On' : 'Off'; ?></span><br/>
            <label>PC:</label> <span id="projCoordinatorLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['production_coordinator'], 'Full Name'); ?></span>
            <label class="left30">Topps Coordinator:</label> <span id="projCoordinatorLabelTopps"><?php echo $Login->getSpecificUserInfo($projectInfo['production_coordinator_topps'], 'Full Name'); ?></span>
            <label class="left30">Topps PM:</label> <span id="projManagerLabelTopps"><?php echo $Login->getSpecificUserInfo($projectInfo['project_manager_topps'], 'Full Name'); ?></span>
            <label class="left30">Status:</label> <span id="projStatusLabel"><?php echo ($projectInfo['active']) ? 'Active' : 'Inactive' ?></span>
            <label class="left30">Shipped Product:</label> <span id="shippedStatusLabel"><?php echo ($projectInfo['shipped_product']) ? 'Shipped' : 'Not Shipped' ?></span>
        </p>
        <p class="project_info_2">
            <label>Brand Manager:</label> <span id="brandManagerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['brand_manager'], 'Full Name');; ?></span>
            <label class="left30">Assistant Brand Manager:</label> <span id="assistantBrandManagerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['assistant_brand_manager'], 'Full Name'); ?></span>
            <label class="left30">Art Director:</label> <span id="artDirectorLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['art_director'], 'Full Name'); ?></span>
            <label class="left30">Designer 1:</label> <span id="leadDesignerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['lead_designer'], 'Full Name'); ?></span>
            <label class="left30">Designer 2:</label> <span id="designerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['designer'], 'Full Name'); ?></span>
            <label class="left30">Assoc PM:</label> <span id="associate_project_managerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['associate_project_manager'], 'Full Name'); ?></span>
        </p>
        <p class="project_info_3">
            <label>Editor:</label> <span id="subjectListEditorLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['subject_list_editor'], 'Full Name'); ?></span>
            <label class="left30">Mastered By:</label> <span id="masteredByLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['mastered_by'], 'Full Name'); ?></span>
            <label class="left30">Production Assistant:</label> <span id="production_assistantLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['production_assistant'], 'Full Name'); ?></span>
            <label class="left30">Num Rex Vars:</label> <span id="projectNumRexVars"><?php echo $projectInfo['num_rex_vars']; ?></span>
            <label class="left30">Num Quantity Parallels:</label> <span id="projectNumQuantityParallels"><?php echo $projectInfo['num_quantity_parallels']; ?></span>
            <br/>
            <label class="">Retouch Vendor:</label> <span id="projectRetouchVendor"><?php if($retouch_vendor) echo $retouch_vendor->company; ?></span>
            <label class="left30">Print Vendor:</label> <span id="projectPrintVendor"><?php if($print_vendor) echo $print_vendor->company; ?></span>
            <label class="left30">EPSON Destination:</label> <span id="impoDeliveryLocation"><?php if($impoDeliveryLocation) echo $impoDeliveryLocation->name; ?></span>
            <label class="left30">Team Mode:</label> <span id="teamMode"><?php echo ($projectInfo['team_mode']) ? 'On' : 'Off'; ?></span>
            <br/>
            <label>Category:</label> <span id="projectCategory"><?php echo $projectCategoryName; ?></span>
            <label class="left30">Division:</label> <span id="projectDivision"><?php echo $projectDivisionName; ?></span>
            <label class="left30">Sample SL:</label> <span id="sampleSL"><a href="../Excel_V2/generate_sl_template.php?id=<?php echo $projectId; ?>" target="_blank">DL Sample</a></span>
            <label class="left30">Effects:</label> <a href="projectEffectManager.php?project_id=<?php echo $projectId; ?>" target="_blank"><span id="effects"><?php echo $projectInfo->getEffectsDisplayStr(); ?></span></a>
            <label class="left30">COA Code:</label> <span id="coaCodeLabel"><?php echo $projectInfo->coa_code; ?></span>
            <label class="left30">Latest Project SL:</label> <span id="projectSLLabel"><?php echo $subject_list; ?></span>
        </p>
        <p class="project_info_unmanaged">

        </p>
                        <?php foreach($components as $component) { ?>

						<?php

							if($component->default_proof_by_board == '1')
							{
								$proofByBoardStr = "Board";
								$proofByBoardStr2 = "proofByBoard";
							}
							else
							{
								$proofByBoardStr = '';
								$proofByBoardStr2 = "";
							}

						?>
        					<div class="onecolumn" id="component_<?php echo $component->id; ?>">
                				<div class="header <?php echo $proofByBoardStr2; ?>">

                					<span class="header_name"><?php echo $component->name; ?></span> <span class='proofByBoardStr'><?php echo $proofByBoardStr; ?></span> <span><img src="ui/edit.png" class="edit_component" title="Edit Component"/></span><span class="add_subset"><img src="ui/add.png" title="Add Subset"/> Add Subset</span>
                				</div>
                				<br class="clear"/>
                				<div class="content">

                                    <?php $subsets = GetDbData::getSubsets($component->id, 'name ASC'); ?>

                                    <?php foreach($subsets as $subset) { ?>

	  									<?php
											if($subset->proof_by_board == '1')
											{
												$proofByBoardStr = "Board";
												$proofByBoardStr2 = "proofByBoard";
											} else
											{
												$proofByBoardStr = '';
												$proofByBoardStr2 = '';
											}

                                            if($subset->ignore_card_number_verification)
                                                $ignore_card_number_verificationStr = "Ignore Dupe Num";
                                            else
                                                $ignore_card_number_verificationStr = '';

                                            if($subset->ignore_required_card_number_verification)
                                                $ignore_required_card_number_verificationStr = "Ignore Req Num";
                                            else
                                                $ignore_required_card_number_verificationStr = '';

                                            if($subset->ignore_licensing_blacklist)
                                                $ignore_licensing_blacklist = "Ignore Blacklist";
                                            else
                                                $ignore_licensing_blacklist = '';

                                            if($subset->printing_plate_stickers_required == '1')
												$stickersRequiredStr = "Stickers Required";
											else
												$stickersRequiredStr = '';

                                            if($subset->isMasterMulti()) {
                                                $masterMultiStr = "Multi";
                                                $add_subset_panel_button = "";
                                                $edit_panel_button = "";
                                                $multi_class = 'multi_subset_header';
                                            } else {
                                                $masterMultiStr = "";
                                                $add_subset_panel_button = '<span class="add_subset_panel"><img src="ui/add.png" title="Add Panel"/> Add Panel</span>';
                                                $edit_panel_button ='<img src="ui/edit.png" class="edit_panel" alt="Edit Panel" title="Edit Panel"/>';
                                                $multi_class = '';
                                            }

                                            $subsetARType = 'Type: <a style="text-decoration: underline">';
                                            if($subset->subset_type_id) {
                                                $subsetARType .= $subset->getATORELSubsetType(true)->name;
                                            } else {
                                                $subsetARType .= 'None';
                                            }
                                            $subsetARType .= '</a>';

                                            $dnc_ = ($subset->all_dnc()) ? " <span class='subset_is_dnc'>{$subset->get_dnc_status_str()}</span>" : "";
										?>
                                        <div class="onecolumn" id="subset_<?php echo $subset->id; ?>">
                            				<div class="<?php echo $multi_class; ?> header subset_header">
                                                <img class="header_name" src="../images/maximize.png"/><span><a
                                                            class="subset_link"
                                                            href="../Dashboard/DashSubsetDetails.php?subsetId=<?php echo $subset->id; ?>"
                                                            target="_blank"><?php echo $subset->gName('font'); ?></a></span>
                                                <span class='num_cards_expected'><?php echo ($subset->num_cards_expected) ? $subset->num_cards_expected : 0; ?> Expected</span>

                                                <?php if ($subset->form_number) { ?>
                                                    <span class='form_number_names'>Forms: <?php echo $subset->form_number; ?></span>
                                                <?php } ?>

                                                <span class="front_composition_method">F: <?php echo GetDbData::getCompositionMethod($subset->composition_method_id); ?></span>
                                                <span class="back_composition_method">B: <?php echo GetDbData::getCompositionMethod($subset->back_composition_method_id); ?></span>
                                                <span class="print_method"><?php echo GetDbData::getPrintMethod($subset->print_method_id); ?></span>
                                                <span class='proof_by_board'><?php echo $proofByBoardStr; ?></span>
                                                <span class='is_master_multi'><?php echo $masterMultiStr; ?></span>
                                                <span class="sub_code"><?php echo $subset->code; ?></span> <span
                                                        class='stickers_required'><?php echo $stickersRequiredStr; ?></span>
                                                <span class="card_type"><?php echo GetDbData::getCardType($subset->card_type); ?></span>
                                                <span class="vendor"><?php echo GetDbData::getVendorName($subset->retouch_vendor); ?></span>
                                                <span class='ignore_card_number_verification'><?php echo $ignore_card_number_verificationStr; ?></span>
                                                <span class='ignore_licensing_blacklist'><?php echo $ignore_licensing_blacklist; ?></span>
                                                <span class='ignore_required_card_number_verification'><?php echo $ignore_required_card_number_verificationStr; ?></span> <?php echo $dnc_; ?>
                                                <span class='subset_type'><?php echo $subsetARType; ?></span> <span><img
                                                            src="ui/edit.png" class="edit_subset" title="Edit Subset"/></span><?php echo $add_subset_panel_button; ?>
                                                <span class="copy_subset"><img src="ui/copy.png" title="Copy Subset"/>Copy</span> <?php if ($subset->has_design_master()) echo '<img title="View design master preview" src="../images/eye.png" class="show_lightbox_dm_images"/>'; else echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled"/>'; ?>
                            				</div>
                            				<br class="clear"/>
                            				<div class="content">

                                                <table cellpadding="0" cellspacing="0">
                                                          <thead>
                                                            <tr>
                                                              <th>Pan</th>
                                                              <th>Nm</th>
                                                              <th>FR Img</th>
                                                              <th>BK Img</th>
                                                              <th>Vars FR?</th>
                                                              <th>Vars BK?</th>
                                                              <th class="comp_not_req_front_th">Comp FR?</th>
                                                              <th class="comp_not_req_back_th">Comp BK?</th>
                                                              <th>Def Frame FR</th>
                                                              <th>Alt Frame FR <img src="../images/question_mark_icon.gif" class="table_head_icon" title="Use only if orientation is different from default." /></th>
                                                              <th>Def Frame BK</th>
                                                              <th>Alt Frame BK <img src="../images/question_mark_icon.gif" class="table_head_icon" title="Use only if orientation is different from default." /></th>
                                                              <th>Opts FR</th>
                                                              <th>Opts BK</th>
                                                              <th>Edit</th>
                                                            </tr>
                                                          </thead>
                                                          <tbody>

                                                            <?php $subsetPanels = GetDbData::getSubsetPanels($subset->id, 'panel_code ASC'); ?>
                                                            <?php
                                                                foreach($subsetPanels as $subsetPanel) {
                                                            ?>
                                                        		<tr id="panel_<?php echo $subsetPanel->id; ?>">
                                                        			<td class="panel_code"><?php echo $subsetPanel->panel_code; ?></td>
                                                        			<td class="panel_name"><?php echo $subsetPanel->panel_name; ?></td>
                                                                    <td class="panel_num_images_front"><?php echo $subsetPanel->num_images_front; ?></td>
                                                                    <td class="panel_num_images_back"><?php echo $subsetPanel->num_images_back; ?></td>
                                                                    <?php
                                                                    if($subsetPanel->variables_front_confirmed_by_user_id) {
                                                                        $confirmedUser = $usersClass->fetchById($subsetPanel->variables_front_confirmed_by_user_id, true);
                                                                        $frVarConfirmedBy = 'Confirmed by: '.$confirmedUser->getFirstInitialLastName();
                                                                    } else {
                                                                        $frVarConfirmedBy = 'Not confirmed yet';
                                                                    }
                                                                    ?>
                                                                    <td title="<?php echo $frVarConfirmedBy; ?>" class="vars_not_req_front"><?php echo ($subsetPanel->variables_not_required_front == 1) ? 'no': 'yes'; ?></td>
                                                                    <?php
                                                                    if($subsetPanel->variables_back_confirmed_by_user_id) {
                                                                        $confirmedUser = $usersClass->fetchById($subsetPanel->variables_back_confirmed_by_user_id, true);
                                                                        $bkVarConfirmedBy = 'Confirmed by: '.$confirmedUser->getFirstInitialLastName();
                                                                    } else {
                                                                        $bkVarConfirmedBy = 'Not confirmed yet';
                                                                    }
                                                                    ?>
                                                                    <td title="<?php echo $bkVarConfirmedBy; ?>" class="vars_not_req_back"><?php echo ($subsetPanel->variables_not_required_back == 1) ? 'no': 'yes'; ?></td>
                                                                    <td class="comp_not_req_front"><?php echo ($subsetPanel->composition_not_required_front == 1) ? 'no': 'yes'; ?></td>
                                                                    <td class="comp_not_req_back"><?php echo ($subsetPanel->composition_not_required_back == 1) ? 'no': 'yes'; ?></td>
                                                                    <td class="panel_default_frame_front_vertical">
																	    <?php echo frame_name($subsetPanel->default_frame_front_vertical); ?>
                                                                    </td>
                                                        			<td class="panel_default_frame_front_horizontal">
																	    <?php echo frame_name($subsetPanel->default_frame_front_horizontal); ?>
                                                                    </td>
                                                                    <td class="panel_default_frame_back_vertical">
																	    <?php echo frame_name($subsetPanel->default_frame_back_vertical); ?>
                                                                    </td>
                                                                    <td class="panel_default_frame_back_horizontal">
																	    <?php echo frame_name($subsetPanel->default_frame_back_horizontal); ?>
                                                                    </td>
                                                                    <?php
                                                                        $cardPanelOptionGettersTable = new CardPanelOptionGetters();
                                                                        echo $cardPanelOptionGettersTable->format_list_for_td_display($subsetPanel);
                                                                    ?>
                                                                    <td>
                                                                        <?php echo $edit_panel_button; ?>
 																		<img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/>
																		<img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/>
																		<img class="delete_panel" src="ui/delete.png" alt="Delete Panel" title="Delete Panel"/>
                                                                        <img class='upload_button' src='ui/upload.png' alt='Upload Cropster Frames' title='Upload Cropster Frames'/>


                                                                        <a href="manageSubsetPanelVariables.php?subpanelID=<?php echo htmlentities($subsetPanel->id); ?>&userID=<?php echo $_SESSION["Login"]["UserID"]; ?>" target="_subvars"><img src='ui/editVars.png' class="vars" alt='Edit Vars' title='Edit Vars'/></a>
																	    <a href="uploadADORFile.php?subpanelID=<?php echo htmlentities($subsetPanel->id); ?>" target="_subvars"><img class="vars" src='ui/addVars.png' alt='Add Vars From File' title='Add Vars From File'/></a>

                                                                        <img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/>
                                                                    </td>
                                                                </tr>
                                                           <?php } // end subset panels loop ?>
                                                		</tbody>
                                                </table>

                                                <table cellpadding="0" cellspacing="0" style="width: 270px;">
                                                          <thead>
                                                            <tr>
                                                              <th>Pan</th>
                                                              <th>Var Name</th>
                                                              <th>Var Type</th>
                                                            </tr>
                                                          </thead>
                                                          <tbody>
                                                          <?php $subsetPanels = null; $subsetPanels = GetDbData::getSubsetPanels($subset->id, 'panel_code ASC'); ?>
                                                            <?php foreach($subsetPanels as $subsetPanel) { ?>
                                                                <?php $subsetVariables = GetDbData::getSubsetVariables($subsetPanel->id); ?>
                                                                <?php foreach($subsetVariables as $subsetVariable) { ?>
                                                            		<tr id="variable_<?php echo $subsetVariable->id; ?>">
                                                                        <td><?php echo $subsetPanel->panel_code; ?></td>
                                                            			<td><?php echo $subsetVariable->name; ?></td>
                                                            			<td>
                                                                            <select class="variable_type_select">

                                                                                <?php
                                                                                    $currentVarType = $subsetVariable->variable_type;

                                                                                    foreach($variableTypes as $variableType)
                                                                                    {
                                                                                        if($currentVarType == $variableType['id'])
                                                                                            echo "<option selected value='{$variableType['id']}'>{$variableType['name']}</option>";
                                                                                        else
                                                                                            echo "<option value='{$variableType['id']}'>{$variableType['name']}</option>";
                                                                                    }

                                                                                 ?>

                                                                            </select>
                                                                        </td>
                                                                    </tr>
                                                               <?php } // end subset vars loop ?>
                                                          <?php } // end subset panels loop ?>
                                                		</tbody>
                                                </table>

                                                <table cellpadding="0" cellspacing="0" style="width: 450px;" class="subset_images">
                                                          <thead>
                                                            <tr>
                                                              <th>Panel</th>
                                                              <th>Panel Side</th>
                                                              <th>Image Position</th>
                                                              <th>Subject Number</th>
                                                            </tr>
                                                          </thead>
                                                          <tbody>
                                                            <?php foreach($subsetPanels as $subsetPanel) { ?>
                                                                <?php $subsetImages = GetDbData::getSubsetImages($subsetPanel->id); ?>
                                                                <?php while($subsetImage = mysql_fetch_object($subsetImages)) { ?>
                                                            		<tr id="subsetimage_<?php echo $subsetImage->id; ?>">
                                                                        <td><?php echo $subsetPanel->panel_code; ?></td>
                                                            			<td><?php echo $subsetImage->panel_side; ?></td>
                                                                        <td><?php echo $subsetImage->image_position; ?></td>
                                                                        <td><input class='subset_image_subject_number' type='text' value='<?php echo $subsetImage->subject_number; ?>'/></td>
                                                                    </tr>
                                                               <?php } ?>
                                                          <?php } ?>
                                                		</tbody>
                                                </table>

                            				</div>
                            			</div>
                                    <?php } // end subsets loop ?>

                				</div>
                			</div>
                        <?php } // end component loop ?>
        </div><!-- END MAIN CONTENT -->

		<div style="display: none;">
			<div id="edit_project" class="modal_popup create_edit_project_modal">
                <table>
                    <tbody>
                        <tr>
                            <td>Project Name <span class="redText">*</span></td>
                            <td><input type="text" id="project_name" value="<?php echo $projectInfo['name']; ?>"/></td>
                        </tr>
                        <tr>
                            <td>Project Code <span class="redText">*</span></td>
                            <td><input style="width: 65px;" type="text" id="project_code" maxlength="6" value="<?php echo $projectInfo['code']; ?>"/></td>
                        </tr>
                        <tr>
                            <td>Tier</td>
                            <td>
                                <select id="tier">
                                    <?php
                                    $selectedTier = ($projectInfo['tier'] === null) ? "selected='selected'" : '';
                                    echo "<option value='' {$selectedTier}></option>";

                                    for ($tierI = 0; $tierI <= Project::maxTier(); $tierI++) {
                                        $selectedTier = ($projectInfo['tier'] !== null && (int)$tierI === (int)$projectInfo['tier']) ? "selected='selected'" : '';
                                        echo "<option value='{$tierI}' {$selectedTier}>{$tierI}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Active</td>
                            <td><input style="display: inline; margin-left: 5px;" type="checkbox" id="project_active" <?php echo ($projectInfo['active']) ? "checked" : ""; ?>/></td>
                        </tr>
                        <tr>
                            <td>Shipped Product</td>
                            <td><input style="display: inline; margin-left: 5px;" type="checkbox" id="shipped_product" <?php echo ($projectInfo['shipped_product']) ? "checked" : ""; ?>/></td>
                        </tr>
                        <tr>
                            <td>Team Mode</td>
                            <td><input style="display: inline; margin-left: 5px;" type="checkbox" id="team_mode" <?php echo ($projectInfo['team_mode']) ? "checked" : ""; ?>/></td>
                        </tr>
                        <tr>
                            <td>CAP Routing</td>
                            <td><input style="display: inline; margin-left: 5px;" type="checkbox" id="clean_proofing" <?php echo ($projectInfo['clean_proofing']) ? "checked" : ""; ?>/></td>
                        </tr>
                        <tr>
                            <td>PC</td>
                            <td><select id="project_rc"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Topps Coordinator</td>
                            <td><select id="project_tc"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Topps PM</td>
                            <td><select id="project_tm"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Brand Manager</td>
                            <td><select id="project_bm"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Asst Brand Manager</td>
                            <td><select id="project_abm"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Art Director</td>
                            <td><select id="project_ad"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Designer 1</td>
                            <td><select id="project_ld"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Designer 2</td>
                            <td><select id="project_dsr"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Editor</td>
                            <td><select id="project_ed"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Associate Project Manager</td>
                            <td><select id="project_apm"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Mastered By</td>
                            <td><select id="project_mb"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Production Assistant</td>
                            <td><select id="project_pa"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Category</td>
                            <td><select id="project_sc"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Division</td>
                            <td><select id="project_div"><option value="0"></option></select></td>
                        </tr>
                        <tr>
                            <td>Retouch Vendor</td>
                            <td>
                                <select id="project_retouch_vendor">
                                    <option value=""></option>
                                    <?php
                                    foreach($retouch_vendors as $retouch_vendor_) {
                                        $selected = '';

                                        if($retouch_vendor && $retouch_vendor_->id == $retouch_vendor->id)
                                            $selected = " selected='selected'";

                                        echo "<option{$selected} value='{$retouch_vendor_->id}'>{$retouch_vendor_->company}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Print Vendor</td>
                            <td>
                                <select id="project_print_vendor">
                                    <option value=""></option>
                                    <?php
                                    foreach($print_vendors as $print_vendor_) {
                                        $selected = '';

                                        if($print_vendor && $print_vendor_->id == $print_vendor->id)
                                            $selected = " selected='selected'";

                                        echo "<option{$selected} value='{$print_vendor_->id}'>{$print_vendor_->company}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>EPSON Destination</td>
                            <td>
                                <select id="impo_delivery_location">
                                    <option value=""></option>
                                    <?php
                                    foreach($impoDeliveryLocations as $impoDeliveryLocationAll_) {
                                        $selected = '';

                                        if($impoDeliveryLocation && $impoDeliveryLocation->id == $impoDeliveryLocationAll_->id) {
                                            $selected = " selected='selected'";
                                        }

                                        echo "<option{$selected} value='{$impoDeliveryLocationAll_->id}'>{$impoDeliveryLocationAll_->name}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Num Rex Vars</td>
                            <td>
                                <select id="project_num_rex_vars">
                                    <?php
                                    for($ir = 1; $ir < 26; $ir++) {
                                        $ir_sel = ($projectInfo['num_rex_vars'] == $ir) ? "selected='selected'" : '';
                                        echo "<option {$ir_sel} value='{$ir}'>{$ir}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Num Quantity Parallels</td>
                            <td>
                                <select id="project_num_quantity_parallels">
                                    <?php
                                    for($ir = 1; $ir <= 60; $ir++) {
                                        $ir_sel = ($projectInfo['num_quantity_parallels'] == $ir) ? "selected='selected'" : '';
                                        echo "<option {$ir_sel} value='{$ir}'>{$ir}</option>";
                                    }
                                    ?>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td>Has Effects? <span class="redText">*</span></td>
                            <td>
                                <label class="forRadio"><input type="radio" name="project_effects" value="U" <?php echo ($projectInfo['effects'] === 'U') ? "checked='checked'" : ""; ?>/>Unknown</label>
                                <label class="forRadio"><input type="radio" name="project_effects" value="N" <?php echo ($projectInfo['effects'] === 'N') ? "checked='checked'" : ""; ?>/>No</label>
                                <label class="forRadio"><input type="radio" name="project_effects" value="Y" <?php echo ($projectInfo['effects'] === 'Y') ? "checked='checked'" : ""; ?>/>Yes</label>
                            </td>
                        </tr>
                        <tr>
	                        <td>Street Date</td>
	                        <?php
	                        $street_date = '';
	                        if($projectInfo['street_date'] != '0000-00-00') {
		                        $street_date = date('m/d/Y', strtotime($projectInfo['street_date']));
	                        }
	                        ?>
	                        <td><input style="width: 120px;" type="text" id="street_date" value="<?php echo $street_date; ?>" class="date-input-verify-helper"/></td>
                        </tr>
                        <tr>
                            <td>COA Code</td>
                            <td><input style="width: 85px;" type="text" id="coa_code" autocomplete="off"
                                       maxlength="7" value="<?php echo $projectInfo->coa_code ?>"/></td>
                        </tr>
                    </tbody>
                </table>
                <a id="save_project" class="button2" href="javascript:;">Save</a>
			</div>
		</div>

    </div>
<!-- END CONTENT -->

<script type="text/javascript">

	var current_project_tc = "<?php echo $projectInfo['production_coordinator_topps']; ?>";
	var current_project_tm = "<?php echo $projectInfo['project_manager_topps']; ?>";
	var current_project_rc = "<?php echo $projectInfo['production_coordinator']; ?>";
	var current_project_abm = "<?php echo $projectInfo['assistant_brand_manager']; ?>";
    var current_project_bm = "<?php echo $projectInfo['brand_manager']; ?>";
	var current_project_ad = "<?php echo $projectInfo['art_director']; ?>";
	var current_project_ld = "<?php echo $projectInfo['lead_designer']; ?>";
	var current_project_dsr = "<?php echo $projectInfo['designer']; ?>";
	var current_project_ed = "<?php echo $projectInfo['subject_list_editor']; ?>";
    var current_project_apm = "<?php echo $projectInfo['associate_project_manager']; ?>";
	var current_project_sc = "<?php echo $projectInfo['project_category_id']; ?>";
	var current_project_div = "<?php echo $projectInfo['project_division_id']; ?>";
    var current_project_mb = "<?php echo $projectInfo['mastered_by']; ?>";
    var current_project_pa = "<?php echo $projectInfo['production_assistant']; ?>";
    var current_num_rex_vars = "<?php echo $projectInfo['num_rex_vars']; ?>";
    var current_num_quantity_parallels = "<?php echo $projectInfo['num_quantity_parallels']; ?>";
    var current_retouch_vendor = "<?php echo $projectInfo['retouch_vendor']; ?>";
    var current_print_vendor = "<?php echo $projectInfo['print_vendor']; ?>";
	var current_project_sl = "<?php echo $subject_list; ?>";

	function iterate_through_selects(append_to, arr, selected) {
		$(append_to).empty();
		if(append_to != "#project_sc" && append_to != "#project_div") {
			$(append_to).append("<option selected value=\"0\"></option>");
		}
		$.each(arr, function() {
			if(this.id == selected) {
				$(append_to).append("<option selected value=\"" + this.id + "\">" + this.name + "</option>");
			} else {
				$(append_to).append("<option value=\"" + this.id + "\">" + this.name + "</option>");
			}
		});
	}

    function error_border(element_str, add_border) {
        var cell = $(element_str).closest('tr').find('td').first();
        if(add_border) {
            cell.addClass("error-in-cell");
        } else {
            cell.removeClass("error-in-cell");
        }
    }

	$("#save_project").click(function() {
		var errors_present = false;
		if(vld_project_code($("#project_code").val())) {
			error_border("#project_code", false);
		} else {
			errors_present = true;
			error_border("#project_code", true);
		}

		if(str_len_greater($("#project_name").val(), 2)) {
			error_border("#project_name", false);
		} else {
			errors_present = true;
			error_border("#project_name", true);
		}

		var active;
		if($("#project_active").is(":checked")) {
			active = 1;
		} else {
			active = 0;
		}

        var shipped_product;
        if($("#shipped_product").is(":checked")) {
            shipped_product = 1;
        } else {
            shipped_product = 0;
        }

        let team_mode = 0;
        let clean_proofing = 0;
        let team_mode_desc = 'Off'
        let clean_proofing_desc = 'Off'

        if ($("#team_mode").is(":checked")) {
            team_mode = 1;
            team_mode_desc = 'On'
        }

        if ($("#clean_proofing").is(":checked")) {
            clean_proofing = 1;
            clean_proofing_desc = 'On'
        }

		var code = $("#project_code").val();
		var name = $("#project_name").val();
		var coordinator = $("#project_rc").val();
		var coordinator_name = $("#project_rc option:selected").text();
		var topps_coordinator = $("#project_tc").val();
		var topps_coordinator_name = $("#project_tc option:selected").text();
        var topps_manager = $("#project_tm").val();
		var topps_manager_name = $("#project_tm option:selected").text();
		var brand_manager = $("#project_bm").val();
		var brand_manager_name = $("#project_bm option:selected").text();
        var asst_brand_manager = $("#project_abm").val();
		var asst_brand_manager_name = $("#project_abm option:selected").text();
		var art_director = $("#project_ad").val();
		var art_director_name = $("#project_ad option:selected").text();
		var lead_designer = $("#project_ld").val();
        var lead_designer_name = $("#project_ld option:selected").text();
		var designer = $("#project_dsr").val();
        var designer_name = $("#project_dsr option:selected").text();
		var SLEditor = $("#project_ed").val();
		var SLEditor_name = $("#project_ed option:selected").text();
        var masteredBy = $("#project_mb").val();
        var masteredByname = $("#project_mb option:selected").text();

        var productionAssistant = $("#project_pa").val();
        var productionAssistantName = $("#project_pa option:selected").text();

        var associate_project_manager = $("#project_apm").val();
        var associate_project_manager_name = $("#project_apm option:selected").text();

		var sport_cat = $("#project_sc").val();
		var sport_div = $("#project_div").val();
		var sport_cat_name = $("#project_sc option:selected").text();
		var sport_div_name = $("#project_div option:selected").text();
        var num_rex_vars = $("#project_num_rex_vars").val();
        var num_quantity_parallels = $("#project_num_quantity_parallels").val();
        var retouch_vendor = $("#project_retouch_vendor").val();
        var print_vendor = $("#project_print_vendor").val();
        var retouch_vendor_name = $("#project_retouch_vendor option:selected").text();
        var print_vendor_name = $("#project_print_vendor option:selected").text();
        var impo_delivery_location_id = $("#impo_delivery_location").val();
        var impo_delivery_location_name = $("#impo_delivery_location option:selected").text();
        var street_date = $('#street_date').val();
        var coa_code = $('#coa_code').val();
        var tier = $('#tier').val();

        var effects = $('input[name=project_effects]:checked');

        if(effects.length < 1) {
            errors_present = true;
            error_border('input[name=project_effects]', true);
        } else {
            effects = effects.val();
            error_border('input[name=project_effects]', false);
        }

		if(!errors_present) {
			$.ajax({
		         type: "POST",
		         async: true,
		         url: "Save.php",
		         data: "type=editProject&projectId=<?php echo $projectId; ?>&code=" + encodeURIComponent(code)  + "&name=" + encodeURIComponent(name)  + "&active=" + active  + "&shipped_product="+shipped_product+"&coordinator=" + coordinator  + "&topps_coordinator=" + topps_coordinator + "&topps_manager=" + topps_manager  + "&brand_manager=" + brand_manager + "&asstBrandManager=" + asst_brand_manager+"&artDirector="+art_director+"&leadDesigner="+lead_designer+"&designer="+designer+"&subjectListEditor="+SLEditor+"&sport_cat="+sport_cat+"&sport_div="+sport_div+"&num_rex_vars="+num_rex_vars+"&num_quantity_parallels="+num_quantity_parallels+"&retouch_vendor="+retouch_vendor+"&print_vendor="+print_vendor+"&impo_delivery_location_id="+impo_delivery_location_id+"&associate_project_manager="+associate_project_manager+"&mastered_by="+masteredBy+"&effects="+effects+"&production_assistant="+productionAssistant+'&street_date='+street_date+'&coa_code='+coa_code+`&tier=${tier}&team_mode=${team_mode}&clean_proofing=${clean_proofing}`,
		         dataType: "text",
		         success: function(msg) {
                    //console.log(msg);
				    if(active == "0")
				    	projStatus = "Inactive";
				    else
				        projStatus = "Active";

                    var shippedStatus = (shipped_product) ? 'Shipped' : 'Not Shipped';

                    if(effects === 'N') {
                        var effectsStr = 'No';
                    } else if(effects === 'Y') {
                        var effectsStr = 'Yes';
                    } else {
                        var effectsStr = 'Unknown';
                    }

				    $(".project_info_1").empty().append("<label>Name:</label> <span id='projNameLabel'>" + name + "</span><label class='left30 red-label'>Tier:</label> <span id='tierLabel' class='red-label'>" + tier + "</span> <label class=\"left30 red-label\">CAP Routing:</label> <span id=\"cleanProofing\" class=\"red-label\">"+clean_proofing_desc+"</span><br/> <label>PC:</label> <span id='projCoordinatorLabel'>" + coordinator_name + "</span> <label class='left30'>Topps Coordinator:</label> <span id='projCoordinatorLabelTopps'>" + topps_coordinator_name + "</span> <label class='left30'>Topps PM:</label> <span id='projManagerLabelTopps'>" + topps_manager_name + "</span> <label class='left30'>Status:</label> <span id='projStatusLabel'>" + projStatus + "</span>  <label class='left30'>Shipped Product:</label> <span id='shippedStatusLabel'>" + shippedStatus + "</span>");
				    $(".project_info_2").empty().append("<label>Brand Manager:</label> <span id='brandManagerLabel'>" + brand_manager_name + "</span> <label class='left30'>Assistant Brand Manager:</label> <span id='assistantBrandManagerLabel'>" + asst_brand_manager_name + "</span> <label class='left30'>Art Director:</label> <span id='artDirectorLabel'>" + art_director_name + "</span> <label class='left30'>Designer 1:</label> <span id='leadDesignerLabel'>" + lead_designer_name + "</span> <label class='left30'>Designer 2:</label> <span id='designerLabel'>" + designer_name + "</span> <label class='left30'>Assoc PM:</label> <span id='associate_project_managerLabel'>"+associate_project_manager_name+"</span>");
				    $(".project_info_3").empty().append("<label>Editor:</label> <span id='subjectListEditorLabel'>" + SLEditor_name + "</span> <label class='left30'>Mastered By:</label> <span id='masteredByLabel'>" + masteredByname + "</span> <label class='left30'>Production Assistant:</label> <span id='production_assistantLabel'>" + productionAssistantName + "</span> <label class=\"left30\">Num Rex Vars:</label> <span id=\"projectNumRexVars\">"+num_rex_vars+"</span> <label class=\"left30\">Num Quantity Parallels:</label> <span id=\"projectNumQuantityParallels\">"+num_quantity_parallels+"</span><br/><label class=\"\">Retouch Vendor:</label> <span id=\"projectRetouchVendor\">"+retouch_vendor_name+"</span> <label class=\"left30\">Print Vendor:</label> <span id=\"projectPrintVendor\">"+print_vendor_name+"</span> <label class=\"left30\">EPSON Destination:</label> <span id=\"impoDeliveryLocation\">"+impo_delivery_location_name+"</span> <label class=\"left30\">Team Mode:</label> <span id=\"teamMode\">"+team_mode_desc+"</span><br/><label>Category:</label> <span id='projectCategory'>"+sport_cat_name+"</span> <label class='left30'>Division:</label> <span id='projectDivision'>"+sport_div_name+"</span> <label class=\"left30\">Sample SL:</label> <span id='sampleSL'><a href=\"../Excel_V2/generate_sl_template.php?id=<?php echo $projectId; ?>\" target=\"_blank\">DL Sample</a></span><label class=\"left30\">Effects:</label> <a target='_blank' href='projectEffectManager.php?project_id=<?php echo $projectId; ?>'><span id='effects'>"+effectsStr+"</span></a><label class='left30'>COA Code:</label> <span id='coaCodeLabell'>"+coa_code+"</span><label class='left30'>Latest Project SL:</label> <span id='projectSLLabel'>" + current_project_sl + "</span>");
                    $("#projCodeLabel").empty().append(code);
					parent.$.fancybox.close();
                    current_project_tc = topps_coordinator;
                    current_project_tm = topps_manager;
                    current_project_rc = coordinator;
                    current_project_pa = productionAssistant;
                    current_project_abm = asst_brand_manager;
                    current_project_bm = brand_manager;
                    current_project_ad = art_director;
                    current_project_ld = lead_designer;
                    current_project_dsr = designer;
                    current_project_ed = SLEditor;
                    current_project_apm = associate_project_manager;
                    current_project_sc = sport_cat;
                    current_project_div = sport_div;
                    current_project_mb = masteredBy;
                    current_num_rex_vars = num_rex_vars;
                    current_num_quantity_parallels = num_quantity_parallels;
                    current_retouch_vendor = retouch_vendor;
                    current_print_vendor = print_vendor;
		         }
		   });
		}
	});

	$(".edit_proj").fancybox({
        'scrolling'		: 'yes',
        'titleShow'		: false,
        'autoDimensions': false,
        'width' : 530,
        'height' : 700,
        'onStart'		: function() {
            $.ajax({
                type: "POST",
                async: false,
                url: "Save.php",
                data: "type=getForProjectSelects",
                dataType: "json",
                success: function(data) {
                    iterate_through_selects("#project_tc", data.toppsCoords, current_project_tc);
                    iterate_through_selects("#project_tm", data.toppsManagers, current_project_tm);
                    iterate_through_selects("#project_rc", data.rexCoords, current_project_rc);
                    iterate_through_selects("#project_abm", data.abms, current_project_abm);
                    iterate_through_selects("#project_bm", data.bms, current_project_bm);
                    iterate_through_selects("#project_ad", data.ads, current_project_ad);
                    iterate_through_selects("#project_ld", data.lds, current_project_ld);
                    iterate_through_selects("#project_dsr", data.dsr, current_project_dsr);
                    iterate_through_selects("#project_ed", data.eds, current_project_ed);
                    iterate_through_selects("#project_apm", data.apms, current_project_apm);
                    iterate_through_selects("#project_sc", data.cats, current_project_sc);
                    iterate_through_selects("#project_div", data.divs, current_project_div);
                    iterate_through_selects("#project_mb", data.mbs, current_project_mb);
                    iterate_through_selects("#project_pa", data.pas, current_project_pa);

                    $('#project_num_rex_vars').val(''+current_num_rex_vars);
                    $('#project_num_quantity_parallels').val(''+current_num_quantity_parallels);
                }
            });
        }
    });

    $('.upload_button').live('click', function() {

        var panelIDArr = $(this).parent().parent().attr("id").split('_');
        var panelID = panelIDArr[1];

        url = 'uploadCropsterFrame.php?panelID=' + panelID + '&isPopoup=1&projectId=<?php echo $projectId; ?>';
    	editwindow=window.open(url,'edit','height=600,width=800,scrollbars=1,resizable=1');

        $(this).removeClass("upload_button").addClass("refreshPanel").attr("src", "ui/refresh.png").attr("title", "Refresh Panel");

    	if (window.focus) {editwindow.focus()}
    	   return false;
    });

	$('.require_variables_button').live('click', function() {
        alert('This button is currently disabled while its functionality is being reviewed.'); return;
        var panelIDArr = $(this).parent().parent().attr("id").split('_');
        var panelID = panelIDArr[1];

        url = 'setRequiredVariables.php?panelID=' + panelID + '&isPopoup=1&projectId=<?php echo $projectId; ?>';
    	editwindow=window.open(url,'edit','height=600,width=800,scrollbars=1,resizable=1');

    	if (window.focus) {editwindow.focus()}
    	   return false;
    });

	$('.image_plates_button').live('click', function() {

        var panelIDArr = $(this).parent().parent().attr("id").split('_');
        var panelID = panelIDArr[1];

        url = 'setRequiredImagePlates.php?panelID=' + panelID + '&isPopoup=1&projectId=<?php echo $projectId; ?>';
    	editwindow=window.open(url,'edit','height=600,width=800,scrollbars=1,resizable=1');

    	if (window.focus) {editwindow.focus()}
    	   return false;
    });

    $(".variable_type_select").live("change", function(){

        var variableTypeId = $(this).val();
        var subsetVariableIdArr = $(this).parent().parent().attr("id").split("_");
        var subsetVariableId = subsetVariableIdArr[1];

        $.ajax({
            type: "POST",
            async: true,
            url: "Save.php",
            data: "type=editSubsetVariableType&subsetVariableId=" + subsetVariableId  + "&variableTypeId=" + variableTypeId  + "",
            dataType: "text",
            success: function(msg) {


            }
        });
    });

    $('.header_name').live('click', function() {
        var container_content = $(this).parent().parent().children(".content");
        if (container_content.is('.closed')) {
            container_content.slideDown();
            container_content.removeClass("closed");
        } else {
            container_content.slideUp();
            container_content.addClass("closed");
        }
    });

    $('.add_component').live('click', function() {
        AttentionBox.showMessage("Add a Component",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Component Name", value: "compoName~~", required: true},
				{caption: "Proof By Board?", value: "checker_0", required: false}
            ],
            callback: function(action, inputs)
            {
	        	var proofByBoardStr = "";
				var proofByBoardStr2 = "";
				var proofByBoard = '0';

                if (action != "CANCELLED")
                {
                        var componentName = $.trim(inputs[0].value);

						if(inputs[1].checked == true)
						{
							proofByBoard = '1';
							proofByBoardStr = "Board";
							proofByBoardStr2 = "proofByBoard";
						}
						else
						{
							proofByBoard = '0';
							proofByBoardStr2 = "";
						}

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=addComponent&projectId=<?php echo $projectId; ?>&name=" + encodeURIComponent(componentName)  + "&proofByBoard=" + proofByBoard + "",
                               dataType: "text",
                               success: function(msg) {
                                 componentIdNew = msg.replace(/[^\d]+/g, '');
                               }
                         });
                }

                $("<div class='onecolumn' id='component_" + componentIdNew + "'><div class='header " + proofByBoardStr2 + "'><span class='header_name'>" + componentName + "</span> <span class='proofByBoardStr'>" + proofByBoardStr + "</span> <span><img src='ui/edit.png' class='edit_component title='Edit Component'/></span><span class='add_subset'><img src='ui/add.png' title='Add Subset'/> Add Subset</span></div><br class='clear'/><div class='content'></div></div>").insertAfter(".project_info_3").fadeOut("fast").fadeIn("slow");
            }
        });
	});

    $('.edit_component').live('click', function() {

        var componentIdArr = $(this).parent().parent().parent().attr('id').split(('_'));
        var componentId = componentIdArr[1];

		var proofByBoardObj = $(this).parent().parent();

		if($(proofByBoardObj).hasClass("proofByBoard"))
			var proofByBoard = '1';
		else
		{
			var proofByBoard = '0';
		}

		if(proofByBoard == "0")
            proofByBoard = "checker_0";
        else
            proofByBoard = "checker_1";

        var componentName = $(this).parent().parent().children(".header_name").html();

        AttentionBox.showMessage("Edit Component",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Component Name", value: "compoName~~" + componentName, required: true},
				{caption: "Proof By Board?", value: proofByBoard, required: false}
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                        var componentNameNew = inputs[0].value;
						var proofByBoardNew = inputs[1].value;

						if(inputs[1].checked == true)
						{
							proofByBoardNew = '1';
							proofByBoardNewStr = "Board";
							$(proofByBoardObj).addClass("proofByBoard");
						}
						else
						{
							proofByBoardNew = '0';
							proofByBoardNewStr = "";
							$(proofByBoardObj).removeClass("proofByBoard");
						}

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=editComponent&componentId=" + componentId + "&name=" + encodeURIComponent(componentNameNew)  + "&proofByBoard=" + proofByBoardNew + "",
                               dataType: "text",
                               success: function(msg) {



                               }
                         });
                }

                $("#component_" + componentId + " .header_name:first").html(componentNameNew);
				$("#component_" + componentId + "").find(".proofByBoardStr").html(proofByBoardNewStr);
            }
        });
	});

    function are_variables_not_required(val) {
        if(val.indexOf('no') != -1 || val == 1) {
            return true;
        }
        return false;
    }

    function chars_nums_spaces_only(txt) {
        return txt.replace(/[^0-9a-zA-Z_ ]/g, '');
    }

    $('.add_subset').live('click', function() {

        var componentIdArr = $(this).parent().parent().attr('id').split(('_'));
        var componentId = componentIdArr[1];

        var compositionMethodSelecter = "selecter~~newCompositionMethod";
        var backCompositionMethodSelecter = "selecter~~newBackCompositionMethod";
        var cardTypeSelecter = "selecter~~newCardType";
		var printMethodSelecter = "selecter~~newPrintMethod";

        var vendor = $("#project_retouch_vendor option:selected").text();
        var vendorSelecter = "vendorsel~~" + vendor + "";

		if($(this).parent().hasClass("proofByBoard"))
		{
			var defaultComponentBoard = 'checker_1';
		}
		else
		{
			var defaultComponentBoard = 'checker_0';
		}

        var defaultstickerRequired = 'checker_0';
        var defaultMulti = 'checker_0';

		var multiObj = "{items:["
<?php
		foreach( $allPlates as $plate ) {
			echo "multiObj += \" {name:'". $plate->action_label ."',value:'". $plate->id . "'},\" \r\n";
		}
?>
		multiObj += "]}";

		AttentionBox.showMessage("Add a Subset",
        {
            modal  : true,
            should_reposition : false,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Subset Name", value: "", required: true},
                {caption: "Subset Code", value: "" },
                {caption: "Cards Expected", value: "", required: true},
				{caption: "Proof By Board?", value: defaultComponentBoard },
                {caption: "Ignore Duplicate Card Num Verification?", value: 'checker_0' },
                {caption: "Ignore Required Card Num Verification?", value: 'checker_0' },
                {caption: "Master-Multi?", value: defaultMulti },
                {caption: "Printing Plate Stickers Required?", value: defaultstickerRequired },
                {caption: "FR Composition Method", value: compositionMethodSelecter },
                {caption: "BK Composition Method", value: backCompositionMethodSelecter },
                {caption: "Card Type", value: cardTypeSelecter },
				{caption: "Print Method", value: printMethodSelecter },
                {caption: "Front Plate (hold shift to select multiple)", value: "multiSelecter~~" + multiObj },
                {caption: "Back Plate (hold shift to select multiple)", value: "multiSelecter~~" + multiObj },
                {caption: "Retouch Vendor", value: vendorSelecter }
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
						var subsetName = $.trim(chars_nums_spaces_only(inputs[0].value));
                        var subsetCode = inputs[1].value;
                        var numCardsExpected = inputs[2].value;
                        var compositionMethod = inputs[8].value;
                        var backCompositionMethod = inputs[9].value;
                        var cardType = inputs[10].value;
						var printMethod = inputs[11].value;
                        var plateArray = inputs[12].value;
                        var plateArray_back = inputs[13].value;
						var vendor = inputs[14].value;

						if(inputs[3].checked == true)
						{
							var proofByBoard = '1';
							var proofByBoardStr = "Board";
						}
						else
						{
							var proofByBoard = '0';
							var proofByBoardStr = "";
						}

                        if(inputs[4].checked == true)
                        {
                            var ignoredCardNum = '1';
                            var ignoredCardNumStr = "Ignore Dupe Num";
                        }
                        else
                        {
                            var ignoredCardNum = '0';
                            var ignoredCardNumStr = "";
                        }

                        if(inputs[5].checked == true)
                        {
                            var ignoredReqCardNum = '1';
                            var ignoredReqCardNumStr = "Ignore Req Num";
                        }
                        else
                        {
                            var ignoredReqCardNum = '0';
                            var ignoredReqCardNumStr = "";
                        }

                        if(inputs[6].checked == true)
                        {
                            var isMasterMulti = '1';
                            var isMasterMultiStr = "Multi";
                        }
                        else
                        {
                            var isMasterMulti = '0';
                            var isMasterMultiStr = "";
                        }

                        if(inputs[7].checked == true)
						{
							var stickersRequired = '1';
							var stickersRequiredStr = "Stickers Required";
						}
						else
						{
							var stickersRequired = '0';
							var stickersRequiredStr = "";
						}

                        if(subsetCode.length > 6)
                            subsetCode = subsetCode.substring(0,6);

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=addSubset&componentId=" + componentId + "&name=" + encodeURIComponent(subsetName)  + "&code=" + subsetCode  + "&compositionMethod=" + compositionMethod + "&backCompositionMethod=" + backCompositionMethod + "&cardType=" + cardType + "&printMethod=" + printMethod + "&proofByBoard=" + proofByBoard + "&stickersRequired="+stickersRequired+"&vendor="+vendor+"&is_master_multi="+isMasterMulti+"&ignore_card_number_verification="+ignoredCardNum+"&ignore_required_card_number_verification="+ignoredReqCardNum+"&num_cards_expected="+numCardsExpected,
                               dataType: "text",
                               success: function(msg) {
   									if(msg == 'duplicate')
									{
                                        AttentionBox.showMessage('A subset with that name already exists.',
                                        {
                                            modal : true
                                        });
									}
									else
									{
										subsetIdNew = msg.replace(/[^\d]+/g, '');

                                        if(isMasterMulti === '1') {
                                               var num_images_front_default = '0';
                                               var vars_not_required_detault = '1';
                                               var edit_panel_button = "";
                                               var add_panel_button = "";
                                               var vars_not_required_default_str_front = 'no';
                                               var vars_not_required_default_str_back = 'no';
                                           } else {
                                               var num_images_front_default = '1';
                                               var vars_not_required_detault = '0';
                                               var edit_panel_button = "<img src='ui/edit.png' class='edit_panel' title='Edit Panel'/>";
                                               var add_panel_button = "<img src='ui/add.png' title='Add Panel'/> Add Panel</span>";
                                               var vars_not_required_default_str_front = 'yes';
                                               var vars_not_required_default_str_back = 'yes';
                                               if(cardType.toLowerCase().indexOf('spined') != -1) {
                                                  vars_not_required_default_str_back = 'no';
                                               }
                                           }

                                        $("<div class='onecolumn' id='subset_" + subsetIdNew + "'><div class='header subset_header'><img class='header_name' src='../images/maximize.png'/><span><a class='subset_link' href='../Dashboard/DashSubsetDetails.php?subsetId=" + subsetIdNew + "' target='_blank'>" + subsetName + "</a></span> <span class='num_cards_expected'>"+numCardsExpected+" Expected</span> <span class='front_composition_method'>F: " + compositionMethod + "</span> <span class='back_composition_method'>B: " + backCompositionMethod + "</span> <span class='print_method'>" + printMethod + "</span> <span class='proof_by_board'>" + proofByBoardStr + "</span> <span class='is_master_multi'>" + isMasterMultiStr + "</span> <span class='sub_code'>" + subsetCode + "</span> <span class='stickers_required'>" + stickersRequiredStr + "</span> <span class='card_type'>" + cardType + "</span> <span class='vendor'>" + vendor + "</span> <span class='ignore_card_number_verification'>" + ignoredCardNumStr + "</span> <span class='ignore_required_card_number_verification'>" + ignoredReqCardNumStr + "</span> <span class='subset_type'>Type: None</span> <span><img src='ui/edit.png' class='edit_subset' title='Edit Subset'/></span><span class='add_subset_panel'>"+add_panel_button+"<span class='copy_subset'><img src='ui/copy.png' title='Copy Subset'/>Copy</span></div><br class='clear'/><div class='content'><table cellpadding='0' cellspacing='0'><thead><tr><th>Panel</th><th>Name</th><th>FR Img</th><th>BK Img</th><th>Vars FR?</th><th>Vars BK?</th><th>Def Frame Front</th><th>Alt Frame Front <img src=\"../images/question_mark_icon.gif\" class=\"table_head_icon\" title=\"Use only if orientation is different from default.\" /></th><th>Def Frame Back</th><th>Alt Frame Back <img src=\"../images/question_mark_icon.gif\" class=\"table_head_icon\" title=\"Use only if orientation is different from default.\" /></th><th>Opts FR</th><th>Opts BK</th><th>Edit</th></tr></thead><tbody></tbody></table></div></div>").prependTo("#component_" + componentId + " .content:first");

                                            if(cardType.toLowerCase() == 'normal') {
                                                $.ajax({
                                                    type: "POST",
                                                    async: true,
                                                    url: "Save.php",
                                                    data: "type=addSubsetPanel&subsetId=" + subsetIdNew + "&panel_code=A&panel_name=&num_images_front=" + num_images_front_default  + "&num_images_back=&default_frame_front_vertical=&default_frame_front_horizontal=&default_frame_back_vertical=&default_frame_back_horizontal=&plateArray=" + plateArray + "&plateArray_back=" + plateArray_back + "&userid="+ <?php echo $_SESSION['Login']['UserID']; ?> + "&vars_not_req_front="+vars_not_required_detault+"&vars_not_req_back="+vars_not_required_detault + "&comp_not_req_front=0&comp_not_req_back=0",
                                                    dataType: "json",
                                                    success: function(msg) {
                                                        panelIdNew = msg.new_subset_panel_id;
                                                        display_subset_panel(panelIdNew, subsetIdNew, 'A', num_images_front_default, vars_not_required_default_str_front, vars_not_required_default_str_back, edit_panel_button);
                                                        if(isMasterMulti === '1') {
                                                            hide_multi_subset_info();
                                                        }
                                                    }
                                                });
                                            } else {
                                                $.ajax({
                                                    type: "POST",
                                                    async: true,
                                                    url: "Save.php",
                                                    data: "type=addDefaultSubsetPanels&cardType="+cardType+"&subset_id="+subsetIdNew,
                                                    dataType: "json",
                                                    success: function(msg) {
                                                        $.each(msg, function() {
                                                            display_subset_panel(
                                                                this.id,
                                                                this.subset_id,
                                                                this.panel_code,
                                                                this.num_images_front,
                                                                vars_not_required_default_str_front,
                                                                (this.hasOwnProperty('variables_not_required_back')) ? this.variables_not_required_back : vars_not_required_default_str_back,
                                                                edit_panel_button
                                                            );
                                                        });
                                                        if(isMasterMulti === '1') {
                                                            hide_multi_subset_info();
                                                        }
                                                    }
                                                });
                                            }

                                        if(isMasterMulti === '1') {
                                              var subset_wrap = $('#subset_'+subsetIdNew);
                                              var subset_header = subset_wrap.find('.subset_header').first();
                                              subset_header.addClass('multi_subset_header');
                                              hide_multi_subset_info();
                                          }

                                        $.ajax({
                                           url: "set_milestones.php",
                                           data: "id="+<?php echo $projectId; ?>
                                        });
									}
                               }
                         });
                }
             }
        });
	});

    function display_subset_panel(panelId, subsetId, panelCode, num_images_front_default, vars_not_required_default_str_front, vars_not_required_default_str_back, edit_panel_button) {
        vars_not_required_default_str_back = notRequiredSideIntToString(vars_not_required_default_str_back)
        vars_not_required_default_str_front = notRequiredSideIntToString(vars_not_required_default_str_front)

        $("<tr id='panel_"+panelId+"'></tr>")
            .append("<td class='panel_code'>" +panelCode+ "</td><td class='panel_name'></td><td class='panel_num_images_front'>" + num_images_front_default + "</td><td class='panel_num_images_back'></td><td class='vars_not_req_front'>"+vars_not_required_default_str_front+"</td><td class='vars_not_req_back'>"+vars_not_required_default_str_back+"</td><td class='comp_not_req_front'>yes</td><td class='comp_not_req_back'>yes</td><td class='panel_default_frame_front_vertical'></td><td class='panel_default_frame_front_horizontal'></td><td class='panel_default_frame_back_vertical'></td><td class='panel_default_frame_back_horizontal'></td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_f'></td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_b'></td><td>"+edit_panel_button+"<img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID=<?php echo $_SESSION["Login"]["UserID"]; ?>' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>")
            .prependTo("#subset_" + subsetId + " .content:first tbody");
    }

    function notRequiredSideIntToString(not_required_default_str) {
        if (not_required_default_str === 1) {
            not_required_default_str = 'no'
        } else if (not_required_default_str === 0) {
            not_required_default_str = 'yes'
        }

        return not_required_default_str
    }

    function frame_name(fr) {
        var fn = fr.replace(/_/g, ' ');
        fn = "<span class='frame_link'>"+fn+"</span>";
        if(fr) fn += " <a target='_blank' href='../CropsterFrames/"+$("#project_code").val()+"/"+fr+"'><img src='../images/eye.png'/></a>";
        return fn;
    }

    function frame_name_save(fr) {
        return fr.replace(/ /g,"_")
    }

    function htmlEntities_back(str) {
        return String(str).replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"');
    }

    function extractCompMethodName(str) {
        let toReplace = ['F: ', 'B: ',]

        for (let i = 0; i < toReplace.length; i++) {
            str = str.replace(toReplace[i], '');
        }

        return str;
    }

    $('.edit_subset').live('click', function() {

        var that_edit_sub_button = $(this);
        var that_subset_header = that_edit_sub_button.parent().parent();

        var subsetIdArr = that_subset_header.parent().attr('id').split(('_'));
        var subsetId = subsetIdArr[1];

        var subsetName = that_subset_header.children("span").children(".subset_link").clone();
        var find_des = subsetName.find('.design_parent_multi_nm');
        var subsetNamePrefix = '';

        if(find_des.length > 0) {
            subsetNamePrefix = find_des.text();
            find_des.remove()
        }

        subsetName = subsetName.text();

        subsetName = htmlEntities_back(subsetName);
        var subsetCode = that_subset_header.children(".sub_code").html();
        var compositionMethod = extractCompMethodName(that_subset_header.children(".front_composition_method").html());
        var backCompositionMethod = extractCompMethodName(that_subset_header.children(".back_composition_method").html());
        var cardType = that_subset_header.children(".card_type").html();
        var vendor = that_subset_header.children(".vendor").html();
		var printMethod = that_subset_header.children(".print_method").html();
		var boardOld = that_subset_header.children(".proof_by_board").html();
        var ignoredCardNumold = that_subset_header.children(".ignore_card_number_verification").html();
        var ignoredReqCardNumold = that_subset_header.children(".ignore_required_card_number_verification").html();
        var ignoreBlacklistOld = that_subset_header.children(".ignore_licensing_blacklist").html();
        var is_master_multi = that_subset_header.children(".is_master_multi").html();
        var numExp = ''+parseInt(that_subset_header.children(".num_cards_expected").html());

		if(boardOld == "" || boardOld == '0')
			boardOld = 'checker_0';
		else
			boardOld = 'checker_1';

        if(ignoredCardNumold == "" || ignoredCardNumold == '0')
            ignoredCardNumold = 'checker_0';
        else
            ignoredCardNumold = 'checker_1';

        if(ignoreBlacklistOld == "" || ignoreBlacklistOld == '0')
            ignoreBlacklistOld = 'checker_0';
        else
            ignoreBlacklistOld = 'checker_1';

        if(ignoredReqCardNumold == "" || ignoredReqCardNumold == '0')
            ignoredReqCardNumold = 'checker_0';
        else
            ignoredReqCardNumold = 'checker_1';

        if(is_master_multi == "Multi") {
            is_master_multi = 'checker_1';
            var disabled_for_multi = 'disabled';
        } else {
            is_master_multi = 'checker_0';
            var disabled_for_multi = '';
        }

        var stickerOld = that_subset_header.children(".stickers_required").html();

		if(stickerOld == "" || stickerOld == '0')
			stickerOld = 'checker_0';
		else
			stickerOld = 'checker_1';

        var compositionMethodSelecter = "selecter~~" + compositionMethod + "";
        var backCompositionMethodSelecter = "selecter~~" + backCompositionMethod + "";
        var cardTypeSelecter = "selecter~~" + cardType + "";
        var vendorSelecter = "vendorsel~~" + vendor + "";
		var printMethodSelecter = "selecter~~" + printMethod + "";

        AttentionBox.showMessage("Edit Subset",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Subset Name", value: subsetName, required: true},
                {caption: "Subset Code", value: subsetCode },
                {caption: "Cards Expected", value: numExp, required: true},
				{caption: "Proof By Board?", value: boardOld, disabled: disabled_for_multi },
                {caption: "Ignore Duplicate Card Num Verification?", value: ignoredCardNumold },
                {caption: "Ignore Required Card Num Verification?", value: ignoredReqCardNumold },
                {caption: "Ignore Licensing Blacklist?", value: ignoreBlacklistOld },
                {caption: "Master-Multi?", value: is_master_multi, disabled: disabled_for_multi },
                {caption: "Printing Plate Stickers Required?", value: stickerOld },
                {caption: "FR Composition Method", value: compositionMethodSelecter, disabled: disabled_for_multi },
                {caption: "BK Composition Method", value: backCompositionMethodSelecter, disabled: disabled_for_multi },
                {caption: "Card Type", value: cardTypeSelecter, disabled: disabled_for_multi },
				{caption: "Print Method", value: printMethodSelecter, disabled: disabled_for_multi },
                {caption: "Retouch Vendor", value: vendorSelecter }
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                        var subsetNameNew = chars_nums_spaces_only(inputs[0].value);
                        var subsetCodeNew = inputs[1].value;
                        var numCardsExpected = inputs[2].value;
                        var compositionMethodNew = inputs[9].value;
                        var backCompositionMethodNew = inputs[10].value;
                        var cardTypeNew = inputs[11].value;
						var printMethodNew = inputs[12].value;
                        var vendorNew = inputs[13].value;

						if(inputs[3].checked == true)
						{
							var proofByBoard = '1';
							var proofByBoardStr = "Board";

                            var componentBoardStr = $.trim(that_subset_header.parent().parent().parent().find('.header:first > span.proofByBoardStr').text());
                            if(componentBoardStr == '') alert('Please also set the component to proof by board.');
						}
						else
						{
							var proofByBoard = '0';
							var proofByBoardStr = "";
						}

                        if(inputs[4].checked == true)
                        {
                            var ignoredCardNum = '1';
                            var ignoredCardNumStr = "Ignore Dupe Num";
                        }
                        else
                        {
                            var ignoredCardNum = '0';
                            var ignoredCardNumStr = "";
                        }

                        if(inputs[6].checked == true)
                        {
                            var ignoredBlacklist = '1';
                            var ignoredBlacklistStr = "Ignore Blacklist";
                        }
                        else
                        {
                            var ignoredBlacklist = '0';
                            var ignoredBlacklistStr = "";
                        }

                        if(inputs[5].checked == true)
                        {
                            var ignoredReqCardNum = '1';
                            var ignoredReqCardNumStr = "Ignore Req Num";
                        }
                        else
                        {
                            var ignoredReqCardNum = '0';
                            var ignoredReqCardNumStr = "";
                        }

                        if(inputs[7].checked == true)
                        {
                            var isMasterMulti = '1';
                            var isMasterMultiStr = "Multi";
                        }
                        else
                        {
                            var isMasterMulti = '0';
                            var isMasterMultiStr = "";
                        }

                        if(inputs[8].checked == true)
						{
							var stickersRequired = '1';
							var stickersRequiredStr = "Stickers Required";
						}
						else
						{
							var stickersRequired = '0';
							var stickersRequiredStr = "";
						}

                        if(subsetCodeNew.length > 6)
                            subsetCodeNew = subsetCodeNew.substring(0,6);

                        $.ajax({
                               type: "POST",
                               url: "Save.php",
                               data: "type=editSubset&subsetId=" + subsetId + "&name=" + encodeURIComponent(subsetNameNew)  + "&code=" + subsetCodeNew  + "&compositionMethod=" + compositionMethodNew + "&backCompositionMethod=" + backCompositionMethodNew + "&cardType=" + cardTypeNew + "&printMethod=" + printMethodNew + "&proofByBoard=" + proofByBoard + "&stickersRequired="+stickersRequired+"&vendor="+vendorNew+"&is_master_multi="+isMasterMulti+"&ignore_card_number_verification="+ignoredCardNum+"&ignore_licensing_blacklist="+ignoredBlacklist+"&ignore_required_card_number_verification="+ignoredReqCardNum+"&num_cards_expected="+numCardsExpected,
                               dataType: "text",
                               success: function(msg) {
                                    subsetNameNew = subsetNamePrefix + subsetNameNew;
                                    $("#subset_" + subsetId + " .subset_link:first").text(subsetNameNew);
                                    $("#subset_" + subsetId + " .sub_code:first").html(subsetCodeNew);
                                    $("#subset_" + subsetId + " .front_composition_method:first").html("F: " + compositionMethodNew);
                                    $("#subset_" + subsetId + " .back_composition_method:first").html("B: " + backCompositionMethodNew);
                                    $("#subset_" + subsetId + " .proof_by_board:first").html(proofByBoardStr);
                                    $("#subset_" + subsetId + " .ignore_card_number_verification:first").html(ignoredCardNumStr);
                                    $("#subset_" + subsetId + " .ignore_licensing_blacklist:first").html(ignoredBlacklistStr);
                                    $("#subset_" + subsetId + " .ignore_required_card_number_verification:first").html(ignoredReqCardNumStr);
                                    $("#subset_" + subsetId + " .stickers_required:first").html(stickersRequiredStr);
                                    $("#subset_" + subsetId + " .card_type:first").html(cardTypeNew);
                                    $("#subset_" + subsetId + " .print_method:first").html(printMethodNew);
                                    $("#subset_" + subsetId + " .vendor:first").html(vendorNew);
                                    $("#subset_" + subsetId + " .is_master_multi:first").html(isMasterMultiStr);
                                    $("#subset_" + subsetId + " .num_cards_expected:first").html(numCardsExpected+' Expected');

                                    let refreshNow = false;

                                   if(msg == 'board_not_changed') {
                                       $("#subset_" + subsetId + " .proof_by_board:first").html("Board");
                                       alert('Board not changed. It has already been proofed.');
                                       refreshNow = true;
                                   } else if(msg == 'board_with_multi_master') {
                                       alert('Master multi subsets cannot be proofed by board. Previous changes NOT SAVED.');
                                       refreshNow = true;
                                   } else if(msg == 'subset_name_exists') {
                                       alert('Subset name already exists in project. Change not saved.');
                                       refreshNow = true;
                                   } else if($.trim(msg) == 'refresh_page') {
                                       refreshNow = true;
                                   }

                                   if (refreshNow) {
                                       window.location = 'specificProject.php?projectId=<?php echo $projectId; ?>&subset_to_focus=subset_'+subsetId;
                                   }

                                   if(isMasterMulti === '1') {
                                       var subset_wrap = $('#subset_'+subsetId);
                                       var subset_header = subset_wrap.find('.subset_header').first();
                                       subset_header.addClass('multi_subset_header');
                                       hide_multi_subset_info();
                                   }
                               }
                         });
                }
            }
        });
	});

	function display_copy_subset(subsetId, display_msg, component_id) {
		AttentionBox.showMessage(display_msg,
	    {
	        modal  : true,
	        buttons :
	        [
	            { caption : "Cancel", cancel: true, important: true },
	            { caption : "Save" }
	        ],
	        inputs :
	        [
	            {caption: "New Subset Name", value: "", required: true},
				{caption: "Project", value: "copySubProject~~<?php echo $projectId; ?>", required: true},
				{caption: "Component", value: "copySubComponent~~<?php echo $projectId; ?>~~" + component_id + "", required: true}
	        ],
	        callback: function(action, inputs)
	        {
	            if(action != "CANCELLED")
	            {
	                var new_subset_name = inputs[0].value;
					var project_id_sel = inputs[1].value;
					var component_id_sel = inputs[2].value;

					$.ajax({
						type: "POST",
						url: "copySubset.php",
						data: "oldSubsetId=" + subsetId + "&newSubsetName=" + new_subset_name + "&userID="+<?php echo $_SESSION['Login']['UserID']; ?> + "&projectID=" + project_id_sel + "&componentID=" + component_id_sel + "",
						dataType: "json",
						success: function(data) {

							if(data.error_message) {
								var error_msg_display = "<span style='color: red;'>" + data.error_message + "</span>";
								display_copy_subset(subsetId, error_msg_display, component_id);
							} else {
								window.location = "specificProject.php?projectId=<?php echo $projectId; ?>&subset_to_focus=subset_" + data.new_subset_id + "";
							}
						}
					});
	            }
	         }
	    });
	}

	$('.copySubsetProject').live('change', function() {

        var project_id = $(this).val();

        $(".copySubsetComponent").empty();

		$.ajax({
               type: "POST",
               async: false,
               url: "../includes/projectPickerSelects.php",
               data: "projectId=" + project_id + "",
               dataType: "text",
               success: function(msg) {
					$(".copySubsetComponent").append(msg);
               }
         });

	});

	$('.copy_subset').live('click', function() {

        var subsetIdArr = $(this).parent().parent().attr('id').split(('_'));
        var subsetId = subsetIdArr[1];

		var componentIdArr = $(this).parent().parent().parent().parent().attr('id').split(('_'));
		var componentId = componentIdArr[1];

        display_copy_subset(subsetId, "Copy this subset", componentId);
	});


    $('.add_subset_panel').live('click', function() {
        var sub_container = $(this).parent().parent();
        var subsetIdArr = sub_container.attr('id').split(('_'));
        var subsetId = subsetIdArr[1];
        var is_spined = false;
        var card_type_name = sub_container.find('.card_type').text();
        if(card_type_name.toLowerCase().indexOf('spine') != -1) {
            is_spined = true;
        }

        var blankFrame = "frameSel~~<?php echo $projectInfo['code']; ?>";

		var multiObj = "{items:[<?php
				$temp_string = "";
				foreach( $allPlates as $plate ) {
					$temp_string .= "{name:'". $plate->action_label ."',value:'". $plate->id . "' },";
				}
				$temp_string = substr($temp_string, 0, -1);
				echo $temp_string;
		?>]}";

        AttentionBox.showMessage("Add a Panel",
        {
            modal  : true,
            should_reposition : false,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Panel Code", value: "", required: true},
                {caption: "Panel Name", value: ""},
                {caption: "# Images Front", value: "1"},
                {caption: "# Images Back", value: "0"},
                {caption: "Default Frame Front", value: blankFrame},
                {caption: "Alt Frame Front", value: blankFrame},
                {caption: "Default Frame Back", value: blankFrame},
                {caption: "Alt Frame Back", value: blankFrame},
                {caption: "Variables Not Required Front?", value: 'checker_0'},
                {caption: "Variables Not Required Back?", value: 'checker_0'},
                {caption: "Composition Not Required Front?", value: 'checker_0'},
                {caption: "Composition Not Required Back?", value: 'checker_0'},
                {caption: "Front Plate (hold shift to select multiple)", value: "multiSelecter~~" + multiObj },
                {caption: "Back Plate (hold shift to select multiple)", value: "multiSelecter~~" + multiObj }
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                        var panel_code = inputs[0].value;

                        if(panel_code.length > 1) {
                            panel_code = "A";
                        }

                        var panel_name = inputs[1].value;
                        var num_images_front = inputs[2].value;
                        var num_images_back = inputs[3].value;
                        var default_frame_front_vertical = inputs[8].value;
                        var default_frame_front_horizontal = inputs[9].value;
                        var default_frame_back_vertical = inputs[10].value;
                        var default_frame_back_horizontal = inputs[11].value;
                        var plateArray = inputs[12].value;
                        var plateArray_back = inputs[13].value;

                        if($(inputs[4]).is(":checked")) {
                            var vars_not_req_front = '1';
                        } else {
                            var vars_not_req_front = '0';
                        }

                        if($(inputs[5]).is(":checked")) {
                            var vars_not_req_back = '1';
                        } else {
                            var vars_not_req_back = '0';
                        }

                        if($(inputs[6]).is(":checked")) {
                            var comp_not_req_front = '1';
                        } else {
                            var comp_not_req_front = '0';
                        }

                        if($(inputs[7]).is(":checked")) {
                            var comp_not_req_back = '1';
                        } else {
                            var comp_not_req_back = '0';
                        }

                        if(is_spined === true) {
                            vars_not_req_back = '1';
                        }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=addSubsetPanel&subsetId=" + subsetId + "&panel_code=" + panel_code  + "&panel_name=" + panel_name  + "&num_images_front=" + num_images_front  +
                                       "&num_images_back=" + num_images_back  + "&default_frame_front_vertical=" + frame_name_save(default_frame_front_vertical)  +
                                       "&default_frame_front_horizontal=" + frame_name_save(default_frame_front_horizontal)  + "&default_frame_back_vertical=" + frame_name_save(default_frame_back_vertical)  +
                                       "&default_frame_back_horizontal=" + frame_name_save(default_frame_back_horizontal) + "&plateArray=" + plateArray + "&plateArray_back=" + plateArray_back + "&userid="+ <?php echo $_SESSION['Login']['UserID']; ?> +
                                       "&vars_not_req_front="+vars_not_req_front+"&vars_not_req_back="+vars_not_req_back +
                                       "&comp_not_req_front="+comp_not_req_front+"&comp_not_req_back="+comp_not_req_back,
                               dataType: "json",
                               success: function(msg) {
                                //console.log(msg); return;
                                panelIdNew = msg.new_subset_panel_id;

                                   if(are_variables_not_required(vars_not_req_front)) {
                                       vars_not_req_front = 'no';
                                   } else {
                                       vars_not_req_front = 'yes';
                                   }

                                   if(are_variables_not_required(vars_not_req_back)) {
                                       vars_not_req_back = 'no';
                                   } else {
                                       vars_not_req_back = 'yes';
                                   }

                                   if(are_variables_not_required(comp_not_req_front)) {
                                       comp_not_req_front = 'no';
                                   } else {
                                       comp_not_req_front = 'yes';
                                   }

                                   if(are_variables_not_required(comp_not_req_back)) {
                                       comp_not_req_back = 'no';
                                   } else {
                                       comp_not_req_back = 'yes';
                                   }

                                    var new_panel_row = $("<tr id='panel_" + panelIdNew + "'><td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='vars_not_req_front'>" + vars_not_req_front + "</td><td class='vars_not_req_back'>" + vars_not_req_back + "</td><td class='comp_not_req_front'>" + comp_not_req_front + "</td><td class='comp_not_req_back'>" + comp_not_req_back + "</td><td class='panel_default_frame_front_vertical'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal'>" + frame_name(default_frame_back_horizontal) + "</td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_f'></td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_b'></td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/><img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelIdNew + "&userID="+ <?php echo $_SESSION["Login"]["UserID"]; ?> +"' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelIdNew +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td></tr>");
                                    sub_container.find('.content:first').find('tbody:first').append(new_panel_row);

                                $.each(msg.si_changes, function() {
                                    if(this.type == 'added_subset_image') {
                                        $(sub_container)
                                            .find('.subset_images tbody')
                                            .append('<tr id="subsetimage_'+this.id+'">'+
                                                        '<td>'+this.panel_code+'</td>'+
                                                        '<td>'+this.panel_side+'</td>'+
                                                        '<td>'+this.image_position+'</td>'+
                                                        '<td><input class="subset_image_subject_number" type="text" value="'+this.subject_number+'"></td>'+
                                                    '</tr>');
                                    }
                                });
                               }
                         });
                }
             }
        });
	});

	$('.edit_cropster_options_button').live('click', function() {
		var subset_panel_wrap = $(this).parent().parent();
        var panelId = subset_panel_wrap.attr('id').split('_').pop();

        $.ajax({
            type: "POST",
            async: false,
            url: "Save.php",
            data: "type=getCropsterPanelOptions&panelId=" + panelId,
            dataType: "json",
            success: function(msg) {
                var leftCol = '<table>';
                var rightCol = '<table>';

                $.each(msg, function() {
                    var cpoid = this['cardPanelOptionId'];

                    leftCol += "<thead><tr><th >" + this['label'] + "</th></tr></thead>";
                    var fronts = this['options']['front']
                    if(fronts.length){
                        var select = "<select name='" + panelId + '|' + this['cardPanelOptionId'] + '|F' + "' multiple='multiple'><option value=''></option>";
                        for( var i =0; i<fronts.length;++i){
                            select += "<option value='" + fronts[i]['label'] + "|" + fronts[i]['value'] + "' ";
                            if( fronts[i]['selected'] == 1 ){
                                select += "selected ";
                            }
                            select += " >" + fronts[i]['label'] + "</option>";
                            //	{"id":"1","selected":0,"label":"Vertical","value":"V"},
                        }
                        select += "</select>";
                        leftCol += "<tbody><tr ><td>" + select + "</td></tr></tbody>";
                    }

                    rightCol += "<thead><tr><th>" + this['label'] + "</th></tr></thead>";
                    var backs = this['options']['back']
                    if(backs){
                        var select = "<select name='" + panelId + '|' + this['cardPanelOptionId'] + '|B' + "' multiple='multiple'><option value=''></option>";
                        for( var i =0; i<backs.length;++i){
                            select += "<option value='" + backs[i]['label'] + "|" + backs[i]['value'] + "' ";
                            if( backs[i]['selected'] == 1 ){
                                select += "selected ";
                            }
                            select += " >" + backs[i]['label'] + "</option>";
                            //	{"id":"1","selected":0,"label":"Vertical","value":"V"},
                        }
                        select += "</select>";
                        rightCol += "<tbody><tr ><td>" + select + "</td></tr></tbody>";
                    }

                });

                leftCol  += '</table>';
                rightCol += '</table>';

                var output = "<form name='formCropsterPanelOptions' ><table><thead><tr><th>Front</th><th>Back</th></tr></thead><tbody>";
                    output += "<tr><td>" + leftCol + '</td><td>' + rightCol + '</td></tr>';
                    output += '</tbody></table>';

                    output += "<input type='button' onclick='submitCropsterPanelData(this.form," + panelId + ");' name='save' id='myupload_button' class='button2' value='Submit' /></form>";


                var wrap_ = $('<div class="cropster_frame_options_wrap"/>').append(output);

                var popup_html = $('<div/>').append(wrap_);
                $.fancybox(
                    popup_html.html(),{'autoDimensions':true}
                );
            }
        });

	});

	function submitCropsterPanelData(frm,panelId) {
		var str = '';

        var subset_panel_wrap = $('#panel_'+panelId);
        var front_options_td = subset_panel_wrap.find('.cropster_panel_options_td_wrap_f');
        var back_options_td = subset_panel_wrap.find('.cropster_panel_options_td_wrap_b');
        front_options_td.empty();
        back_options_td.empty();

		for( var i = 0; i< frm.length;++i ){
			if( frm[i].name != 'save' ){
				for ( var j=0; j < frm[i].options.length; ++j) {
					var option = frm[i].options[j]
					if ( frm[i].options[j].selected ) {
						str +=  '&'+frm[i].name + '|' + j + '=' + frm[i].options[j].value;
                        var side = frm[i].name.split('|')[2];

                        if(side == 'F')
                            front_options_td.append("<span class='frame_option_val'>"+frm[i].options[j].value.split('|')[0]+"</span>");
                        else
                            back_options_td.append("<span class='frame_option_val'>"+frm[i].options[j].value.split('|')[0]+"</span>");
					}
				}
			}
		}

		$.ajax({
			type: "POST",
			async: false,
			url: "Save.php",
			data: "type=setCropsterPanelOptions&panelId=" + panelId + str,
			dataType: "text",
			success: function(msg) {
				$.fancybox.close();
			}
		});
	}

    $('.edit_panel').live('click', function() {
        var edit_panel_button = $(this);
        var panel_wrap = edit_panel_button.parent().parent();
        var PanelIdArr = panel_wrap.attr('id').split(('_'));
        var panelId = PanelIdArr[1];

        var panel_code = panel_wrap.children(".panel_code").html();
        var panel_name = panel_wrap.children(".panel_name").html();
        var panel_num_images_front = panel_wrap.children(".panel_num_images_front").html();
        var panel_num_images_back = panel_wrap.children(".panel_num_images_back").html();
        var panel_default_frame_front_vertical = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + panel_wrap.children(".panel_default_frame_front_vertical").text().trim().replace(/ /g, '_');
        var panel_default_frame_front_horizontal = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + panel_wrap.children(".panel_default_frame_front_horizontal").text().trim().replace(/ /g, '_');
        var panel_default_frame_back_vertical = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + panel_wrap.children(".panel_default_frame_back_vertical").text().trim().replace(/ /g, '_');
        var panel_default_frame_back_horizontal = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + panel_wrap.children(".panel_default_frame_back_horizontal").text().trim().replace(/ /g, '_');


        if(are_variables_not_required(panel_wrap.children(".vars_not_req_front").html())) {
            var vars_not_req_front_ = '1';
        } else {
            var vars_not_req_front_ = '0';
        }

        if(are_variables_not_required(panel_wrap.children(".vars_not_req_back").html())) {
            var vars_not_req_back_ = '1';
        } else {
            var vars_not_req_back_ = '0';
        }

        if(are_variables_not_required(panel_wrap.children(".comp_not_req_front").html())) {
            var comp_not_req_front_ = '1';
        } else {
            var comp_not_req_front_ = '0';
        }

        if(are_variables_not_required(panel_wrap.children(".comp_not_req_back").html())) {
            var comp_not_req_back_ = '1';
        } else {
            var comp_not_req_back_ = '0';
        }

        vars_not_req_front_ = 'checker_'+ vars_not_req_front_;
        vars_not_req_back_ = 'checker_' + vars_not_req_back_;
        comp_not_req_front_ = 'checker_'+ comp_not_req_front_;
        comp_not_req_back_ = 'checker_' + comp_not_req_back_;

        var sub_container = panel_wrap.parent().parent().parent();

        AttentionBox.showMessage("Edit Panel",
        {
            modal  : true,
            should_reposition : false,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Panel Code", value: panel_code, required: true},
                {caption: "Panel Name", value: panel_name},
                {caption: "# Images Front", value: panel_num_images_front},
                {caption: "# Images Back", value: panel_num_images_back},
                {caption: "Default Frame Front", value: panel_default_frame_front_vertical},
                {caption: "Alt Frame Front", value: panel_default_frame_front_horizontal},
                {caption: "Default Frame Back", value: panel_default_frame_back_vertical},
                {caption: "Alt Frame Back", value: panel_default_frame_back_horizontal},
                {caption: "Variables Not Required Front?", value: vars_not_req_front_ },
                {caption: "Variables Not Required Back?", value: vars_not_req_back_ },
                {caption: "Composition Not Required Front?", value: comp_not_req_front_ },
                {caption: "Composition Not Required Back?", value: comp_not_req_back_ }
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                        var panel_code = inputs[0].value;

                        if(panel_code.length > 1) {
                            panel_code = "A";
                        }

                        var panel_name = inputs[1].value;
                        var num_images_front = inputs[2].value;
                        var num_images_back = inputs[3].value;
                        var default_frame_front_vertical = inputs[8].value;
                        var default_frame_front_horizontal = inputs[9].value;
                        var default_frame_back_vertical = inputs[10].value;
                        var default_frame_back_horizontal = inputs[11].value;

                        if($(inputs[4]).is(":checked")) {
                            var vars_not_req_front = '1';
                        } else {
                            var vars_not_req_front = '0';
                        }

                        if($(inputs[5]).is(":checked")) {
                            var vars_not_req_back = '1';
                        } else {
                            var vars_not_req_back = '0';
                        }

                        if($(inputs[6]).is(":checked")) {
                            var comp_not_req_front = '1';
                        } else {
                            var comp_not_req_front = '0';
                        }

                        if($(inputs[7]).is(":checked")) {
                            var comp_not_req_back = '1';
                        } else {
                            var comp_not_req_back = '0';
                        }

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=editSubsetPanel&subsetPanelId=" + panelId + "&panel_code=" + panel_code  + "&panel_name=" + panel_name  + "&num_images_front=" + num_images_front  +
                                       "&num_images_back=" + num_images_back  + "&default_frame_front_vertical=" + frame_name_save(default_frame_front_vertical)  +
                                       "&default_frame_front_horizontal=" + frame_name_save(default_frame_front_horizontal)  + "&default_frame_back_vertical=" + frame_name_save(default_frame_back_vertical)  +
                                       "&default_frame_back_horizontal=" + frame_name_save(default_frame_back_horizontal) + "&vars_not_req_front="+vars_not_req_front+"&vars_not_req_back="+vars_not_req_back +
                                       "&comp_not_req_front="+comp_not_req_front+"&comp_not_req_back="+comp_not_req_back,
                               dataType: "json",
                               success: function(msg) {
                                    $.each(msg, function() {
                                        if(this.type == 'deleted_subset_image') {
                                            $('#subsetimage_'+this.id).remove();
                                        } else if(this.type == 'added_subset_image') {
                                            $(sub_container)
                                                    .find('.subset_images tbody')
                                                    .append('<tr id="subsetimage_'+this.id+'">'+
                                                                '<td>'+this.panel_code+'</td>'+
                                                                '<td>'+this.panel_side+'</td>'+
                                                                '<td>'+this.image_position+'</td>'+
                                                                '<td><input class="subset_image_subject_number" type="text" value="'+this.subject_number+'"></td>'+
                                                            '</tr>');
                                        }
                                    });
                               }
                         });

                    if(are_variables_not_required(vars_not_req_front)) {
                        vars_not_req_front = 'no';
                    } else {
                        vars_not_req_front = 'yes';
                    }

                    if(are_variables_not_required(vars_not_req_back)) {
                        vars_not_req_back = 'no';
                    } else {
                        vars_not_req_back = 'yes';
                    }

                    if(are_variables_not_required(comp_not_req_front)) {
                        comp_not_req_front = 'no';
                    } else {
                        comp_not_req_front = 'yes';
                    }

                    if(are_variables_not_required(comp_not_req_back)) {
                        comp_not_req_back = 'no';
                    } else {
                        comp_not_req_back = 'yes';
                    }

                    $("#panel_" + panelId + "").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='vars_not_req_front'>" + vars_not_req_front + "</td><td class='vars_not_req_back'>" + vars_not_req_back + "</td><td class='comp_not_req_front'>" + comp_not_req_front + "</td><td class='comp_not_req_back'>" + comp_not_req_back + "</td><td class='panel_default_frame_front_vertical'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal'>" + frame_name(default_frame_back_horizontal) + "</td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_f'></td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_b'></td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/><img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID=<?php echo $_SESSION["Login"]["UserID"]; ?>' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>");

                }

             }
        });
	});

	$('.variable_panel').live('click', function() {

        var PanelIdArr = $(this).parent().parent().attr('id').split(('_'));
        var panelId = PanelIdArr[1];

        AttentionBox.showMessage("Variable Panel",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [

            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=editSubsetPanel&subsetPanelId=" + panelId + "&panel_code=" + panel_code  + "&panel_name=" + panel_name  + "&num_images_front=" + num_images_front  + "&num_images_back=" + num_images_back  + "&default_frame_front_vertical=" + frame_name_save(default_frame_front_vertical)  + "&default_frame_front_horizontal=" + frame_name_save(default_frame_front_horizontal)  + "&default_frame_back_vertical=" + frame_name_save(default_frame_back_vertical)  + "&default_frame_back_horizontal=" + frame_name_save(default_frame_back_horizontal) + "",
                               dataType: "text",
                               success: function(msg) { }
                         });

                    $("#panel_" + panelId + "").fadeOut("fast").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='panel_default_frame_front_vertical'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal'>" + frame_name(default_frame_back_horizontal) + "</td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_f'></td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_b'></td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/> <img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID="+<?php echo $_SESSION["Login"]["UserID"]; ?>+"' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>").fadeIn("slow");

                }

             }
        });
	});

	$('.image_plate_panel').live('click', function() {

        var PanelIdArr = $(this).parent().parent().attr('id').split(('_'));
        var panelId = PanelIdArr[1];

        AttentionBox.showMessage("Image Plates Panel",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Save" }
            ],
            inputs :
            [

            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=editSubsetPanel&subsetPanelId=" + panelId + "&panel_code=" + panel_code  + "&panel_name=" + panel_name  + "&num_images_front=" + num_images_front  + "&num_images_back=" + num_images_back  + "&default_frame_front_vertical=" + frame_name_save(default_frame_front_vertical)  + "&default_frame_front_horizontal=" + frame_name_save(default_frame_front_horizontal)  + "&default_frame_back_vertical=" + frame_name_save(default_frame_back_vertical)  + "&default_frame_back_horizontal=" + frame_name_save(default_frame_back_horizontal) + "",
                               dataType: "text",
                               success: function(msg) { }
                         });

                    $("#panel_" + panelId + "").fadeOut("fast").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='panel_default_frame_front_vertical'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal'>" + frame_name(default_frame_back_horizontal) + "</td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_f'></td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_b'></td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/> <img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID="+<?php echo $_SESSION["Login"]["UserID"]; ?>+"' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>").fadeIn("slow");

                }

             }
        });
	});

    $('.refreshPanel').live('click', function() {

        var panelIdArr = $(this).parent().parent().attr('id').split(('_'));
        var panelId = panelIdArr[1];

            $.ajax({
                   type: "POST",
                   async: false,
                   url: "Save.php",
                   data: "type=refreshPanel&panelId=" + panelId + "",
                   dataType: "text",
                   success: function(msg) {

                    var resArr = msg.split('~');
                    var panel_code = resArr[0];
                    var panel_name = resArr[1];
                    var num_images_front = resArr[2];
                    var num_images_back = resArr[3];
                    var default_frame_front_vertical = resArr[4];
                    var default_frame_front_horizontal = resArr[5];
                    var default_frame_back_vertical = resArr[6];
                    var default_frame_back_horizontal = resArr[7];
                    var vars_not_req_front = resArr[8];
                    var vars_not_req_back = resArr[9];
                    var comp_not_req_front = resArr[10];
                    var comp_not_req_back = resArr[11];

                    if(are_variables_not_required(vars_not_req_front)) {
                        vars_not_req_front = 'no';
                    } else {
                        vars_not_req_front = 'yes';
                    }

                    if(are_variables_not_required(vars_not_req_back)) {
                        vars_not_req_back = 'no';
                    } else {
                        vars_not_req_back = 'yes';
                    }

                       if(are_variables_not_required(comp_not_req_front)) {
                           comp_not_req_front = 'no';
                       } else {
                           comp_not_req_front = 'yes';
                       }

                       if(are_variables_not_required(comp_not_req_back)) {
                           comp_not_req_back = 'no';
                       } else {
                           comp_not_req_back = 'yes';
                       }

                    $("#panel_" + panelId + "").fadeOut("fast").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='vars_not_req_front'>" + vars_not_req_front + "</td><td class='vars_not_req_back'>" + vars_not_req_back + "</td><td class='comp_not_req_front'>" + comp_not_req_front + "</td><td class='comp_not_req_back'>" + comp_not_req_back + "</td><td class='panel_default_frame_front_vertical'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal'>" + frame_name(default_frame_back_horizontal) + "</td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_f'></td><td class='cropster_panel_options_td_wrap cropster_panel_options_td_wrap_b'></td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/><img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID=<?php echo $_SESSION["Login"]["UserID"]; ?>' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>").fadeIn("slow");

                   }
             });
	});

    $('.delete_panel').live('click', function () {
        var panelIdArr = $(this).parent().parent().attr('id').split(('_'));
        var panelId = panelIdArr[1];

        AttentionBox.showMessage('All associated card panels, variables, and images will be deleted!', {
            buttons:
                [
                    {caption: "Cancel", cancel: true, important: true},
                    {caption: "Delete Panel"}
                ],
            callback: function (action, inputs) {
                if (action != "CANCELLED") {
                    $.ajax({
                        type: "POST",
                        async: false,
                        url: "Save.php",
                        data: "type=deletePanel&panelId=" + panelId + "",
                        dataType: "json",
                        success: function (msg) {
                            if (msg && msg.hasOwnProperty('error') && msg.error) {
                                alert(msg.message)
                                return
                            }

                            if (msg) {
                                $.each(msg, function () {
                                    if (this.type == 'deleted_subset_image') {
                                        $('#subsetimage_' + this.id).remove();
                                    }
                                });
                            }

                            $("#panel_" + panelId).fadeOut();
                        }
                    });
                }
            }
        });
    });

    function hide_multi_subset_info() {
        $('.multi_subset_header').each(function() {
            var that_orange_header = $(this);
            var subset_wrapper = that_orange_header.parent();
            subset_wrapper.find('.subset_images').hide();
            subset_wrapper.find('table:eq(1)').hide();
            subset_wrapper.find('th').css('opacity', '.5');
        });
    }

    var subTypePopupWindow = null;
    var lastOpenedSubsetTypePopupSubsetId = null;

    function refreshSubsetType(subsetId) {
        $.getJSON('subsetATORELConfigHelper.php', { get_subset_type: subsetId }, function(response) {
            var typeWrap = $("#subset_" + subsetId + " .subset_type:first");

            if(response) {
                typeWrap.html('Type: '+response.name);
            } else {
                typeWrap.html('Type: None');
            }
        });
    }

    function refreshLastSubsetTypePopup() {
        if(lastOpenedSubsetTypePopupSubsetId) {
            refreshSubsetType(lastOpenedSubsetTypePopupSubsetId);
        }
    }

	$(document).ready(function() {
		$(".frame_link").live("click", function() {
			var frameName = $(this).text().trim().replace(/\s+/g, '_');
			if(frameName == '') { return; }
			child8 = window.open("downloadFrame.php?project_code=<?php echo $projectInfo['code']; ?>&frame_name=" + frameName);
		});

        $("span.subset_type").live("click", function() {
            var subId = $(this).parent().parent().attr('id').split('_').pop();
            subTypePopupWindow = window.open("subsetATORELConfig.php?subsetId="+subId, 'Subset Type Config', 'menubar=no,location=no,resizable=yes,scrollbars=yes,status=no,width=1050,height=600');
            lastOpenedSubsetTypePopupSubsetId = subId;
            subTypePopupWindow.focus();
        });

        $('.subset_image_subject_number').live("change", function() {
            var subset_image_id = $(this).parent().parent().attr('id').split('_').pop();
            var new_subject_number = $(this).val();

            $.ajax({
                type: "POST",
                async: true,
                url: "Save.php",
                data: "type=setSubsetImageSubjectNumber&subset_image_id="+subset_image_id+"&subject_number_new="+new_subject_number,
                dataType: "text",
                success: function(r) {
                    //console.log(r);
                }
            });
        });
		<?php
			if(isset($_GET['subset_to_focus'])) {
				echo "window.location.hash = \"#{$_GET['subset_to_focus']}\"";
			}

            if($focus_panel) {
                echo "open_subset_panel_on_delay({$focus_panel});";
            }
		?>

        hide_multi_subset_info();
	});

    function open_subset_panel_on_delay(subset_panel_id) {
        window.setTimeout(function() {
            $('#panel_'+subset_panel_id).find('.edit_panel').first().trigger('click');
        }, 10);
    }
</script>
<script type="text/javascript" src="../script/show_dm_images_for_subset.js"></script>
<script type="text/javascript" src="../script/variables_not_required_handlers.js"></script>
<script type="text/javascript" src="../script/inputDateHelper.js"></script>
<?php include('../includes/footer.php'); ?>