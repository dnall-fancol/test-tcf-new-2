<?php
require_once('class.SubsetVariables.php');
require_once('class.PickupVariableMap.php');
require_once('class.Projects.php');
require_once('class.Cards.php');
require_once('class.Subsets.php');
require_once('class.Board.php');

class PickupVariableMaps extends TableBaseAbstract
{
    protected $_name = 'pickup_variable_maps';
	protected $_rowClass = 'PickupVariableMap';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	public function fetchBySourceVariableId($id)
	{
		return $this->fetchRow($this->select()->where('source_variable_id = ?', $id));
	}
	
	public function fetchByTargetVariableId($id)
	{
		return $this->fetchRow($this->select()->where('target_variable_id = ?', $id));
	}
	
	public function isPairExists($source_id, $target_id)
	{
		$is_exists = $this->fetchRow($this->select()->where('source_variable_id = ?', $source_id)
                                              		->where('target_variable_id = ?', $target_id));
		if(count($is_exists)==0)
		{
			return FALSE;
		}
		else
		{
			return TRUE;
		}
	}

    public function fetchVariablesForPickup($vals = array())
    {
        set_time_limit(400);
        $project_id = (int)$vals["project"];
        $subset_id = null;
        $board_number = null;

        if (strpos($vals['component'], 'board') === 0) {
            $exploded_pair = explode("_", $vals['component']);
            $board_number = (int)$exploded_pair[1];
        } else {
            $exploded_pair = explode("-", $vals["component"]);
            $subset_id = (int)$exploded_pair[1];
        }

        $subset_variables_array = array();
        $sr_no = 1;
        $display_count = 0;
        $current_card_id = 0;
        $previous_card_id = 0;
        $cardSubjectsClass = new CardSubjects();
        $subsetVariablesClass = new SubsetVariables();
        $subsetPanelsClass = new SubsetPanels();
        $cardVariablesClass = new CardVariables();
        $projectsClass = new Projects();
        $current_project_details = $projectsClass->fetchById($project_id);

        if ($board_number) {
            $board = new Board($current_project_details->id, $board_number);
            $subsetPanels = $board->get_subset_panels();

            $cardPanelsRes = mysql_query("SELECT
                                ca.id AS card_id,
                                ca.topps_card_id,
                                cp.id AS card_panel_id,
                                cp.subset_panel_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                pr.id = {$current_project_details->id}
                                AND cp.board = {$board_number}
                                AND ca.active = 1
                            ORDER BY ca.topps_card_id");
        } else {
            $subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subset_id);

            $cardPanelsRes = mysql_query("SELECT
                                ca.id AS card_id,
                                ca.topps_card_id,
                                cp.id AS card_panel_id,
                                cp.subset_panel_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                su.id = {$subset_id}
                                AND ca.active = 1
                            ORDER BY ca.topps_card_id");
        }

        foreach ($subsetPanels as $subsetPanel) {
            $subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($subsetPanel->id);

            if (count($subsetVariables)) {
                $subset_variables_array[$subsetPanel->id] = $subsetVariables;
            }
        }

        $html_page = "
		    <form name=\"frmPickupPerformerTable\" method=\"post\" action=\"\" class=\"basic_filter\">
		    <table>
		    <thead>
		    <tr><th>Target ID</th><th>Subject No</th><th>Source Name</th><th>Target Variable</th><th align=\"center\">Variable Value</th></tr>
		    </thead>
		    <tbody id='fetch_pu_performer_tbody_ele'>
        ";

        while ($cardPanelInfo = mysql_fetch_assoc($cardPanelsRes)) {
            $cardSubjects = $cardSubjectsClass->fetchByCardPanelId($cardPanelInfo['card_panel_id']);

            foreach ($cardSubjects as $cardSubject) {
                $cardSubject->pickup_variable_back = trim($cardSubject->pickup_variable_back);

                if ($cardSubject->pickup_variable_back != '') {
                    $pickup_value = $cardSubject->pickup_variable_back;
                    $source_card_variables = array();

                    if (strpos($pickup_value, "_") === FALSE) {
                        $source_card_topps_id = $pickup_value;

                        if (!empty($source_card_topps_id)) {
                            $source_card_variables = $cardVariablesClass->fetchByToppsCardID($current_project_details["code"], $source_card_topps_id, false, true);
                        }
                    } else {
                        //pickup is from another project card
                        $split_string = explode("_", $pickup_value);
                        $source_project_code = trim($split_string[0]);
                        $source_card_topps_id = trim($split_string[1]);

                        if (!empty($source_project_code) && !empty($source_card_topps_id)) {
                            $source_card_variables = $cardVariablesClass->fetchByToppsCardID($source_project_code, $source_card_topps_id, false, true);
                        }
                    }

                    foreach ($source_card_variables as $source_card_variable) {
                        $current_card_id = $cardPanelInfo['topps_card_id'];
                        $subsetVariables = $subset_variables_array[$cardPanelInfo['subset_panel_id']];
                        $select_menu = "<select class='target_variable_select' name=\"row_" . $sr_no . "\" style=\"margin-left:0\">";
                        $select_menu .= "<option value=\"\">Select Variable</option>";

                        foreach ($subsetVariables as $subsetVariable) {
                            $targetVariable = $cardVariablesClass->fetchByPanelId($cardPanelInfo['card_panel_id'], $subsetVariable->id);

                            if ($targetVariable) {
                                $select_menu .= "<option value=" . $source_card_variable->id . "-" . $targetVariable["id"];

                                if ($this->isPairExists($source_card_variable->id, $targetVariable->id)) {
                                    $select_menu .= " selected";
                                }

                                $select_menu .= ">" . $subsetVariable->name . "</option>";
                            }
                        }

                        $select_menu .= "</select>";
                        $html_page .= "<tr>";

                        if ($current_card_id == $previous_card_id) {
                            $html_page .= "<td  style=\"border-bottom:0px;border-top:0px;\" >&nbsp;</td>";
                        } else {
                            $html_page .= "<td style=\"border-bottom:0px ;border-top:1px solid #d3d3d3;\">" . $cardPanelInfo['topps_card_id'] . "</td>";
                        }

                        $html_page .= "
                                <td class='subject_number_td'>" . $cardSubject->subject_number . "</td>
                                <td class='source_variable_name'>" . $subsetVariablesClass->fetchById($source_card_variable->subset_variable_id)->name . "</td><td>" . $select_menu . "</td><td>" . str_replace("\n", "<br>", htmlentities($source_card_variable->variable_value, ENT_COMPAT | ENT_HTML5, "UTF-8")) . "</td></tr>
                            ";

                        $display_count++;
                        $sr_no++;
                        $previous_card_id = $current_card_id;
                    }
                }
            }
        }

        if ($display_count) {
            $html_page .= "<tr align=\"center\"><td colspan=\"5\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;\" value=\"Perform Pickup\" name=\"btnPickup\" class=\"button2\"></td></tr>";
        } else {
            $html_page .= "<tr><td colspan=\"5\">No card has pick up values</td></tr>";
        }

        $html_page .= "
		    </tbody>
		    </table>
		    <input type=\"hidden\" name=\"rows\" value=\"" . $sr_no . "\">
		    <input type=\"hidden\" name=\"userID\" value=\"" . $vals["userID"] . "\">
		    </form>
        ";

        return $html_page;
    }

    public function fetchFrontVariablesForPickup($vals = array())
    {
        set_time_limit(400);
        $project_id = (int)$vals["project"];
        $subset_id = null;
        $board_number = null;

        if (strpos($vals['component'], 'board') === 0) {
            $exploded_pair = explode("_", $vals['component']);
            $board_number = (int)$exploded_pair[1];
        } else {
            $exploded_pair = explode("-", $vals["component"]);
            $subset_id = (int)$exploded_pair[1];
        }

        $subset_variables_array = array();
        $sr_no = 1;
        $display_count = 0;
        $current_card_id = 0;
        $previous_card_id = 0;
        $cardSubjectsClass = new CardSubjects();
        $subsetVariablesClass = new SubsetVariables();
        $subsetPanelsClass = new SubsetPanels();
        $cardVariablesClass = new CardVariables();
        $projectsClass = new Projects();
        $current_project_details = $projectsClass->fetchById($project_id);

        if ($board_number) {
            $board = new Board($current_project_details->id, $board_number);
            $subsetPanels = $board->get_subset_panels();

            $cardPanelsRes = mysql_query("SELECT
                                ca.id AS card_id,
                                ca.topps_card_id,
                                cp.id AS card_panel_id,
                                cp.subset_panel_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                pr.id = {$current_project_details->id}
                                AND cp.board = {$board_number}
                                AND ca.active = 1
                            ORDER BY ca.topps_card_id");
        } else {
            $subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subset_id);

            $cardPanelsRes = mysql_query("SELECT
                                ca.id AS card_id,
                                ca.topps_card_id,
                                cp.id AS card_panel_id,
                                cp.subset_panel_id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                su.id = {$subset_id}
                                AND ca.active = 1
                            ORDER BY ca.topps_card_id");
        }

        foreach ($subsetPanels as $subsetPanel) {
            $subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($subsetPanel->id);

            if (count($subsetVariables)) {
                $subset_variables_array[$subsetPanel->id] = $subsetVariables;
            }
        }

        $html_page = "
            <form name=\"frmPickupPerformerTable\" method=\"post\" action=\"\" class=\"basic_filter\">
            <table>
            <thead>
            <tr><th>Target ID</th><th>Subject No</th><th>Source Name</th><th>Target Variable</th><th align=\"center\">Variable Value</th></tr>
            </thead>
            <tbody id='fetch_pu_performer_tbody_ele'>
        ";

        while ($cardPanelInfo = mysql_fetch_assoc($cardPanelsRes)) {
            $cardSubjects = $cardSubjectsClass->fetchByCardPanelId($cardPanelInfo['card_panel_id']);

            foreach ($cardSubjects as $cardSubject) {
                $cardSubject->pickup_variable_front = trim($cardSubject->pickup_variable_front);

                if (trim($cardSubject->pickup_variable_front) != '') {
                    $pickup_value = $cardSubject->pickup_variable_front;

                    if (strpos($pickup_value, "_") === FALSE) {
                        $source_card_topps_id = $pickup_value;
                        $source_card_variables = $cardVariablesClass->fetchByToppsCardID($current_project_details["code"], $source_card_topps_id, false, true);
                    } else {
                        //pickup is from another project card
                        $split_string = explode("_", $pickup_value);
                        $source_project_code = $split_string[0];
                        $source_card_topps_id = $split_string[1];
                        $source_card_variables = $cardVariablesClass->fetchByToppsCardID($source_project_code, $source_card_topps_id, false, true);
                    }

                    foreach ($source_card_variables as $source_card_variable) {
                        $current_card_id = $cardPanelInfo['topps_card_id'];
                        $subsetVariables = $subset_variables_array[$cardPanelInfo['subset_panel_id']];
                        $select_menu = "<select class='target_variable_select' name=\"row_" . $sr_no . "\" style=\"margin-left:0\">";
                        $select_menu .= "<option value=\"\">Select Variable</option>";

                        foreach ($subsetVariables as $subsetVariable) {
                            $targetVariable = $cardVariablesClass->fetchByPanelId($cardPanelInfo['card_panel_id'], $subsetVariable->id);
                            $select_menu .= "<option value=" . $source_card_variable->id . "-" . $targetVariable["id"];

                            if ($this->isPairExists($source_card_variable->id, $targetVariable->id)) {
                                $select_menu .= " selected";
                            }

                            $select_menu .= ">" . $subsetVariable->name . "</option>";
                        }

                        $select_menu .= "</select>";
                        $html_page .= "<tr>";

                        if ($current_card_id == $previous_card_id) {
                            $html_page .= "<td  style=\"border-bottom:0px;border-top:0px;\" >&nbsp;</td>";
                        } else {
                            $html_page .= "<td style=\"border-bottom:0px ;border-top:1px solid #d3d3d3;\">" . $cardPanelInfo['topps_card_id'] . "</td>";
                        }

                        $html_page .= "
                                <td class='subject_number_td'>" . $cardSubject->subject_number . "</td>
                                <td class='source_variable_name'>" . $subsetVariablesClass->fetchById($source_card_variable->subset_variable_id)->name . "</td><td>" . $select_menu . "</td><td>" . str_replace("\n", "<br>", htmlentities($source_card_variable->variable_value, ENT_COMPAT | ENT_HTML5, "UTF-8")) . "</td></tr>
                            ";

                        $display_count++;
                        $sr_no++;
                        $previous_card_id = $current_card_id;
                    }
                }
            }
        }

        if ($display_count > 0) {
            $html_page .= "<tr align=\"center\"><td colspan=\"5\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;\" value=\"Perform Pickup\" name=\"btnPickup\" class=\"button2\"></td></tr>";
        } else {
            $html_page .= "<tr><td colspan=\"5\">No card has pick up values</td></tr>";
        }

        $html_page .= "
		    </tbody>
		    </table>
		    <input type=\"hidden\" name=\"rows\" value=\"" . $sr_no . "\">
		    <input type=\"hidden\" name=\"userID\" value=\"" . $vals["userID"] . "\">
		    </form>
        ";

        return $html_page;
    }
	
	public function performVariablePickup($vals = array())
	{
		$cardsVariablesClass = new CardVariables();
		for($i=1; $i<$vals["rows"]; $i++)
		{
			if(!empty($vals["row_".$i]))
			{
				//echo "Pair is - ".$vals["row_".$i]."<br>";
				$exploded_ids = explode("-", $vals["row_".$i]);
				$source_variable_id = $exploded_ids[0];
				$target_variable_id = $exploded_ids[1];
				$source_value = $cardsVariablesClass->fetchById($source_variable_id)->variable_value;
				$is_exists = $cardsVariablesClass->fetchById($target_variable_id);
				if(count($is_exists) > 0)
				{
					//echo "Target variable exists<br>";
					//echo "Source value is - '".$source_value."'<br>";
					$data_array = array(
											"variable_value" => $source_value
										);
					$is_exists->setFromArray($data_array);
					$return_result = $is_exists->save();
					//echo "Target variable updated<br>";
					if(!$this->isPairExists($source_variable_id, $target_variable_id))
					{
						//echo "pair does not exists<br>";
						$this->delete($this->getAdapter()->quoteInto(" target_variable_id = ? ", $target_variable_id));
						//echo "Deleted all pairs with target variable IDs<br>";
						unset($data_array);
						$data_array = array(
												"source_variable_id"	=> $source_variable_id,
												"target_variable_id"	=> $target_variable_id,
												"updated_by"			=> $vals["userID"]
											);
						$insert_id = $this->insert($data_array);
						//echo "New Pair Inserted<br>";
					}
				}
			}
		}
		return "<font color=\"#FF0000\"><strong>All Cards Variables have been picked up successfully</strong></font>";
	}
	
	public function insertVariableMaps($vals = array())
	{
		$updated_by = $vals["userID"];
		//$existing_pairs_array = explode("|", $vals["existing_pairs"]);
		for($i=1; $i<$vals["rows"]; $i++)
		{
			if(isset($vals["row_".$i]) && $vals["row_".$i]!="")
			{
				$source_variable = $vals["row_".$i];
				$target_variable = $vals["target_id_".$i];
				if(!$this->isPairExists($source_variable, $target_variable))
				{
					$data_array = array(
											"source_variable_id" 	=> $source_variable,
											"target_variable_id" 	=> $target_variable,
											"updated_by" 			=> $updated_by
										);
					$insert_id = $this->insert($data_array);
					if($insert_id)
					{
						
					}
					else
					{
						$subsetVariablesClass = new SubsetVariables();
						$variable_details = $subsetVariablesClass->fetchById($source_variable);
						return "<font color=\"#FF0000\"><strong>There was an error while inserting pick up map for '".$variable_details["name"]."'</strong></font>";
					}
				}
			}
			if($vals["row_".$i]=="" && count($this->fetchByTargetVariableId($vals["target_id_".$i]))>0)
			{
				$this->delete($this->getAdapter()->quoteInto(" target_variable_id = ? ", $vals["target_id_".$i]));
			}
		}
		return "<font color=\"#FF0000\"><strong>Pick up map has been inserted successfully</strong></font>";
	}
}

?>