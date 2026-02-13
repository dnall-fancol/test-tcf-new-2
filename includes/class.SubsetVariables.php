<?php

require_once('class.SubsetVariable.php');
require_once('class.Subsets.php');
require_once('class.SubsetPanels.php');
require_once('class.CardPanels.php');
require_once('class.CardVariables.php');
require_once('class.CardSubjects.php');
require_once('class.CardImages.php');
require_once('class.CompositionDataRecords.php');
require_once('class.DataParsers.php');
require_once('class.DashCronAPI.php');
require_once('class.VariableTypes.php');

class SubsetVariables extends TableBaseAbstract
{
    protected $_name = 'subset_variables';
    protected $_rowClass = 'SubsetVariable';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $id
     * @return SubsetVariable[]
     */
    public function fetchBySubsetPanelId($id)
    {
        return $this->fetchAll($this->select()->where('subset_panel_id = ?', $id));
    }

    /**
     * @param int $subsetPanelId
     * @param int $variableTypeId
     * @return SubsetVariable
     */
    public function fetchForDataRepoRequirement($subsetPanelId, $variableTypeId, $onFront, $onBack)
    {
        $q = $this->select()
            ->where('subset_panel_id = ?', $subsetPanelId)
            ->where('variable_type = ?', $variableTypeId)
            ->where("source_table = ''")
            ->where("source_field = ''");

        if ($onFront !== null) {
            $q->where("on_front = ?", $onFront);
        }

        if ($onBack !== null) {
            $q->where("on_back = ?", $onBack);
        }

        return $this->fetchRow($q);
    }

    public function fetchBySubsetPanelIdAndSourceNull($id, $side = null)
    {
        $q = $this->select()->where('subset_panel_id = ?', $id)->where("source_field IS NULL OR source_field=''");
        if ($side) {
            if (stripos($side, 'F') !== false)
                $q->where("on_front = 1");
            else
                $q->where("on_back = 1");
        }
        return $this->fetchAll($q);
    }

    public function fetchFrontNonSourcedVariables($subset_panel_id)
    {
        return $this->fetchAll($this->select()->where('subset_panel_id = ?', $subset_panel_id)->where('on_front')->where("source_field IS NULL OR source_field=''"));
    }

    public function fetchBackNonSourcedVariables($subset_panel_id)
    {
        return $this->fetchAll($this->select()->where('subset_panel_id = ?', $subset_panel_id)->where('on_back')->where("source_field IS NULL OR source_field=''"));
    }

    public function fetchMissingCountWithSourceNull($subset_panel_id, $card_panel_id)
    {
        $subsetVariables = $this->fetchAll($this->select()->where('subset_panel_id = ?', $subset_panel_id)->where("source_field IS NULL OR source_field=''"));
        if (count($subsetVariables) == 0) {
            return 0;
        } else {
            $count = 0;
            $cardVariablesClass = new CardVariables();
            foreach ($subsetVariables as $subsetVariable) {
                $cardVariable = $cardVariablesClass->fetchByPanelId($card_panel_id, $subsetVariable->id);
                if ($cardVariable["variable_value"] == "") {
                    $count++;
                }
            }
            return $count;
        }
    }

    public function fetchBySubsetPanelIdAndSourceNotNull($id, $source_table = null, $side = null)
    {
        $q = $this->select()->where('subset_panel_id = ?', $id);
        if ($source_table) {
            $q->where("source_table = ?", $source_table);
        } else {
            $q->where("source_table!=''");
        }
        if ($side) {
            if (stripos($side, 'F') !== false)
                $q->where("on_front = 1");
            else
                $q->where("on_back = 1");
        }
        return $this->fetchAll($q);
    }

    public function fetchMissingCountWithSourceNotNull($subset_panel_id, $card_panel_id)
    {
        $subsetVariables = $this->fetchAll($this->select()->where('subset_panel_id = ?', $subset_panel_id)->where("source_field!=''"));
        if (count($subsetVariables) == 0) {
            return 0;
        } else {
            $count = 0;
            $cardVariablesClass = new CardVariables();
            foreach ($subsetVariables as $subsetVariable) {
                $cardVariable = $cardVariablesClass->fetchByPanelId($card_panel_id, $subsetVariable->id);
                if ($cardVariable["variable_value"] == "") {
                    $count++;
                }
            }
            return $count;
        }
    }

    public function fetchBySubset($subsetId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('sp' => 'subset_panels'), array())
            ->join(array('sv' => 'subset_variables'), 'sp.id = sv.subset_panel_id')
            ->where('sp.subset_id = ?', $subsetId);
        return $this->fetchAll($sel);
    }

    public function fetchBySubsetAndVariableType($subsetId, $subsetVariableTypeId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('sp' => 'subset_panels'), array())
            ->join(array('sv' => 'subset_variables'), 'sp.id = sv.subset_panel_id')
            ->where('sp.subset_id = ?', $subsetId)
            ->where('sv.variable_type = ?', $subsetVariableTypeId);

        return $this->fetchAll($sel);
    }

    public function fetchBySubsetPanelAndVariableType($subsetPanelId, $subsetVariableTypeId)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('sp' => 'subset_panels'), array())
            ->join(array('sv' => 'subset_variables'), 'sp.id = sv.subset_panel_id')
            ->where('sp.id = ?', $subsetPanelId)
            ->where('sv.variable_type = ?', $subsetVariableTypeId);

        return $this->fetchAll($sel);
    }

    public function fetchBySubsetProjectVariable($subsetId, $projectVariableId)
    {
        return $this->fetchRow($this->select()->where('subset_id = ?', $subsetId)
            ->where('project_variable_id = ?', $projectVariableId));
    }

    public function fetchBySubsetAndType($subsetId, $type)
    {
        return $this->fetchAll($this->select()->where('subset_id = ?', $subsetId)
            ->where('type = ?', $type));
    }

    public function fetchSourceTables()
    {
        return array("card_subjects", "card_images", "variable_values", "card_panels");
    }

    public function fetchBySubsetPanelAndName($subpanelID, $name)
    {
        return $this->fetchRow($this->select()->where('subset_panel_id = ?', $subpanelID)
            ->where('name = ?', $name));
    }

    public function insertSubsetVariable($vals = array())
    {
        if (empty($vals["subpanelID"])) {
            return "<font color=\"#FF0000\"><b>Required parameter missing : subpanelID</b></font>";
        }
        if (empty($vals["name"])) {
            return "<font color=\"#FF0000\"><b>Please enter name</b></font>";
        }
        if (empty($vals["source_table"]) && empty($vals["variable_type"])) {
            return "<font color=\"#FF0000\"><b>Please select variable type</b></font>";
        }
        /*if(empty($vals["source_table"]))
		{
			return "<font color=\"#FF0000\"><b>Please select source table</b></font>";
		}*/
        /*if(empty($vals["source_field"]))
		{
			return "<font color=\"#FF0000\"><b>Please enter source field</b></font>";
		}*/
        if (!empty($vals["source_table"]) && empty($vals["source_field"])) {
            return "<font color=\"#FF0000\"><b>Please select source field</b></font>";
        }
        if (empty($vals["source_position"])) {
            return "<font color=\"#FF0000\"><b>Please enter source position</b></font>";
        }
        if (!empty($vals["source_position"])) {
            if (strlen($vals["source_position"]) > 2) {
                return "<font color=\"#FF0000\"><b>Source position can be of maximum two characters only</b></font>";
            }
        }
        if ($vals["source_table"] == "card_images") {
            if (!preg_match("/(F|B)([1-9])/", $vals["source_position"])) {
                return "<font color=\"#FF0000\"><b>Source position can be F1/2/3 or B1/2/3 only</b></font>";
            }
        } else {
            if (!is_numeric($vals["source_position"])) {
                return "<font color=\"#FF0000\"><b>Source position can be numeric only</b></font>";
            }
        }
        if (empty($vals["data_field"])) {
            return "<font color=\"#FF0000\"><b>Please select data field</b></font>";
        }
        /*if(empty($vals["parse_method"]))
		{
			return "<font color=\"#FF0000\"><b>Please enter parse method</b></font>";
		}*/
        if (empty($vals["plate_no"])) {
            return "<font color=\"#FF0000\"><b>Please enter plate number</b></font>";
        } else {
            if (!is_numeric($vals["plate_no"])) {
                return "<font color=\"#FF0000\"><b>Plate number can be numeric only</b></font>";
            }
        }
        if (empty($vals["variable_position"])) {
            return "<font color=\"#FF0000\"><b>Please select variable position</b></font>";
        }
        $subsetPanelsClass = new SubsetPanels();
        $is_exists = $subsetPanelsClass->fetchById($vals["subpanelID"]);
        if (count($is_exists) == 0) {
            return "<font color=\"#FF0000\"><b>Subset panel ID is not valid</b></font>";
        }
        if (isset($vals["is_csv"])) {
            $is_csv = 1;
        } else {
            $is_csv = 0;
        }
        $on_front = 0;
        $on_back = 0;
        if ($vals["variable_position"] == "both") {
            $on_front = 1;
            $on_back = 1;
        } else if ($vals["variable_position"] == "front") {
            $on_front = 1;
        } else {
            $on_back = 1;
        }
        if (!empty($vals["source_table"]) && empty($vals["variable_type"])) {
            $variable_type_id = 1;
        } else {
            $variable_type_id = $vals["variable_type"];
        }
        $data_array = array(
            "subset_panel_id" => $vals["subpanelID"],
            "name" => $vals["name"],
            "variable_type" => $variable_type_id,
            "source_table" => $vals["source_table"],
            "source_field" => $vals["source_field"],
            "source_position" => $vals["source_position"],
            "composition_data_target_field" => $vals["data_field"],
            "is_csv" => $is_csv,
            "plate_number" => $vals["plate_no"],
            "data_parser_method" => $vals["parse_method"],
            "on_front" => $on_front,
            "on_back" => $on_back,
            "updated_by" => $vals["userID"]
        );
        $insert_id = $this->insert($data_array);
        if ($insert_id) {
            $cardPanelsClass = new CardPanels();
            $cardVariablesClass = new CardVariables();
            $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($vals["subpanelID"]);
            foreach ($cardPanels as $cardPanel) {
                $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel['id'], $insert_id);
                if (count($cardVariable) == 0) {
                    unset($data_array);
                    $data_array = array(
                        "card_panel_id" => $cardPanel['id'],
                        "subset_variable_id" => $insert_id,
                        "updated_by" => $vals["userID"]
                    );
                    $cardVariablesClass->insert($data_array);
                }
            }

            if ($is_exists) {
                DashCronAPI::create_refresh_queue_entry_by_subset($is_exists->subset_id, false, 140);
            }

            return "<font color=\"#FF0000\"><b>Data has been entered successfully</b></font>";
        } else {
            return "<font color=\"#FF0000\"><b>Data has not been inserted, please try again</b></font>";
        }
    }

    public function insertTeamVariables($vals = array())
    {
        if (empty($vals["subpanelID"])) {
            return "<font color=\"#FF0000\"><b>Required parameter missing : subpanelID</b></font>";
        }
        if (empty($vals["add"])) {
            return "<font color=\"#FF0000\"><b>Please select variable(s) to add</b></font>";
        }
        if (empty($vals["no"])) {
            return "<font color=\"#FF0000\"><b>Please select no of variable(s) to be added</b></font>";
        }
        $subsetPanelsClass = new SubsetPanels();
        $is_exists = $subsetPanelsClass->fetchById($vals["subpanelID"]);
        if (count($is_exists) == 0) {
            return "<font color=\"#FF0000\"><b>Subset panel ID is not valid</b></font>";
        }
        $data_array = array();
        switch ($vals["add"]) {
            case "name":
                $name_result = $this->insertTeamName($vals["subpanelID"], $vals["no"], $vals["userID"]);
                if ($name_result) {
                    return "<font color=\"#FF0000\"><b>Team name has been inserted successfully</b></font>";
                } else {
                    return "<font color=\"#FF0000\"><b>Team name has not been inserted successfully</b></font>";
                }
                break;
            case "mark":
                $mark_result = $this->insertTeamMark($vals["subpanelID"], $vals["no"], $vals["userID"]);
                if ($mark_result) {
                    return "<font color=\"#FF0000\"><b>Team mark has been inserted successfully</b></font>";
                } else {
                    return "<font color=\"#FF0000\"><b>Team mark has not been inserted successfully</b></font>";
                }
                break;
            case "city":
                $city_result = $this->insertTeamCity($vals["subpanelID"], $vals["no"], $vals["userID"]);
                if ($city_result) {
                    return "<font color=\"#FF0000\"><b>Team city has been inserted successfully</b></font>";
                } else {
                    return "<font color=\"#FF0000\"><b>Team city has not been inserted successfully</b></font>";
                }
                break;
            case "all":
                $name_result = $this->insertTeamName($vals["subpanelID"], $vals["no"], $vals["userID"]);
                if ($name_result) {
                    $mark_result = $this->insertTeamMark($vals["subpanelID"], $vals["no"], $vals["userID"]);
                    if ($mark_result) {
                        $city_result = $this->insertTeamCity($vals["subpanelID"], $vals["no"], $vals["userID"]);
                        if ($city_result) {
                            return "<font color=\"#FF0000\"><b>Team city,mark,name has been inserted successfully</b></font>";
                        } else {
                            return "<font color=\"#FF0000\"><b>Team name,mark has been inserted successfully, but city has not been inserted</b></font>";
                        }
                    } else {
                        return "<font color=\"#FF0000\"><b>Team name has been inserted successfully, but mark and city has not been inserted</b></font>";
                    }
                } else {
                    return "<font color=\"#FF0000\"><b>Team city,mark,name has not been inserted successfully</b></font>";
                }
                break;
            default:
                return "<font color=\"#FF0000\"><b>Error in recognizing selection please try again</b></font>";

                break;
        }
    }

    public function insertSubjectVariables($vals = array())
    {
        if (empty($vals["subpanelID"])) {
            return "<font color=\"#FF0000\"><b>Required parameter missing : subpanelID</b></font>";
        }
        if (empty($vals["no_subject"])) {
            return "<font color=\"#FF0000\"><b>Please select no of variable(s) to be added</b></font>";
        }
        $subsetPanelsClass = new SubsetPanels();
        $is_exists = $subsetPanelsClass->fetchById($vals["subpanelID"]);
        if (count($is_exists) == 0) {
            return "<font color=\"#FF0000\"><b>Subset panel ID is not valid</b></font>";
        }
        if (!empty($vals["first_name"])) {
            $result = $this->insertFirstName($vals["subpanelID"], $vals["no_subject"], $vals["userID"]);
            if (!$result) {
                return "<font color=\"#FF0000\"><b>Error in inserting First Name, Please try again</b></font>";
            }
        }
        if (!empty($vals["last_name"])) {
            $result = $this->insertLastName($vals["subpanelID"], $vals["no_subject"], $vals["userID"]);
            if (!$result) {
                return "<font color=\"#FF0000\"><b>Error in inserting Last Name, Please try again</b></font>";
            }
        }
        if (!empty($vals["position"])) {
            $result = $this->insertPosition($vals["subpanelID"], $vals["no_subject"], $vals["userID"]);
            if (!$result) {
                return "<font color=\"#FF0000\"><b>Error in inserting Position, Please try again</b></font>";
            }
        }
        if (!empty($vals["team"])) {
            $result = $this->insertTeam($vals["subpanelID"], $vals["no_subject"], $vals["userID"]);
            if (!$result) {
                return "<font color=\"#FF0000\"><b>Error in inserting Team, Please try again</b></font>";
            }
        }
        return "<font color=\"#FF0000\"><b>Variable(s) have been inserted successfully</b></font>";
    }

    public function insertStatsBodyVitals($vals = array())
    {
        if (empty($vals["subpanelID"])) {
            return "<font color=\"#FF0000\"><b>Required parameter missing : subpanelID</b></font>";
        }
        if (empty($vals["body"]) && empty($vals["stats"]) && empty($vals["vitals"])) {
            return "<font color=\"#FF0000\"><b>Please select at least one variable to add</b></font>";
        }
        if (!empty($vals["body"])) {
            $data_array = array(
                "subset_panel_id" => $vals["subpanelID"],
                "name" => "Body Copy",
                "source_table" => "",
                "source_field" => "",
                "source_position" => "1",
                "composition_data_target_field" => "",
                "is_csv" => "0",
                "plate_number" => "1",
                "data_parser_method" => "",
                "on_front" => "0",
                "on_back" => "1",
                "updated_by" => $vals["userID"]
            );
            $insert_id = $this->insert($data_array);
            if ($insert_id) {
                $cardPanelsClass = new CardPanels();
                $cardVariablesClass = new CardVariables();
                $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($vals["subpanelID"]);
                foreach ($cardPanels as $cardPanel) {
                    $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                    if (count($cardVariable) == 0) {
                        unset($data_array);
                        $data_array = array(
                            "card_panel_id" => $cardPanel["id"],
                            "subset_variable_id" => $insert_id,
                            "updated_by" => $vals["userID"]
                        );
                        $cardVariablesClass->insert($data_array);
                    }
                }
            } else {
                return "<font color=\"#FF0000\"><b>Error while inserting Body Copy</b></font>";
            }
        }
        if (!empty($vals["stats"])) {
            unset($data_array);
            $data_array = array(
                "subset_panel_id" => $vals["subpanelID"],
                "name" => "Stats",
                "source_table" => "",
                "source_field" => "",
                "source_position" => "1",
                "composition_data_target_field" => "",
                "is_csv" => "1",
                "plate_number" => "1",
                "data_parser_method" => "",
                "on_front" => "0",
                "on_back" => "1",
                "updated_by" => $vals["userID"]
            );
            $insert_id = $this->insert($data_array);
            if ($insert_id) {
                $cardPanelsClass = new CardPanels();
                $cardVariablesClass = new CardVariables();
                $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($vals["subpanelID"]);
                foreach ($cardPanels as $cardPanel) {
                    $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                    if (count($cardVariable) == 0) {
                        unset($data_array);
                        $data_array = array(
                            "card_panel_id" => $cardPanel["id"],
                            "subset_variable_id" => $insert_id,
                            "updated_by" => $vals["userID"]
                        );
                        $cardVariablesClass->insert($data_array);
                    }
                }
            } else {
                $response_string = "<font color=\"#FF0000\"><b>";
                if (!empty($vals["body"])) {
                    $response_string .= "Body Copy is inserted, ";
                }
                $response_string .= "Error while inserting Stats</b></font>";
                return $response_string;
            }
        }
        if (!empty($vals["vitals"])) {
            unset($data_array);
            $data_array = array(
                "subset_panel_id" => $vals["subpanelID"],
                "name" => "Vitals",
                "source_table" => "",
                "source_field" => "",
                "source_position" => "1",
                "composition_data_target_field" => "",
                "is_csv" => "1",
                "plate_number" => "1",
                "data_parser_method" => "",
                "on_front" => "0",
                "on_back" => "1",
                "updated_by" => $vals["userID"]
            );
            $insert_id = $this->insert($data_array);
            if ($insert_id) {
                $cardPanelsClass = new CardPanels();
                $cardVariablesClass = new CardVariables();
                $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($vals["subpanelID"]);
                foreach ($cardPanels as $cardPanel) {
                    $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                    if (count($cardVariable) == 0) {
                        unset($data_array);
                        $data_array = array(
                            "card_panel_id" => $cardPanel["id"],
                            "subset_variable_id" => $insert_id,
                            "updated_by" => $vals["userID"]
                        );
                        $cardVariablesClass->insert($data_array);
                    }
                }
                $response_string .= "Vitals ";
            } else {
                $response_string = "<font color=\"#FF0000\"><b>";
                if (!empty($vals["body"])) {
                    $response_string .= "Body Copy is inserted, ";
                }
                if (!empty($vals["stats"])) {
                    $response_string .= " Stats is inserted, ";
                }
                $response_string .= "Error while inserting Vitals</b></font>";
                return $response_string;
            }
        }
        return "<font color=\"#FF0000\"><b>Variable(s) has been inserted successfully</b></font>";
    }

    public function updateSubsetVariable($vals = array())
    {
        $row = $vals["row"];
        if (empty($vals["subpanelID"])) {
            return "<font color=\"#FF0000\"><b>Required parameter missing : subpanelID</b></font>";
        }
        if (empty($vals["name_" . $row])) {
            return "<font color=\"#FF0000\"><b>Please enter name</b></font>";
        }
        if (empty($vals["source_table_" . $row]) && empty($vals["variable_type_" . $row])) {
            return "<font color=\"#FF0000\"><b>Please select variable type</b></font>";
        }
        /*if(empty($vals["source_table_".$row]))
		{
			return "<font color=\"#FF0000\"><b>Please select source table</b></font>";
		}*/
        /*if(empty($vals["source_field_".$row]))
		{
			return "<font color=\"#FF0000\"><b>Please enter source field</b></font>";
		}*/
        if (!empty($vals["source_table_" . $row]) && empty($vals["source_field_" . $row])) {
            return "<font color=\"#FF0000\"><b>Please select source field</b></font>";
        }
        if (empty($vals["source_position_" . $row])) {
            return "<font color=\"#FF0000\"><b>Please enter source position</b></font>";
        }
        if (!empty($vals["source_position_" . $row])) {
            if (strlen($vals["source_position_" . $row]) > 2) {
                return "<font color=\"#FF0000\"><b>Source position can be of maximum two characters only</b></font>";
            }
        }
        if ($vals["source_table_" . $row] == "card_images") {
            if (!preg_match("/(F|B)([1-9])/", $vals["source_position_" . $row])) {
                return "<font color=\"#FF0000\"><b>Source position can be F1/2/3 or B1/2/3 only</b></font>";
            }
        } else {
            if (!is_numeric($vals["source_position_" . $row])) {
                return "<font color=\"#FF0000\"><b>Source position can be numeric only</b></font>";
            }
        }
        if (empty($vals["data_field_" . $row])) {
            return "<font color=\"#FF0000\"><b>Please select data field</b></font>";
        }
        if (empty($vals["plate_no_" . $row])) {
            return "<font color=\"#FF0000\"><b>Please enter plate number</b></font>";
        } else {
            if (!is_numeric($vals["plate_no_" . $row])) {
                return "<font color=\"#FF0000\"><b>Plate number can be numberic only</b></font>";
            }
        }
        if (empty($vals["variable_position_" . $row])) {
            return "<font color=\"#FF0000\"><b>Please select variable position</b></font>";
        }
        $subsetPanelsClass = new SubsetPanels();
        $is_exists = $subsetPanelsClass->fetchById($vals["subpanelID"]);
        if (count($is_exists) == 0) {
            return "<font color=\"#FF0000\"><b>Subset panel ID is not valid</b></font>";
        }
        if (isset($vals["is_csv_" . $row])) {
            $is_csv = 1;
        } else {
            $is_csv = 0;
        }
        $on_front = 0;
        $on_back = 0;
        if ($vals["variable_position_" . $row] == "both") {
            $on_front = 1;
            $on_back = 1;
        } else if ($vals["variable_position_" . $row] == "front") {
            $on_front = 1;
        } else {
            $on_back = 1;
        }
        if (!empty($vals["source_table_" . $row]) && empty($vals["variable_type_" . $row])) {
            $variable_type_id = 1;
        } else {
            $variable_type_id = $vals["variable_type_" . $row];
        }
        $data_array = array(
            "name" => $vals["name_" . $row],
            "variable_type" => $variable_type_id,
            "source_table" => $vals["source_table_" . $row],
            "source_field" => $vals["source_field_" . $row],
            "source_position" => $vals["source_position_" . $row],
            "composition_data_target_field" => $vals["data_field_" . $row],
            "is_csv" => $is_csv,
            "plate_number" => $vals["plate_no_" . $row],
            "data_parser_method" => $vals["parser_method_" . $row],
            "on_front" => $on_front,
            "on_back" => $on_back,
            "updated_by" => $vals["userID"]
        );
        $where = $this->getAdapter()->quoteInto('id = ?', $row);
        try {
            $update = $this->update($data_array, $where);
            return "<font color=\"#FF0000\"><b>Data has been updated successfully</b></font>";
        } catch (Exception $e) {

            return "<font color=\"#FF0000\"><b>Data has not been updated, please try again</b></font>";
        }
    }

    public function uploadSubsetVariables($vals = array())
    {
        $subsetPanelsClass = new SubsetPanels();
        $is_exists = $subsetPanelsClass->fetchById($vals["subpanelID"]);
        if (count($is_exists) == 0) {
            //return "<font color=\"#FF0000\"><b>Subset panel ID is not valid</b></font>";
        }
        $file_name = basename($_FILES['ADOR_file']['name']);
        if ($file_name == "") {
            return "<font color=\"#FF0000\"><b>Please select file to upload</b></font>";
        }
        $file_name_array = explode(".", $file_name);
        if (count($file_name_array) != 2) {
            return "<font color=\"#FF0000\"><b>File name is invalid</b></font>";
        }
        if (strtolower($file_name_array[1]) != "zip" && strtolower($file_name_array[1]) != "dpkg" && strtolower($file_name_array[1]) != "xml") {
            return "<font color=\"#FF0000\"><b>You can upload zip/dpkg/xml file</b></font>";
        }
        $target_path = PATH_DOCUMENT_PARSER . $file_name;
        if (move_uploaded_file($_FILES['ADOR_file']['tmp_name'], $target_path)) {
            $source_tables = $this->fetchSourceTables();
            $compositionDataRecordsClass = new CompositionDataRecords();
            $data_parse_methods = get_class_methods("DataParsers");
            $compositionDataRecords = $compositionDataRecordsClass->getCols();
            $data_field = array();
            $data_field_name = array();
            $ador_exists = TRUE;
            $objDOM = new DOMDocument();
            //$data_field_not_defined = array();
            $no = 1;
            foreach ($compositionDataRecords as $record) {
                if ($no > 19) {
                    array_push($data_field, $record["COLUMN_NAME"]);
                }
                $no++;
            }
            sort($data_field, SORT_STRING);
            $mapped_variables = array();
            $mapped_variables_name = array();
            $existingVariables = $this->fetchBySubsetPanelId($vals["subpanelID"]);
            foreach ($existingVariables as $existingVariable) {
                array_push($mapped_variables, $existingVariable->composition_data_target_field);
                $mapped_variables_name[$existingVariable->composition_data_target_field] = $existingVariable->name;
            }
            if (strtolower($file_name_array[1]) == "zip" || strtolower($file_name_array[1]) == "dpkg") {
                $zip = new ZipArchive();
                $res = $zip->open($target_path);
                if ($res === TRUE) {
                    $zip->extractTo(PATH_DOCUMENT_PARSER . "temp_archive/");
                    $zip->close();
                    if (file_exists(PATH_DOCUMENT_PARSER . "temp_archive/Document/ADORInfo.xml")) {
                        $objDOM = new DOMDocument();
                        $data_field_name = array();
                        $response_string = "";
                        $objDOM->load(PATH_DOCUMENT_PARSER . "temp_archive/Document/ADORInfo.xml");
                        $pages = $objDOM->getElementsByTagName("PAGE");
                        if ($pages->length == 0) {
                            $ador_exists = FALSE;
                        } else {
                            foreach ($pages as $page) {
                                $adors = $page->getElementsByTagName("ADOR");
                                if ($adors->length == 0) {
                                    $ador_exists = FALSE;
                                    continue;
                                } else {
                                    foreach ($adors as $ador) {
                                        if (!in_array($ador->getAttribute("NAME"), $data_field_name)) {
                                            /*if(!in_array($ador->getAttribute("NAME"), $data_field))
											{
												array_push($data_field_not_defined, $ador->getAttribute("NAME"));
											}*/
                                            array_push($data_field_name, $ador->getAttribute("NAME"));
                                        }
                                    }
                                    $ador_exists = TRUE;
                                }
                            }
                        }
                    }
                    if ($ador_exists === FALSE && file_exists(PATH_DOCUMENT_PARSER . "temp_archive/Document/xmpie.sig")) {
                        $response_string = "";
                        $objDOM->load(PATH_DOCUMENT_PARSER . "temp_archive/Document/xmpie.sig");
                        $pages = $objDOM->getElementsByTagName("REQ_DYNOBJ_DESCS");
                        if ($pages->length == 0) {
                            return "<font color=\"#FF0000\"><b>Uploaded XML file is not in proper format - No 'REQ_DYNOBJ_DESCS' Tag</b></font>";
                        }
                        foreach ($pages as $page) {
                            $adors = $page->getElementsByTagName("DYNOBJ_DESC");
                            if ($adors->length == 0) {
                                return "<font color=\"#FF0000\"><b>Uploaded XML file is not in proper format - No 'DYNOBJ_DESC' tag in one of the 'REQ_DYNOBJ_DESCS' tag</b></font>";
                            }
                            foreach ($adors as $ador) {
                                if (!in_array($ador->getAttribute("Name"), $data_field_name)) {
                                    /*if(!in_array($ador->getAttribute("Name"), $data_field))
									{
										array_push($data_field_not_defined, $ador->getAttribute("Name"));
									}*/
                                    array_push($data_field_name, $ador->getAttribute("Name"));
                                }
                            }
                        }
                    } else {
                        unlink($target_path);
                        $result = $this->rrmdir(PATH_DOCUMENT_PARSER . "temp_archive");
                        return "<font color=\"#FF0000\"><b>ADORInfo.xml or xmpie.sig file does not exists into archive uploaded</b></font>";
                    }
                    unlink($target_path);
                    $result = $this->rrmdir(PATH_DOCUMENT_PARSER . "temp_archive");
                } else {
                    unlink($target_path);
                    $result = $this->rrmdir(PATH_DOCUMENT_PARSER . "temp_archive");
                    return "<font color=\"#FF0000\"><b>Error in opening zip file, please try again</b></font>";
                }
            } else if (strtolower($file_name_array[1]) == "xml") {
                $objDOM->load($target_path);
                $pages = $objDOM->getElementsByTagName("PAGE");
                if (count($pages) == 0) {
                    return "<font color=\"#FF0000\"><b>Uploaded XML file is not in proper format - No 'PAGE' Tag</b></font>";
                }
                foreach ($pages as $page) {
                    $adors = $page->getElementsByTagName("ADOR");
                    if (count($adors) == 0) {
                        return "<font color=\"#FF0000\"><b>Uploaded XML file is not in proper format - No 'ADOR' tag in one of the 'PAGE'</b></font>";
                    }
                    foreach ($adors as $ador) {
                        if (!in_array($ador->getAttribute("NAME"), $data_field_name)) {
                            /*if(!in_array($ador->getAttribute("NAME"), $data_field))
							{
								array_push($data_field_not_defined, $ador->getAttribute("NAME"));
							}*/
                            array_push($data_field_name, $ador->getAttribute("NAME"));
                        }
                    }
                }
                unlink($target_path);
            }
            /*if(count($data_field_not_defined)>0)
			{
				$response = "<font color=\"#FF0000\"><b>ADORInfo.xml file can not be processed as it contains following undefined data target field(s)</font>";
				for($i=0, $max=count($data_field_not_defined); $i<$max; $i++)
				{
					$response .= "<br>".$data_field_not_defined[$i];
				}
				$response .= "</b>";
				return $response;
			}*/
            $response_string = "";
            $response_string .= "<form id=\"form\" name=\"frmUpdateSubsetPanelVariable\" method=\"post\" action=\"\">";
            $response_string .= "<input type=\"hidden\" name=\"subpanelID\" id=\"subpanelID\" value=\"" . $vals["subpanelID"] . "\">";
            $response_string .= "<div align=\"center\">";
            $response_string .= "<fieldset style=\"border: 2px solid #781351;width: 85em;align:center;\">";
            $response_string .= "<legend style=\"background: #ffa20c;border: 2px solid #781351;padding: 2px 6px\"><strong>Add Variables Information</strong></legend>";
            $response_string .= "<table align=\"center\" border=\"0\" cellpadding=\"3\" cellpadding=\"3\">";
            $response_string .= "<tr bgcolor=\"#354B8F\">";
            $response_string .= "<th><font color=\"#FFFFFF\">Field</font></th>";
            $response_string .= "<th><font color=\"#FFFFFF\">Composition Data Target Field</font></th>";
            $response_string .= "<th><font color=\"#FFFFFF\">Name</font></th>";
            $response_string .= "<th><font color=\"#FFFFFF\">Source Table</font></th>";
            $response_string .= "<th><font color=\"#FFFFFF\">Source Field</font></th>";
            $response_string .= "<th><font color=\"#FFFFFF\">Source Position</font></th>";
            $response_string .= "<th><font color=\"#FFFFFF\">Is CSV?</font></th>";
            $response_string .= "<th><font color=\"#FFFFFF\">Data Parser Method</font></th>";
            $response_string .= "</tr>";
            $sr_no = 1;
            for ($i = 0, $max = count($data_field_name); $i < $max; $i++) {
                if (!in_array($data_field_name[$i], $mapped_variables)) {
                    $bgcolor = (($sr_no % 2) == 0) ? "#FFF7DF" : "#EFEFEF";
                    $response_string .= "<tr bgcolor=\"" . $bgcolor . "\">";
                    $response_string .= "<td align=\"center\">" . $data_field_name[$i] . "</td>";
                    $response_string .= "<td align=\"center\"><select name=\"target_field_" . $sr_no . "\" id=\"target_field_" . $sr_no . "\">";
                    $response_string .= "<option value=\"\">------------ Ignore ------------</option>";
                    for ($j = 0, $max_j = count($data_field); $j < $max_j; $j++) {
                        if (!in_array($data_field[$j], $mapped_variables)) {
                            $response_string .= "<option value=\"" . $data_field[$j] . "\"";
                            if ($data_field[$j] == $data_field_name[$i]) {
                                $response_string .= " selected";
                            }
                            $response_string .= ">" . $data_field[$j] . "</option>";
                        }
                    }
                    $response_string .= "</select></td>";
                    $response_string .= "<td align=\"center\"><input type=\"text\" name=\"name_" . $sr_no . "\" id=\"name_" . $sr_no . "\" value=\"" . $data_field_name[$i] . "\"></td>";
                    $response_string .= "<td align=\"center\">";
                    $response_string .= "<select name=\"source_table_" . $sr_no . "\" id=\"source_table_" . $sr_no . "\" onchange=\"fetchSourceFieldOptions('" . $sr_no . "','" . $vals["subpanelID"] . "')\">";
                    $response_string .= "<option value=\"\">Select Source Table</option>";
                    for ($j = 0, $max_j = count($source_tables); $j < $max_j; $j++) {
                        $response_string .= "<option value=\"" . $source_tables[$j] . "\">" . $source_tables[$j] . "</option>";
                    }
                    $response_string .= "</select>";
                    $response_string .= "</td>";
                    $response_string .= "<td align=\"center\">";
                    $response_string .= "<div id=\"divSourceField_" . $sr_no . "\">";
                    $response_string .= "<select name=\"source_field_" . $sr_no . "\" id=\"source_field_" . $sr_no . "\">";
                    $response_string .= "<option value=\"\">Select Source Field</option>";
                    $response_string .= "</select>";
                    $response_string .= "</div>";
                    $response_string .= "</td>";
                    $response_string .= "<td align=\"center\"><input type=\"text\" size=\"1\" name=\"source_position_" . $sr_no . "\" id=\"source_position_" . $sr_no . "\"></td>";
                    $response_string .= "<td align=\"center\"><input type=\"checkbox\" name=\"is_csv_" . $sr_no . "\" id=\"is_csv_" . $sr_no . "\"></td>";
                    $response_string .= "<td align=\"center\">";
                    $response_string .= "<select name=\"parser_method_" . $sr_no . "\" id=\"parser_method_" . $sr_no . "\">";
                    $response_string .= "<option value=\"\">Select Parse Method</option>";
                    for ($k = 0, $max_k = count($data_parse_methods); $k < $max_k; $k++) {
                        $response_string .= "<option value=\"" . $data_parse_methods[$k] . "\">" . $data_parse_methods[$k] . "</option>";
                    }
                    $response_string .= "</select>";
                    $response_string .= "</td>";
                    $response_string .= "</tr>";
                    $sr_no++;
                }
            }
            $response_string .= "<tr bgcolor=\"#354B8F\"><td align=\"center\" colspan=\"8\"><input type=\"submit\" name=\"updateValues\" id=\"addVariable\" value=\"Update Values\" onclick=\"return validateFrmUpdateSubsetPanelVariable();\"></td></tr>";
            $response_string .= "</table>";
            if (count($mapped_variables) > 0) {
                $response_string .= "<br><hr><br>";
                $response_string .= "<table align=\"center\" border=\"0\" cellpadding=\"3\" cellpadding=\"3\">";
                $response_string .= "<tr bgcolor=\"#354B8F\">";
                $response_string .= "<th colspan=\"2\"><font color=\"#FFFFFF\">Following target field(s) are already mapped for this subset panel</font></th>";
                $response_string .= "</tr>";
                $response_string .= "<tr bgcolor=\"#354B8F\">";
                $response_string .= "<th><font color=\"#FFFFFF\">Composition Data Target Field</font></th>";
                $response_string .= "<th><font color=\"#FFFFFF\">Name</font></th>";
                $response_string .= "</tr>";
                for ($i = 0, $max = count($mapped_variables); $i < $max; $i++) {
                    $bgcolor = ((($i + 1) % 2) == 0) ? "#FFF7DF" : "#EFEFEF";
                    $response_string .= "<tr bgcolor=\"" . $bgcolor . "\"><td>" . $mapped_variables[$i] . "</td><td>" . $mapped_variables_name[$mapped_variables[$i]] . "</td></tr>";
                }
                $response_string .= "</table>";
            }
            $response_string .= "</fieldset>";
            $response_string .= "</div>";
            $response_string .= "<input type=\"hidden\" name=\"row\" id=\"row\" value=\"" . ($sr_no - 1) . "\">";
            $response_string .= "</form>";
            return $response_string;
        } else {
            return "<font color=\"#FF0000\"><b>Error in uploading file, please try again</b></font>";
        }
    }

    public function insertSubsetVariables($vals = array())
    {
        $data_array = array();
        if ($vals["subpanelID"] == "") {
            return "<font color=\"#FF0000\"><b>Missing required parameter ; subpanelID</b></font>";
        }
        $subsetPanelsClass = new SubsetPanels();
        $is_exists = $subsetPanelsClass->fetchById($vals["subpanelID"]);
        if (count($is_exists) == 0) {
            //return "<font color=\"#FF0000\"><b>Subset panel ID is not valid</b></font>";
        }
        for ($i = 1; $i <= $vals["row"]; $i++) {
            unset($data_array);
            if ($vals["target_field_" . $i] != "") {
                if (isset($vals["is_csv_" . $i])) {
                    $is_csv = 1;
                } else {
                    $is_csv = 0;
                }
                $data_array = array(
                    "subset_panel_id" => $vals["subpanelID"],
                    "name" => $vals["name_" . $i],
                    "source_table" => $vals["source_table_" . $i],
                    "source_field" => $vals["source_field_" . $i],
                    "source_position" => $vals["source_position_" . $i],
                    "composition_data_target_field" => $vals["target_field_" . $i],
                    "is_csv" => $is_csv,
                    "data_parser_method" => $vals["parser_method_" . $i],
                    "updated_by" => $vals["userID"]
                );
                $insert_id = $this->insert($data_array);
                $cardPanelsClass = new CardPanels();
                $cardVariablesClass = new CardVariables();
                $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($vals["subpanelID"]);
                foreach ($cardPanels as $cardPanel) {
                    $cardVariables = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                    if (count($cardVariables) == 0) {
                        unset($data_array);
                        $data_array = array(
                            "card_panel_id" => $cardPanel["id"],
                            "subset_variable_id" => $insert_id,
                            "updated_by" => $vals["userID"]
                        );
                        $success = $cardVariablesClass->insert($data_array);
                    }
                }
            }
        }
        if ($insert_id) {
            return "<font color=\"#FF0000\"><b>Data has been inserted successfully</b></font>";
        } else {
            return "<font color=\"#FF0000\"><b>Data has not been inserted</b></font>";
        }
    }

    public function rrmdir($dir)
    {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (filetype($dir . "/" . $object) == "dir")
                        $this->rrmdir($dir . "/" . $object);
                    else
                        unlink($dir . "/" . $object);
                }
            }
            reset($objects);
            rmdir($dir);
            return TRUE;
        } else {
            return FALSE;
        }
    }

    public function insertTeamName($panelID, $no, $userID)
    {
        $data_array = array();
        for ($i = 1; $i <= $no; $i++) {
            if (($i + 1) == 4) {
                return TRUE;
            } else {
                unset($data_array);
                $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team Name " . $i);
                if (count($is_exists) == 0) {
                    $data_array = array(
                        "subset_panel_id" => $panelID,
                        "name" => "Team Name " . $i,
                        "source_table" => "card_subjects",
                        "source_field" => "team",
                        "source_position" => $i,
                        "composition_data_target_field" => "Team_" . $i . "_Name",
                        "is_csv" => "0",
                        "data_parser_method" => "getTeamName",
                        "on_front" => "1",
                        "on_back" => "1",
                        "updated_by" => $userID
                    );
                } else {
                    $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team Name " . ($i + 1));
                    if (count($is_exists) == 0) {
                        $data_array = array(
                            "subset_panel_id" => $panelID,
                            "name" => "Team Name " . ($i + 1),
                            "source_table" => "card_subjects",
                            "source_field" => "team",
                            "source_position" => ($i + 1),
                            "composition_data_target_field" => "Team_" . ($i + 1) . "_Name",
                            "is_csv" => "0",
                            "data_parser_method" => "getTeamName",
                            "on_front" => "1",
                            "on_back" => "1",
                            "updated_by" => $userID
                        );
                    } else {
                        if (($i + 2) <= 3) {
                            $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team Name " . ($i + 2));
                            if (count($is_exists) == 0) {
                                $data_array = array(
                                    "subset_panel_id" => $panelID,
                                    "name" => "Team Name " . ($i + 2),
                                    "source_table" => "card_subjects",
                                    "source_field" => "team",
                                    "source_position" => ($i + 2),
                                    "composition_data_target_field" => "Team_" . ($i + 2) . "_Name",
                                    "is_csv" => "0",
                                    "data_parser_method" => "getTeamName",
                                    "on_front" => "1",
                                    "on_back" => "1",
                                    "updated_by" => $userID
                                );
                            }
                        }
                    }
                }
                if (!empty($data_array)) {
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        $cardPanelsClass = new CardPanels();
                        $cardVariablesClass = new CardVariables();
                        $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($panelID);
                        foreach ($cardPanels as $cardPanel) {
                            $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                            if (count($cardVariable) == 0) {
                                unset($data_array);
                                $data_array = array(
                                    "card_panel_id" => $cardPanel["id"],
                                    "subset_variable_id" => $insert_id,
                                    "updated_by" => $userID
                                );
                                $cardVariablesClass->insert($data_array);
                            }
                        }
                    } else {
                        return FALSE;
                    }
                }
            }
        }
        return TRUE;
    }

    public function insertTeamMark($panelID, $no, $userID)
    {
        $data_array = array();
        for ($i = 1; $i <= $no; $i++) {
            if (($i + 1) == 4) {
                return TRUE;
            } else {
                unset($data_array);
                $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team Mark " . $i);
                if (count($is_exists) == 0) {
                    $data_array = array(
                        "subset_panel_id" => $panelID,
                        "name" => "Team Mark " . $i,
                        "source_table" => "card_subjects",
                        "source_field" => "team",
                        "source_position" => $i,
                        "composition_data_target_field" => "Team_" . $i . "_Mark",
                        "is_csv" => "0",
                        "data_parser_method" => "getTeamMark",
                        "on_front" => "1",
                        "on_back" => "1",
                        "updated_by" => $userID
                    );
                } else {
                    $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team Mark " . ($i + 1));
                    if (count($is_exists) == 0) {
                        $data_array = array(
                            "subset_panel_id" => $panelID,
                            "name" => "Team Mark " . ($i + 1),
                            "source_table" => "card_subjects",
                            "source_field" => "team",
                            "source_position" => ($i + 1),
                            "composition_data_target_field" => "Team_" . ($i + 1) . "_Mark",
                            "is_csv" => "0",
                            "data_parser_method" => "getTeamMark",
                            "on_front" => "1",
                            "on_back" => "1",
                            "updated_by" => $userID
                        );
                    } else {
                        if (($i + 2) <= 3) {
                            $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team Mark " . ($i + 2));
                            if (count($is_exists) == 0) {
                                $data_array = array(
                                    "subset_panel_id" => $panelID,
                                    "name" => "Team Mark " . ($i + 2),
                                    "source_table" => "card_subjects",
                                    "source_field" => "team",
                                    "source_position" => ($i + 2),
                                    "composition_data_target_field" => "Team_" . ($i + 2) . "_Mark",
                                    "is_csv" => "0",
                                    "data_parser_method" => "getTeamMark",
                                    "on_front" => "1",
                                    "on_back" => "1",
                                    "updated_by" => $userID
                                );
                            }
                        }
                    }
                }
                if (!empty($data_array)) {
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        $cardPanelsClass = new CardPanels();
                        $cardVariablesClass = new CardVariables();
                        $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($panelID);
                        foreach ($cardPanels as $cardPanel) {
                            $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                            if (count($cardVariable) == 0) {
                                unset($data_array);
                                $data_array = array(
                                    "card_panel_id" => $cardPanel["id"],
                                    "subset_variable_id" => $insert_id,
                                    "updated_by" => $userID
                                );
                                $cardVariablesClass->insert($data_array);
                            }
                        }
                    } else {
                        return FALSE;
                    }
                }
            }
        }
        return TRUE;
    }

    public function insertTeamCity($panelID, $no, $userID)
    {
        $data_array = array();
        for ($i = 1; $i <= $no; $i++) {
            if (($i + 1) == 4) {
                return TRUE;
            } else {
                unset($data_array);
                $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team City " . $i);
                if (count($is_exists) == 0) {
                    $data_array = array(
                        "subset_panel_id" => $panelID,
                        "name" => "Team City " . $i,
                        "source_table" => "card_subjects",
                        "source_field" => "team",
                        "source_position" => $i,
                        "composition_data_target_field" => "Team_" . $i . "_City",
                        "is_csv" => "0",
                        "data_parser_method" => "getTeamCity",
                        "on_front" => "1",
                        "on_back" => "1",
                        "updated_by" => $userID
                    );
                } else {
                    $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team City " . ($i + 1));
                    if (count($is_exists) == 0) {
                        $data_array = array(
                            "subset_panel_id" => $panelID,
                            "name" => "Team City " . ($i + 1),
                            "source_table" => "card_subjects",
                            "source_field" => "team",
                            "source_position" => ($i + 1),
                            "composition_data_target_field" => "Team_" . ($i + 1) . "_City",
                            "is_csv" => "0",
                            "data_parser_method" => "getTeamName",
                            "on_front" => "1",
                            "on_back" => "1",
                            "updated_by" => $userID
                        );
                    } else {
                        if (($i + 2) <= 3) {
                            $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team City " . ($i + 2));
                            if (count($is_exists) == 0) {
                                $data_array = array(
                                    "subset_panel_id" => $panelID,
                                    "name" => "Team City " . ($i + 2),
                                    "source_table" => "card_subjects",
                                    "source_field" => "team",
                                    "source_position" => ($i + 2),
                                    "composition_data_target_field" => "Team_" . ($i + 2) . "_City",
                                    "is_csv" => "0",
                                    "data_parser_method" => "getTeamCity",
                                    "on_front" => "1",
                                    "on_back" => "1",
                                    "updated_by" => $userID
                                );
                            }
                        }
                    }
                }
                if (!empty($data_array)) {
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        $cardPanelsClass = new CardPanels();
                        $cardVariablesClass = new CardVariables();
                        $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($panelID);
                        foreach ($cardPanels as $cardPanel) {
                            $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                            if (count($cardVariable) == 0) {
                                unset($data_array);
                                $data_array = array(
                                    "card_panel_id" => $cardPanel["id"],
                                    "subset_variable_id" => $insert_id,
                                    "updated_by" => $userID
                                );
                                $cardVariablesClass->insert($data_array);
                            }
                        }
                    } else {
                        return FALSE;
                    }
                }
            }
        }
        return TRUE;
    }

    public function insertFirstName($panelID, $no, $userID)
    {
        $data_array = array();
        for ($i = 1; $i <= $no; $i++) {
            if (($i + 1) == 4) {
                return TRUE;
            } else {
                unset($data_array);
                $is_exists = $this->fetchBySubsetPanelAndName($panelID, "First Name " . $i);
                if (count($is_exists) == 0) {
                    $data_array = array(
                        "subset_panel_id" => $panelID,
                        "name" => "First Name " . $i,
                        "source_table" => "card_subjects",
                        "source_field" => "first_name",
                        "source_position" => $i,
                        "composition_data_target_field" => "Subject_" . $i . "_First_Name",
                        "is_csv" => "0",
                        "on_front" => "1",
                        "on_back" => "1",
                        "updated_by" => $userID
                    );
                } else {
                    $is_exists = $this->fetchBySubsetPanelAndName($panelID, "First Name " . ($i + 1));
                    if (count($is_exists) == 0) {
                        $data_array = array(
                            "subset_panel_id" => $panelID,
                            "name" => "First Name " . ($i + 1),
                            "source_table" => "card_subjects",
                            "source_field" => "first_name",
                            "source_position" => ($i + 1),
                            "composition_data_target_field" => "Subject_" . ($i + 1) . "_First_Name",
                            "is_csv" => "0",
                            "on_front" => "1",
                            "on_back" => "1",
                            "updated_by" => $userID
                        );
                    } else {
                        if (($i + 2) <= 3) {
                            $is_exists = $this->fetchBySubsetPanelAndName($panelID, "First Name " . ($i + 2));
                            if (count($is_exists) == 0) {
                                $data_array = array(
                                    "subset_panel_id" => $panelID,
                                    "name" => "First Name " . ($i + 2),
                                    "source_table" => "card_subjects",
                                    "source_field" => "first_name",
                                    "source_position" => ($i + 2),
                                    "composition_data_target_field" => "Subject_" . ($i + 2) . "_First_Name",
                                    "is_csv" => "0",
                                    "on_front" => "1",
                                    "on_back" => "1",
                                    "updated_by" => $userID
                                );
                            }
                        }
                    }
                }
                if (!empty($data_array)) {
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        $cardPanelsClass = new CardPanels();
                        $cardVariablesClass = new CardVariables();
                        $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($panelID);
                        foreach ($cardPanels as $cardPanel) {
                            $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                            if (count($cardVariable) == 0) {
                                unset($data_array);
                                $data_array = array(
                                    "card_panel_id" => $cardPanel["id"],
                                    "subset_variable_id" => $insert_id,
                                    "updated_by" => $userID
                                );
                                $cardVariablesClass->insert($data_array);
                            }
                        }
                    } else {
                        return FALSE;
                    }
                }
            }
        }
        return TRUE;
    }

    public function insertLastName($panelID, $no, $userID)
    {
        $data_array = array();
        for ($i = 1; $i <= $no; $i++) {
            if (($i + 1) == 4) {
                return TRUE;
            } else {
                unset($data_array);
                $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Last Name " . $i);
                if (count($is_exists) == 0) {
                    $data_array = array(
                        "subset_panel_id" => $panelID,
                        "name" => "Last Name " . $i,
                        "source_table" => "card_subjects",
                        "source_field" => "last_name",
                        "source_position" => $i,
                        "composition_data_target_field" => "Subject_" . $i . "_Last_Name",
                        "is_csv" => "0",
                        "on_front" => "1",
                        "on_back" => "1",
                        "updated_by" => $userID
                    );
                } else {
                    $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Last Name " . ($i + 1));
                    if (count($is_exists) == 0) {
                        $data_array = array(
                            "subset_panel_id" => $panelID,
                            "name" => "Last Name " . ($i + 1),
                            "source_table" => "card_subjects",
                            "source_field" => "last_name",
                            "source_position" => ($i + 1),
                            "composition_data_target_field" => "Subject_" . ($i + 1) . "_Last_Name",
                            "is_csv" => "0",
                            "on_front" => "1",
                            "on_back" => "1",
                            "updated_by" => $userID
                        );
                    } else {
                        if (($i + 2) <= 3) {
                            $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Last Name " . ($i + 2));
                            if (count($is_exists) == 0) {
                                $data_array = array(
                                    "subset_panel_id" => $panelID,
                                    "name" => "Last Name " . ($i + 2),
                                    "source_table" => "card_subjects",
                                    "source_field" => "last_name",
                                    "source_position" => ($i + 2),
                                    "composition_data_target_field" => "Subject_" . ($i + 2) . "_Last_Name",
                                    "is_csv" => "0",
                                    "on_front" => "1",
                                    "on_back" => "1",
                                    "updated_by" => $userID
                                );
                            }
                        }
                    }
                }
                if (!empty($data_array)) {
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        $cardPanelsClass = new CardPanels();
                        $cardVariablesClass = new CardVariables();
                        $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($panelID);
                        foreach ($cardPanels as $cardPanel) {
                            $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                            if (count($cardVariable) == 0) {
                                unset($data_array);
                                $data_array = array(
                                    "card_panel_id" => $cardPanel["id"],
                                    "subset_variable_id" => $insert_id,
                                    "updated_by" => $userID
                                );
                                $cardVariablesClass->insert($data_array);
                            }
                        }
                    } else {
                        return FALSE;
                    }
                }
            }
        }
        return TRUE;
    }

    public function insertPosition($panelID, $no, $userID)
    {
        $data_array = array();
        for ($i = 1; $i <= $no; $i++) {
            if (($i + 1) == 4) {
                return TRUE;
            } else {
                unset($data_array);
                $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Player Position " . $i);
                if (count($is_exists) == 0) {
                    $data_array = array(
                        "subset_panel_id" => $panelID,
                        "name" => "Player Position " . $i,
                        "source_table" => "card_subjects",
                        "source_field" => "position",
                        "source_position" => $i,
                        "composition_data_target_field" => "Subject_" . $i . "_Position",
                        "is_csv" => "0",
                        "on_front" => "1",
                        "on_back" => "1",
                        "updated_by" => $userID
                    );
                } else {
                    $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Player Position " . ($i + 1));
                    if (count($is_exists) == 0) {
                        $data_array = array(
                            "subset_panel_id" => $panelID,
                            "name" => "Player Position " . ($i + 1),
                            "source_table" => "card_subjects",
                            "source_field" => "position",
                            "source_position" => ($i + 1),
                            "composition_data_target_field" => "Subject_" . ($i + 1) . "_Position",
                            "is_csv" => "0",
                            "on_front" => "1",
                            "on_back" => "1",
                            "updated_by" => $userID
                        );
                    } else {
                        if (($i + 2) <= 3) {
                            $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Player Position " . ($i + 2));
                            if (count($is_exists) == 0) {
                                $data_array = array(
                                    "subset_panel_id" => $panelID,
                                    "name" => "Player Position " . ($i + 2),
                                    "source_table" => "card_subjects",
                                    "source_field" => "position",
                                    "source_position" => ($i + 2),
                                    "composition_data_target_field" => "Subject_" . ($i + 2) . "_Position",
                                    "is_csv" => "0",
                                    "on_front" => "1",
                                    "on_back" => "1",
                                    "updated_by" => $userID
                                );
                            }
                        }
                    }
                }
                if (!empty($data_array)) {
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        $cardPanelsClass = new CardPanels();
                        $cardVariablesClass = new CardVariables();
                        $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($panelID);
                        foreach ($cardPanels as $cardPanel) {
                            $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                            if (count($cardVariable) == 0) {
                                unset($data_array);
                                $data_array = array(
                                    "card_panel_id" => $cardPanel["id"],
                                    "subset_variable_id" => $insert_id,
                                    "updated_by" => $userID
                                );
                                $cardVariablesClass->insert($data_array);
                            }
                        }
                    } else {
                        return FALSE;
                    }
                }
            }
        }
        return TRUE;
    }

    public function insertTeam($panelID, $no, $userID)
    {
        $data_array = array();
        for ($i = 1; $i <= $no; $i++) {
            if (($i + 1) == 4) {
                return TRUE;
            } else {
                unset($data_array);
                $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team " . $i);
                if (count($is_exists) == 0) {
                    $data_array = array(
                        "subset_panel_id" => $panelID,
                        "name" => "Team " . $i,
                        "source_table" => "card_subjects",
                        "source_field" => "team",
                        "source_position" => $i,
                        "composition_data_target_field" => "Subject_" . $i . "_Team",
                        "is_csv" => "0",
                        "on_front" => "1",
                        "on_back" => "1",
                        "updated_by" => $userID
                    );
                } else {
                    $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team " . ($i + 1));
                    if (count($is_exists) == 0) {
                        $data_array = array(
                            "subset_panel_id" => $panelID,
                            "name" => "Team " . ($i + 1),
                            "source_table" => "card_subjects",
                            "source_field" => "team",
                            "source_position" => ($i + 1),
                            "composition_data_target_field" => "Subject_" . ($i + 1) . "_Team",
                            "is_csv" => "0",
                            "on_front" => "1",
                            "on_back" => "1",
                            "updated_by" => $userID
                        );
                    } else {
                        if (($i + 2) <= 3) {
                            $is_exists = $this->fetchBySubsetPanelAndName($panelID, "Team " . ($i + 2));
                            if (count($is_exists) == 0) {
                                $data_array = array(
                                    "subset_panel_id" => $panelID,
                                    "name" => "Team " . ($i + 2),
                                    "source_table" => "card_subjects",
                                    "source_field" => "team",
                                    "source_position" => ($i + 2),
                                    "composition_data_target_field" => "Subject_" . ($i + 2) . "_Team",
                                    "is_csv" => "0",
                                    "on_front" => "1",
                                    "on_back" => "1",
                                    "updated_by" => $userID
                                );
                            }
                        }
                    }
                }
                if (!empty($data_array)) {
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        $cardPanelsClass = new CardPanels();
                        $cardVariablesClass = new CardVariables();
                        $cardPanels = $cardPanelsClass->fetchBySubsetPanelId($panelID);
                        foreach ($cardPanels as $cardPanel) {
                            $cardVariable = $cardVariablesClass->fetchByPanelId($cardPanel["id"], $insert_id);
                            if (count($cardVariable) == 0) {
                                unset($data_array);
                                $data_array = array(
                                    "card_panel_id" => $cardPanel["id"],
                                    "subset_variable_id" => $insert_id,
                                    "updated_by" => $userID
                                );
                                $cardVariablesClass->insert($data_array);
                            }
                        }
                    } else {
                        return FALSE;
                    }
                }
            }
        }
        return TRUE;
    }

    public function deleteSubsetVariable($variable_id)
    {
        $this->delete($this->getAdapter()->quoteInto(" id = ? ", $variable_id));
    }
}

?>