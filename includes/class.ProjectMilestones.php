<?php
require_once("class.ProjectMilestone.php");
require_once("class.Projects.php");
require_once("class.Milestones.php");
require_once("class.ProofgroupMilestones.php");

class ProjectMilestones extends TableBaseAbstract
{
    protected $_name = 'project_milestones';
    protected $_rowClass = 'ProjectMilestone';

    /**
     * @param int $id
     * @return ProjectMilestone
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $project_id
     * @param string $order
     * @param int|null $milestone_id
     * @return ProjectMilestone[]
     */
    public function fetchByProjectId($project_id, $order = "milestones.sequence_no",
                                     $milestone_id = null, $excludeSystemNames = array())
    {
        $nestedSelect = $this->select()->from("project_milestones")
            ->join("milestones", "milestones.id = project_milestones.milestone_id", array())
            ->where('project_milestones.project_id = ?', $project_id)
            ->order($order);

        if ($milestone_id) {
            $nestedSelect->where('project_milestones.milestone_id = ?', $milestone_id);
        }

        if (is_array($excludeSystemNames) && count($excludeSystemNames)) {
            $nestedSelect->where('milestones.system_name NOT IN (?)', $excludeSystemNames);
        }

        return $this->fetchAll($nestedSelect);
    }

    public function doesProjectHaveSchedule($project_id)
    {
        $res = mysql_query("SELECT pgm.id
            FROM project_milestones pm
            INNER JOIN proofgroup_milestones pgm ON pm.id = pgm.project_milestone_id
            WHERE
                pm.project_id = {$project_id}
                AND pgm.estimated_date IS NOT NULL
                AND pgm.estimated_date <> '0000-00-00'
            LIMIT 1");
        if (mysql_num_rows($res)) {
            return true;
        }
        return false;
    }

    public function fetchByMilestoneId($milestone_id)
    {
        return $this->fetchAll($this->select()->where('milestone_id = ?', $milestone_id));
    }

    public function fetchByProjectAndMilestoneId($project_id, $milestone_id)
    {
        return $this->fetchRow($this->select()->where('project_id = ?', $project_id)->where('milestone_id = ?', $milestone_id));
    }

    public function fetchProjectMilestones($vals = array())
    {
        if (empty($vals["projectID"])) {
            return "<center><font color=\"#FF0000\"><big><strong>Please select a project</strong></big></font></center>";
        }
        $milestonesClass = new Milestones();
        $projectsClass = new Projects();
        $project = $projectsClass->fetchById($vals["projectID"]);

        $id_map_array = array();
        $sr_no = 1;
        $max_id = 0;
        $default_milestone_string = "";
        $milestones = $milestonesClass->fetchAllActiveMilestones();
        $response = "";
        $response .= "<form name=\"frmUpdateProjectMilestone\" method=\"post\" action=\"\" class=\"basic_filter\">";
        $response .= "<table style=\"width:99%;\">";
        $response .= "<tr>";
        $response .= "<th>Milestone</th>";
        foreach ($milestones as $milestone) {
            $is_exists = $this->fetchByProjectAndMilestoneId($vals["projectID"], $milestone->id);
            $response .= "<th><input type=\"checkbox\" name=\"milestone_" . $sr_no . "\" id=\"milestone_" . $sr_no . "\" value=\"" . $milestone->id . "\" onchange=\"checkDefaultOn(this)\"";
            if (count($is_exists) > 0 || $milestone->get_default_on_new_project($project->getProjectCategory())) {
                $response .= " checked";
            }
            $response .= ">&nbsp;" . $milestone->name . "</th>";
            $max_id = $milestone->id;
            $sr_no++;
        }
        $response .= "</tr>";
        $sr_no = 1;
        $response .= "<tr>";
        $response .= "<th># of Weekdays</th>";
        foreach ($milestones as $milestone) {
            $is_exists = $this->fetchByProjectAndMilestoneId($vals["projectID"], $milestone->id);
            $response .= "<td align=\"center\"><input type=\"text\" name=\"days_" . $sr_no . "\" id=\"days_" . $sr_no . "\" value=\"";
            if (count($is_exists) == 0) {
                $response .= $milestone->get_default_num_days($project->getProjectCategory());
            } else {
                $response .= $is_exists->num_days_estimated;
            }
            $response .= "\" size=\"3\" onblur=\"populateTestDates();\"";
            /*if(count($is_exists) == 0)
            {
                $response .= " disabled";
            }*/
            $response .= "></td>";
            $sr_no++;
        }
        $response .= "</tr>";
        $sr_no = 1;
        $response .= "<tr>";
        $response .= "<th>Calculated Dates</th>";
        foreach ($milestones as $milestone) {
            //$response .= "<td align=\"center\"><input type=\"text\" size=\"3\"></td>";
            if ($sr_no == count($milestones)) {
                $response .= "<td align=\"center\"><div id=\"date_" . $milestone->id . "\"><b>Test Date</b><br><input type=\"text\" name=\"printer_date\" id=\"printer_date\" size=\"10\" onblur=\"populateTestDates();\"></div></td>";
            } else {
                $response .= "<td align=\"center\"><div id=\"date_" . $milestone->id . "\" class=\"one_week\"></div></td>";
            }
            $id_map_array[$sr_no] = $milestone->id;
            $sr_no++;
        }
        $response .= "</tr>";
        $sr_no = 1;
        $response .= "<tr>";
        $response .= "<th>Options</th>";
        foreach ($milestones as $milestone) {
            $response .= "<td>";
            if ($milestone->get_default_on_new_project($project->getProjectCategory())) {
                $default_milestone_string .= $milestone->id . ",";
                $response .= "<b>Default:</b>Yes";
            } else {
                $response .= "<b>Default:</b>No";
            }
            $is_exists = $this->fetchByProjectAndMilestoneId($vals["projectID"], $milestone->id);
            if (count($is_exists) == 0) {
                $response .= "<br><b>Exists:</b>No";
            } else {
                $response .= "<br><b>Exists:</b>Yes";
            }
            $response .= "</td>";
            $sr_no++;
        }
        $response .= "</tr>";
        $response .= "<tr><td colspan=\"" . (count($milestones) + 1) . "\" align=\"center\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;  display: inline;\" value=\"Update Milestones\" name=\"btnUpdate\" id=\"btnUpdate\" class=\"button2\" onClick=\"return validateFrmUpdateMilestones();\"></td></tr>";
        $response .= "</table>";
        $response .= "<input type=\"hidden\" name=\"projectID\" value=\"" . $vals["projectID"] . "\">";
        $response .= "<input type=\"hidden\" name=\"rows\" id=\"rows\" value=\"" . ($sr_no - 1) . "\">";
        $response .= "<input type=\"hidden\" name=\"userID\" value=\"" . $vals["userID"] . "\">";
        $response .= "<input type=\"hidden\" name=\"max_id\" id=\"max_id\" value=\"" . $max_id . "\">";
        $response .= "<input type=\"hidden\" name=\"default_milestones\" id=\"default_milestones\" value=\"" . substr($default_milestone_string, 0, -1) . "\">";
        $response .= "</form>";
        $response .= "<script>";
        $response .= "var id_map_array = {};";
        foreach ($id_map_array as $line_no => $id_no) {
            $response .= "id_map_array[" . $line_no . "] = " . $id_no . ";";

        }
        $response .= "</script>";
        return $response;
    }

    public function updateProjectMilestones($vals = array())
    {
        //echo "<pre>"; print_r($vals); echo "</pre>"; exit();
        if (empty($vals["projectID"])) {
            return "<center><font color=\"#FF0000\"><big><strong>Please select a project</strong></big></font></center>";
        }
        $proofgroupMilestonesClass = new Proofgroupmilestones();
        $milestonesClass = new Milestones();
        $subsetsClass = new Subsets();
        $subset_array = array();
        $board_array = array();
        $existing_milestones = array();
        $selected_milestones = array();
        $subsets = $subsetsClass->fetchByProject($vals["projectID"]);
        foreach ($subsets as $subset) {
            $subset_array[] = $subset->id;
        }
        $query = "SELECT DISTINCT(board) FROM card_panels cp, cards c WHERE c.id = cp.card_id AND c.subset_id IN (" . implode(",", $subset_array) . ") ORDER BY board";
        $resultSet = mysql_query($query);
        while ($dataSet = mysql_fetch_array($resultSet)) {
            if ($dataSet[0] != 0) {
                $board_array[] = $dataSet[0];
            }
        }
        $existingMilestones = $this->fetchByProjectId($vals["projectID"]);
        foreach ($existingMilestones as $existingMilestone) {
            $existing_milestones[] = $existingMilestone["milestone_id"];
        }
        for ($i = 1; $i <= $vals["rows"]; $i++) {
            if (!empty($vals["milestone_" . $i])) {
                $selected_milestones[] = $vals["milestone_" . $i];
                $milestoneDetails = $this->fetchByProjectAndMilestoneId($vals["projectID"], $vals["milestone_" . $i]);
                if (!in_array($vals["milestone_" . $i], $existing_milestones)) {
                    $data_array = array(
                        "project_id" => $vals["projectID"],
                        "milestone_id" => $vals["milestone_" . $i],
                        "num_days_estimated" => $vals["days_" . $i],
                        "updated_by" => $vals["userID"]
                    );
                    $insert_id = $this->insert($data_array);
                    if ($insert_id) {
                        foreach ($subset_array as $subset_id) {
                            $is_exists = $proofgroupMilestonesClass->fetchByMilestoneAndSubset($insert_id, $subset_id);

                            if (!$is_exists) {
                                $data_array = array(
                                    "project_milestone_id" => $insert_id,
                                    "subset_id" => $subset_id,
                                    "updated_by" => $vals["userID"]
                                );

                                $proofgroup_id = $proofgroupMilestonesClass->insert($data_array);

                                if (!$proofgroup_id)
                                    return "<center><font color=\"#FF0000\"><big><strong>Error occurred while inserting data for proofgroup subset, please try again</strong></big></font></center>";
                            }
                        }
                        if (count($board_array) > 0) {
                            foreach ($board_array as $board_key => $board_no) {
                                $query = "SELECT pgm.id FROM project_milestones pm, proofgroup_milestones pgm WHERE pgm.project_milestone_id = pm.id AND pm.project_id=" . $vals["projectID"] . " AND pgm.board_number=" . $board_no;
                                $resultSet = mysql_query($query);
                                if (mysql_num_rows($resultSet) == 0) {
                                    $data_array = array(
                                        "project_milestone_id" => $insert_id,
                                        "board_number" => $board_no,
                                        "updated_by" => $vals["userID"]
                                    );
                                    $proofgroup_id = $proofgroupMilestonesClass->insert($data_array);
                                    if (!$proofgroup_id)
                                        return "<center><font color=\"#FF0000\"><big><strong>Error occurred while inserting data for proofgroup board, please try again</strong></big></font></center>";
                                }
                            }
                        }
                    } else {
                        return "<center><font color=\"#FF0000\"><big><strong>Error occured while inserting data, please try again</strong></big></font></center>";
                    }
                } else {
                    //$old_milestone_details_estimated_days = $milestoneDetails['num_days_estimated'];
                    //$new_days_estimated_changed = ($vals["days_".$i] == $milestoneDetails['num_days_estimated']) ? false : true;
                    $milestoneDetails->num_days_estimated = $vals["days_" . $i];
                    $milestoneDetails->updated_by = $vals["userID"];
                    $milestoneDetails->save();

                    /*if($new_days_estimated_changed)
                    {
                        foreach($subset_array as $subset_key => $subset_id)
                        {
                            $proof_group_milestone = $proofgroupMilestonesClass->fetchByMilestoneAndSubset($milestoneDetails->id, $subset_id);
                            if($proof_group_milestone) {
                                $proof_group_milestone['estimated_date'] = self::get_new_estimated_date($vals["days_".$i], $old_milestone_details_estimated_days, $proof_group_milestone['estimated_date']);
                                $proof_group_milestone->save();
                            }
                        }
                        if(count($board_array) > 0)
                        {
                            foreach($board_array as $board_key => $board_no)
                            {
                                $proof_group_milestone = $proofgroupMilestonesClass->fetchByMilestoneAndBoard($milestoneDetails->id, $board_no);
                                if($proof_group_milestone)
                                {
                                    $proof_group_milestone['estimated_date'] = self::get_new_estimated_date($vals["days_".$i], $old_milestone_details_estimated_days, $proof_group_milestone['estimated_date']);
                                    $proof_group_milestone->save();
                                }
                            }
                        }
                    }*/
                }
            }
        }
        return "<center><font color=\"#FF0000\"><big><strong>Project milestones has been updated successfully</strong></big></font></center>";
    }

    public static function get_new_estimated_date($new_days, $old_days, $current_estimated_date)
    {
        $dif_days = $new_days - $old_days;
        $sign = ($dif_days < 0) ? '-' : '';
        return date("Y-m-d", strtotime("{$sign}{$dif_days} day", strtotime($current_estimated_date)));
    }

    public function insertDefaultMilesotes($project_id)
    {
        $projectsClass = new Projects();
        $project = $projectsClass->fetchById($project_id);
        $project_category_name = $project->get_category_name();

        $proofgroupMilestonesClass = new Proofgroupmilestones();
        $milestonesClass = new Milestones();
        $defaultMilestones = $milestonesClass->fetchAllDefaultMilestones($project_category_name);
        $subsetsClass = new Subsets();
        $subsets = $subsetsClass->fetchByProject($project_id);

        foreach ($defaultMilestones as $defaultMilestone) {
            $is_exists = $this->fetchByProjectAndMilestoneId($project_id, $defaultMilestone->id);
            if (!$is_exists) {
                $data_array = array(
                    "project_id" => $project_id,
                    "milestone_id" => $defaultMilestone->id,
                    "num_days_estimated" => $defaultMilestone->get_default_num_days($project->getProjectCategory()),
                    "updated_by" => $_SESSION["Login"]["UserID"]
                );
                $new_project_milestone_id = $this->insert($data_array);
            } else {
                $new_project_milestone_id = $is_exists->id;
            }
            if ($new_project_milestone_id) {
                if (count($subsets) > 0) {
                    foreach ($subsets as $subset) {
                        $is_exists = $proofgroupMilestonesClass->fetchByMilestoneAndSubset($new_project_milestone_id, $subset->id);
                        if (!$is_exists) {
                            unset($data_array);
                            $data_array = array(
                                "project_milestone_id" => $new_project_milestone_id,
                                "subset_id" => $subset->id,
                                "updated_by" => $_SESSION["Login"]["UserID"]
                            );
                            $new_proofgroup_milestone_id = $proofgroupMilestonesClass->insert($data_array);
                            if (!$new_project_milestone_id) {
                                return "Error occured while inserting data for proofgroup subset";
                            }
                        }
                    }
                }
            } else {
                return "Error occured while inserting data for milestone";
            }
        }
        return TRUE;
    }
}
