<?php
    require_once('../login/loginChecker.php');
	require_once('../includes/class.CardVariables.php');
	require_once('../includes/class.Components.php');
	
	$cardVariablesClass = new CardVariables();
	$subsetVariablesClass = new SubsetVariables();
	$cardPanelsClass = new CardPanels();
	$cardsClass = new Cards();
	$subsetPanelsClass = new SubsetPanels();
	$projectsClass = new Projects();
	$subsetsClass = new Subsets();
	$componentsClass = new Components();
	$update_result = "";
	
	if(!empty($_REQUEST["save"]))
	{
		foreach ($_REQUEST['cardVariables'] as $id => $value)
		{
			$parsedValue = '';
			$cardVariable = $cardVariablesClass->fetchById($id);
			
			if (!$cardVariable)
			{
				throw new Exception("Card Variable not found with ID: " . $id);	
			}
			
			$subsetVariable = $cardVariable->getSubsetVariable();
			
			if (!$subsetVariable)
			{
				throw new Exception("Subset Variable not found with ID: " . $cardVariable->subset_variable_id);	
			}
			
			//if the value is an array, string together as csv
			if (is_array($value))
			{
				foreach ($value as $row)
				{
					$parsedValue .= array2csv($row);
				}
			}
			else
			{
				$parsedValue = $value;
			}
			
			//if the var requires csv data, then validate it before update
			if ($subsetVariable->is_csv)
			{
				//TODO
			}
			
			$cardVariable->variable_value = $parsedValue;
			$cardVariable->save();
		}
		
		if(isset($_REQUEST['imageVariables']))
		{
        	foreach($_REQUEST['imageVariables'] as $imgKey => $imgVal)
			{
            	if(isset($_REQUEST['needsRetouching'][$imgKey]))
                	$needsRetouching = 1;
	            else 
	                $needsRetouching = 0;
	                
	            if(isset($_REQUEST['needsRecropping'][$imgKey]))
	                $needsRecropping = 1;
	            else 
	                $needsRecropping = 0;
	                
	            mysql_query("UPDATE card_images SET needs_retouching='$needsRetouching', needs_recropping='$needsRecropping'  WHERE id='$imgKey'");
        	}
			$update_result = "<font color=\"#FF0000\"><strong>Variable(s) values updated successfully</strong></font>";
    	} 
	}
	
	
	
	if (isset($_REQUEST['subsetId']))
	{
		$subsetId = $_REQUEST['subsetId'];
	}
	else
	{
		throw new Exception('Missing parameter: subsetId');
	}
	
	
	
	
	if (isset($_REQUEST['projectId']))
	{
		$projectId = $_REQUEST['projectId'];
	}
	else
	{
		if(isset($subsetId))
		{
		$project_id_temp = $subsetsClass->fetchById($subsetId);
		$component_id_temp = $project_id_temp->component_id;
		$projectID_bycomp = $componentsClass->fetchById($component_id_temp);
		$projectId = $projectID_bycomp->project_id;
		}
	}
	
	
	
	
	if (isset($_REQUEST['cardId']))
	{
		$cardId = $_REQUEST['cardId'];
	}
	else
	{
		if(isset($subsetId))
		{
		//$cards = $cardsClass->fetchBySubset($subsetId, TRUE);
		$cards = $cardsClass->fetchBySubset($subsetId, FALSE);
		$cardId = $cards[0]->id;
		}
		else
		{
			throw new Exception('Missing parameter: cardId | Invalid parameter: subsetId');  
		}
	}

	
	
	
	if(isset($_REQUEST["subsetPanelId"]))
	{
		$subsetPanelID = $_REQUEST["subsetPanelId"];
	}
	else
	{
		$card_panel_temp = $cardPanelsClass->fetchByCardId($cardId);
		$subsetPanelID = $card_panel_temp->current()->subset_panel_id;
	}
	
	
	
	
	if (isset($_REQUEST['panelId']))
	{
		$cardPanelID = $_REQUEST['panelId'];
	}
	else
	{
		if(isset($subsetPanelID))
		{
			$panel_temp = $cardPanelsClass->fetchByCardIdAndSubPanelId($cardId, $subsetPanelID);
			$cardPanelID = $panel_temp->id;
		}
		else
		{
			throw new Exception('Missing parameter: panelId');
		}
	}

	
	
	

	if (isset($_REQUEST['topps_card_id']))
	{
		$topps_card_id = $_REQUEST['topps_card_id'];
	}
	else
	{
		if($cardId)
		{
			$card = $cardsClass->fetchById($cardId);
			$topps_card_id = $card->topps_card_id;
		}
		else
		{
			throw new Exception('Missing parameter: topps_card_id');
		}
	}
	
	
	
	$subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subsetId, 'panel_code');
	$cards = $cardsClass->fetchBySubset($subsetId, TRUE);
	//$cardPanelDetails = $cardPanelsClass->fetchById($cardPanelID);
	$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($subsetPanelID);
	$projectDetails = $projectsClass->fetchById($projectId);
	$subsetDetails = $subsetsClass->fetchById($subsetId);
	
    $cardImageRes = mysql_query("   SELECT 
                                        *
                                    FROM 
                                        card_images
                                    WHERE 
                                        card_images.card_panel_id='$cardPanelID'");
	function array2csv(Array $values)
	{
		$row = '';
		foreach ($values as $value)
		{
			$row .= getCsvValue($value) . ',';
		}
		//truncate trailing comma and return
		return substr($row, 0, -1) . "\n";
	}
	function getCsvValue($value)
	{
		if (strpos($value, ',') === false && strpos($value, '"') === false && strpos($value, "\n") === false)
		{
			return $value;
		}
		else
		{
			return '"' . str_replace('"', '""', $value) . '"';
		}
	}
	
$javascriptFunction_initCSVInputs = "function initCSVInputs(){ \n";
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Update Card Variables</title>
		<link rel='stylesheet' href='../css/styles.css' type='text/css' media='all' />
		<link rel='stylesheet' href='../css/login.css' type='text/css' media='all' />
		<link rel='stylesheet' href='../css/form.css' type='text/css' media='all' />
		<script>
			String.prototype.trim = function() {
				return this.replace(/^\s+|\s+$/g,"");
			}
			
			function trim (str, charlist) 
			{
			    str += '';
			    
			    if (!charlist) {
			         whitespace = " \n\r\t\f\x0b\xa0\u2000\u2001\u2002\u2003\u2004\u2005\u2006\u2007\u2008\u2009\u200a\u200b\u2028\u2029\u3000";
			    } else {
			        // preg_quote custom list
			        charlist += '';
			        whitespace = charlist.replace(/([\[\]\(\)\.\?\/\*\{\}\+\$\^\:])/g, '$1');    }
			    
			    l = str.length;
			    for (i = 0; i < l; i++) {
			        if (whitespace.indexOf(str.charAt(i)) === -1) {            str = str.substring(i);
			            break;
			        }
			    }
			        l = str.length;
			    for (i = l - 1; i >= 0; i--) {
			        if (whitespace.indexOf(str.charAt(i)) === -1) {
			            str = str.substring(0, i + 1);
			            break;        }
			    }
			    
			    return whitespace.indexOf(str.charAt(0)) === -1 ? str : '';
			}
			
			//array to store latest card variables csv arrays to convert back to raw text
			var csvArrs = new Array();
			// This will parse a delimited string into an array of 
			// arrays. The default delimiter is the comma, but this 
			// can be overriden in the second argument. 
			function CSVToArray( strData, strDelimiter )
			{ 
				// Check to see if the delimiter is defined. If not, 
			    // then default to comma. 
			    strDelimiter = (strDelimiter || ","); 
			 	// Create a regular expression to parse the CSV values. 
			    var objPattern = new RegExp(( 
			                        			// Delimiters. 
						                        "(\\" + strDelimiter + "|\\r?\\n|\\r|^)" + 
			 									// Quoted fields. 
			                        			"(?:\"([^\"]*(?:\"\"[^\"]*)*)\"|" + 
			 				                    // Standard fields. 
			                        			"([^\"\\" + strDelimiter + "\\r\\n]*))" 
			                				 ), 
			                				"gi" 
			                				); 
			 	// Create an array to hold our data. Give the array 
			    // a default empty first row. 
			    var arrData = [[]]; 
			 	// Create an array to hold our individual pattern 
			    // matching groups. 
			    var arrMatches = null; 
			 	// Keep looping over the regular expression matches 
			    // until we can no longer find a match. 
			    while (arrMatches = objPattern.exec( strData ))
				{ 
			 		// Get the delimiter that was found. 
			        var strMatchedDelimiter = arrMatches[ 1 ]; 
			 		// Check to see if the given delimiter has a length 
			        // (is not the start of string) and if it matches 
			        // field delimiter. If id does not, then we know 
			        // that this delimiter is a row delimiter. 
			        if (strMatchedDelimiter.length && (strMatchedDelimiter != strDelimiter))
					{ 
			 			// Since we have reached a new row of data, 
			            // add an empty row to our data array. 
			            arrData.push( [] ); 
			 		} 
			 		// Now that we have our delimiter out of the way, 
			        // let's check to see which kind of value we 
			        // captured (quoted or unquoted). 
			        if (arrMatches[ 2 ]){ 
			 
			                        // We found a quoted value. When we capture 
			                        // this value, unescape any double quotes. 
			                        var strMatchedValue = arrMatches[ 2 ].replace( 
			                                new RegExp( "\"\"", "g" ), 
			                                "\"" 
			                                ); 
			 
			                } else { 
			 
			                        // We found a non-quoted value. 
			                        var strMatchedValue = arrMatches[ 3 ]; 
			 
			                } 
			 
			 
			                // Now that we have our value string, let's add 
			                // it to the data array. 
			                arrData[ arrData.length - 1 ].push( strMatchedValue ); 
			        } 
			 
			        // Return the parsed data. 
			        return( arrData ); 
			    } 
				
			//alert(CSVToArray(this.value).join(\'\\n\'))
			 
			function drawCsvTextInputs(csvValue, containerId)
			{
				if(trim(csvValue) == "")
				{
					alert('Please enter variable value');
					return false;
				}
				var csvArray = csvArrs[containerId] = CSVToArray(csvValue.trim());
				
				var output = '<table style="width:100%;">';
				
				for (row in csvArray)
				{
					output += '<tr>';
					for (col in csvArray[row])
					{
						output += '<td>';
						output += '<input type="text" style="width:100%;" id="cardVariables_' + containerId + '_' + row + '_' + col + '" ';
						output += 'name="cardVariables[' + containerId + '][' + row + '][]" value="';
						output += csvArray[row][col].replace(/\"/g, '&quot;');
						if (row == 0)
						{
							output += '" style="font-weight: bold;">';
						}
						else
						{
							output += '">';
						}
						output += '</td>';
					}
					output += '</tr>';
				}
			
				output += '</table>';
				output += '<input type="button" onclick="drawCsvTextarea(' + containerId + ')" value="Raw View" />';
			
				document.getElementById("cardVariables_container_" + containerId).innerHTML = output;
			}
			
			function getRawCSV(containerId)
			{
				var rawCSV = '';
				
				for (row in csvArrs[containerId])
				{
					for (col in csvArrs[containerId][row])
					{
						val = document.getElementById("cardVariables_" + containerId + "_" + row + "_" + col).value;
						
						if (val.indexOf(",") >= 0 
							|| val.indexOf("\"") >= 0 
							|| val.indexOf("\n") >= 0)
						{
							val = "\"" + val.replace(/\"/g, '""') + "\"";
						} 
						
						rawCSV += val + ',';
					}
					
					//remove trailing comma
					rawCSV = rawCSV.substr(0, (rawCSV.length - 1));
					
					rawCSV += "\n";
				}
				
				return rawCSV;
			}
			
			function drawCsvTextarea(containerId)
			{
				var html = '<textarea rows="5" cols="100" name="cardVariables[' + containerId + ']" id="cardVariables_' + containerId + '">';
				
				html += getRawCSV(containerId);
				html += '</textarea>';
			
				html += '<br/><input type="button" onclick="drawCsvTextInputs(this.form.cardVariables_' + containerId + '.value, ' + containerId + ')" value="Split View" />';
			
				document.getElementById("cardVariables_container_" + containerId).innerHTML = html;
			}
			</script>
	</head>
	<body onload="initCSVInputs();">
		<div id="contatiner" style="width: 1400px;">
    		<div id="header">
        		<div id="logo"> 
            		<img src="../images/logo.png" title="Topps Card Factory" width="450" height="75" />        
       			</div> 
    		</div> 
			<div id="content" style="width: 1400px;">
				<div id="main_content" class="fullwidth">
					<form name="frmChangeVariable" id="frmChangeVariable" method="GET" action="">
						<input type="hidden" name="projectId" value="<?php echo $projectId; ?>">
						<input type="hidden" name="subsetId" value="<?php echo $subsetId; ?>">
						<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
						<label><?php echo $projectDetails["name"]; ?>&nbsp;&nbsp; - &nbsp;&nbsp;<?php echo $subsetDetails["name"]; ?></label>
						<table style="width:auto;" align="center" cellpadding="0" cellspacing="0" border="0">
							<tr valign="middle"> 
								<td><b>Card ID</b></td>
								<td>
									<select name="cardId" id="cardId">
										<option value="" selected>Select Card ID</option>
										<?php
											foreach($cards as $card)
											{
												echo "<option value=\"".$card->id."\"";
												if($cardId == $card->id)
												{
													echo " selected";
												}
												echo ">".$card->topps_card_id."</option>";
											}
										?>
									</select>
								</td>
								<td><b>Panel Code</b></td>
								<td>
									<select name="subsetPanelId" id="subsetPanelID">
										<option value="" selected>Select Panel</option>
										<?php
											foreach($subsetPanels as $subsetPanel)
											{
												echo "<option value=\"".$subsetPanel->id."\"";
												if($subsetPanelID == $subsetPanel->id)
												{
													echo " selected";
												}
												echo ">".$subsetPanel->panel_code."</option>";
											}
										?>
									</select>
								</td>
								<td valign="middle"><input type="submit" name="btnShowCard" id="btnShowCard" class="button2" value="Show Variables"></td>
								<td valign="middle"><button id="skip_to_next" >Next</button></td>
							</tr>
						</table>
					</form>
					<?php echo $update_result; ?>
					<h5>Card Variables</h5>
					<form name="frm" method="POST" accept-charset="">
					<input type="hidden" name="userID" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
					<input type="hidden" name="projectId" value="<?php echo $projectId; ?>">
					<input type="hidden" name="subsetId" value="<?php echo $subsetId; ?>">
					<input type="hidden" name="cardId" value="<?php echo $cardId; ?>">
					<input type="hidden" name="subsetPanelId" value="<?php echo $subsetPanelID; ?>">
					<?php
						if(count($subsetVariables) == 0)
						{
							echo "<div class='error_message round'>No non-sourced variables are defined</div>";
						}
						else
						{
							foreach($subsetVariables as $subsetVariable)
							{
								echo '<label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">'.$subsetVariable->name.'</label>';
								$cardVariableDetail = $cardVariablesClass->fetchByPanelId($cardPanelID, $subsetVariable->id);
								if(count($cardVariableDetail) > 0)
								{
									echo '<div id="cardVariables_container_' . $cardVariableDetail["id"] . '">';
									if($subsetVariable->is_csv)
									{
										echo '<textarea rows="5" cols="100" name="cardVariables['.$cardVariableDetail["id"].']" id="cardVariables_'.$cardVariableDetail["id"].'">';
										echo $cardVariableDetail["variable_value"];
										echo '</textarea>';
										echo '<br/><input type="button" onclick="drawCsvTextInputs(this.form.cardVariables_'.$cardVariableDetail["id"].'.value, '.$cardVariableDetail["id"].')" value="Split View" />';
										if(trim($cardVariableDetail["variable_value"]) != "")
										{
											$javascriptFunction_initCSVInputs .= "drawCsvTextInputs(document.getElementById('cardVariables_".$cardVariableDetail["id"]."').value, ".$cardVariableDetail["id"].");\n";
										}
									}
									else
									{
										echo '<br/><textarea rows="5" cols="100" name="cardVariables[' . $cardVariableDetail["id"] . ']">';
										echo htmlentities($cardVariableDetail["variable_value"], ENT_COMPAT | ENT_HTML5, "UTF-8");
										echo '</textarea>';
										echo "<br/><br/>";
									}
									echo "</div>";
								}
								else
								{
									echo "<div class='error_message round'>Variable is not defined for Card</div>";
								}
							}
						}
					?>
					<br><br><hr>
					<h5>Card Images</h5>
					<table cellpadding="0" cellspacing="0" style="width: 480px;"> 
          				<thead> 
							<tr>
					            <th scope="col">Card ID</th>
					            <th scope="col">Side</th>
								<th scope="col">Position</th>
								<th scope="col">Needs Retouching?</th>
								<th scope="col">Needs Recropping?</th>
							</tr>
        				</thead> 
          				<tbody>
							<?php
								while ($cardImageRow = mysql_fetch_assoc($cardImageRes)) 
								{ ?>
									<tr>
            							<td><?php echo htmlentities($topps_card_id); ?></td>
										<td><?php echo htmlentities($cardImageRow['card_panel_side']); ?></td>
            							<td><?php echo htmlentities($cardImageRow['image_position']); ?></td>
            							<td>
											<input type="checkbox" name="needsRetouching[<?php echo htmlentities($cardImageRow['id']); ?>]" <?php if ($cardImageRow['needs_retouching']) echo ' checked '; ?> id="needsRetouching[<?php echo htmlentities($cardImageRow['id']); ?>]" value="1" />
										</td>
										<td>
											<input type="checkbox" name="needsRecropping[<?php echo htmlentities($cardImageRow['id']); ?>]" <?php if ($cardImageRow['needs_recropping']) echo ' checked '; ?> id="needsRecropping[<?php echo htmlentities($cardImageRow['id']); ?>]" value="1" />
										</td>
            							<input type="hidden" name="imageVariables[<?php echo htmlentities($cardImageRow['id']); ?>]"/>
									</tr>
    						<?php } ?>
						</tbody>
					</table>
					
					<!--
					<br><hr>
					<h5>Logo Position</h5>
					<table cellpadding="0" cellspacing="0" style="width: 30px;text-align:center"> 
          				<thead> 
							<tr>
					            <th scope="col"></th>
					            <th scope="col">Left</th>
					            <th scope="col">Center</th>
								<th scope="col">Right</th>
							</tr>
        				</thead> 
          				<tbody>
								<tr>
           							<td class="header">Top</td>
									<td><input type="checkbox" value=" "></td>
									<td><input type="checkbox" value=" "></td>
           							<td><input type="checkbox" value=" "></td>
								</tr>
								<tr>
           							<td class="header">Center</td>
									<td><input type="checkbox" value=" "></td>
									<td><input type="checkbox" value=" "></td>
           							<td><input type="checkbox" value=" "></td>
								</tr>
								<tr>
           							<td class="header">Bottom</td>
									<td><input type="checkbox" value=" "></td>
									<td><input type="checkbox" value=" "></td>
           							<td><input type="checkbox" value=" "></td>
								</tr>
						</tbody>
					</table>
					
					-->
					
					<center><input type="submit" name="save" class="button2" value="Update" /></center>
					</form>
				</div>
			</div>
		</div>
<?php
echo "<script>\n".$javascriptFunction_initCSVInputs . "}\n</script>";
?>
	</body>
	
	<style>
	.header{
		background-color: #EFEFEF;
		border: 1px solid #E5E5E5;
		font-size: 9pt;
		padding: 7px;
		color: #666666;
		font-weight: bold;
		padding: 5px 8px;
	}
	
	.button2{ margin-top:0px; }
	</style>
	<script type="text/javascript" src="//ajax.googleapis.com/ajax/libs/jquery/2.1.1/jquery.min.js"></script>
	<link rel="stylesheet" href="//ajax.googleapis.com/ajax/libs/jqueryui/1.11.2/themes/smoothness/jquery-ui.min.css" />
	<script type="text/javascript" src="//ajax.googleapis.com/ajax/libs/jqueryui/1.11.2/jquery-ui.min.js"></script>
    <script type="text/javascript">
        $.noConflict();
        jQuery(document).ready(function($)
        {
			var current_card_id = <?php echo $cardId;?>;

			var nextTcId = $('#cardId').children('[value="'+current_card_id+'"]').next().html();
			$('#skip_to_next').attr('title','Card: '+nextTcId);
			$('#skip_to_next').tooltip();
			$('#skip_to_next').button({
				icons: { secondary: 'ui-icon-circle-arrow-e' }
			}).click(function(e) {
				e.preventDefault();
				//var currentSelection = $('#cardId').val();
				//$('#cardId').children('[value="'+currentSelection+'"]').next().prop('selected',true);
				$('#cardId').children('[value="'+current_card_id+'"]').next().prop('selected',true);
				$('#btnShowCard').click();
			});
		
		
		
		
		});
	</script>
	
</html>