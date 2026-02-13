<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.DataRepository.php');
	require_once('../includes/class.Components.php');
	ini_set('auto_detect_line_endings', true);

	$projectsClass = new Projects();
	$dataRepositoryClass = new DataRepository();
	$componentsClass = new Components();
	$projects = $projectsClass->fetchActive();
	$project_array = array();
	foreach($projects as $project)
	{
		$project_array[$project->id] = $project->code." - ".$project->name;
	}
	asort($project_array);
	$selected_component = "";
	$selected_subset = "";
	if(!empty($_POST["component"]))
	{
		$selected_component = $_POST["component"];
		$selectSplit = explode("-",$selected_component);
		$_POST["subset"] = $selectSplit[1];
	}
	else
	if(!empty($_GET["component"]))	// Enable shortcut link to Distributor
	{
		$_POST["component"]=$_GET["component"];
		$selected_component = $_GET["component"];
		
		$compId = explode("-",$selected_component);
		
		$projectID_bycomp = $componentsClass->fetchById($compId[0]);
		$projectId = $projectID_bycomp->project_id;
		
		$_POST["project"]=$projectId;
		$_POST["type"]="";
		$_POST["subset"] = $compId[1];
		$_POST["btnSubmit"]="submit";
	}
	
	if(!empty($_POST["subset"]))
	{
		$selected_subset = $_POST["subset"];
		
		$subsetCardsVarData = array();
		$query= "SELECT cv.*,
						cards.topps_card_id
				FROM card_variables cv
				JOIN subset_variables sv ON sv.id = cv.subset_variable_id
				JOIN subset_panels sp ON sp.id = sv.subset_panel_id
				JOIN card_panels cp ON cp.id = cv.card_panel_id
				JOIN cards ON cards.id = cp.card_id
				WHERE sp.subset_id = {$selected_subset}
				AND sv.source_table = ''";
			
		$resultSet = mysql_query($query);
		if(mysql_num_rows($resultSet) > 0){
			while($row = mysql_fetch_assoc($resultSet)){
				$subsetCardsVarData[$row['topps_card_id']][$row['subset_variable_id']] = urlencode($row['variable_value']);
			}
		}
		$subsetCardDataJSON = json_encode($subsetCardsVarData);
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<script>    
			if(typeof window.history.pushState == 'function') {
				window.history.pushState({}, "Hide", "<?php echo URL_APPLICATION_BASE ?>DataRepository/dataRepositoryDistributor.php");
			}
		</script>
		<script type="text/javascript">
			var selected_component = "<?php echo $selected_component;?>";
			var selected_subset = "<?php echo $selected_subset;?>";
			var currentCardData = JSON.parse('<?php echo $subsetCardDataJSON;?>');
		</script>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<script type="text/javascript" src="../script/script.js?v=<?php echo strtotime('now'); ?>"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4-core-nc.js"></script>
		<script type="text/javascript" src="../script/mootools-1.2.4.4-more.js"></script>
		<script type="text/javascript" src="../script/alertBox.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/alertBox.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>

        <link rel="stylesheet" type="text/css" media="all" href="../css/data_repo.css?v=<?php echo strtotime('now'); ?>"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <script type="text/javascript" src="../script/view_data_repository_set.js?v=<?php echo strtotime('now'); ?>"></script>
        <link rel="stylesheet" type="text/css" href="../script/shadowbox/shadowbox.css">
        <script type="text/javascript" src="../script/shadowbox/shadowbox.js"></script>
        <script type="text/javascript">
            Shadowbox.init({skipSetup: true});
        </script>

		<title>Data Repository Distributor</title>
		<style>
			.var_type_highlight_vitals{background-color: #AAE0FF}
			.var_type_highlight_stats{background-color: #FFF69B}
			.var_type_highlight_text{background-color: #BEDA91}

			.drs_seperator{border-top: 2px solid #067ebd;}
			.search_icon {
				background-image: url(../../images/icons/search_16.png) !important;
				background-repeat:no-repeat;
				background-position: center center;
				vertical-align: -6px;
				height: 25px;
				width: 25px;
				display:inline-block;
				padding-left:5px;
				padding-right:5px
					
			}
			.replace_by_icon {
				background-image: url(../../images/gear16.png) !important;
				background-repeat:no-repeat;
				background-position: center center;
				vertical-align: -3px;
				height: 16px;
				width: 16px;
				display:inline-block;
				float:right;
			}
			
			#replace_by_options{
				background-color: white;
				-webkit-box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				-moz-box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				border: thin solid;
				max-height: 300px;
				position: absolute;
				right: 41px;
				max-width: 300px;
				top:120px;
				display:none;
			}
			
			#replace_by_options.popup {
				position: fixed;
				top: 116px;
				right:56px;
				z-index: 990;
			}

			.options_showing{display:block}
			.options_hidden{display:none}
			#replace_by_options table{margin:0 !important}
			#replace_by_options label{margin-left: 5px;}
			
			
			#repo_contents .ui-selecting { background: #FECA40; }
			#repo_contents .ui-selected { background: #F39814; color: white; }
			.ui-selectee{cursor:pointer;}
			
			#map_vars_container{
				background-color: white;
				-webkit-box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				-moz-box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				border: thin solid;
				height: 69px;
				position: fixed;
				right:350px;
				width: 340px;
				top: 116px;
				z-index: 990;
				display:none;
			}
			
			#map_selection_to_variable, #map_vars_container table{margin:0 !important}
			#map_selection_to_variable{width:150px !important}
			#map_vars_container table tr td{
			    background: none repeat scroll 0 0 #f39814;
				color: white;
			    text-align: center;
				vertical-align:top;
			}
			#replace_selected{vertical-align:-18px;}
			
			.card_data_row td:nth-child(4) > select > option{background-color:white;}
			.map_tool_button{
				margin-left:20px;
				vertical-align:1px !important;
			}
			
			#repo_contents > tbody > tr > th:first-child{ width:35px; }
			#repo_contents > tbody > tr > th:nth-child(2){ width:70px; }
			#repo_contents > tbody > tr > th:nth-child(3){ width:28px; text-align:center; }
			#repo_contents > tbody > tr > td:nth-child(3){ text-align:center; }
			#repo_contents > tbody > tr > th:nth-child(5){ width:24px; }
			#repo_contents > tbody > tr > th:nth-child(6){ width:43px; }
			#repo_contents > tbody > tr > th:last-child{ width:40px; }
			
			#user_alert_message{
				position: fixed;
				top: 10px;
				right:10px;
				z-index: 990;
				display:none;
				-webkit-box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				-moz-box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
				box-shadow: 5px 5px 10px -3px rgba(0,0,0,0.75);
			}
			#user_alert_message p{margin:10px 10px 0px 10px}
			#user_alert_message ul{list-style:initial; margin: 0px 10px 10px 21px}
			#alert_has_data, #alert_dupe_map{display:none}
			.var_has_data{background-color: #FF9C70}
			.var_dupe_mapped{border-color: #ff4444; border-width: 2px;}
			.var_dupe_mapped.var_has_data{background-color: #FFE2D6}

			.custom_icon_button{
				height: 16px;
				width: 24px;
				cursor: pointer;
				float: right;				
				margin: 2px;
				padding: 4px 0 !important; 
				position: relative;
				box-sizing: content-box;
			}			
			.custom_icon_button span.ui-icon{left: 4px;}
			
			#clear_var_map{
				margin-top:1px !important;
				margin-right:3px;
			}
			
			#smart_map_container table{height:50px; margin-bottom:10px}
			#smart_map_container select, #smart_map_container input{display:inline !important;margin:0}
			#smart_lines_reposet{width:35px}
			#smart_search_method{width:100px}
			#smart_map_submit{vertical-align: 1px;}
			#smart_map_container .footnote{font-size:11px;color:#666}
			.fixed-dialog{position: fixed !important;}
			
			#smart_lines_reposet_label, #smart_lines_groupby_reposet_label{
				margin-left:0px;
				color:#666;
			}
			
			.line_map span.ui-icon{
				display:inline-block;
				vertical-align:-3px;
			}
				
			#smart_lines_table{width:380px; text-align:center;}
			#smart_add_line{float:left;}
			#smart_lines_map_submit{float:right;}
			#smart_add_line, #smart_lines_map_submit{margin:5px;}
			#smart_lines_groupby_reposet{vertical-align:-2px; margin-top:10px !important}
			.line_index{font-weight:bold;}
			.smart_line_var_select{width:160px}
			#smart_lines_table .smart_line_var_select{width:195px}
			#smart_reposet{width:100px;}
			#smart_reposet{margin-bottom:5px !important}
			#smart_map_container table{text-align:center;}
			#smart_var_select{
				margin-top:10px !important;
				margin-bottom:10px !important;
				margin-right:5px !important;
			}
			.ui-dialog{overflow-y:auto !important;}
			
			#smart_map_container table tr:first-child td:first-child{width:150px;}
			#smart_map_container label{margin-left:0px;}

			.prev_parsed{background-color:#ffd5ab;}
			.replaced{background-color:#cdcdcd;}
			
		</style>
	</head>
	<body onload="fetchDataCardVariable('component');">
		<div id="user_alert_message" class="ui-state-error ui-corner-all" >
			<!--<span class="ui-icon ui-icon-close close_alert" style="float: right; margin-right: .3em;"></span>-->
			<p>
				<span class="ui-icon ui-icon-alert" style="float: left; margin-right: .3em;"></span>
				<strong>Alert:</strong>
			</p>
			<ul>
				<li id='alert_has_data'><span>There are selected variables that already contain data. Some data may need to be replaced.</span></li>
				<li id='alert_dupe_map'><span>There is a card with the same variable mapped to two different entries.</span></li>
			</ul>
		</div>
		<div id='map_vars_container'>
			<table>
				<tbody>
					<tr>
						<td>
							<label>Map Selected Data To: </label>
							<select id='map_selection_to_variable'>
								<option value="">Select Variable</option>
								<?php
									$mapVarSelectMenu = '';
									$subsetVariables = $dataRepositoryClass->getNonSourcedSubsetVariables($selected_subset);
									foreach($subsetVariables as $var){
										$label = 'Panel '.$var['panel_code'].' :: '.$var['name'];
										$mapVarSelectMenu .= '<option class="" value="'.$label.'">'.$label.'</option>';
									}
									echo $mapVarSelectMenu;
								?>
							</select>
							<button id='clear_var_map' class='custom_icon_button'></button>
						</td>
						<td>
							<label>Replace</label><input type="checkbox" id="replace_selected"/>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<div id="contatiner">
			<?php include('../includes/header.php'); ?>
			<?php include('../includes/menu.php');?>
			<div id="content">
				<form name="frmDataRepositoryDistributor" method="post" action="" class="basic_filter">
					<label>Project</label>
					<select name="project" id="project" onchange="fetchDataCardVariable('component');">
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
					<label>Subset</label>
					<div id="component_div">
						<select name="component" id="component">
							<option value="">Select Component</option>
						</select>
					</div>
					<label>Type</label>
					<select name="type" id="type">
						<option value="">Select Type</option>
						<?php
							$temp_class = new DataRepository();
							$variableTypes = $temp_class->fetchVariableTypes();
							foreach($variableTypes as $variableType)
							{
								echo "<option value=\"".$variableType->id."\"";
								if(isset($_POST) && !empty($_POST['type']) && $_POST["type"]==$variableType->id)
								{
									echo " selected";
								}
								echo ">".$variableType->name."</option>";
							}
						?>
					</select>

					<input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Show Status" name="btnSubmit" id="btnSubmit" class="button2" onclick="return validateFrmVariableRepositoryDistributor();"/>
					<input type="checkbox" name="showAll" <?php if(isset($_POST["showAll"]) && $_POST["showAll"] =='on' ) echo 'checked' ?>>Show Hidden and Replaced<br><br>
				</form>

				<?php
					if(!empty($_POST["btnUpdate"]))
					{
						$result = $dataRepositoryClass->distributeData($_POST);
						echo "<br><br><br>".$result;
					}
				?>

                <?php
                    if(!empty($_POST["btnSubmit"]))
                    {
						
                        echo "<form name=\"variableTextForm\" method=\"post\" action=\"\" class=\"basic_filter\">";
                            $result = $dataRepositoryClass->fetchDataForDistribution($_POST);
                            echo $result;
                        echo "</form>";
						
                    }
                ?>
			</div>
		</div>
		<?php include('../includes/footer.php'); ?>
	</body>
    <!--<script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>-->
	<script type="text/javascript" src="//ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>
	<link rel="stylesheet" href="//ajax.googleapis.com/ajax/libs/jqueryui/1.11.2/themes/smoothness/jquery-ui.min.css" />
	<script type="text/javascript" src="//ajax.googleapis.com/ajax/libs/jqueryui/1.11.2/jquery-ui.min.js"></script>
    <script type="text/javascript">
        $.noConflict();
        jQuery(document).ready(function($)
        {
            function hide_all_selector(that_all_check, child_checkers)
            {
                if(that_all_check.is(':checked'))
                {
                    child_checkers.attr('checked', 'checked');
                }
                else
                {
                    child_checkers.attr('checked', false);
                }
            }
			
            $('#hide_all_check').change(function()
            {
                hide_all_selector($(this), $('.hide_chk_row'));
            });
			/*
            $('#replaced_all_check').change(function()
            {
                hide_all_selector($(this), $('.replaced_chk_row'));
            });
			*/
            $('.hide_chk_row').change(function()
            {
                if(!$(this).is(':checked'))
                {
                    $('#hide_all_check').attr('checked', false);
                }
            });
			/*
            $('.replaced_chk_row').change(function()
            {
                if(!$(this).is(':checked'))
                {
                    $('#replaced_all_check').attr('checked', false);
                }
            });
			*/
			
			
			/*********************************************************************************************/

			
			
			function add_drs_seperator(){
				var prevSetId = '';
				$('.card_data_row').each(function(e){
					$(this).removeClass('drs_seperator');
					
					if($(this).css('display') != 'none'){
						var setId = $(this).find('.popup_dr_set').html();
						if(setId != prevSetId && prevSetId != ''){
							$(this).addClass('drs_seperator');
						}
						prevSetId = setId;
					}
				});
			}
			add_drs_seperator();
			

			
			$('#replaced_all_check').click(function(e){
				var replaceAllCheck = $(this)
				$('.card_data_row').each(function(e){
					if($(this).css('display') != 'none'){
						var replaceRowCheck = $(this).find('.replaced_chk_row');
						replaceRowCheck.prop("checked", replaceAllCheck.prop("checked"));
					}
				});
			});

			$('#replace_selected').click(function(e){
				var selectedVars = $("td.ui-selected");
				var state = $(this).prop("checked")
				if(selectedVars.length > 0){
					selectedVars.each(function(e){
						var row = $(this).parent();
						row.find('.replaced_chk_row').prop("checked", state);
					});
				}
				
			});
			
			
			$('#tc_id_filter').bind('keyup', function(e){
				
				$('.tc_id_label').parent().show();
				
				var filter_input = $(this).val().trim();
				var rows = $('.tc_id_label').not(':contains(\"'+filter_input+'\")').parent();
								
				if(filter_input ==''){
					rows.show();
				}else{
					rows.hide();					
				}

				add_drs_seperator();
			});
			
			$(window).bind('keydown', function(event) {
				//console.log(escape(String.fromCharCode(event.which).toLowerCase()));
				if (event.ctrlKey || event.metaKey) {
					switch (escape(String.fromCharCode(event.which).toLowerCase())) {
					case 'f':
						event.preventDefault();
						$('html, body').animate({
							scrollTop: $("#tc_id_filter").offset().top - 10
						}, 300);
						$('#tc_id_filter').focus();
						
						break;
					case '%27'://Right Arrow
						event.preventDefault();
						$('#replace_by_options').show().addClass('popup');
						closeOnEnter = true;
						$('#replace_by_set').focus();
						
						break;
					case '%20'://Space Bar
						event.preventDefault();
						if($("#smart_map_container").dialog("isOpen")){
							$("#smart_map_container").dialog("close");
						}else{
							$("#smart_map_container").dialog("open");
						}
						break;						
					}
				}
			});
			
			$('.replace_by_icon, #replace_by_options').mouseenter(function(e){
				if($(this).hasClass('replace_by_icon')){
					$('#replace_by_options').removeClass('popup');
				}
				$('#replace_by_options').show();
			}).mouseleave(function(e){
				//console.log(e.relatedTarget);
				$('#replace_by_options').hide();
			});
			
			
			
			$(window).keydown(function(event){
				if(event.keyCode == 13) {	// enter key
				  event.preventDefault();
				  return false;
				}
				if(event.keyCode == 27) {	//esc key press
					if($('#replace_by_options').hasClass('popup')){
						$('#replace_by_options').removeClass('popup').hide();//.removeClass('options_showing');
						$('#replace_by_options').find('input').blur();
					}
				}
			});


			
			
			$('#replace_by_set, #replace_by_value_contains').keyup(function(e){
				if(e.keyCode == 13){	// enter key
					$(this).trigger("enterKey");
				}
			});
			var closeOnEnter = false;
			$('#replace_by_set').bind("enterKey",function(e){
			   var input = $(this).val().trim();
			   var idsToReplace = input.replace(' ','').replace(/\./g,',').split(',');

				$('.replaced_chk_row').each(function(e){
					var row = $(this).parent().parent();
					
					//if(row.css('display') != 'none'){
					if(row.is(':visible')){
						var drsId = row.find('.popup_dr_set').html().trim();
						console.log(drsId);
						if(input == ''){
							$(this).prop('checked',false);
						}else
						if($.inArray(drsId, idsToReplace) != -1){
							$(this).prop('checked',true);
						}
						
						if(closeOnEnter){
							$('#replace_by_options').hide();
							closeOnEnter = false;
						}
					}
				});
			});
			
			
			$('#replace_by_value_contains').bind("enterKey",function(e){
				var input = $(this).val().trim();
				$('.replaced_chk_row').each(function(e){
					var row = $(this).parent().parent();
				
					//if(row.css('display') != 'none'){
					if(row.is(':visible')){
						var variableValue = getVariableValue(row.find(':nth-child(4)'));
						if(input == ''){
							$(this).prop('checked',false);
						}

						var re = new RegExp(input,"i");
						if(re.test(variableValue)){
							$(this).prop('checked','checked');
						}
						
						if(closeOnEnter){
							$('#replace_by_options').hide();
							closeOnEnter = false;
						}
					}
				});
			});
			
			
			var getVariableValue = function(el) {
				var nodes = $(el).find(":not(iframe)").addBack().contents().filter(function() {
					var par_el = this.parentElement;
					if(this.nodeType == 3)
						return this.nodeValue;
				});
				return nodes[0].nodeValue;
			};
			
			
			 $(function() {
			 
				var prev = -1;
				$( "#repo_contents" ).selectable({
					cancel: 'tr > td:not(:first-child), tr:first-child, tr:last-child',
					filter: '.tc_id_label',
					selecting: function(e, td) { // on select
						
						var curr = $(td.selecting.tagName, e.target).index(td.selecting); // get selecting item index
						
						if(e.shiftKey && prev > -1) { // if shift key was pressed and there is previous - select them all
							$(td.selecting.tagName, e.target).slice(Math.min(prev, curr), 1 + Math.max(prev, curr)).filter('.tc_id_label').addClass('ui-selected');
							//prev = -1; // and reset prev
						} else {
							prev = curr; // othervise just save prev
						}
					},
					start: function() {
						$('#map_selection_to_variable').children('option:first').prop('selected',true);
					},
					stop: function() {

						var selectedVars = $("td.ui-selected");
						
						if(selectedVars.length > 0){
							$('#map_vars_container').show();
						}else{
							$('#map_vars_container').hide();
							$('#map_selection_to_variable').children('option:first').prop('selected',true);
						}
					}
				});
				
				$(document).mouseup(function(event){
					var target = $(event.target);
					var clickAllowed = (target.hasClass('ui-selectable-helper')	
									|| target.parents('#map_vars_container').length > 0
									|| target.attr('id') == 'mark_replace_during_map');

					if(!clickAllowed
					&& $('#map_vars_container').is(":visible")){
						$('.ui-selected').removeClass('ui-selected');
						$('#map_vars_container').hide();
						$('#map_selection_to_variable').children('option:first').prop('selected',true);
						$('#replace_selected').prop('checked',false);
					}
				});
				
				$(window).bind('mousewheel DOMMouseScroll', function(event){
					if(event.shiftKey) return false;
				});

			});
			
			
			//var variableSelect = $('.card_data_row:first').find(':nth-child(4)').children('select').children('option').clone();
			//variableSelect.each(function(e){
			//	$(this).prop('value', $(this).html());
			//});
			//$('#map_selection_to_variable').append(variableSelect);
			
			$('#map_selection_to_variable').change(function(e){
				
				var mapToVariable = $('#map_selection_to_variable').val();
				var selectedVars = $("td.ui-selected");
				if(selectedVars.length > 0){
					
					selectedVars.each(function(e){
						
						var row = $(this).parent();
						var var_options = row.find(':nth-child(4)').children('select').children('option');
						
						var_options.each(function(){
							if(mapToVariable == ''
							&& $(this).val() == ''){
								$(this).prop('selected',true).trigger('change');
							}else						
							if($(this).html() == mapToVariable){
								$(this).prop('selected',true).trigger('change');
							}
						});
					
					});
				}
			});
			
			$('#clear_var_map').button({
				icons: { primary: 'ui-icon-cancel' }
			}).click(function(e) {
				e.preventDefault();
				$('#map_selection_to_variable').children(':first-child').prop('selected',true);
				$('#map_selection_to_variable').trigger('change');
			});		
			
			
			function showNotificationMessage(){
				
				$('#alert_has_data, #alert_dupe_map').hide();
				var alert_has_data = false;
				var alert_dupe_map = false;
				
				if($('.var_has_data').length > 0) alert_has_data = true;
				if($('.var_dupe_mapped').length > 0) alert_dupe_map = true;

				if(alert_has_data || alert_dupe_map){
					$('#user_alert_message').show();
					$('#alert_has_data').toggle(alert_has_data);
					$('#alert_dupe_map').toggle(alert_dupe_map);
				}else{
					$('#user_alert_message').hide();
				}
			}
			
			
			/*************************************
				
				Variable Select Change
			
			**************************************/
			
			$('.card_data_row').find(':nth-child(4)').children('select').change(function(e){
				var option = $(this).children(':selected');
				var optionValue = $(this).val();
				var optionName = option.html();
				var row = $(this).parent().parent();
				var replaceChecked = row.find('.replaced_chk_row');
				var tcId = row.find('.tc_id_label').html();
				
				var currentData = '';
				if(currentCardData.hasOwnProperty(tcId)
				&& currentCardData[tcId].hasOwnProperty(optionValue)){
					currentData = currentCardData[tcId][optionValue];
				}
				
				$(this).removeClass();
				replaceChecked.parent().removeClass();
				
				if(optionValue != ''){
					if(option.hasClass('var_from_anno_correction')){
						replaceChecked.prop('checked',true);
					}else
					if(mark_replace_during_map_status){
						replaceChecked.prop('checked',true);
					}
					
					//checkForDupeMap(row);
					
					if(currentData == ''
					|| currentData == null){
						if(/Vitals?/i.test(optionName)){
							$(this).addClass('var_type_highlight_vitals');
						}else
						if(/Stats/i.test(optionName)){
							$(this).addClass('var_type_highlight_stats');
						}else{
							$(this).addClass('var_type_highlight_text');
						}
					}else{
						$(this).addClass('var_has_data');
						replaceChecked.parent().addClass('var_has_data');
					}
				}else{
					replaceChecked.prop('checked',false);
				}

				var otherCardEntryRows = $('.tc_id_label:contains("'+tcId+'")').parent().not(row);
				otherCardEntryRows.each(function(){
					checkForDupeMap($(this));
				});
				showNotificationMessage();
			});
			
			function checkForDupeMap(row){
					var tcId = row.find('.tc_id_label').html();
					var rowSelect = row.find(':nth-child(4)').children('select');
					var optionValue = rowSelect.val();
					var otherCardEntryRows = $('.tc_id_label:contains("'+tcId+'")').parent().not(row);
					var dupeFound = false;
					
					otherCardEntryRows.each(function(){
						if(dupeFound == false){
							var rowValue = $(this).find(':nth-child(4)').children('select').val();
							if(rowValue != ''
							&& rowValue == optionValue) dupeFound = true;
						}
					});
					if(dupeFound){
						rowSelect.addClass('var_dupe_mapped');
					}else{
						rowSelect.removeClass('var_dupe_mapped');
					}
			}
			
			
			
			$('#set_anno_entries').button({
				icons: { primary: 'ui-icon-arrowthickstop-1-s' }
			}).click(function(e) {
				e.preventDefault();

				var icon = $(this).children('span.ui-button-icon-primary');
				icon.toggleClass('ui-icon-arrowthickstop-1-s ui-icon-cancel');

				$('.var_from_anno_correction').filter(':visible').each(function(){
					$(this).prop('selected', icon.hasClass('ui-icon-cancel')).trigger('change');
				});
			});
			
			var mark_replace_during_map_status = false;
			$('#mark_replace_during_map').button({
				icons: { primary: 'ui-icon-circle-close' }
			}).click(function(e) {
				e.preventDefault();
				var iconP = $(this).children('span.ui-button-icon-primary');
				//var iconS = $(this).children('span.ui-button-icon-secondary');
				iconP.toggleClass('ui-icon-circle-check ui-icon-circle-close');
				//iconS.toggleClass('ui-icon-unlocked ui-icon-locked');
				mark_replace_during_map_status = !mark_replace_during_map_status;
			});
			
			
			$(function() {
				$("#smart_map_container").dialog({
					autoOpen: false,
					show: {
							effect: "fade",
							duration: 150
					},
					hide: {
							effect: "fade",
							duration: 150
					},
					resizable: false,
					maxHeight:651,
					width: 550,
					closeOnEscape: true,
					dialogClass:'fixed-dialog',
				});
				
				$('#smart_map_open').button({
					icons: { primary: 'ui-icon-star' }
				}).click(function(e) {
					e.preventDefault();
					$("#smart_map_container").dialog( "open" );
				});
				
				$('#smart_map_submit').button({
					icons: { secondary: 'ui-icon-arrowthick-1-e' }
				}).click(function(e) {
					e.preventDefault();
					var reposet = $('#smart_reposet').val().trim();
					var searchMethod = $('#smart_search_method').val().trim();
					var search = $('#smart_search').val().trim();
					var mapToVar = $('#smart_var_select').val().trim();
					
					if(search == ''){
						alert('Search field cannot be left empty');
						$('#smart_search').focus();
						return false;
					}
					//console.log(reposet);
					//console.log(searchMethod);
					//console.log(search);
					//console.log(mapToVar);
					
					var cardRows = $('.card_data_row').filter(':visible');
					if(reposet != ''){
						cardRows = cardRows.filter(function(index,ele){
							currDrs = $(this).children(':last-child').children('.popup_dr_set').html().trim();
							if(currDrs == reposet) return true;
						});
					}

					if(cardRows.length > 0){
						cardRows.each(function(){
							
							var variableValue = getVariableValue($(this).find(':nth-child(4)'));
							var variableValue = variableValue.trim();
							var var_options = $(this).find(':nth-child(4)').children('select').children('option');
							var testResult = false;
							
							switch(searchMethod) {
								case 'contains':
									var re = new RegExp(search,"i");
									if(re.test(variableValue)) testResult = true;
									break;
								case 'starts_with':
									var re = new RegExp('^'+search,"i");
									if(re.test(variableValue)) testResult = true;
									break;
								case 'ends_with':
									var re = new RegExp(search+'$',"i");
									if(re.test(variableValue)) testResult = true;
									break;
								case 'less_than':
									if(variableValue.length < parseInt(search)) testResult = true;
									break;
								case 'greater_than':
									if(variableValue.length > parseInt(search)) testResult = true;
									break;
							}
							
							if(testResult){
								var_options.filter(function(){
									if(mapToVar == '' && $(this).val() == '') return true;
									if($(this).html().trim() == mapToVar) return true;
								}).prop('selected', true).trigger('change');
							}
						});
					}
				});
			});
			
			var mapVarSelectMenu = '<?php echo $mapVarSelectMenu;?>';
			$(function() {
				
				initSmartLines();
				
				$('#smart_add_line').button({
					icons: { primary: 'ui-icon-plusthick' }
				}).click(function(e) {
					$('#smart_lines_table tr:last').before(smartLineHtml());
					$('.remove_smart_line').button({icons: { primary: 'ui-icon-minusthick' }});
					initSmartLines();
				});

				
				$('#smart_lines_map_submit').button({
					icons: { secondary: 'ui-icon-arrowthick-1-e' }
				}).click(function(e) {
					e.preventDefault();
					var reposet = $('#smart_lines_reposet').val().trim();
					var linesMap = $('.line_map');
					var groupRepoSets = $('#smart_lines_groupby_reposet').prop('checked');
					console.log(groupRepoSets);
					var cardRows = $('.card_data_row').filter(':visible').filter(function(){
						if($(this).children(':nth-child(3)').hasClass('var_type_highlight_text')) return true; 
					});
					if(reposet != ''){
						cardRows = cardRows.filter(function(index,ele){
							currDrs = $(this).children(':last-child').children('.popup_dr_set').html().trim();
							if(currDrs == reposet) return true;
						});
					}
					
					var cardGroups = [];
					var repoGroups = [];
					cardRows.each(function(index){
						var tcId = 'tcid_' + $(this).find('.tc_id_label').html().trim();
						var repoSet = 'drs_' + $(this).find('.popup_dr_set').html().trim();
						
						if(groupRepoSets){
							if(!repoGroups.hasOwnProperty(repoSet)) repoGroups[repoSet] = [];
							if(!repoGroups[repoSet].hasOwnProperty(tcId)) repoGroups[repoSet][tcId] = [];
							repoGroups[repoSet][tcId][repoGroups[repoSet][tcId].length] = $(this);
						}else{
							if(!cardGroups.hasOwnProperty(tcId)) cardGroups[tcId] = [];
							cardGroups[tcId][cardGroups[tcId].length] = $(this);
						}
					});
					
					if(groupRepoSets){
						for (var repoSet in repoGroups) {
							if (repoGroups.hasOwnProperty(repoSet)) {
								var cardGroups = repoGroups[repoSet];
								iterateCardGroups(cardGroups,linesMap);
							}
						}
					}else{
						iterateCardGroups(cardGroups,linesMap);
					}
				});
				
				function iterateCardGroups(cardGroups, linesMap){
					for (var tc_key in cardGroups) {
						if (cardGroups.hasOwnProperty(tc_key)) {
							var rows = cardGroups[tc_key];

							for(index = 0; index < rows.length ; ++index){
								
								var rowSelect = rows[index].find(':nth-child(4)').children('select');
								var smartLine = $(linesMap[index]);
								var mapToVar = smartLine.find('.smart_line_var_select').val();
								rowSelect.children().filter(function(){
									if(mapToVar == '' && $(this).val() == '') return true;
									if($(this).html().trim() == mapToVar) return true;
								}).prop('selected',true).trigger('change');
							
							}
					   }
					}
				}

				function initSmartLines(){
					reIndexSmartLines();
					$('.remove_smart_line').button({
						icons: { primary: 'ui-icon-minusthick' }
					}).click(function(e) {
						$(this).parent().parent().slideUp(200,function(){
							$(this).remove();
							reIndexSmartLines();
						});
					});
				}
				
				function reIndexSmartLines(){
					$('.line_index').hide(150).animate({ color: "#23B5FF" }, 100);
					$('.line_map').each(function(index){ 
						$(this).find('.line_index').html(index+1);
					});
					$('.line_index').show(200).animate({ color: "#666" }, 500);
				}
				
				function smartLineHtml(){
					var lineHtml ='';
					lineHtml+= "<tr class='line_map'>";
						lineHtml+= "<td>Line <span class='line_index'>0</span> <span class='ui-icon ui-icon-arrowthick-1-e'></span></td>";
						lineHtml+= "<td>";
							lineHtml+= "<select class='smart_line_var_select'>";
								lineHtml+= "<option value=''>Select Variable</option>";
								lineHtml+= mapVarSelectMenu;
							lineHtml+= "</select>";
						lineHtml+= "</td>";
						lineHtml+= "<td><button class='custom_icon_button remove_smart_line'></button></td>";
					lineHtml+= "</tr>";
					return lineHtml;
				}

		
			});
		
		});
    </script>
	<div id="smart_map_container" title='Smart Map'>
		<h4>Map Via Search</h4>
		<table>
			<tbody>
				<tr>
					<td><label for='smart_reposet'>If upload set is</label><input type='text' id='smart_reposet'/></td>
					<td><label for='smart_search_method'>and data </label>
						<select id ='smart_search_method'>
							<option value='contains'>CONTAINS</option>
							<option value='starts_with'>STARTS WITH</option>
							<option value='ends_with'>ENDS WITH</option>
							<option value='less_than'>LENGTH &lt;</option>
							<option value='greater_than'>LENGTH &gt;</option>
						</select>
					</td>
					<td><input id='smart_search' type='text'/></td>
				</tr>
				<tr>
					<td colspan="3">
						<label for='smart_var_select'>map data to: </label>
						<select id='smart_var_select'>
							<option value="">Select Variable</option>
							<?php echo $mapVarSelectMenu;?>
						</select>
						<button id='smart_map_submit' >Go</button>
					</td>
				</tr>
			</tbody>
		</table>
		<p>
			<span class='footnote'><i>*Leave "Upload Set" blank to include all uploaded data in the search.</i></span>
		</p>
		<br>
		<h4>Map Text Lines</h4>
		<label id='smart_lines_reposet_label' for='smart_lines_reposet'>For all the cards in upload set: </label><input type='text' id='smart_lines_reposet'/><br>
		<label id='smart_lines_groupby_reposet_label' for='smart_lines__groupby_reposet'> Group card data by upload set? </label><input type='checkbox' id='smart_lines_groupby_reposet'/>
		<table id='smart_lines_table'>
			<tbody>
				<tr class='line_map'>
					<td>Line <span class='line_index'>1</span> <span class='ui-icon ui-icon-arrowthick-1-e'></span></td>
					<td>
						<select class='smart_line_var_select'>
							<option value="">Select Variable</option>
							<?php echo $mapVarSelectMenu;?>
						</select>
					</td>
					<td>
						<button class='custom_icon_button remove_smart_line'></button>
					</td>
				</tr>
				<tr class='line_map' >
					<td>Line <span class='line_index'>2</span> <span class='ui-icon ui-icon-arrowthick-1-e'></span></td>
					<td>
						<select class='smart_line_var_select'>
							<option value="">Select Variable</option>
							<?php echo $mapVarSelectMenu;?>
						</select>
					</td>
					<td>
						<button class='custom_icon_button remove_smart_line'></button>
					</td>
				</tr>
				<tr>
					<td colspan='100'>
						<button id='smart_add_line'>Add Line</button>
						<button id='smart_lines_map_submit'>Go</button>
					</td>
				</tr>
			</tbody>
		</table>
		<p>
			<span class='footnote'><i>*Leave "Upload Set" blank to include all uploaded data in the search.</i></span><br>
			<span class='footnote'><i>*Only "Text" data can be mapped.</i></span>
		</p>
	</div>
</html>