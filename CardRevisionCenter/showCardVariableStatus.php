<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.Projects.php');
	require_once('../includes/class.SubsetPanels.php');
	require_once('../includes/class.CardPanels.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.CardImages.php');
	require_once('../includes/class.CardSubjects.php');
	$projectClass = new Projects();
	$projects = $projectClass->fetchActiveAndNotShipped();
	$project_array = array();
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	$selected_component = "";
	$subsetDetails = null;
	$selected_subset = "";
	if(!empty($_REQUEST["component"]))
	{
		$selected_component = $_REQUEST["component"];
	}
	if(!empty($_REQUEST["subset"]))
	{
		$selected_subset = $_REQUEST["subset"];
	}
	if(isset($_GET['projectId']))
        $vProjectId = $_GET['projectId'];
    else
        $vProjectId = null;

    if(isset($_GET['componentId']))
        $vComponentId = $_GET['componentId'];
    else
        $vComponentId = null;

    if(isset($_GET['subsetId']))
        $vSubsetId = $_GET['subsetId'];
    else
        $vSubsetId = null;

    if((!empty($_REQUEST["btnSubmit"]) && $_REQUEST["btnSubmit"]=="Show Status") || $vSubsetId != null)
    {
    	$load_show_status = true;

    	$subsetPanelsClass = new SubsetPanels();
		$subsetClass = new Subsets();
		$componentClass = new Components();
		$cardPanelClass = new CardPanels();
		$varTypesTable = new VariableTypes();
		$cardsClass = new Cards();
		$cardVariablesClass = new CardVariables();
		$cardImagesClass = new CardImages();
		$subsetVariablesClass = new SubsetVariables();
		$cardsSubjectsClass = new CardSubjects();
		$html_content = "";
		$missing_count = 0;
		$exploded_string = explode("-", $_REQUEST["component"]);
		if($vSubsetId != null)
        {
            $subsetDetails = $subsetClass->fetchById($vSubsetId);
        }
        else
        {
            $subsetDetails = $subsetClass->fetchById($exploded_string[1]);
        }
        $project_id_ = $projectClass->getProjectIdBySubsetid($subsetDetails->id);
        $project_o = $projectClass->fetchById($project_id_);
    }
    else
    {
    	$load_show_status = false;
    }
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<script type="text/javascript" src="../script/script.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<script type="text/javascript" src="../script/lightbox.v2.3.mootools.min.js"></script>
		<link rel="stylesheet" href="../css/lightbox.css" type="text/css" media="all" />
		<link rel="stylesheet" href="../css/global_light.css" type="text/css" media="all" />
		<title>Card Variable Status</title>
		<script type="text/javascript">
	   		window.addEvent('domready', function(){
	  			Lightbox = new lightbox({color:'black', dir: 'images'});
		    });
  		</script>
  		<<style type="text/css">
  			#main_table thead tr th, #panel_info_table thead tr th, #variable_info_table thead tr th { font-size: 11px; }
  			table tbody tr td { border-bottom: none; }
  			#filters_table tbody td { border-right: none; }
  			#main_table tbody tr td { border: 1px solid #ddd; }
  			h4 { text-decoration: none; border-bottom: none; color: #666; padding-bottom: 0px; font-size: 12px; }
  			a { color: #067EBD; text-decoration: none; }
  			a:hover { text-decoration: underline; }
  			#submit_filters { margin-left: 15px; }
  			select { margin-left: 0px; }
  			.show_lightbox_dm_images { margin-left: 8px; padding-bottom: 3px; width: 12px !important; height: 8px !important; }
  			.image_thumb_disp { max-width: 160px; }
  			.image_thumb_disp:hover { cursor: default !important; }
  		</style>
	</head>
	<body onload="fetchDataCardVariable('component');" id="slide-effect">
	 <!-- START CONTAINER -->
	 <div id="contatiner">
	    <?php include('../includes/header.php'); ?>
	    <?php include('../includes/menu.php'); ?>

		<!-- START CONTENT -->
	    <div id="content">
			<!-- START MAIN CONTEMT -->
			<form class="basic_filter" id="frmCardVariableStatus" name="frmCardVariableStatus" method="post" action="">
				<table id="filters_table" align="center" cellpadding="0" cellspacing="0" border="0">
					<tr>
						<td><b>Project</b></td>
						<td>
							<select name="project" id="project" onchange="fetchDataCardVariable('component');">
								<option value="" selected>Select Project</option>
								<?php
									foreach($project_array as $project_id => $project_name)
									{
										echo "<option value=\"".$project_id."\"";
										if(isset($_REQUEST) && !empty($_REQUEST) && $_REQUEST["project"]==$project_id)
										{
											echo " selected";
										}
										echo ">".$project_name."</option>";
									}
								?>
							</select>
						</td>
						<td><b>Subset</b></td>
						<td>
							<div id="component_div">
								<select name="component" id="component">
									<option value="" selected>Select Component</option>
								</select>
							</div>
						</td>
						<td>
                            <input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Status" name="btnSubmit" id="btnSubmit" class="button2" onclick="return validateFrmCardVariableStatus();"/>
                        </td>
                        <td>
                        	<?php if(isset($_REQUEST) && !empty($_REQUEST["project"])) { ?>
                            <?php if($User->is_rex_user()) { ?>
                        	<a target="_blank" href="javascript:openPopup('uploadVariableText.php?projectId=<?php echo $_REQUEST["project"]; ?>');">Upload Text</a>
                            <?php } ?>
                        	<?php
                        		if($subsetDetails)
                        		{
                        			if($subsetDetails->has_design_master())
		                                echo "<img title='Design Master Preview' src='../images/eye.png' class='show_lightbox_dm_images' id='subsetiddm_{$subsetDetails['id']}'/>";
		                            else
		                                echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled"/>';
                        		}
                        	?>
                        	<?php } ?>
                        </td>
					</tr>
				</table>
			</form>
			<?php
				if($load_show_status)
				{
                    $subset_panels_in_subset = $subsetPanelsClass->fetchPanelsBySubsetId($subsetDetails->id);
                    if($subset_panels_in_subset && count($subset_panels_in_subset))
                    {
                    	echo "
                    		<h4>Panel Info</h4>
	                    	<table id='panel_info_table'>
	                    		<thead>
	                    			<tr>
	                    				<th>Panel</th>
	                    				<th>FR Img</th>
	                    				<th>BK Img</th>
	                    				<th>Vars FR?</th>
	                    				<th>Vars BK?</th>
	                    			</tr>
	                    		</thead>
	                    		<tbody>";
	                    		foreach($subset_panels_in_subset as $sub_panel_in_subset)
	                    		{
	                    			$vars_fr = ($sub_panel_in_subset->variables_not_required_front == 1) ? 'no': 'yes';
	                    			$vars_bk = ($sub_panel_in_subset->variables_not_required_back == 1) ? 'no': 'yes';

	                    			echo "
		                    			<tr id='subsetpanelidpanelinfo_{$sub_panel_in_subset->id}'>
		                    				<td>{$sub_panel_in_subset->panel_code}</td>
		                    				<td>{$sub_panel_in_subset->num_images_front}</td>
		                    				<td>{$sub_panel_in_subset->num_images_back}</td>
		                    				<td class='vars_not_req_front'>{$vars_fr}</td>
		                    				<td class='vars_not_req_back'>{$vars_bk}</td>
		                    			</tr>
	                    			";
	                    		}
	        			echo "
	                    		</tbody>
	                    	</table>
	                    ";

	                    echo "
                    		<h4>Variable Info</h4>
	                    	<table id='variable_info_table'>
	                    		<thead>
	                    			<tr>
	                    				<th>Panel</th>
	                    				<th>Name</th>
	                    				<th>Assigned Type</th>
	                    				<th>Source Type</th>
	                    			</tr>
	                    		</thead>
	                    		<tbody>";

        						$variableTypes = $varTypesTable->fetchAll();

	                    		foreach($subset_panels_in_subset as $sub_panel_in_subset)
	                    		{
	                    			$subsetVariablesNotSourced = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($sub_panel_in_subset->id);
	                    			$subsetVariablesSourced = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNotNull($sub_panel_in_subset->id);
	                    			if($subsetVariablesNotSourced && count($subsetVariablesNotSourced))
	                    			{
	                    				foreach($subsetVariablesNotSourced as $sub_var)
		                    			{
		                    				$var_type_selected = '';
		                    				foreach($variableTypes as $variableType)
	                                        {
	                                            if($sub_var->variable_type == $variableType['id']) {
	                                            	$var_type_selected = $variableType['name'];
	                                            	break;
	                                            }
	                                        }

		                    				echo "
				                    			<tr>
				                    				<td>{$sub_panel_in_subset->panel_code}</td>
				                    				<td>{$sub_var->name}</td>
				                    				<td>{$var_type_selected}</td>
				                    				<td>Not Sourced</td>
				                    			</tr>
			                    			";
		                    			}
	                    			}
	                    			else
	                    			{
	                    				echo "
				                    			<tr>
				                    				<td colspan='4'>No non source variables found on panel {$sub_panel_in_subset->panel_code}.</td>
				                    			</tr>
		                    			";
	                    			}

	                    			if($subsetVariablesSourced && count($subsetVariablesSourced))
	                    			{
										foreach($subsetVariablesSourced as $sub_var)
		                    			{
		                    				$var_type_selected = '';
		                    				foreach($variableTypes as $variableType)
	                                        {
	                                            if($sub_var->variable_type == $variableType['id']) {
	                                            	$var_type_selected = $variableType['name'];
	                                            	break;
	                                            }
	                                        }
	                                        $sourced_to_type = $sub_var->formatSourceFieldForUser();
	                                        if(!empty($sourced_to_type))
	                                        	$sourced_to_type = ' | ' . $sourced_to_type;
		                    				echo "
				                    			<tr>
				                    				<td>{$sub_panel_in_subset->panel_code}</td>
				                    				<td>{$sub_var->name}</td>
				                    				<td>{$var_type_selected}{$sourced_to_type}</td>
				                    				<td>Sourced</td>
				                    			</tr>
			                    			";
		                    			}
	                    			}
	                    			else
	                    			{
	                    				echo "
				                    			<tr>
				                    				<td colspan='4'>No source variables found on panel {$sub_panel_in_subset->panel_code}.</td>
				                    			</tr>
		                    			";
	                    			}
	                    		}
	        			echo "
	                    		</tbody>
	                    	</table>
	                    ";

	                    echo "<select id='panel_select'>";
	                    echo "<option value=''>Panel Filter</option>";
	                    foreach($subset_panels_in_subset as $sub_panel_in_subset)
                		{
                			echo "<option value='{$sub_panel_in_subset->id}'>{$sub_panel_in_subset->panel_code}</option>";
                		}
                		echo "</select>";
                		echo "<a href='javascript:;' id='submit_filters'>Submit Filters</a>";
                    }

                    if($vComponentId != null)
                    {
                        $componentDetails = $componentClass->fetchById($vComponentId);
                    }
                    else
                    {
                        $componentDetails = $componentClass->fetchById($exploded_string[0]);
                    }
					//$html_content .= "<h6>Component - ".$componentDetails["name"]." :: Subset - ".$subsetDetails["name"]."</h6>";
					if($vSubsetId != null)
                    {
                        $cards = $cardsClass->fetchBySubset($vSubsetId, TRUE);
                    }
                    else
                    {
                        $cards = $cardsClass->fetchBySubset($exploded_string[1], TRUE);
                    }


                    $html_content .= "
                    <table id='main_table'>
			            <thead>
			            	<th>Card</th>
			                <th>Panel</th>
			                <th>Not Sourced</th>
			                <th>Sourced</th>
			                <th>Images</th>
			                <th>PU Card BK</th>
			                <th>PU Card FR</th>
			                <th></th>
			            </thead>
			            <tbody id='main_table_tbody'>
		            ";

					foreach($cards as $card)
					{
						set_time_limit(60);
						$isPickup = FALSE;
						$isFrontPickup = FALSE;
						$cardPanels = $cardPanelClass->fetchByCardId($card->id);
						foreach($cardPanels as $cardPanel)
						{
							$card_classes = '';
							$card_classes .= " subsetpanelid_{$cardPanel->subset_panel_id}";
							$html_content .= "<tr class='{$card_classes}'>";
							$html_content .= "<td>{$card->topps_card_id}</td>";
							$subsetPanelDetail = $subsetPanelsClass->fetchById($cardPanel->subset_panel_id);
							$cardSubjects = $cardsSubjectsClass->fetchByCardPanelId($cardPanel->id);
							foreach($cardSubjects as $cardSubject)
							{
								if($cardSubject->pickup_card_back != "")
								{
									$isPickup = TRUE;
									$pickupValue = $cardSubject->pickup_card_back;
								}
								if($cardSubject->pickup_card_front != "")
								{
									$isFrontPickup = TRUE;
									$pickupFrontValue = $cardSubject->pickup_card_front;
								}
							}

							$html_content .= "<td>{$subsetPanelDetail['panel_code']}</td>";

							$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($cardPanel->subset_panel_id);
							$missing_count = $subsetVariablesClass->fetchMissingCountWithSourceNull($cardPanel->subset_panel_id, $cardPanel->id);

							$html_content .= "<td>";
							if($isPickup)
							{
								$html_content .= "<a rel=\"lightbox[22]\" href=\"requestHandler.php?inlineId=myOnPageContent&height=300&width=600&background=white&fetch=notsourced&subPanelID=".$cardPanel->subset_panel_id."&cardPanelID=".$cardPanel->id."\" title=\"Variables -- Not Sourced\">".count($subsetVariables)." (0 Missing<font color=\"#FF0000\"><sup>*</sup></font>)</a>";
							}
							else
							{
								$html_content .= "<a rel=\"lightbox[22]\" href=\"requestHandler.php?inlineId=myOnPageContent&height=300&width=600&background=white&fetch=notsourced&subPanelID=".$cardPanel->subset_panel_id."&cardPanelID=".$cardPanel->id."\" title=\"Variables -- Not Sourced\">".count($subsetVariables)." (".($missing_count==0?"$missing_count Missing":"<font color=\"#FF0000\">$missing_count Missing</font>").")</a>";
							}
							$html_content .= "</td>";

							$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNotNull($cardPanel->subset_panel_id);
							$missing_count = $subsetVariablesClass->fetchMissingCountWithSourceNotNull($cardPanel->subset_panel_id, $cardPanel->id);
							$html_content .= "<td><a rel=\"lightbox[22]\" href=\"requestHandler.php?inlineId=myOnPageContent&height=450&width=500&background=white&fetch=sourced&subPanelID=".$cardPanel->subset_panel_id."&cardPanelID=".$cardPanel->id."\" title=\"Variables -- Sourced\">".count($subsetVariables)." (".($missing_count==0?"$missing_count Missing":"<font color=\"#FF0000\">$missing_count Missing</font>").")</a></td>";
							$html_content .= "<td><a rel=\"lightbox[22]\" href=\"requestHandler.php?inlineId=myOnPageContent&height=700&width=800&background=white&fetch=images_card_panel&project_code={$project_o->code}&cardPanelID=".$cardPanel->id."\">Images</a></td>";

							$html_content .= "<td>";
							if($isPickup)
							{
								$html_content .= $pickupValue;
							}
							$html_content .= "</td>";

							$html_content .= "<td>";
							if($isFrontPickup)
							{
								$html_content .= $pickupFrontValue;
							}
							$html_content .= "</td>";

							$html_content .= "<td>";
							if($vProjectId != null)
							{
								$html_content .= "<a href=\"#\" onclick=\"return editCard('".$vProjectId."','".$card->id."','".$vSubsetId."','".$cardPanel->id."','".$card->topps_card_id."');\" target=\"_blank\">Edit</a>";
							}
							else
							{
								$html_content .= "<a href=\"#\" onclick=\"return editCard('".$_REQUEST["project"]."','".$card->id."','".$exploded_string[1]."','".$cardPanel->id."','".$card->topps_card_id."');\" target=\"_blank\">Edit</a>";
							}
							$html_content .= "</td>";
							$html_content .= "</tr>";
						}
					}

					$html_content .= "</tbody></table>";
					echo $html_content;
				}
			?>
		<!-- END MAIN CONTENT -->
		</div>
	<!-- END CONTENT -->
	</div>
	<script type="text/javascript">
		var object_array = new Array();
		if(document.all)
		{
			var array_of_ul = document.all.tags("ul");
		}
		else
		{
			var array_of_ul = document.getElementsByTagName('ul');
		}
		for(var i=0; i<array_of_ul.length; i++)
		{
			object_array[i] = new Site(array_of_ul[i].id);
			window.addEvent('domready', object_array[i].start);
		}

		function openPopup(url){
		    window.open(url,'Upload Text','scrollbars=yes, resizable=yes, width=1020, height=800');
		}
	</script>
	<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
	<script type="text/javascript">
		jQuery.noConflict();
		(function($) {
			$('#submit_filters').click(function() {
				var panel_filter_val = $('#panel_select').val();
				var tbody_to_filter = $('#main_table_tbody');

				var rows = tbody_to_filter.find('tr');
				rows.show();

				rows.each(function() {
					var that_row = $(this);

					if(panel_filter_val) {
						if(!that_row.hasClass('subsetpanelid_'+panel_filter_val)) {
							that_row.hide();
						}
					}
				});
			});

			$('.show_lightbox_dm_images').click(function() {
				window.open("../Dashboard/designMasterGallerySubset.php?subset_id=<?php if($subsetDetails) echo $subsetDetails->id; ?>",'Design Masters Subset','scrollbars=yes, resizable=yes, width=1020, height=900');
			});

			$('.vars_not_req_front').live('click', function(e) {
			    change_variables_required($(this), e, 'front');
			});

			$('.vars_not_req_back').live('click', function(e) {
			    change_variables_required($(this), e, 'back');
			});

			function change_variables_required(td_ele, e, side_disp) {
			    if (!e.shiftKey) return;

			    var subset_panel_id = td_ele.closest('tr').attr('id').split('_').pop();
			    var change_to = (td_ele.text().toLowerCase() == 'yes') ? 'no' : 'yes';
			    var change_to_bool = (change_to == 'yes') ? 0 : 1;

			    $.ajax({
			        type: "POST",
			        url: "../ObjectManagementTools/Save.php",
			        data: "type=change_variables_required&subset_panel_id="+subset_panel_id+"&change_to="+change_to_bool+"&side_disp="+side_disp,
			        dataType: "json",
			        success: function(r) {
			        	if(r !== true) {
			                alert('This panels variable required status could not be changed.');
			            } else {
			            	td_ele.empty();
			    			td_ele.append(change_to);
			            }
			        }
			    });
			}
		})(jQuery);
	</script>
	<?php include('../includes/footer.php'); ?>
	</body>
</html>