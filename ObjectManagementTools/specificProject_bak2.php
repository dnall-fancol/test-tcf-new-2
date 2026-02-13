<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Object Management Tools</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script> 
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="ui/styles.css"/>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script> 
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
		<script type="text/javascript" src="../script/validation.js"></script>
        <style type="text/css">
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
		#sampleSL a {
			text-decoration: underline;
			color: #666;
		}
		#sampleSL a:hover {
			text-decoration: none;
		}
        .subset_link { text-decoration: none; color: #666; }
        .subset_link:hover { border-bottom: 1px dotted #666; cursor: pointer; }
        .subset_header { background-image: url(ui/bg_window_header2.png) !important; }
        .header_name { float: left; padding-top: 6px; }
        .edit_project h4 { font-size: 13px; }
        /*.frame_link { max-width: 200px; overflow: auto; }*/
        .image_dm_lightbox_wrap { display: none; }
        .show_lightbox_dm_images { height: 7px !important; width: 11px !important; margin-top: 10px; margin-left: 5px; }
        .show_lightbox_dm_images_disabled { opacity: .30; }
        </style>
		<link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
	</head>
<body>
 <div id="contatiner">
    <?php
		include('../includes/header.php'); 
		include('../includes/menu.php');
		include('../includes/class.ImagePlates.php');
        require_once('../includes/class.Vendors.php');
		include('includes/Data.php');
		
		
		require_once('../includes/class.SubsetPanelOptions.php');
		require_once('../includes/class.CardPanelOptions.php');
			
        $projectId = mysql_real_escape_string($_GET['projectId']);
        $focus_panel = (isset($_GET['focus_panel'])) ? $_GET['focus_panel'] : null;
        
        $projectInfo = GetDbData::getProjectInfo($projectId);
		$projectCategoryName = GetDbData::getProjectCategoryName($projectInfo['project_category_id']);
        $components = GetDbData::getComponents($projectId, 'name ASC');
    	$subject_list = GetDbData::getLatestSubjectList($projectId);

        $vendorsTable = new Vendors();
        $retouch_vendors = $vendorsTable->fetchAll();

        if(!empty($projectInfo['retouch_vendor']))
            $retouch_vendor = $vendorsTable->fetchById($projectInfo['retouch_vendor']);
        else
            $retouch_vendor = null;
        
        $varTypesTable = new VariableTypes();
        $variableTypes = $varTypesTable->fetchAll();
    
        $plates = new ImagePlates();
        $allPlates = $plates->fetchAllImagePlates();

        function frame_name($fr) {
            return str_ireplace('_', ' ', $fr);
        }
    ?>
<!-- START CONTENT --> 
    <div id="content">
        <div id="main_content" class="fullwidth"> 
        <span id="add_component" class="add_component"><img src="ui/add.png" title="Add Component"/> Add Component</span>
            <h6>Project: <span id="projCodeLabel"><?php echo $projectInfo['code']; ?></span> <a href="#edit_project" class="edit_proj"><img src="ui/edit.png" title="Edit Project"/></a><a style="margin-right: 5px;" id="add_message_box" title="Add Message" class="back" href="../Messaging/message_send.php?projectId=<?php echo $projectId; ?>"><img  style="height: 16px;" title="Add Message" src="../images/messages_center.png"/></a> </h6> 
                        <p class="project_info_1">
                            <label>Name:</label> <span id="projNameLabel"><?php echo $projectInfo['name']; ?></span><br/>
                            <label>Rex Coordinator:</label> <span id="projCoordinatorLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['production_coordinator'], 'Full Name');; ?></span>
                            <label class="left30">Topps Coordinator:</label> <span id="projCoordinatorLabelTopps"><?php echo $Login->getSpecificUserInfo($projectInfo['production_coordinator_topps'], 'Full Name');; ?></span>
                            <label class="left30">Status:</label> <span id="projStatusLabel"><?php echo ($projectInfo['active']) ? 'Active' : 'Inactive' ?></span>
                            <label class="left30">Shipped Product:</label> <span id="shippedStatusLabel"><?php echo ($projectInfo['shipped_product']) ? 'Shipped' : 'Not Shipped' ?></span>
						</p>
						<p class="project_info_2">
                            <label>Brand Manager:</label> <span id="brandManagerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['brand_manager'], 'Full Name');; ?></span>
							<label class="left30">Assistant Brand Manager:</label> <span id="assistantBrandManagerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['assistant_brand_manager'], 'Full Name');; ?></span>
							<label class="left30">Art Director:</label> <span id="artDirectorLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['art_director'], 'Full Name');; ?></span>
							<label class="left30">Lead Designer:</label> <span id="leadDesignerLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['lead_designer'], 'Full Name');; ?></span>
                        </p>
                        <p class="project_info_3">
							<label>Editor:</label> <span id="subjectListEditorLabel"><?php echo $Login->getSpecificUserInfo($projectInfo['subject_list_editor'], 'Full Name'); ?></span>
							<label class="left30">Category:</label> <span id="projectCategory"><?php echo $projectCategoryName; ?></span>
                            <label class="left30">Num Rex Vars:</label> <span id="projectNumRexVars"><?php echo $projectInfo['num_rex_vars']; ?></span>

                            <label class="left30">Default Retouch Vendor:</label> <span id="projectRetouchVendor"><?php if($retouch_vendor) echo $retouch_vendor->company; ?></span>
							<label class="left30">Latest Project Subject List:</label> <span id="projectSLLabel"><?php echo $subject_list; ?></span>
							<label class="left30">Sample Subject List:</label> <span id="sampleSL"><a href="../Excel_V2/generate_sl_template.php?id=<?php echo $projectId; ?>" target="_blank">DL Sample</a></span>
                        </p>    
                        <?php foreach($components as $component) { ?>       
    					
						<?php
						
							if($component->default_proof_by_board == '1')
							{
								$proofByBoardStr = "Proof By Board";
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
												$proofByBoardStr = "Proof By Board";
												$proofByBoardStr2 = "proofByBoard";
											} else
											{
												$proofByBoardStr = '';
												$proofByBoardStr2 = '';
											}

                                            if($subset->printing_plate_stickers_required == '1')
												$stickersRequiredStr = "Stickers Required";
											else
												$stickersRequiredStr = '';

                                            if($subset->isMasterMulti()) {
                                                $masterMultiStr = "Multi";
                                                $add_subset_panel_button = "";
                                                $edit_panel_button = "";
                                            } else {
                                                $masterMultiStr = "";
                                                $add_subset_panel_button = '<span class="add_subset_panel"><img src="ui/add.png" title="Add Panel"/> Add Panel</span>';
                                                $edit_panel_button ='<img src="ui/edit.png" class="edit_panel" alt="Edit Panel" title="Edit Panel"/>';
                                            }
										?>
                                        <div class="onecolumn" id="subset_<?php echo $subset->id; ?>"> 
                            				<div class="header subset_header"> 
                            					<img class="header_name" src="../images/maximize.png"/><span><a class="subset_link" href="../Dashboard/DashSubsetDetails.php?subsetId=<?php echo $subset->id; ?>" target="_blank"><?php echo $subset->name; ?></a></span> <span class="composition_method"><?php echo GetDbData::getCompositionMethod($subset->composition_method_id); ?></span> <span class="print_method"><?php echo GetDbData::getPrintMethod($subset->print_method_id); ?></span> <span class='proof_by_board'><?php echo $proofByBoardStr; ?></span> <span class='is_master_multi'><?php echo $masterMultiStr; ?></span> <span class="sub_code"><?php echo $subset->code; ?></span> <span class='stickers_required'><?php echo $stickersRequiredStr; ?></span> <span class="card_type"><?php echo GetDbData::getCardType($subset->card_type); ?></span> <span class="vendor"><?php echo GetDbData::getVendorName($subset->retouch_vendor); ?></span> <span><img src="ui/edit.png" class="edit_subset" title="Edit Subset"/></span><?php echo $add_subset_panel_button; ?><span class="copy_subset"><img src="ui/copy.png" title="Copy Subset"/>Copy</span> <?php if($subset->has_design_master()) echo '<img title="View design master preview" src="../images/eye.png" class="show_lightbox_dm_images"/>'; else echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled"/>'; ?>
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
                                                              <th>Def Frame FR</th>
                                                              <th>Alt Frame FR</th>
                                                              <th>Def Frame BK</th>
                                                              <th>Alt Frame BK</th>
                                                              <th>Edit</th>
                                                            </tr> 
                                                          </thead> 
                                                          <tbody>  
                                                          
                                                            <?php $subsetPanels = GetDbData::getSubsetPanels($subset->id, 'panel_code ASC'); ?>                					
                                                            <?php foreach($subsetPanels as $subsetPanel) { ?>
                                                        		<tr id="panel_<?php echo $subsetPanel->id; ?>">
                                                        			<td class="panel_code"><?php echo $subsetPanel->panel_code; ?></td>
                                                        			<td class="panel_name"><?php echo $subsetPanel->panel_name; ?></td>
                                                                    <td class="panel_num_images_front"><?php echo $subsetPanel->num_images_front; ?></td>  
                                                                    <td class="panel_num_images_back"><?php echo $subsetPanel->num_images_back; ?></td>
                                                                    <td class="vars_not_req_front"><?php echo ($subsetPanel->variables_not_required_front == 1) ? 'no': 'yes'; ?></td>
                                                                    <td class="vars_not_req_back"><?php echo ($subsetPanel->variables_not_required_back == 1) ? 'no': 'yes'; ?></td>
                                                                    <td class="panel_default_frame_front_vertical frame_link">
																	<?php echo frame_name($subsetPanel->default_frame_front_vertical); ?></td>
                                                        			<td class="panel_default_frame_front_horizontal frame_link">
																	<?php echo frame_name($subsetPanel->default_frame_front_horizontal); ?></td>
                                                                    <td class="panel_default_frame_back_vertical frame_link">
																	<?php echo frame_name($subsetPanel->default_frame_back_vertical); ?></td>
                                                                    <td class="panel_default_frame_back_horizontal frame_link">
																	<?php echo frame_name($subsetPanel->default_frame_back_horizontal); ?></td>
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
                                                               <?php } // end subset panels loop ?>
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
                                    
                                                <table cellpadding="0" cellspacing="0" style="width: 450px;" class="subset_panel_options_<?php echo $subset->id; ?>">
                                                          <thead>
                                                            <tr>
                                                              <th>Panel</th>
                                                              <th>Panel Option</th>
                                                            </tr>
                                                          </thead>
                                                          <tbody><?php
                                                            $subsetPanelOptionsTable = new SubsetPanelOptions( );
                                                            $cardPanelOptionsTable = new CardPanelOptions( );
                                                            foreach($subsetPanels as $subsetPanel) {
                                                                $subsetPanelOptions = $subsetPanelOptionsTable->fetchBySubsetPanelId( $subsetPanel->id );
                                                                foreach( $subsetPanelOptions as $subsetPanelOption) {
                                                                	$cardPanelOptions = $cardPanelOptionsTable->fetchById($subsetPanelOption->card_panel_option_id);
                                                            ?>

                                                            <tr id="subsetpaneloptions_<?php echo $subsetPanelOption->id; ?>">
                                                              <td><?php echo $subsetPanel->panel_code; ?></td>
                                                              <td><?php echo $cardPanelOptions['label']; ?></td>
                                                            </tr><?php } ?>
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
			<div id="edit_project" class="modal_popup">
				<h4 style="font-size: 13px; margin-top: 0px;">Edit <?php echo $projectInfo['code']; ?></h4>
				<div class="input"><label>Project Name</label> <input type="text" id="project_name" value="<?php echo $projectInfo['name']; ?>"/></div>
				<div class="input"><label>Project Code</label> <input type="text" id="project_code" maxlength="6" value="<?php echo $projectInfo['code']; ?>"/></div>
				<div class="input"><label>Active</label> <input style="display: inline; margin-left: 5px;" type="checkbox" id="project_active" <?php echo ($projectInfo['active']) ? "checked" : ""; ?>/></div>
                <div class="input"><label>Shipped Product</label> <input style="display: inline; margin-left: 5px;" type="checkbox" id="shipped_product" <?php echo ($projectInfo['shipped_product']) ? "checked" : ""; ?>/></div>
				<div class="input"><label>Rex Coordinator</label><select id="project_rc"><option value="0"></option></select></div>
				<div class="input"><label>Topps Coordinator</label><select id="project_tc"><option value="0"></option></select></div>
                <div class="input"><label>Brand Manager</label><select id="project_bm"><option value="0"></option></select></div>
				<div class="input"><label>Asst Brand Manager</label><select id="project_abm"><option value="0"></option></select></div>
				<div class="input"><label>Art Director</label><select id="project_ad"><option value="0"></option></select></div>
				<div class="input"><label>Lead Designer</label><select id="project_ld"><option value="0"></option></select></div>
				<div class="input"><label>Editor</label><select id="project_ed"><option value="0"></option></select></div>
				<div class="input"><label>Category</label><select id="project_sc"><option value="0"></option></select></div>
                <div class="input"><label>Default Retouch Vendor</label>
                    <select id="project_retouch_vendor">
                        <option value=""></option>
                        <?php
                        foreach($retouch_vendors as $retouch_vendor_) {
                            $selected = '';

                            if($retouch_vendor_->id == $retouch_vendor->id)
                                $selected = " selected='selected'";

                            echo "<option{$selected} value='{$retouch_vendor_->id}'>{$retouch_vendor_->company}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="input">
                    <label>Num Rex Vars</label>
                    <select id="project_num_rex_vars">
                     <?php
                        for($ir = 1; $ir < 26; $ir++) {
                            $ir_sel = ($projectInfo['num_rex_vars'] == $ir) ? "selected='selected'" : '';
                            echo "<option {$ir_sel} value='{$ir}'>{$ir}</option>";
                        }
                     ?>
                    </select>
                </div>
				<a id="save_project" class="button2" href="javascript:;" title="">Save</a>
			</div>
		</div>
 
    </div> 
<!-- END CONTENT -->

<script type="text/javascript">

	var current_project_tc = "<?php echo $projectInfo['production_coordinator_topps']; ?>";
	var current_project_rc = "<?php echo $projectInfo['production_coordinator']; ?>";
	var current_project_abm = "<?php echo $projectInfo['assistant_brand_manager']; ?>";
    var current_project_bm = "<?php echo $projectInfo['brand_manager']; ?>";
	var current_project_ad = "<?php echo $projectInfo['art_director']; ?>";
	var current_project_ld = "<?php echo $projectInfo['lead_designer']; ?>";
	var current_project_ed = "<?php echo $projectInfo['subject_list_editor']; ?>";
	var current_project_sc = "<?php echo $projectInfo['project_category_id']; ?>";
    var current_num_rex_vars = "<?php echo $projectInfo['num_rex_vars']; ?>";
    var current_retouch_vendor = "<?php echo $projectInfo['retouch_vendor']; ?>";
	var current_project_sl = "<?php echo $subject_list; ?>";
	
	function iterate_through_selects(append_to, arr, selected) {
		$(append_to).empty();
		if(append_to != "#project_sc") {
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
		if(add_border) {
			$(element_str).addClass("error");
		} else {
			$(element_str).removeClass("error");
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
		
		var code = $("#project_code").val();
		var name = $("#project_name").val();
		var coordinator = $("#project_rc").val();
		var coordinator_name = $("#project_rc option:selected").text();
		var topps_coordinator = $("#project_tc").val();
		var topps_coordinator_name = $("#project_tc option:selected").text();
		var brand_manager = $("#project_bm").val();
		var brand_manager_name = $("#project_bm option:selected").text();
        var asst_brand_manager = $("#project_abm").val();
		var asst_brand_manager_name = $("#project_abm option:selected").text();
		var art_director = $("#project_ad").val();
		var art_director_name = $("#project_ad option:selected").text();
		var lead_designer = $("#project_ld").val();
		var lead_designer_name = $("#project_ld option:selected").text();
		var SLEditor = $("#project_ed").val();
		var SLEditor_name = $("#project_ed option:selected").text();
		var sport_cat = $("#project_sc").val();
		var sport_cat_name = $("#project_sc option:selected").text();
        var num_rex_vars = $("#project_num_rex_vars").val();
        var retouch_vendor = $("#project_retouch_vendor").val();
        var retouch_vendor_name = $("#project_retouch_vendor option:selected").text();
		
		if(!errors_present) {
			$.ajax({
		         type: "POST",
		         async: true,
		         url: "Save.php",
		         data: "type=editProject&projectId=<?php echo $projectId; ?>&code=" + encodeURIComponent(code)  + "&name=" + encodeURIComponent(name)  + "&active=" + active  + "&shipped_product="+shipped_product+"&coordinator=" + coordinator  + "&topps_coordinator=" + topps_coordinator  + "&brand_manager=" + brand_manager + "&asstBrandManager=" + asst_brand_manager+"&artDirector="+art_director+"&leadDesigner="+lead_designer+"&subjectListEditor="+SLEditor+"&sport_cat="+sport_cat+"&num_rex_vars="+num_rex_vars+"&retouch_vendor="+retouch_vendor,
		         dataType: "text",
		         success: function(msg) {
				 	
				    if(active == "0")
				    	projStatus = "Inactive";
				    else
				        projStatus = "Active";

                    var shippedStatus = (shipped_product) ? 'Shipped' : 'Not Shipped';

				    $(".project_info_1").empty().append("<label>Name:</label> <span id='projNameLabel'>" + name + "</span><br/> <label>Rex Coordinator:</label> <span id='projCoordinatorLabel'>" + coordinator_name + "</span> <label class='left30'>Topps Coordinator:</label> <span id='projCoordinatorLabelTopps'>" + topps_coordinator_name + "</span> <label class='left30'>Status:</label> <span id='projStatusLabel'>" + projStatus + "</span>  <label class='left30'>Shipped Product:</label> <span id='shippedStatusLabel'>" + shippedStatus + "</span>");
				    $(".project_info_2").empty().append("<label>Brand Manager:</label> <span id='brandManagerLabel'>" + brand_manager_name + "</span> <label class='left30'>Assistant Brand Manager:</label> <span id='assistantBrandManagerLabel'>" + asst_brand_manager_name + "</span> <label class='left30'>Art Director:</label> <span id='artDirectorLabel'>" + art_director_name + "</span> <label class='left30'>Lead Designer:</label> <span id='leadDesignerLabel'>" + lead_designer_name + "</span>");
				    $(".project_info_3").empty().append("<label>Editor:</label> <span id='subjectListEditorLabel'>" + SLEditor_name + "</span> <label class=\"left30\">Category:</label> <span id=\"projectCategory\">"+sport_cat_name+"</span> <label class=\"left30\">Num Rex Vars:</label> <span id=\"projectNumRexVars\">"+num_rex_vars+"</span> <label class=\"left30\">Default Retouch Vendor:</label> <span id=\"projectRetouchVendor\">"+retouch_vendor_name+"</span> <label class='left30'>Latest Project Subject List:</label> <span id='projectSLLabel'>" + current_project_sl + "</span><label class=\"left30\">Sample Subject List:</label> <span id='sampleSL'><a href=\"../Excel_V2/generate_sl_template.php?id=<?php echo $projectId; ?>\" target=\"_blank\">DL Sample</a></span>");
                    $("#projCodeLabel").empty().append(code);
					parent.$.fancybox.close();
                    current_project_tc = topps_coordinator;
                    current_project_rc = coordinator;
                    current_project_abm = asst_brand_manager;
                    current_project_bm = brand_manager;
                    current_project_ad = art_director;
                    current_project_ld = lead_designer;
                    current_project_ed = SLEditor;
                    current_project_sc = sport_cat;
                    current_num_rex_vars = num_rex_vars;
                    current_retouch_vendor = retouch_vendor;
		         }
		   });
		}
	});
	

	$(".edit_proj").fancybox({
        	'scrolling'		: 'no',
        	'titleShow'		: false,
            'autoDimensions': true,
            'onStart'		: function() {
                $.ajax({
		           type: "POST",
		           async: false,
		           url: "Save.php",
		           data: "type=getForProjectSelects",
		           dataType: "json",
		           success: function(data) {
						iterate_through_selects("#project_tc", data.toppsCoords, current_project_tc);
						iterate_through_selects("#project_rc", data.rexCoords, current_project_rc);
						iterate_through_selects("#project_abm", data.abms, current_project_abm);
                        iterate_through_selects("#project_bm", data.bms, current_project_bm);
						iterate_through_selects("#project_ad", data.ads, current_project_ad);
						iterate_through_selects("#project_ld", data.lds, current_project_ld);
						iterate_through_selects("#project_ed", data.eds, current_project_ed);
						iterate_through_selects("#project_sc", data.cats, current_project_sc);

                        $('#project_num_rex_vars').val(''+current_num_rex_vars);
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
        
        var panelIDArr = $(this).parent().parent().attr("id").split('_'); 
        var panelID = panelIDArr[1];       
        
        url = 'setRequiredVariables.php?panelID=' + panelID + '&isPopoup=1&projectId=<?php echo $projectId; ?>';
    	editwindow=window.open(url,'edit','height=600,width=800,scrollbars=1,resizable=1');
        
        //$(this).removeClass("upload_button").addClass("refreshPanel").attr("src", "ui/refresh.png").attr("title", "Refresh Panel");
        
    	if (window.focus) {editwindow.focus()}
    	   return false;                         
    });

	$('.image_plates_button').live('click', function() { 
        
        var panelIDArr = $(this).parent().parent().attr("id").split('_'); 
        var panelID = panelIDArr[1];       
        
        url = 'setRequiredImagePlates.php?panelID=' + panelID + '&isPopoup=1&projectId=<?php echo $projectId; ?>';
    	editwindow=window.open(url,'edit','height=600,width=800,scrollbars=1,resizable=1');
        
        //$(this).removeClass("upload_button").addClass("refreshPanel").attr("src", "ui/refresh.png").attr("title", "Refresh Panel");
        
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
                        var componentName = inputs[0].value;
						
						if(inputs[1].checked == true)
						{
							proofByBoard = '1';
							proofByBoardStr = "Proof By Board";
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
							proofByBoardNewStr = "Proof By Board";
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
			echo "multiObj += \" {name:'". $plate->action_group ."',value:'". $plate->id . "'},\" \r\n";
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
				{caption: "Proof By Board?", value: defaultComponentBoard },
                {caption: "Master-Multi?", value: defaultMulti },
                {caption: "Printing Plate Stickers Required?", value: defaultstickerRequired },
                {caption: "Composition Method", value: compositionMethodSelecter },
                {caption: "Card Type", value: cardTypeSelecter },
				{caption: "Print Method", value: printMethodSelecter },
                {caption: "Plate(hold shift to select multiple)", value: "multiSelecter~~" + multiObj },
                {caption: "Retouch Vendor", value: vendorSelecter }
            ],
            callback: function(action, inputs)
            {                
                if (action != "CANCELLED")
                {         
						var subsetName = chars_nums_spaces_only(inputs[0].value);
                        var subsetCode = inputs[1].value;
                        var compositionMethod = inputs[5].value;
                        var cardType = inputs[6].value;
						var printMethod = inputs[7].value;
                        var plateArray = inputs[8].value;
						var vendor = inputs[9].value;
						
						if(inputs[2].checked == true)
						{
							var proofByBoard = '1';
							var proofByBoardStr = "Proof By Board";
							var proofByBoardStr2 = "proofByBoard";
						}
						else
						{
							var proofByBoard = '0';
							var proofByBoardStr2 = "";
							var proofByBoardStr = "";
						}

                        if(inputs[3].checked == true)
                        {
                            var isMasterMulti = '1';
                            var isMasterMultiStr = "Multi";
                        }
                        else
                        {
                            var isMasterMulti = '0';
                            var isMasterMultiStr = "";
                        }

                        if(inputs[4].checked == true)
						{
							var stickersRequired = '1';
							var stickersRequiredStr = "Stickers Required";
							var stickersRequiredStr2 = "stickersRequired";
						}
						else
						{
							var stickersRequired = '0';
							var stickersRequired2 = "";
							var stickersRequiredStr = "";
						}
                                                
                        if(subsetCode.length > 6) 
                            subsetCode = subsetCode.substring(0,6);

                        //alert("type=addSubset&componentId=" + componentId + "&name=" + encodeURIComponent(subsetName)  + "&code=" + subsetCode  + "&compositionMethod=" + compositionMethod + "&cardType=" + cardType + "&printMethod=" + printMethod + "&proofByBoard=" + proofByBoard + "");
                        //return;
                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=addSubset&componentId=" + componentId + "&name=" + encodeURIComponent(subsetName)  + "&code=" + subsetCode  + "&compositionMethod=" + compositionMethod + "&cardType=" + cardType + "&printMethod=" + printMethod + "&proofByBoard=" + proofByBoard + "&stickersRequired="+stickersRequired+"&vendor="+vendor+"&is_master_multi="+isMasterMulti,
                               dataType: "text",
                               success: function(msg) {
                                //console.log(msg);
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
                                               var vars_not_required_default_str = 'no';
                                           } else {
                                               var num_images_front_default = '1';
                                               var vars_not_required_detault = '0';
                                               var edit_panel_button = "<img src='ui/edit.png' class='edit_panel' title='Edit Panel'/>";
                                               var add_panel_button = "<img src='ui/add.png' title='Add Panel'/> Add Panel</span>";
                                               var vars_not_required_default_str = 'yes';
                                           }

                                        $("<div class='onecolumn' id='subset_" + subsetIdNew + "'><div class='header subset_header'><img class='header_name' src='../images/maximize.png'/><span><a class='subset_link'' href='../Dashboard/DashSubsetDetails.php?subsetId=" + subsetIdNew + "' target='_blank'>" + subsetName + "</a></span> <span class='composition_method'>" + compositionMethod + "</span> <span class='print_method'>" + printMethod + "</span> <span class='proof_by_board'>" + proofByBoardStr + "</span> <span class='is_master_multi'>" + isMasterMultiStr + "</span> <span class='sub_code'>" + subsetCode + "</span> <span class='stickers_required'>" + stickersRequiredStr + "</span> <span class='card_type'>" + cardType + "</span> <span class='vendor'>" + vendor + "</span> <span><img src='ui/edit.png' class='edit_subset' title='Edit Subset'/></span><span class='add_subset_panel'>"+add_panel_button+"<span class='copy_subset'><img src='ui/copy.png' title='Copy Subset'/>Copy</span></div><br class='clear'/><div class='content'><table cellpadding='0' cellspacing='0'><thead><tr><th>Panel</th><th>Name</th><th>FR Img</th><th>BK Img</th><th>Vars FR?</th><th>Vars BK?</th><th>Def Frame Front</th><th>Alt Frame Front</th><th>Def Frame Back</th><th>Alt Frame Back</th><th>Edit</th></tr></thead><tbody></tbody></table></div></div>").prependTo("#component_" + componentId + " .content:first");

                                           if(cardType.toLowerCase() == 'spined') {
                                               $.ajax({
                                                   type: "POST",
                                                   async: true,
                                                   url: "Save.php",
                                                   data: "type=addDefaultSubsetPanels&cardType="+cardType+"&subset_id="+subsetIdNew,
                                                   dataType: "json",
                                                   success: function(msg) {
                                                       $.each(msg, function() {
                                                           display_subset_panel(this.id, this.subset_id, this.panel_code, this.num_images_front, vars_not_required_default_str, edit_panel_button);
                                                       });
                                                   }
                                               });
                                           } else {
                                               $.ajax({
                                                   type: "POST",
                                                   async: true,
                                                   url: "Save.php",
                                                   data: "type=addSubsetPanel&subsetId=" + subsetIdNew + "&panel_code=A&panel_name=&num_images_front=" + num_images_front_default  + "&num_images_back=&default_frame_front_vertical=&default_frame_front_horizontal=&default_frame_back_vertical=&default_frame_back_horizontal=&plateArray=" + plateArray + "&userid="+ <?php echo $_SESSION['Login']['UserID']; ?> + "&vars_not_req_front="+vars_not_required_detault+"&vars_not_req_back="+vars_not_required_detault,
                                                   dataType: "json",
                                                   success: function(msg) {
                                                       panelIdNew = msg.new_subset_panel_id;
                                                       display_subset_panel(panelIdNew, subsetIdNew, 'A', num_images_front_default, vars_not_required_default_str, edit_panel_button);
                                                   }
                                               });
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

    function display_subset_panel(panelId, subsetId, panelCode, num_images_front_default, vars_not_required_default_str, edit_panel_button) {
        $("<tr id='panel_"+panelId+"'></tr>")
            .append("<td class='panel_code'>" +panelCode+ "</td><td class='panel_name'></td><td class='panel_num_images_front'>" + num_images_front_default + "</td><td class='panel_num_images_back'></td><td class='vars_not_req_front'>"+vars_not_required_default_str+"</td><td class='vars_not_req_back'>"+vars_not_required_default_str+"</td><td class='panel_default_frame_front_vertical'></td><td class='panel_default_frame_front_horizontal'></td><td class='panel_default_frame_back_vertical'></td><td class='panel_default_frame_back_horizontal'></td><td>"+edit_panel_button+"<img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID=<?php echo $_SESSION["Login"]["UserID"]; ?>' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>")
            .prependTo("#subset_" + subsetId + " .content:first tbody");
    }

    function frame_name(fr) {
        return fr.replace(/_/g, ' ');
    }

    function frame_name_save(fr) {
        return fr.replace(/ /g,"_")
    }

    function htmlEntities_back(str) {
        return String(str).replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"');
    }
    
    $('.edit_subset').live('click', function() {
        
        var subsetIdArr = $(this).parent().parent().parent().attr('id').split(('_'));
        var subsetId = subsetIdArr[1];
        
        var subsetName = $(this).parent().parent().children("span").children(".subset_link").text();
        subsetName = htmlEntities_back(subsetName);
        var subsetCode = $(this).parent().parent().children(".sub_code").html();
        var compositionMethod = $(this).parent().parent().children(".composition_method").html();
        var cardType = $(this).parent().parent().children(".card_type").html();
        var vendor = $(this).parent().parent().children(".vendor").html();
		var printMethod = $(this).parent().parent().children(".print_method").html();
		var boardOld = $(this).parent().parent().children(".proof_by_board").html();
        var is_master_multi = $(this).parent().parent().children(".is_master_multi").html();
		
		if(boardOld == "" || boardOld == '0')
			boardOld = 'checker_0';
		else
			boardOld = 'checker_1';

        if(is_master_multi == "Multi") {
            is_master_multi = 'checker_1';
            var disabled_for_multi = 'disabled';
        } else {
            is_master_multi = 'checker_0';
            var disabled_for_multi = '';
        }

        var stickerOld = $(this).parent().parent().children(".stickers_required").html();

		if(stickerOld == "" || stickerOld == '0')
			stickerOld = 'checker_0';
		else
			stickerOld = 'checker_1';
        
        var compositionMethodSelecter = "selecter~~" + compositionMethod + "";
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
				{caption: "Proof By Board?", value: boardOld, disabled: disabled_for_multi },
                {caption: "Master-Multi?", value: is_master_multi, disabled: disabled_for_multi },
                {caption: "Printing Plate Stickers Required?", value: stickerOld },
                {caption: "Composition Method", value: compositionMethodSelecter, disabled: disabled_for_multi },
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
                        var compositionMethodNew = inputs[5].value;
                        var cardTypeNew = inputs[6].value;
						var printMethodNew = inputs[7].value;
                        var vendorNew = inputs[8].value;
						
						if(inputs[2].checked == true)
						{
							var proofByBoard = '1';
							var proofByBoardStr = "Proof By Board";
							var proofByBoardStr2 = "proofByBoard";
						}
						else
						{
							var proofByBoard = '0';
							var proofByBoardStr2 = "";
							var proofByBoardStr = "";
						}

                        if(inputs[3].checked == true)
                        {
                            var isMasterMulti = '1';
                            var isMasterMultiStr = "Multi";
                        }
                        else
                        {
                            var isMasterMulti = '0';
                            var isMasterMultiStr = "";
                        }

                        if(inputs[4].checked == true)
						{
							var stickersRequired = '1';
							var stickersRequiredStr = "Stickers Required";
							var stickersRequiredStr2 = "stickersRequired";
						}
						else
						{
							var stickersRequired = '0';
							var stickersRequiredStr2 = "";
							var stickersRequiredStr = "";
						}
                                                                        
                        if(subsetCodeNew.length > 6) 
                            subsetCodeNew = subsetCodeNew.substring(0,6);

                        //console.log('mastermulti: '+isMasterMulti);
                        //console.log('cardtype: '+cardTypeNew);
                                                                                    
                        $.ajax({
                               type: "POST",
                               url: "Save.php",
                               data: "type=editSubset&subsetId=" + subsetId + "&name=" + encodeURIComponent(subsetNameNew)  + "&code=" + subsetCodeNew  + "&compositionMethod=" + compositionMethodNew + "&cardType=" + cardTypeNew + "&printMethod=" + printMethodNew + "&proofByBoard=" + proofByBoard + "&stickersRequired="+stickersRequired+"&vendor="+vendorNew+"&is_master_multi="+isMasterMulti,
                               dataType: "text",
                               success: function(msg) {
                                    //console.log(msg);
                                    $("#subset_" + subsetId + " .subset_link:first").text(subsetNameNew);
                                    $("#subset_" + subsetId + " .sub_code:first").html(subsetCodeNew);
                                    $("#subset_" + subsetId + " .composition_method:first").html(compositionMethodNew);
                                    $("#subset_" + subsetId + " .proof_by_board:first").html(proofByBoardStr);
                                    $("#subset_" + subsetId + " .stickers_required:first").html(stickersRequiredStr);
                                    $("#subset_" + subsetId + " .card_type:first").html(cardTypeNew);
                                    $("#subset_" + subsetId + " .print_method:first").html(printMethodNew);
                                    $("#subset_" + subsetId + " .vendor:first").html(vendorNew);
                                    $("#subset_" + subsetId + " .is_master_multi:first").html(isMasterMultiStr);

                                   if(msg == 'board_not_changed') {
                                       $("#subset_" + subsetId + " .proof_by_board:first").html("Proof By Board");
                                       alert('Board not changed. It has already been proofed.');
                                   } else if(msg == 'board_with_multi_master') {
                                       alert('Master multi subsets cannot be proofed by board. Previous changes NOT SAVED. Please refresh and try again.');
                                   } else if($.trim(msg) == 'refresh_page') {
                                       window.location = 'specificProject.php?projectId=<?php echo $projectId; ?>&subset_to_focus=subset_'+subsetId;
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
        
        var subsetIdArr = $(this).parent().parent().attr('id').split(('_'));
        var subsetId = subsetIdArr[1];
        
        var blankFrame = "frameSel~~<?php echo $projectInfo['code']; ?>";

		var multiObj = "{items:[<?php 
				$temp_string = "";
				foreach( $allPlates as $plate ) {
					$temp_string .= "{name:'". $plate->action_group ."',value:'". $plate->id . "' },";
				}
				$temp_string = substr($temp_string, 0, -1);
				echo $temp_string;
		?>]}";

        var sub_container = $(this).parent().parent();
		      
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
                {caption: "Plate(hold shift to select multiple)", value: "multiSelecter~~" + multiObj }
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
                        var default_frame_front_vertical = inputs[6].value;
                        var default_frame_front_horizontal = inputs[7].value;
                        var default_frame_back_vertical = inputs[8].value;
                        var default_frame_back_horizontal = inputs[9].value;
                        var plateArray = inputs[10].value;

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
                                                                                                            
                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=addSubsetPanel&subsetId=" + subsetId + "&panel_code=" + panel_code  + "&panel_name=" + panel_name  + "&num_images_front=" + num_images_front  +
                                       "&num_images_back=" + num_images_back  + "&default_frame_front_vertical=" + frame_name_save(default_frame_front_vertical)  +
                                       "&default_frame_front_horizontal=" + frame_name_save(default_frame_front_horizontal)  + "&default_frame_back_vertical=" + frame_name_save(default_frame_back_vertical)  +
                                       "&default_frame_back_horizontal=" + frame_name_save(default_frame_back_horizontal) + "&plateArray=" + plateArray + "&userid="+ <?php echo $_SESSION['Login']['UserID']; ?> +
                                       "&vars_not_req_front="+vars_not_req_front+"&vars_not_req_back="+vars_not_req_back,
                               dataType: "json",
                               success: function(msg) {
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

                                    var new_panel_row = $("<tr id='panel_" + panelIdNew + "'><td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='vars_not_req_front'>" + vars_not_req_front + "</td><td class='vars_not_req_back'>" + vars_not_req_back + "</td><td class='panel_default_frame_front_vertical frame_link'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal frame_link'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical frame_link'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal frame_link'>" + frame_name(default_frame_back_horizontal) + "</td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/><img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelIdNew + "&userID="+ <?php echo $_SESSION["Login"]["UserID"]; ?> +"' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelIdNew +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td></tr>");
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
		var panelIdArr = $(this).parent().parent().attr('id').split(('_'));
		var panelId = panelIdArr[1];
		$.ajax({
			type: "POST",
			async: false,
			url: "Save.php",
			data: "type=getCropsterPanelOptions&panelId=" + panelId,
			dataType: "json",
			success: function(msg) {
				var attentionBoxObj = {}
				attentionBoxObj.modal = true
				attentionBoxObj.should_reposition = false
				attentionBoxObj.buttons = [ { caption : "Cancel", cancel: true, important: true }, { caption : "Save" } ]
				var inputs = []
				$.each(msg, function() {
					inputs.push( {caption: this.label, value: 'cropsterCheckBox_' + this.checked + '_' + this.cardPanelOptionId } )
				});
				attentionBoxObj.inputs  = inputs
				attentionBoxObj.callback = function(action, inputs){                
					if (action != "CANCELLED") {
						var jsonData = [];
						$.each(inputs, function() {
							jsonData.push( { label:this.caption, value:this.checked  } );
						});
						var myJSONText = JSON.stringify(jsonData);
						$.ajax({
							type: "POST",
							async: false,
							url: "Save.php",
							data: "type=setCropsterPanelOptions&panelId=" + panelId + "&data=" + encodeURIComponent( myJSONText ),
							dataType: "json",
							//dataType: "text",
							success: function(msg){
								//alert('cardPanelOptionId ' 	+ this.cardPanelOptionId+'  subsetId ' 				+  this.subsetId+'  subsetPanelId ' 		+ this.subsetPanelId+'  panel_code ' 			+ this.panel_code+'  label ' 		+ this.label)
								$('.subset_panel_options_' + msg[0]['subsetId'] ).empty()	
								$('.subset_panel_options_' + msg[0]['subsetId'] ).append('<thead><tr><th>Panel</th><th>Panel Option</th></tr></thead>')
								$.each(msg, function() {
									if( this.add == 1 ){
			                            $('.subset_panel_options_' + msg[0]['subsetId'] ).append('<tr><td>'+this.panel_code+'</td><td>'+this.label+'</td></tr>');
									}
								});
							}
						});
					}
				}
				AttentionBox.showMessage("Edit Cropster Panel Options", attentionBoxObj );
			}
	
		});
	});






    
    $('.edit_panel').live('click', function() {
        var PanelIdArr = $(this).parent().parent().attr('id').split(('_'));
        var panelId = PanelIdArr[1];
        
        var panel_code = $(this).parent().parent().children(".panel_code").html();
        var panel_name = $(this).parent().parent().children(".panel_name").html();
        var panel_num_images_front = $(this).parent().parent().children(".panel_num_images_front").html();
        var panel_num_images_back = $(this).parent().parent().children(".panel_num_images_back").html();
        var panel_default_frame_front_vertical = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + $(this).parent().parent().children(".panel_default_frame_front_vertical").html().replace(/ /g, '_');
        var panel_default_frame_front_horizontal = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + $(this).parent().parent().children(".panel_default_frame_front_horizontal").html().replace(/ /g, '_');
        var panel_default_frame_back_vertical = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + $(this).parent().parent().children(".panel_default_frame_back_vertical").html().replace(/ /g, '_');
        var panel_default_frame_back_horizontal = "frameSel~~<?php echo $projectInfo['code']; ?>~~" + $(this).parent().parent().children(".panel_default_frame_back_horizontal").html().replace(/ /g, '_');

        if(are_variables_not_required($(this).parent().parent().children(".vars_not_req_front").html())) {
            var vars_not_req_front_ = '1';
        } else {
            var vars_not_req_front_ = '0';
        }

        if(are_variables_not_required($(this).parent().parent().children(".vars_not_req_back").html())) {
            var vars_not_req_back_ = '1';
        } else {
            var vars_not_req_back_ = '0';
        }

        vars_not_req_front_ = 'checker_'+ vars_not_req_front_;
        vars_not_req_back_ = 'checker_' + vars_not_req_back_;

        var sub_container = $(this).parent().parent().parent().parent().parent();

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
                {caption: "Variables Not Required Back?", value: vars_not_req_back_ }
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
                        var default_frame_front_vertical = inputs[6].value;
                        var default_frame_front_horizontal = inputs[7].value;
                        var default_frame_back_vertical = inputs[8].value;
                        var default_frame_back_horizontal = inputs[9].value;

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

                        $.ajax({
                               type: "POST",
                               async: false,
                               url: "Save.php",
                               data: "type=editSubsetPanel&subsetPanelId=" + panelId + "&panel_code=" + panel_code  + "&panel_name=" + panel_name  + "&num_images_front=" + num_images_front  +
                                       "&num_images_back=" + num_images_back  + "&default_frame_front_vertical=" + frame_name_save(default_frame_front_vertical)  +
                                       "&default_frame_front_horizontal=" + frame_name_save(default_frame_front_horizontal)  + "&default_frame_back_vertical=" + frame_name_save(default_frame_back_vertical)  +
                                       "&default_frame_back_horizontal=" + frame_name_save(default_frame_back_horizontal) + "&vars_not_req_front="+vars_not_req_front+"&vars_not_req_back="+vars_not_req_back,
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
                         
                    $("#panel_" + panelId + "").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='vars_not_req_front'>" + vars_not_req_front + "</td><td class='vars_not_req_back'>" + vars_not_req_back + "</td><td class='panel_default_frame_front_vertical frame_link'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal frame_link'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical frame_link'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal frame_link'>" + frame_name(default_frame_back_horizontal) + "</td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/><img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID=<?php echo $_SESSION["Login"]["UserID"]; ?>' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>");
                 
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
                         
                    $("#panel_" + panelId + "").fadeOut("fast").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='panel_default_frame_front_vertical frame_link'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal frame_link'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical frame_link'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal frame_link'>" + frame_name(default_frame_back_horizontal) + "</td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/> <img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID="+<?php echo $_SESSION["Login"]["UserID"]; ?>+"' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>").fadeIn("slow");
                 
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
                         
                    $("#panel_" + panelId + "").fadeOut("fast").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='panel_default_frame_front_vertical frame_link'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal frame_link'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical frame_link'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal frame_link'>" + frame_name(default_frame_back_horizontal) + "</td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/> <img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID="+<?php echo $_SESSION["Login"]["UserID"]; ?>+"' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>").fadeIn("slow");
                 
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

                    $("#panel_" + panelId + "").fadeOut("fast").empty().append("<td class='panel_code'>" + panel_code + "</td><td class='panel_name'>" + panel_name + "</td><td class='panel_num_images_front'>" + num_images_front + "</td><td class='panel_num_images_back'>" + num_images_back + "</td><td class='vars_not_req_front'>" + vars_not_req_front + "</td><td class='vars_not_req_back'>" + vars_not_req_back + "</td><td class='panel_default_frame_front_vertical frame_link'>" + frame_name(default_frame_front_vertical) + "</td><td class='panel_default_frame_front_horizontal frame_link'>" + frame_name(default_frame_front_horizontal) + "</td><td class='panel_default_frame_back_vertical frame_link'>" + frame_name(default_frame_back_vertical) + "</td><td class='panel_default_frame_back_horizontal frame_link'>" + frame_name(default_frame_back_horizontal) + "</td><td><img src='ui/edit.png' class='edit_panel' title='Edit Panel'/><img class='require_variables_button' src='ui/settings.png' alt='Set Required Variables' title='Set Required Variables'/><img class='image_plates_button' src='ui/image_pallet.png' alt='Set Image Plates' title='Set Image Plates'/><img class='delete_panel' src='ui/delete.png' title='Delete Panel'/><img class='upload_button' src='ui/upload.png' title='Upload Cropster Frames'/><a href='manageSubsetPanelVariables.php?subpanelID=" + panelId + "&userID=<?php echo $_SESSION["Login"]["UserID"]; ?>' target='_subvars'><img src='ui/editVars.png' class='vars' title='Edit Vars'/></a><a href='uploadADORFile.php?subpanelID=" + panelId +"' target='_subvars'><img class='vars' src='ui/addVars.png' title='Add Vars From File'/></a><img class='edit_cropster_options_button' src='ui/options.png' alt='Edit Cropster Panel Options' title='Edit Cropster Panel Options'/></td>").fadeIn("slow");

                   }
             });
	});
    
    
    
    $('.delete_panel').live('click', function() {
        
        var panelIdArr = $(this).parent().parent().attr('id').split(('_'));
        var panelId = panelIdArr[1];
        
        AttentionBox.showMessage('All associated card panels, variables, and images will be deleted!',
{
            buttons : 
            [
                { caption : "Cancel", cancel: true, important: true },
                { caption : "Delete Panel" }
            ],
            callback: function(action, inputs)
            {                
                if (action != "CANCELLED")
                {                    						                        
                        
                     $.ajax({
                           type: "POST",
                           async: false,
                           url: "Save.php",
                           data: "type=deletePanel&panelId=" + panelId + "",
                           dataType: "json",
                           success: function(msg) {
                            $.each(msg, function() {
                                if(this.type == 'deleted_subset_image') {
                                    $('#subsetimage_'+this.id).remove();
                                }
                            });
                           }
                     });
                     
                     $("#panel_" + panelId).fadeOut();   
                        
                }
                                
             }
        });
        
                
	});
	
	$(document).ready(function() {
		$(".frame_link").live("click", function() {
			var frameName = $(this).text().trim().replace(/\s+/g, '_');
			if(frameName == '') { return; }
			var width = 600;
            var height = 400;
            var left = parseInt((screen.availWidth / 2) - (width / 2));
            var top = parseInt((screen.availHeight / 2) - (height / 2));
			child8 = window.open("../CropsterFrames/<?php echo $projectInfo['code']; ?>/" + frameName + "");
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
	});

    function open_subset_panel_on_delay(subset_panel_id) {
        window.setTimeout(function() {
            $('#panel_'+subset_panel_id).find('.edit_panel').first().trigger('click');
        }, 10);
    }
    
</script>
<script type="text/javascript" src="../script/show_dm_images_for_subset.js?v=<?php echo strtotime("now"); ?>"></script>
<?php include('../includes/footer.php'); ?>