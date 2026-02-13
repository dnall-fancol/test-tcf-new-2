<?php
require_once('class.Projects.php');
require_once('class.VariableTypes.php');
require_once('class.DataRepositoryRowClass.php');
require_once('class.DataRepositorySets.php');
require_once('class.Cards.php');
require_once('class.SubsetPanels.php');
require_once('class.SubsetVariables.php');
require_once('class.CardVariables.php');
require_once('class.Users.php');
require_once('class.DashCronAPI.php');

class DataRepository extends TableBaseAbstract
{
    protected $_name = 'data_repository';
	protected $_rowClass = 'DataRepositoryRowClass';
	protected $_variableArray = array();
	protected $_projectID;
	protected $_variableType;
	protected $_note = "";
	protected $_dataFormat;

	private function _setVariableArray($variable_array)
	{
		$this->_variableArray = $variable_array;
	}

	private function _setProjectId($project_id)
	{
		$this->_projectID = $project_id;
	}

	private function _setVariableType($variable_type)
	{
		$this->_variableType = $variable_type;
	}

	private function _setNote($note)
	{
		$this->_note = $note;
	}

	private function _setDataFormat($data_format)
	{
		$this->_dataFormat = $data_format;
	}

	private function _getVariableArray()
	{
		return $this->_variableArray;
	}

	private function _getProjectId()
	{
		return $this->_projectID;
	}

	private function _getVariableType()
	{
		return $this->_variableType;
	}

	private function _getNote()
	{
		return $this->_note;
	}

	private function _getDataFormat()
	{
		return $this->_dataFormat;
	}

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByProjectId($id)
	{
		return $this->fetchAll($this->select()->where('project = ?', $id));
	}

	public function fetchByToppsCardId($id)
	{
		return $this->fetchAll($this->select()->where('topps_card_id = ?', $id));
	}

	public function fetchByRepoSetId($id)
	{
		return $this->fetchAll($this->select()->where('data_repository_set_id = ?', $id));
	}

	public function fetchByToppsCardIdAndProjectId($project_id, $topps_card_id, $includeDistributed = true)
	{
		if($includeDistributed) return $this->fetchAll($this->select()->where('project_id = ?', $project_id)->where('topps_card_id = ?', $topps_card_id));

		return $this->fetchAll($this->select()
									->where('project_id = ?'		, $project_id)
									->where('topps_card_id = ?'		, $topps_card_id)
									->where('card_variable_id IS NULL'));

	}

	public function fetchLatestEntryForCard($project_id, $topps_card_id, $variable_type_id)
	{
		return $this->fetchRow($this->select()->where('project_id = ?', $project_id)
											  ->where('topps_card_id = ?', $topps_card_id)
											  ->where('variable_type_id = ?', $variable_type_id)
											  ->order('dt_updated DESC')
											  ->limit(1));
	}

	public function fetchVariableTypes()
	{
		$variableTypesClass = new VariableTypes();
		return $variableTypesClass->fetchAllVariableTypes();
	}

	public function checkFromAnnotation($repoRow)
	{
		$repoId = $repoRow['id'];
		$repoSetClass = new DataRepositorySets();
		$repoSet = $repoSetClass->fetchById($repoRow['data_repository_set_id']);

		//if(!strpos($repoSet->raw_data, $repoRow['variable_value'])){
		if(strpos($repoSet->raw_data, 'PRC UPDATE')
		|| substr($repoSet->raw_data, -4) =='.pdf'){

			// make sure that annotation is still active and valid

			$query="SELECT anno.card_variable_id,
							cv.subset_variable_id
					FROM proof_set_page_annotations anno
					JOIN card_variables cv ON anno.card_variable_id = cv.id
					WHERE anno.data_repository_id = {$repoId}
					AND anno.is_stetted != 1
					AND anno.is_addressed != 1
					LIMIT 1";

			$resultSet = mysql_query($query);
			if(mysql_num_rows($resultSet) > 0){
				return mysql_fetch_assoc($resultSet);
			}else{
				//return null if no matching anno for this entry is found
				return null;
			}
		}
		//return false if this repo entry didnt come from an annotation
		return false;
	}

	public function insertData($vals = array())
	{
		if($vals['projectId']=="")
		{
			return "<font color=\"#FF0000\"><strong>Please select project</strong></font>";
		}
		if($vals['type']=="")
		{
			return "<font color=\"#FF0000\"><strong>Please select variable type</strong></font>";
		}
		if($vals['text']=="")
		{
			return "<font color=\"#FF0000\"><strong>Please enter text</strong></font>";
		}
		if($vals["text_type"]=="")
		{
			return "<font color=\"#FF0000\"><strong>Please select data format</strong></font>";
		}
		switch($vals["text_type"])
		{
			case "plain":
				return $this->insertText($vals);
				break;
			case "csv":
				return $this->insertStatsVitals($vals, $vals["type"]);
				break;
			default:
				return "<font color=\"#FF0000\"><strong>Something went wrong, please try again</strong></font>";
		}
	}

	private function insertText($vals = array())
	{
		$variable_array = array();
		$text_data = $vals['text'];

		$text_data = str_replace("\r\n", "\n", $text_data);
		$text_data_array = explode("\n", $text_data);     //split into individual lines
		//echo "Total Elements of array are - ".count($file_data_array)." <br>";
		$text_data = "";  //set $file_data to empty string (will be rebuilt)
		foreach ($text_data_array as $line)
		{
			if (trim($line) == "")        //if trimmed line is empty string, then add line as empty string + newline
			{
				$text_data .= "\n";
			}
			else        //add line + newline
			{
				$text_data .= $line . "\n";
			}
		}

		$text_data = str_replace("\n\n\n", "\n\n", $text_data);
		$text_data_array = explode("\n\n", $text_data);
		for($i=0, $max=count($text_data_array); $i<$max; $i++)
		{
			$data_line = trim($text_data_array[$i]);
			$first_three_chars = substr(trim($data_line), 0, 3);
			if($first_three_chars==">>>")
			{
				continue;
			}
			if(!is_numeric($first_three_chars))
			{
				continue;
			}
			$card_id = trim(substr($data_line, 0, 4));
			$variable_text = "";
			$text_array = explode("\n", $data_line);
			for($j=1, $max_j=count($text_array); $j<$max_j; $j++)
			{
				$variable_text .= $text_array[$j]."\n";
			}
			if(array_key_exists($card_id,$variable_array))
			{
				$current_text = $variable_array[$card_id];
				$variable_array[$card_id] = $current_text."\n".$variable_text;
			}
			else
			{
				$variable_array[$card_id] = $variable_text;
			}
		}
		/*$this->_setVariableArray($variable_array);
		$this->_setProjectId($vals["projectId"]);
		$this->_setVariableType($vals["type"]);
		$this->_setNote($vals["note"]);
		$this->_setDataFormat($vals["text_type"]);*/
		return $variable_array;
	}

	private function insertStatsVitals($vals = array(), $variable_type)
	{
		$column_count_mismatch = array();
		$variable_text = array();
		$text_data = $vals['text'];
		$text_array = explode("\n", $text_data);
		$csv_header = explode(",", $text_array[0]);
		//$csv_header = DataParsersSupport:: parseCSV2Array($text_array[0]);
		$header_string = $text_array[0];
		$header_count = count($csv_header);
		for($i=1, $max_i=count($text_array); $i<$max_i; $i++)
		{
			$current_line_array = explode(",", $text_array[$i]);
			$current_line_array = $this->csv_explode(',', $text_array[$i], '"', TRUE);
			//$current_line_array = DataParsersSupport:: parseCSV2Array($text_array[$i]);
			$current_line_count = count($current_line_array);
			if($current_line_count != $header_count)
			{
				array_push($column_count_mismatch, ($i+1));
			}
			else
			{
				$topps_card_id = $current_line_array[0];
				if(array_key_exists($topps_card_id,$variable_text))
				{
					$current_text = $variable_text[$topps_card_id];
					$modified_text = $current_text."\n".$text_array[$i];
					$variable_text[$topps_card_id] = $modified_text;
				}
				else
				{
					$variable_text[$topps_card_id] = $header_string."\n".$text_array[$i];
				}
			}
		}
		if(count($column_count_mismatch)==0)
		{
			/*$this->_setVariableArray($variable_text);
			$this->_setProjectId($vals["projectId"]);
			$this->_setVariableType($vals["type"]);
			$this->_setNote($vals["note"]);
			$this->_setDataFormat($vals["text_type"]);*/
			return $variable_text;
		}
		else
		{
			$response_string = "<font color=\"#FF0000\"><strong>Row column count does not match header column count for row - ";
			for($i=0, $max_i=count($column_count_mismatch); $i<$max_i; $i++)
			{
				$response_string .= $column_count_mismatch[$i].",";
			}
			$response_string = substr($response_string, 0, -1);
			return $response_string."</strong></font>";
		}
	}

	public function insertIntoDatabase($vals = array())
	{
		$cards = new Cards();
		$projectsClass = new Projects();
		$subsetsClass = new Subsets();
		$usersClass = new Users();
		$subset_array = array();
		$data_array = array();
		$values_string = "";
		$variable_array = $vals["value_array"];
		$project_id = $vals["projectId"];
		$variable_type = $vals["type"];
		$note = $vals["note"];
		$data_format = $vals["text_type"];
		if(empty($variable_array))
		{
			return "<font color=\"#FF0000\"><strong>Variable value array is empty</strong></font>";
		}
		if(empty($project_id))
		{
			return "<font color=\"#FF0000\"><strong>Project ID is empty</strong></font>";
		}
		foreach($variable_array as $card_id => $variable_value)
		{
			$values_string .= "(".mysql_real_escape_string($project_id).", '".mysql_real_escape_string($card_id)."', ".mysql_real_escape_string($variable_type).", '".mysql_real_escape_string($data_format)."', '".mysql_real_escape_string($variable_value)."', '".mysql_real_escape_string($note)."', '".date("Y-m-d")."', ".$_SESSION["Login"]["UserID"]."),";

			//$card_details = $cards->fetchByToppsCardId($project_id,$card_id, FALSE);
			//INCLUDE INACTIVE
			$card_details = $cards->fetchByToppsCardId($project_id,$card_id, TRUE);
			if(count($card_details) > 0)
			{
				$subset_id = $card_details["subset_id"];
				if(!in_array($subset_id,$subset_array))
				{
					array_push($subset_array, $subset_id);
				}
			}
		}

		$values_string = substr($values_string, 0, -1);
		$insert_query = 'INSERT INTO data_repository (project_id, topps_card_id, variable_type_id, data_format, variable_value, note, dt_uploaded, updated_by) VALUES '.$values_string;
		//echo $insert_query."<br>";
		//exit;
		$resultSet = mysql_query($insert_query) or die(mysql_error());
		//var_dump($resultSet);
		if($resultSet)
		{
			$subset_array = array_unique($subset_array);
            @session_start();
			$userDetails = $usersClass->fetchById($_SESSION["Login"]["UserID"]);
			$data_type = "";
			if($variable_type == 2)
			{
				$data_type = "Stats have";
			}
			else if($variable_type == 3)
			{
				$data_type = "Vitals have";
			}
			else
			{
				$data_type = "Text has";
			}
			$message  = "<html><head></head><body>";
			$message .= "New ".$data_type." been entered into Data Repository for the following<br><br>";
			$project_name = $projectsClass->fetchById($project_id)->name;
			$project_code = $projectsClass->fetchById($project_id)->code;
			$rex_coordinator = $projectsClass->fetchById($project_id)->production_coordinator;
            $topps_coordinator = $projectsClass->fetchById($project_id)->production_coordinator_topps;
			$message .= "<b>Project Name - </b>".$project_name."<br><br>";
			foreach($subset_array as $key => $subset_id)
			{
				$subset_ = $subsetsClass->fetchById($subset_id);
				$message .= "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>Subset - </b><a href='http://toppscardfactory.rex3.com/Dashboard/DashSubsetDetails.php?subsetId={$subset_->id}'>{$subset_->name}</a><br>";
            }
            $user_full_nm_ = ucfirst($userDetails["first_name"])." ".ucfirst($userDetails["last_name"]);
			$message .= "<br><br>This data was uploaded by - ".$user_full_nm_;
			$message .= "</body></html>";
			$subject = "New data entered in Data Repository for ".$project_code;

            $users_to_email = array();

            if($rex_coordinator)
                $users_to_email[] = $rex_coordinator;

            if($userDetails)
                $users_to_email[] = $userDetails;

            if($topps_coordinator)
                $users_to_email[] = $topps_coordinator;

			$this->sendEmailNotification($users_to_email, $subject, $message);

            DashCronApi::queueRefreshesForProjectCards($project_code, array_keys($variable_array), 235);

			return "<font color=\"#FF0000\"><strong>Data has been inserted successfully</strong></font>";
		}
		else
		{
			return "<font color=\"#FF0000\"><strong>Something went wrong while inserting data, please try again</strong></font>";
		}
	}

	public function getNonSourcedSubsetVariables($subsetId){
		$select = $this->getAdapter()->select()->distinct()
						 ->from('subset_variables')
						 ->join('subset_panels', 'subset_variables.subset_panel_id=subset_panels.id', array('panel_code'))
						 ->where("subset_variables.source_table IS NULL OR subset_variables.source_table=''")
						 ->where('subset_panels.subset_id = ?', $subsetId);

		$subset_variables_result = $this->getAdapter()->fetchAll($select);

		if(count($subset_variables_result) > 0){
			return $subset_variables_result;
		}
		return null;
	}


	public function fetchDataForDistribution($vals = array())
	{
		$exploded_string = explode("-", $vals["component"]);
		$component_id = $exploded_string[0];
		$subset_id = $exploded_string[1];
		$project_id = $vals["project"];
		$variable_type = $vals["type"];
		$cardsClass = new Cards();
		$variableTypesClass = new VariableTypes();
		$subsetPanelsClass = new SubsetPanels();
		$subsetVariablesClass = new SubsetVariables();
		$distributed_value_array = array();
		$subset_section_array = array();
		$subset_variables_array = array();
		$subset_variables_error_array = array();
		$card_id_error = array();
		$not_in_subset = array();
		$message = "";
		$hidden_variables = "";
        $subsetsClass = new Subsets();
		$cardPanelsClass = new CardPanels();
		$line_no = 1;

		//$cards = $cardsClass->fetchBySubset($subset_id, TRUE);
		$cards = $cardsClass->fetchBySubset($subset_id);
		$cardVariablesClass = new CardVariables();
		$cardVariablesClass->syncCardVariablesBySubset($subset_id);


		$html_string = "";
		$html_string .= "<input type=\"hidden\" name=\"project\" value=\"".$project_id."\">";
		$html_string .= "<input type=\"hidden\" name=\"type\" value=\"".$variable_type."\">";
		$html_string .= "<input type=\"hidden\" name=\"component\" value=\"".$_POST["component"]."\">";
		$html_string .= "<input type=\"hidden\" name=\"subset\" value=\"".$subset_id."\">";
		$html_string .= "<input type=\"hidden\" name=\"showAll\" value=\"".$vals["showAll"]."\">";
		$html_string .= "<div class='tools_container'>";
		$html_string .= "<label>Card Id Filter: </label><input type='text' id='tc_id_filter'></input><div class='search_icon'></div>";
		$html_string .= "<button class='map_tool_button' id='set_anno_entries'>Update From Annotation</button>";
		$html_string .= "<button class='map_tool_button' id='mark_replace_during_map'>Check Replace</button>";
		$html_string .= "<button class='map_tool_button' id='smart_map_open'>Smart Map</button>";
		$html_string .= "</div>";
		$html_string .= "<table id='repo_contents' class=''>";
		$html_string .= "
		    <tr>
		        <th>Card ID</th>
		        <th>Date Uploaded</th>
		        <th>Type</th>
		        <th>Variable Value</th>
		        <th>
		            Hide<br/>
		            <input type='checkbox' id='hide_all_check'/>
                </th>
		        <th>
		            Replace<br/>
		            <input type='checkbox' id='replaced_all_check'/>
					<div class='replace_by_icon'></div>
					<div id='replace_by_options'>
						<table>
							<tbody>
								<tr>
									<td><label>Upload Set Id</label></td>
									<td><input type='text' id='replace_by_set'/></td>
								</tr>
								<tr>
									<td><label>Data Contains</label></td>
									<td><input type='text' id='replace_by_value_contains'/></td>
								</tr>
							</tbody>
						</table>
					</div>
                </th>
		        <th>Set</th>
		    </tr>
        ";
		$card_ids = "";
		foreach($cards as $card)
		{
			$card_ids .= $card->topps_card_id.",";
		}
		$card_ids = substr($card_ids, 0, -1);
		$sql_string  = "SELECT *, DATE_FORMAT(dt_uploaded, '%m-%d-%Y') as date ";
		$sql_string .= "FROM data_repository ";
		$sql_string .= "WHERE project_id=".$project_id;
		$sql_string .= "  AND topps_card_id IN (".$card_ids.")";
		if($variable_type!="")
		{
			$sql_string .= " AND variable_type_id=".$variable_type;
		}

		if( !isset($vals["showAll"]) )
		{
			$sql_string .= " AND replaced=0";
			$sql_string .= " AND card_variable_id IS NULL";
		}

		$sql_string .= " ORDER BY  data_repository_set_id ASC,topps_card_id ASC";


 		$resultSet = mysql_query($sql_string);
		$select = $this->getAdapter()->select()->distinct()
						 ->from('subset_variables')
						 ->join('subset_panels', 'subset_variables.subset_panel_id=subset_panels.id', array())
						 ->where("subset_variables.source_table IS NULL OR subset_variables.source_table=''")
						 ->where('subset_panels.subset_id = ?', $subset_id);
		$subset_variables_result = $this->getAdapter()->fetchAll($select);
		if(count($subset_variables_result) <= 0)
		{
			$html_string .= "<tr><td colspan=\"7\" align=\"center\"><font color=\"#FF0000\"><strong>Variables are not defined for the selected subset</strong></font></td></tr>";
		}

		$rowsProcessed = 0;
		if(mysql_num_rows($resultSet) > 0)
		{
			while($row = mysql_fetch_assoc($resultSet))
			{
				/***************************************************
					check if repo entry is from a valid annotation.
					if it is from an annotation but the anno
					has been removed skip it.
				****************************************************/
				$isAnnoUpdate = $this->checkFromAnnotation($row);
				if(is_null($isAnnoUpdate)) continue;

				$rowsProcessed++;

				$html_string .= "<tr class='card_data_row '>";
					$html_string .= "<td class='tc_id_label ui-selectee'>".$row["topps_card_id"]."</td>";
					$html_string .= "<td>".$row["date"]."</td>";
					$variableType = $variableTypesClass->fetchById($row["variable_type_id"]);
					$html_string .= "<td class='var_type_highlight_".strtolower($variableType["name"])."'>".$variableType["name"]."</td>";

					$rowStatusClass = '';

					if( $row["card_variable_id"] != NULL ){
						$rowStatusClass = 'prev_parsed ';
					}else
					if( $row["card_variable_id"] == NULL && $row["replaced"] != 0 ){
						$rowStatusClass = 'replaced ';
					}

					if($row["data_format"]=="csv")
					{
						/*$value_array = DataParsersSupport:: parseCSV2Array($row["variable_value"]);
						foreach($value_array as $csv_array)
						{
							$header_row = "<tr>";
							$value_row = "<tr>";
							foreach($csv_array as $header => $value)
							{
								$header_row .= "<td class=\"border_none\">".$header."</td>";
								$value_row .= "<td class=\"border_none\">".$value."</td>";
							}
							$header_row .= "</tr>";
							$value_row .= "</tr>";
							//echo $header_row.$value_row;
						}*/
						$select_menu  = "";
						$select_menu .= "<select name=\"subsetVariableID[".$subset_id."][".$row["topps_card_id"]."][]\" onchange=\"populateUpdateString(this, ".$row["id"].", ".$row["topps_card_id"].");\">";

						if($isAnnoUpdate){
							$select_menu .= "<option value=\"\">Update From Annotation</option>";
						}else{
							$select_menu .= "<option value=\"\">Select Variable</option>";
						}

						foreach($subset_variables_result as $result)
						{
							$panel_detail = $subsetPanelsClass->fetchById($result["subset_panel_id"], true);
							if($isAnnoUpdate){
								if($isAnnoUpdate['subset_variable_id'] == $result['id']){
									$select_menu .= "<option class='var_from_anno_correction' value=\"".$result["id"]."\">Panel ".$panel_detail["panel_code"]." :: ".$result["name"]."</option>";
								}
								continue;
							}

							if($result["is_csv"]==1
							&& $row['variable_type_id'] == $result['variable_type']){
								$select_menu .= "<option value=\"".$result["id"]."\">Panel ".$panel_detail["panel_code"]." :: ".$result["name"]."</option>";
							}
						}
						$select_menu .= "</select>";
						if(count($subset_variables_result)==0)$select_menu = '';

						$html_string .= "<td class='$rowStatusClass'>".$select_menu."&nbsp;&nbsp;".htmlspecialchars($row["variable_value"])."<br></td>";
						$hidden_variables .= "<input type=\"hidden\" name=\"subsetVariableValue[".$subset_id."][".$row["topps_card_id"]."][]\" value=\"".htmlspecialchars($row["variable_value"])."\">";
					}
					else
					{

						$html_string .= "<td class='$rowStatusClass'>";
						$variable_value = $row["variable_value"];

						//patch for multiple selects in single datarepo entry
						$exploded_value = array($variable_value);
						//$exploded_value = explode("\n", $variable_value);
						for($i=0, $max_i = count($exploded_value); $i<$max_i; $i++)
						{
							$first_four_chars = substr(trim($exploded_value[$i]), 0, 4);
							if(is_numeric($first_four_chars) && (int)$first_four_chars==(int)$row["topps_card_id"])
							{
								$html_string .= $exploded_value[$i]."<br>";
							}
							else
							{
								if(count($subset_variables_result)==0)
								{
									$select_menu = "";
								}
								else
								{
									$select_menu  = "";
									$select_menu .= "<select name=\"subsetVariableID[".$subset_id."][".$row["topps_card_id"]."][]\" onchange=\"populateUpdateString(this, ".$row["id"].", ".$row["topps_card_id"].");\">";

									if($isAnnoUpdate){
										$select_menu .= "<option value=\"\">Update From Annotation</option>";
									}else{
										$select_menu .= "<option value=\"\">Select Variable</option>";
									}

									foreach($subset_variables_result as $result)
									{
										$panel_detail = $subsetPanelsClass->fetchById($result["subset_panel_id"], true);
										if($isAnnoUpdate){
											if($isAnnoUpdate['subset_variable_id'] == $result['id']){
												$select_menu .= "<option class='var_from_anno_correction' value=\"".$result["id"]."\">Panel ".$panel_detail["panel_code"]." :: ".$result["name"]."</option>";
											}
											continue;
										}

										if($result["is_csv"]==0
										&& $row['variable_type_id'] == $result['variable_type']){
											$panel_detail = $subsetPanelsClass->fetchById($result["subset_panel_id"], true);
											$select_menu .= "<option value=\"".$result["id"]."\">Panel ".$panel_detail["panel_code"]." :: ".$result["name"]."</option>";
										}
									}
									$select_menu .= "</select>";
								}

								$html_string .= $select_menu."&nbsp;&nbsp;".$exploded_value[$i]."<br>";
								$hidden_variables .= "<input type=\"hidden\" name=\"subsetVariableValue[".$subset_id."][".$row["topps_card_id"]."][]\" value=\"".htmlspecialchars($exploded_value[$i])."\">";
							}
						}
						$html_string .= "</td>";
					}
					$html_string .= "<td><input class='hide_chk_row' type=\"checkbox\" name=\"hide_".$line_no."\" value=\"".$row["id"]."\"></td>";
					$html_string .= "<td><input class='replaced_chk_row' type=\"checkbox\" name=\"replace_".$line_no."\" value=\"".$row["id"]."\"></td>";

                if($row['data_repository_set_id']) {
                    $html_string .= "<td>
                                        <a onclick='dr_set_popup_handler(this.id)' href='javascript:;'
                                           class='popup_dr_set' id='drsetid_{$row['id']}_{$row['data_repository_set_id']}'
                                           title='View raw set data'>
                                            {$row['data_repository_set_id']}
                                        </a>
                                    </td>";
                } else {
                    $html_string .= "<td></td>";
                }

				$html_string .= "</tr>";
				$line_no = $line_no + 1;
			}
			if(count($subset_variables_result) > 0
			&& $rowsProcessed > 0)
			{
				$html_string .= "<tr><td colspan=\"7\" align=\"center\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;\" value=\"Update\" name=\"btnUpdate\" id=\"btnUpdate\" class=\"button2\"/></td></tr>";
			}else{
				$html_string .= "<tr><td align=\"center\" colspan=\"7\"><font color=\"#FF0000\"><strong>No data left for distribution for the selected subset</strong></font></td></tr>";
			}
		}
		else
		if($rowsProcessed < 1){
			$html_string .= "<tr><td align=\"center\" colspan=\"7\"><font color=\"#FF0000\"><strong>No data left for distribution for the selected subset</strong></font></td></tr>";
		}
		else
		{
			$html_string .= "<tr><td align=\"center\" colspan=\"7\"><font color=\"#FF0000\"><strong>No data left for distribution for the selected subset</strong></font></td></tr>";
		}



		$html_string .= "</table>";
		$html_string .= "<input type=\"hidden\" name=\"updateString\" id=\"updateString\" value=\"\">";
		$html_string .= "<input type=\"hidden\" name=\"lines\" id=\"lines\" value=\"".$line_no."\">";
		$html_string = $html_string.$hidden_variables;
		return $html_string;
	}

	public function distributeData($vals = array())
	{

		$project_id = $vals["project"];
		$cards = new Cards();
		$CardsVariables = new CardVariables();
		$cardPanels = new CardPanels();
		$final_array = array();
		$master_id_array = $vals["subsetVariableID"];
		$master_value_array = $vals["subsetVariableValue"];
		$message = "<br>";

		foreach($master_id_array as $subset_id =>$card_id_array)
		{
			foreach($card_id_array as $card_topps_id => $variable_id_array)
			{
				for($i=0, $max=count($variable_id_array); $i<$max; $i++)
				{
					if($variable_id_array[$i]=="")
					{
						continue;
					}
					if(isset($final_array[$card_topps_id][$variable_id_array[$i]]))
					{
						$final_array[$card_topps_id][$variable_id_array[$i]] = $final_array[$card_topps_id][$variable_id_array[$i]]."\n".$master_value_array[$subset_id][$card_topps_id][$i];
					}
					else
					{
						$final_array[$card_topps_id][$variable_id_array[$i]] = $master_value_array[$subset_id][$card_topps_id][$i];
					}
				}
			}
		}

		foreach($final_array as $card_topps_id => $variable_array)
		{
			foreach($variable_array as $variable_id => $variable_value)
			{
				//$card = $cards->fetchByToppsCardId($project_id,$card_topps_id);
				//INCLUDE INACTIVE
				$card = $cards->fetchByToppsCardId($project_id,$card_topps_id,TRUE);
				//error_log(print_r($card,true));
				$card_panel_data = $cardPanels->fetchByCardId($card->id);

				foreach($card_panel_data as $card_panel)
				{
					$is_exists = $CardsVariables->fetchByPanelId($card_panel->id, $variable_id);
					//echo "IS exists is - ".var_dump($is_exists)."<br>";
					if(count($is_exists)>0)
					{
						$data = array(
										"variable_value" => $variable_value
									 );
						$is_exists->setFromArray($data);
						$return_result = $is_exists->save();
						//echo "<br>UPDATING Value - '".$variable_value."' Panel ID - ".$card_panel->id."  Variable ID - ".$is_exists["id"]."<br>";
					}
					else
					{
						//card panel ID needs to be inserted, so find out it first and than fire insert query
						$data = array(
										"card_panel_id" 	 => $card_panel->id,
										"subset_variable_id" => $variable_id,
										"variable_value" 	 => $variable_value
									 );
						$return_result = $CardsVariables->insert($data);
						//echo "INSERTING - '".$variable_value."' Panel ID - ".$card_panel->id." Variable ID - ".$variable_id." Variable ID - ".$return_result."<br>";
					}
					if($return_result=="")
					{
						$message  = "<font color=\"#FF0000\"><strong>Error occured while entering data for card ID ".$card_topps_id."</strong></font>";
						return $message;
					}
				}
			}
		}
		//echo "Update string is - ".$vals["updateString"]."<br>";
        $toppsCardIds = array_keys($final_array);
		if($vals["updateString"]!="")
		{
			$string_array = explode("|", $vals["updateString"]);
			for($i=0, $max_i=count($string_array); $i<$max_i; $i++)
			{
				//id_pair[0] will be data repository ID and id_pair[1] will be subset variable id and id_pair[2] will be topps card id
				$id_pair = explode("-", $string_array[$i]);
				$is_exists = $this->fetchById($id_pair[0]);
				if(count($is_exists)>0)
				{
					//$card = $cards->fetchByToppsCardId($project_id,$id_pair[2]);
					//INCLUDE INACTIVE
					$card = $cards->fetchByToppsCardId($project_id,$id_pair[2],TRUE);
                    $toppsCardIds[] = $id_pair[2];
					$card_panel_data = $cardPanels->fetchByCardId($card->id);

					foreach($card_panel_data as $card_panel)
					{
						$card_vatiable_id = $CardsVariables->fetchByPanelId($card_panel->id, $id_pair[1])->id;
					}
					$data_array = array(
											"card_variable_id"	=> $card_vatiable_id
								  		);
					$is_exists->setFromArray($data_array);
					$return_result = $is_exists->save();
					//echo "Updating ID - ".$is_exists["id"]." With Value - ".$card_vatiable_id;
				}
			}
		}
		for($i=1; $i<$vals["lines"]; $i++)
		{
			if(!empty($vals["replace_".$i]))
			{
				$is_exists = $this->fetchById($vals["replace_".$i]);
				if(count($is_exists)>0)
				{
					$data_array = array(
											"replaced"	=> "1"
								  		);
					$is_exists->setFromArray($data_array);
					$return_result = $is_exists->save();
				}
			}
		}

        DashCronAPI::queueRefreshesForProjectCards($project_id, array_unique($toppsCardIds), 235);

		return "<center><font color=\"#FF0000\"><strong>Data has been inserted successfully</strong></font></center>";
	}

	public function sendEmailNotification($users_to_email, $subject, $message)
	{
		require_once('Zend/Mail.php');
	    require_once('Zend/Mail/Transport/Smtp.php');
	    // Create transport
	    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
	    Zend_Mail::setDefaultTransport($transport);

	    $mail = new Zend_Mail();
        $emailed = array();

        $mail->addTo("vsita@collectfanatics.com", "Vincent Sita");
        $emailed[] = "vsita@collectfanatics.com";

		$mail->addCc('dnall@collectfanatics.com', 'Daniel Nall');
		$emailed[] = "dnall@collectfanatics.com";

        $mail->addTo('ETanelli@collectfanatics.com', 'Evan Tanelli');
        $emailed[] = "etanelli@collectfanatics.com";

        foreach($users_to_email as $user_to_email) {
            if (!in_array(strtolower($user_to_email['email']), $emailed)) {
                $mail->addTo($user_to_email['email'], "{$user_to_email['first_name']} {$user_to_email['last_name']}");

                $emailed[] = strtolower($user_to_email['email']);
            }
        }

	    $mail->setFrom("noreply@rex3.com", "TCF Data Repository");
	    $mail->setSubject($subject);
	    $mail->setBodyHtml($message);
	    try {
	        $mail->send();
	    } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
	    }
	}

	private static function csv_explode($delim=',', $str, $enclose='"', $preserve=false)
	{
		$resArr = array();
		$n = 0;
		$expEncArr = explode($enclose, $str);
		foreach($expEncArr as $EncItem)
		{
			if($n++%2)
			{
				array_push($resArr, array_pop($resArr) . ($preserve?$enclose:'') . $EncItem.($preserve?$enclose:''));
			}
			else
			{
				$expDelArr = explode($delim, $EncItem);
				array_push($resArr, array_pop($resArr) . array_shift($expDelArr));
				$resArr = array_merge($resArr, $expDelArr);
			}
		}
		return $resArr;
	}
}
?>