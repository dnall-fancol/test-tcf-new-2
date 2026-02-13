<?php

require_once("class.Milestone.php");
require_once("class.MilestoneTypes.php");
require_once("class.MilestoneResolutionFunctions.php");
require_once("class.Roles.php");

class Milestones extends TableBaseAbstract
{
    protected $_name = 'milestones';
	protected $_rowClass = 'Milestone';

    /**
     * @param string $sequence_direction
     * @return Milestone[]
     */
	public function fetchAllMilestones($sequence_direction = '')
	{
        if(!empty($sequence_direction))
            $sequence_direction = ' '.$sequence_direction;

		return $this->fetchAll($this->select()->order("sequence_no{$sequence_direction}"));
	}

    /**
     * @return Milestone[]
     */
	public function fetchAllActiveMilestones()
	{
		return $this->fetchAll($this->select()->where("active")->order("sequence_no"));
	}

	public function fetchAllDefaultMilestones($project_category_name = null)
	{
        $where_default_flag_column = "default_on_new_project";

        if(!empty($project_category_name)) {
            if($this->check_if_project_category_has_default($project_category_name))
                $where_default_flag_column = "default_on_new_project_{$project_category_name}";
        }

		return $this->fetchAll($this->select()->where("active")->where($where_default_flag_column)->order("sequence_no"));
	}

    public function check_if_project_category_has_default($project_category_name) {
        $res = mysql_query("SELECT * FROM milestones LIMIT 1");
        $row = mysql_fetch_assoc($res);
        $has_default = false;
        $default_col_name = "default_on_new_project_{$project_category_name}";
        foreach($row as $col_name=>$col_val) {
            if($col_name == $default_col_name) {
                $has_default = true;
                break;
            }
        }
        return $has_default;
    }

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByName($name)
	{
		return $this->fetchRow($this->select()->where('name = ?', $name));
	}

    public static $fetchBySystemName_cache = array();

    /**
     * @param string $name
     * @param bool $useCache
     * @return Milestone
     */
    public function fetchBySystemName($name, $useCache = false)
    {
        if($useCache && isset(self::$fetchBySystemName_cache[$name])) {
            return self::$fetchBySystemName_cache[$name];
        }
        self::$fetchBySystemName_cache[$name] = $this->fetchRow($this->select()->where('system_name = ?', $name));
        return self::$fetchBySystemName_cache[$name];
    }

    public function fetchByResolutionMethod($reso)
    {
        return $this->fetchRow($this->select()->where('resolution_method = ?', $reso));
    }

    private static $fetchByRoleIdCache = array();

	public function fetchByRoleId($role_id, $use_cache = false)
	{
        if($use_cache === true)
        {
            if(isset(self::$fetchByRoleIdCache[$role_id])) return self::$fetchByRoleIdCache[$role_id];
            self::$fetchByRoleIdCache[$role_id] = $this->fetchByRoleId_($role_id);
            return self::$fetchByRoleIdCache[$role_id];
        }
        return $this->fetchByRoleId_($role_id);
	}

    private function fetchByRoleId_($role_id)
    {
        return $this->fetchAll($this->select()->where('role_id = ?', $role_id)->where("active")->order("sequence_no"));
    }

	public function fetchAllManualMilestones()
	{
		return $this->fetchAll($this->select()->where('complete_on = ?', "M")->order("sequence_no"));
	}

	public function createMilestone($vals = array())
	{
		if(empty($vals["default"]))
		{
			$default_for_new_project = 0;
		}
		else
		{
			$default_for_new_project = 1;
		}
		$data_array = array(
								"milestone_type_id"			=> $vals["type"],
								"sequence_no" 				=> $vals["seq_no"],
								"name" 						=> $vals["name"],
								"default_on_new_project" 	=> $default_for_new_project,
								"default_num_days" 			=> $vals["days"],
								"complete_on"				=> $vals["complete_on"],
								"threshold" 				=> $vals["threshold"],
								"resolution_method" 		=> $vals["method"],
								"role_id" 					=> $vals["role"],
								"updated_by" 				=> $vals["userID"]
							);
		$new_id = $this->insert($data_array);
		if($new_id)
		{
			return "<center><font color=\"#FF0000\"><big><strong>New milestone has been added successfully</strong></big></font></center>";
		}
		else
		{
			return "<center><font color=\"#FF0000\"><big><strong>Error occured while entering new milestone, please try again</strong></big></font></center>";

		}
	}

	public function fetchMilestones($userID, $User = null)
	{
		$sr_no = 1;
		$id_map_array = array();
		$milestoneTypesClass = new MilestoneTypes();
		$rolesClass = new Roles();
		$milestoneTypes = $milestoneTypesClass->fetchAllMilestoneTypes();
		$milestones = $this->fetchAllMilestones();
		$resolution_methods = $this->fetchAllActiveMilestones();
		$roles = $rolesClass->getRoles();
		$response = "";

        if($User && $User->is_topps_user()) {
            $hide_from_topps = " style='display: none;'";
        } else {
            $hide_from_topps = "";
        }

		$response .= '<form name="frmManageMilestones" method="post" action="" class="basic_filter">';
			$response .= '<input type="hidden" name="userID" value="'.$userID.'">';
			$response .= '<table width=\"100%\">';
				$response .= '<tr>';
					//$response .= '<th>Serial #</th>';
					$response .= '<th>Milestone Type</th>';
					//$response .= '<th>Completes On</th>';
					$response .= "<th{$hide_from_topps}>Threshold</th>";
					$response .= "<th{$hide_from_topps}>Seq #</th>";
					$response .= '<th>Milestone Name</th>';
					$response .= '<th># Days</th>';
                    $response .= '<th># Days Football</th>';
                    $response .= '<th># Days Entertainment</th>';
					$response .= '<th>Test Date</th>';
					$response .= '<th>Default</th>';
                    $response .= '<th>Default Football</th>';
                    $response .= '<th>Default Entertainment</th>';
					$response .= "<th{$hide_from_topps}>Resolution Method</th>";
					$response .= "<th>Role</th>";
					$response .= '<th>&nbsp;</th>';
				$response .= '</tr>';
				foreach($milestones as $milestone)
				{
					$response .= "<tr>";
						//$response .= "<td align=\"center\">".$sr_no."</td>";
						$response .= "<td align=\"center\">";
							$response .= "<select class='select_type' name=\"type_".$sr_no."\" id=\"type_".$sr_no."\">";
								$response .= "<option>Select Type</option>";
								foreach($milestoneTypes as $milestoneType)
								{
									$response .= "<option value=\"".$milestoneType->id."\"";
									if($milestone->milestone_type_id == $milestoneType->id)
									{
										$response .= " selected";
									}
									$response .= ">".$milestoneType->name."</option>";
								}
							$response .= "</select>";
						$response .= "</td>";
						$response .= "<td{$hide_from_topps}><input type=\"text\" class='threshold' name=\"threshold_".$sr_no."\" id=\"threshold_".$sr_no."\" value=\"".$milestone->threshold."\" size=\"3\" title=\"A number denoting when milestone should be considered as achieved. Any number between 1 and 100. 1-For Milestones that completes at start\"></td>";
						$response .= "<td{$hide_from_topps}><input type=\"text\" class='sequence_no' name=\"sequence_no_".$sr_no."\" id=\"sequence_no_".$sr_no."\" value=\"".$milestone->sequence_no."\" size=\"2\"></td>";
						$response .= "<td><input readonly='readonly' type=\"text\" class='name_' name=\"name_".$sr_no."\" id=\"name_".$sr_no."\" value=\"".$milestone->name."\" size=\"15\"></td>";
						$response .= "<td align=\"center\"><input type=\"text\" name=\"days_".$sr_no."\" id=\"days_".$sr_no."\" value=\"".$milestone->default_num_days."\" size=\"2\" onblur=\"populateTestDates();\"></td>";
                        $response .= "<td align=\"center\"><input type=\"text\" name=\"days_football_".$sr_no."\" id=\"days_football_".$sr_no."\" value=\"".$milestone->default_num_days_football."\" size=\"2\" onblur=\"populateTestDates();\"></td>";
                        $response .= "<td align=\"center\"><input type=\"text\" name=\"days_entertainment_".$sr_no."\" id=\"days_entertainment_".$sr_no."\" value=\"".$milestone->default_num_days_entertainment."\" size=\"2\" onblur=\"populateTestDates();\"></td>";

						if($sr_no == count($milestones))
						{
							$response .= "<td align=\"center\"><div id=\"date_".$milestone->id."\"><input type=\"text\" name=\"printer_date\" id=\"printer_date\" size=\"10\" onblur=\"populateTestDates();\"></div></td>";
						}
						else
						{
							$response .= "<td align=\"center\"><div id=\"date_".$milestone->id."\" class=\"one_week\"></div></td>";
						}
						$id_map_array[$sr_no] = $milestone->id;

                        $response .= "<td align=\"center\"><input type=\"checkbox\" name=\"default_".$sr_no."\" id=\"default_".$sr_no."\"";
						if($milestone->default_on_new_project)
						{
							$response .= " checked ";
						}
						$response .= "></td>";

                        $response .= "<td align=\"center\"><input type=\"checkbox\" name=\"default_football_".$sr_no."\" id=\"default_football_".$sr_no."\"";
                        if($milestone->default_on_new_project_football)
                        {
                            $response .= " checked ";
                        }
                        $response .= "></td>";

                        $response .= "<td align=\"center\"><input type=\"checkbox\" name=\"default_entertainment_".$sr_no."\" id=\"default_entertainment_".$sr_no."\"";
                        if($milestone->default_on_new_project_entertainment)
                        {
                            $response .= " checked ";
                        }
                        $response .= "></td>";

						$response .= "<td{$hide_from_topps}>";
							$response .= "<select class='resolution' name=\"method_".$sr_no."\" id=\"method_".$sr_no."\">";
								$response .= "<option value=\"\">Select Method</option>";
								foreach($resolution_methods as $res_method)
								{
									$response .= "<option value=\"".$res_method['resolution_method']."\"";
									if($milestone->resolution_method == $res_method['resolution_method'])
									{
										$response .= " selected";
									}
									$response .= ">".$res_method['resolution_method']."</option>";
								}
							$response .= "</select>";
						$response .= "</td>";
						$response .= "<td>";
							$response .= "<select class='resolution' name=\"role_".$sr_no."\" id=\"role_".$sr_no."\">";
								$response .= "<option value=\"\">Select Role</option>";
								foreach($roles as $role)
								{
									$response .= "<option value=\"".$role->id."\"";
									if($milestone->role_id == $role->id)
									{
										$response .= " selected";
									}
									$response .= ">".$role->role_name."</option>";
								}
							$response .= "</select>";
						$response .= "</td>";
						if($milestone->active)
						{
							$response .= '<td><input type="button" style="margin-top: 5px; margin-bottom: 5px; margin-left: 5px;" value="Deactivate" name="btnDeactivate" id="btnDeactivate" class="button2" onClick="processMilestone(\'deactivate\','.$milestone->id.');"/></td>';
						}
						else
						{
							$response .= '<td><input type="button" style="margin-top: 5px; margin-bottom: 5px; margin-left: 5px;" value="Reactivate" name="btnReactivate" id="btnReactivate" class="button2" onClick="processMilestone(\'reactivate\','.$milestone->id.');"/></td>';
						}
					$response .= "</tr>";
					$response .= "<input type=\"hidden\" name=\"id_array[".$sr_no."]\" value=\"".$milestone->id."\">";
					$sr_no++;
				}
				$response .= "<input type=\"hidden\" name=\"rows\" id=\"rows\" value=\"".($sr_no-1)."\">";
				$response .= "<input type=\"hidden\" name=\"action\" id=\"action\" value=\"\">";
				$response .= "<input type=\"hidden\" name=\"milestone_id\" id=\"milestone_id\" value=\"\">";
				$response .= "<tr>";
					$response .= '<td colspan="13" align="center"><input type="submit" style="margin-top: 5px; margin-bottom: 5px; margin-left: 15px;" value="Update Milestones" name="btnSubmit" id="btnSubmit" class="button2" onClick="return validateFrmManageMilestones();"/></td>';
				$response .= "</tr>";
			$response .= "</table>";
		$response .= "</form>";
		$response .= "<script>";
			$response .= "var id_map_array = {};";
			foreach($id_map_array as $line_no => $id_no)
			{
				$response .= "id_map_array[".$line_no."] = ".$id_no.";";
			}
		$response .= "</script>";
		if($sr_no == 1)
		{
			return "<center><font color=\"#FF0000\"><big><strong>No Milestone(s) are defined</strong></big></font></center>";
		}
		else
		{

			return $response;
		}
	}

	public function updateMilestones($vals = array())
	{
		$id_array = $vals["id_array"];
		for($i=1; $i<=$vals["rows"]; $i++)
		{
            $default_for_new_project = (empty($vals["default_".$i])) ? 0 : 1;
            $default_for_new_project_football = (empty($vals["default_football_".$i])) ? 0 : 1;
            $default_for_new_project_entertainment = (empty($vals["default_entertainment_".$i])) ? 0 : 1;

			$data_array = array(
									"milestone_type_id"			=> $vals["type_".$i],
									"threshold"					=> $vals["threshold_".$i],
									"sequence_no" 				=> $vals["sequence_no_".$i],
									"name" 						=> $vals["name_".$i],
									"default_on_new_project" 	=> $default_for_new_project,
                                    "default_on_new_project_football" => $default_for_new_project_football,
                                    "default_on_new_project_entertainment" => $default_for_new_project_entertainment,
									"default_num_days" 			=> $vals["days_".$i],
                                    "default_num_days_football" => $vals["days_football_".$i],
                                    "default_num_days_entertainment" => $vals["days_entertainment_".$i],
									"resolution_method" 		=> $vals["method_".$i],
									"role_id" 					=> $vals["role_".$i],
									"updated_by" 				=> $vals["userID"]
								);
			$is_exists = $this->fetchById($id_array[$i]);
			$is_exists->setFromArray($data_array);
			$return_result = $is_exists->save();

			if(!$return_result)
                return "<center><font color=\"#FF0000\"><big><strong>Error occurred while updating milestone, please try again</strong></big></font></center>";
		}

		return "<center><font color=\"#FF0000\"><big><strong>Milestones have been updated successfully</strong></big></font></center>";
	}

	public function processMilestone($action, $milestone_id, $userID)
	{
		$is_exists = $this->fetchById($milestone_id);
		if(count($is_exists) == 0)
		{
			return "<center><font color=\"#FF0000\"><big><strong>Error occurred while fetching milestone data, please try again</strong></big></font></center>";
		}
		else
		{
			if($action == 'deactivate')
			{
				$active = 0;
			}
			else
			{
				$active = 1;
			}
			$data_array = array(
									"active" 		=> $active,
									"updated_by" 	=> $userID
								);
			$is_exists->setFromArray($data_array);
			$return_result = $is_exists->save();
			if($return_result)
			{

			}
			else
			{
				return "<center><font color=\"#FF0000\"><big><strong>Error occurred while updating milestone, please try again</strong></big></font></center>";

			}
		}
		return "<center><font color=\"#FF0000\"><big><strong>Milestone ".ucfirst($action)."d successfully</strong></big></font></center>";
	}
}

?>