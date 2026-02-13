<?php
require_once('class.SubsetPanel.php');
require_once('class.SubsetVariables.php');
require_once('class.CardVariables.php');
require_once('class.Users.php');

class SubsetPanels extends TableBaseAbstract
{
    protected $_name = 'subset_panels';
	protected $_rowClass = 'SubsetPanel';

    public static $idCache = array();

    /**
     * @param int $id
     * @param bool $use_cache
     * @return SubsetPanel
     */
    public function fetchById($id, $use_cache = false)
    {
        if($use_cache === true)
        {
            if(isset(self::$idCache[$id]))
            {
                return self::$idCache[$id];
            }
            self::$idCache[$id] = $this->fetchRow($this->select()->where('id = ?', $id));
            return self::$idCache[$id];
        }
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public static $_fetchByCodeAndSubsetCache = array();

    public function fetchByCodeAndSubset($code, $subsetId, $use_cache = false)
	{
        $cacheKey = $subsetId . $code;

        if ($use_cache === true && array_key_exists($cacheKey, self::$_fetchByCodeAndSubsetCache)) {
            return self::$_fetchByCodeAndSubsetCache[$cacheKey];
        }

		$row = $this->fetchRow($this->select()->where('panel_code = ?', $code)
                                              ->where('subset_id = ?', $subsetId));

        if ($use_cache === true) {
            self::$_fetchByCodeAndSubsetCache[$cacheKey] = $row;
        }

        return $row;
	}

	public function fetchPanelsBySubsetId($id, $orderBy = null)
	{
	   if($orderBy == null)
            $orderBy = '';

       $subsetPanels = $this->fetchAll($this->select()->where('subset_id = ?', $id)
                                                      ->order($orderBy));
	   return $subsetPanels;
	}

    public function fetchPanelsByIds($ids)
    {
        return $this->fetchAll($this->select()->where('id IN (?)', $ids));
    }

    public function fetchByNotConfirmed($projectId = null, $showHidden = null)
    {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'), array('project_code' => 'pr.code', 'project_id' => 'pr.id'))
            ->join(array('co' => 'components'), 'pr.id = co.project_id', array('component_name' => 'co.name'))
            ->join(array('su' => 'subsets'), 'co.id = su.component_id', array('subset_name' => 'su.name'))
            ->join(array('sp' => 'subset_panels'), 'su.id = sp.subset_id')
            ->where('pr.active = 1')
            ->where('pr.shipped_product = 0')
            ->where("pr.code <> '99ZZZZ'")
            ->where('sp.variables_front_confirmed_by_user_id = 0 OR sp.variables_back_confirmed_by_user_id = 0')
            ->order(array('pr.code', 'co.name', 'su.name', 'sp.panel_code'));

        if($projectId) {
            $sel->where('pr.id = ?', $projectId);
        }

        if($showHidden !== null) {
            $sel->where('sp.hide_from_variable_confirmation = ?', $showHidden);
        }

        return $this->fetchAll($sel);
    }

	public function deleteSubsetPanel($panel_id)
	{
		$this->delete($this->getAdapter()->quoteInto(" id = ? ", $panel_id));
	}

	public function getSubsetPanelFrontVariablesStatus($project_id, $subset_panel_id, &$num_supplied, &$num_required)
	{
		$subsetVariablesClass = new SubsetVariables();
		$cardVariablesClass = new CardVariables();
		$cardsClass = new Cards();
		$projectsClass = new Projects();
		$front_variable_total = 0;
		$variables_required = TRUE;
		$subsetPanelDetails = MilestoneResolutionFunctions::gSubsetPanelById($subset_panel_id);
		$frontVariables = $subsetVariablesClass->fetchFrontNonSourcedVariables($subset_panel_id);
		$front_variables_count = count($frontVariables);

		if($subsetPanelDetails->variables_not_required_front) {
			return "Front Variables Not Required / Not Setup";
		} else if(!$front_variables_count) {
			return "Front variables are required, but not defined.";
		}

		if($front_variables_count == 0)
		{
			$query = "SELECT c.id, c.do_not_compose, c.topps_card_id
                      FROM cards c
                      WHERE
                          c.subset_id={$subsetPanelDetails["subset_id"]}
                          AND c.active=1
                          AND c.do_not_compose<>''
                      LIMIT 1";

			$resultSet = mysql_query($query);
			if(mysql_num_rows($resultSet) > 0)
			{
				$dataLine = mysql_fetch_array($resultSet);
				//echo "Source Card - ".$dataLine["do_not_compose"]."<br>";
				if(strpos($dataLine["do_not_compose"],"_") === FALSE)
				{
					$source_project_id = $project_id;
					$source_topps_card_id = $dataLine["do_not_compose"];
				}
				else
				{
					$source_array = explode("_", $dataLine["do_not_compose"]);
					$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
					$source_project_id = $sourceProjectDetails["id"];
					$source_topps_card_id = $source_array[1];
				}
				if(empty($source_project_id))
				{
					return "Could not find source project for card ".$dataLine["topps_card_id"];
				}
				else
				{
					$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
                    if(!$sourceCardDetails) return "Front Variables Error Locating Subset";
					$sourceSubsetDetails = MilestoneResolutionFunctions::gSubsetById($sourceCardDetails["subset_id"]);
                    $sourceSubsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($sourceSubsetDetails["id"]);
					foreach($sourceSubsetPanels as $sourceSubsetPanel)
					{
						//echo "Source subset panel ID - ".$sourceSubsetPanel->id."<br>";
						if($sourceSubsetPanel->variables_not_required_front)
						{
							$variables_required = FALSE;
						}
					}
					if($variables_required)
					{
						$status = $cardVariablesClass->getVariableStatusOfDoNotCompose($project_id, $subsetPanelDetails["subset_id"], "front",
                            $num_supplied, $num_required);
						if(is_numeric($status))
						{
							$percentage = $status;
						}
						else
						{
							return $status;
						}
					}
					else
					{
						return "Front Variables Not Required / Not Setup";
					}

				}
			}
			else
			{
				return "No cards exist in subset";
			}
		}
		else
		{
			foreach($frontVariables as $frontVariable)
			{
				$frontVariableStatus = $cardVariablesClass->getVariableStatus($project_id, $frontVariable->id, $num_supplied, $num_required);
				if(is_numeric($frontVariableStatus))
				{
					$front_variable_total = $front_variable_total + $frontVariableStatus;
				}
				else
				{
					return $frontVariableStatus;
				}
			}
			if(count($frontVariables) == 1)
			{
				$percentage = $front_variable_total;
			}
			else
			{
				$percentage = ($front_variable_total)/count($frontVariables);
			}
		}

		return $percentage;
	}

	public function getSubsetPanelBackVariablesStatus($project_id, $subset_panel_id, &$num_supplied, &$num_required)
	{
		$subsetVariablesClass = new SubsetVariables();
		$cardVariablesClass = new CardVariables();
		$cardsClass = new Cards();
		$projectsClass = new Projects();
		$back_variable_total = 0;
		$variables_required = TRUE;
		$subsetPanelDetails = MilestoneResolutionFunctions::gSubsetPanelById($subset_panel_id);
		$backVariables = $subsetVariablesClass->fetchBackNonSourcedVariables($subset_panel_id);

		$back_variables_count = count($backVariables);

		if($subsetPanelDetails->variables_not_required_back) {
			return "Back Variables Not Required / Not Setup";
		} else if(!$back_variables_count) {
			return "Back variables are required, but not defined.";
		}

		if($back_variables_count == 0)
		{
			$query = "SELECT c.id, c.do_not_compose, c.topps_card_id
                      FROM cards c
                      WHERE
                          c.subset_id={$subsetPanelDetails["subset_id"]}
                          AND c.active=1
                          AND c.do_not_compose<>''
                      LIMIT 1";

			$resultSet = mysql_query($query);
			if(mysql_num_rows($resultSet) > 0)
			{
				$dataLine = mysql_fetch_array($resultSet);
				if(strpos($dataLine["do_not_compose"],"_") === FALSE)
				{
					$source_project_id = $project_id;
					$source_topps_card_id = $dataLine["do_not_compose"];
				}
				else
				{
					$source_array = explode("_", $dataLine["do_not_compose"]);
					$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
					$source_project_id = $sourceProjectDetails["id"];
					$source_topps_card_id = $source_array[1];
				}
				if(empty($source_project_id))
				{
					return "Could not find source project for card ".$dataLine["topps_card_id"];
				}
				else
				{
					$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
                    if(!$sourceCardDetails) return "Back Variables Error Locating Subset";
                    $sourceSubsetDetails = MilestoneResolutionFunctions::gSubsetById($sourceCardDetails["subset_id"]);
                    $sourceSubsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($sourceSubsetDetails["id"]);
					foreach($sourceSubsetPanels as $sourceSubsetPanel)
					{
						if($sourceSubsetPanel->variables_not_required_back)
						{
							$variables_required = FALSE;
						}
					}
					if($variables_required)
					{
						$status = $cardVariablesClass->getVariableStatusOfDoNotCompose($project_id, $subsetPanelDetails["subset_id"], "back",
                                    $num_supplied, $num_required);
						if(is_numeric($status))
						{
							$percentage = $status;
						}
						else
						{
							return $status;
						}
					}
					else
					{
						return "Back Variables Not Required / Not Setup";
					}

				}
			}
			else
			{
				return "No cards exist in subset";
			}
		}
		else
		{
			foreach($backVariables as $backVariable)
			{
				$backVariableStatus = $cardVariablesClass->getVariableStatus($project_id, $backVariable->id, $num_supplied, $num_required);
				if(is_numeric($backVariableStatus))
				{
					$back_variable_total = $back_variable_total + $backVariableStatus;
				}
				else
				{
					return $backVariableStatus;
				}
			}
			//echo "Panel ID - ".$subset_panel_id." Back Variable Count - ".count($backVariables)." Back Variable Total - ".$back_variable_total."<br>";
			if(count($backVariables) == 1)
			{
				$percentage = $back_variable_total;
			}
			else
			{
				$percentage = ($back_variable_total)/count($backVariables);
			}
		}
		return $percentage;
	}

	public function getBoardPanelFrontVariablesStatus($subset_panel_id, $board_no)
	{
		$subsetVariablesClass = new SubsetVariables();
		$cardVariablesClass = new CardVariables();
		$projectsClass = new Projects();
		$cardsClass = new Cards();
		$front_variable_total = 0;
		$subsetPanelDetails = MilestoneResolutionFunctions::gSubsetPanelById($subset_panel_id);
		$frontVariables = $subsetVariablesClass->fetchFrontNonSourcedVariables($subset_panel_id);

		$variables_count = count($frontVariables);

		if($subsetPanelDetails->variables_not_required_front) {
			return "Front Variables Not Required / Not Setup";
		} else if(!$variables_count) {
			return "Front variables are required, but not defined.";
		}

		if($variables_count == 0)
		{
            $query = "SELECT c.id, c.do_not_compose, c.topps_card_id
                      FROM cards c
                      WHERE
                          c.subset_id={$subsetPanelDetails["subset_id"]}
                          AND c.active=1
                          AND c.do_not_compose<>''
                      LIMIT 1";

			$resultSet = mysql_query($query);
			if(mysql_num_rows($resultSet) > 0)
			{
				$dataLine = mysql_fetch_array($resultSet);
				//echo "Source Card - ".$dataLine["do_not_compose"]."<br>";
				if(strpos($dataLine["do_not_compose"],"_") === FALSE)
				{
					$source_project_id = $project_id;
					$source_topps_card_id = $dataLine["do_not_compose"];
				}
				else
				{
					$source_array = explode("_", $dataLine["do_not_compose"]);
					$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
					$source_project_id = $sourceProjectDetails["id"];
					$source_topps_card_id = $source_array[1];
				}
				if(empty($source_project_id))
				{
					return "Could not find source project for card ".$dataLine["topps_card_id"];
				}
				else
				{
					$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
                    if(!$sourceCardDetails) return "Front Board Variables Error Locating Subset";
                    $sourceSubsetDetails = MilestoneResolutionFunctions::gSubsetById($sourceCardDetails["subset_id"]);
                    $sourceSubsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($sourceSubsetDetails["id"]);
					foreach($sourceSubsetPanels as $sourceSubsetPanel)
					{
						//echo "Source subset panel ID - ".$sourceSubsetPanel->id."<br>";
						if($sourceSubsetPanel->variables_not_required_front)
						{
							$variables_required = FALSE;
						}
					}
					if($variables_required)
					{
						$status = $cardVariablesClass->getVariableStatusOfDoNotComposeBoard($subsetPanelDetails["subset_id"], $board_no, "front");
						if(is_numeric($status))
						{
							$percentage = $status;
						}
						else
						{
							return $status;
						}
					}
					else
					{
						return "Front Variables Not Required / Not Setup";
					}

				}
			}
			else
			{
				return "No cards exist in subset";
			}
		}
		else
		{
			foreach($frontVariables as $frontVariable)
			{
				$frontVariableStatus = $cardVariablesClass->getBoardVariableStatus($frontVariable->id, $board_no, "front");
				if(is_numeric($frontVariableStatus))
				{
					$front_variable_total = $front_variable_total + $frontVariableStatus;
				}
				else
				{
					return $frontVariableStatus;
				}
			}
		}
		//echo "Panel ID - ".$subset_panel_id." Front Variable Count - ".count($frontVariables)." Front Variable Total - ".$front_variable_total."<br>";
		if(count($frontVariables) == 1)
		{
			$percentage = $front_variable_total;
		}
		else
		{
			$percentage = round(($front_variable_total)/count($frontVariables));
		}
		return $percentage;
	}

	public function getBoardPanelBackVariablesStatus($subset_panel_id, $board_no)
	{
		$subsetVariablesClass = new SubsetVariables();
		$cardVariablesClass = new CardVariables();
		$projectsClass = new Projects();
		$cardsClass = new Cards();
		$subsetPanelDetails = MilestoneResolutionFunctions::gSubsetPanelById($subset_panel_id);
		$back_variable_total = 0;
		$backVariables = $subsetVariablesClass->fetchBackNonSourcedVariables($subset_panel_id);

		$variables_count = count($backVariables);

		if($subsetPanelDetails->variables_not_required_back) {
			return "Back Variables Not Required / Not Setup";
		} else if(!$variables_count) {
			return "Back variables are required, but not defined.";
		}

		if($variables_count == 0)
		{
			$query = "SELECT c.id, c.do_not_compose, c.topps_card_id
                      FROM cards c
                      WHERE
                          c.subset_id={$subsetPanelDetails["subset_id"]}
                          AND c.active=1
                          AND c.do_not_compose<>''
                      LIMIT 1";

			$resultSet = mysql_query($query);
			if(mysql_num_rows($resultSet) > 0)
			{
				$dataLine = mysql_fetch_array($resultSet);
				//echo "Source Card - ".$dataLine["do_not_compose"]."<br>";
				if(strpos($dataLine["do_not_compose"],"_") === FALSE)
				{
					$source_project_id = $project_id;
					$source_topps_card_id = $dataLine["do_not_compose"];
				}
				else
				{
					$source_array = explode("_", $dataLine["do_not_compose"]);
					$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
					$source_project_id = $sourceProjectDetails["id"];
					$source_topps_card_id = $source_array[1];
				}
				if(empty($source_project_id))
				{
					$return_value = "Could not find source project for card ".$dataLine["topps_card_id"];
				}
				else
				{
					$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
                    if(!$sourceCardDetails) return "Back Board Variables Error Locating Subset";
                    $sourceSubsetDetails = MilestoneResolutionFunctions::gSubsetById($sourceCardDetails["subset_id"]);
                    $sourceSubsetPanels = MilestoneResolutionFunctions::gSubsetPanelsBySubsetId($sourceSubsetDetails["id"]);
					foreach($sourceSubsetPanels as $sourceSubsetPanel)
					{
						//echo "Source subset panel ID - ".$sourceSubsetPanel->id."<br>";
						if($sourceSubsetPanel->variables_not_required_front)
						{
							$variables_required = FALSE;
						}
					}
					if($variables_required)
					{
						$status = $cardVariablesClass->getVariableStatusOfDoNotComposeBoard($subsetPanelDetails["subset_id"], $board_no, "back");
						if(is_numeric($status))
						{
							$percentage = $status;
						}
						else
						{
							return $status;
						}
					}
					else
					{
						return "Back Variables Not Required / Not Setup";
					}
				}
			}
			else
			{
				return "No cards exist in subset";
			}
		}
		else
		{
			foreach($backVariables as $backVariable)
			{
				$backVariableStatus = $cardVariablesClass->getBoardVariableStatus($backVariable->id, $board_no, "back");
				if(is_numeric($backVariableStatus))
				{
					$back_variable_total = $back_variable_total + $backVariableStatus;
				}
				else
				{
					return $backVariableStatus;
				}
			}
		}
		//echo "Panel ID - ".$subset_panel_id." Back Variable Count - ".count($backVariables)." Back Variable Total - ".$back_variable_total."<br>";
		if(count($backVariables) == 1)
		{
			$percentage = $back_variable_total;
		}
		else
		{
			$percentage = round(($back_variable_total)/count($backVariables));
		}
		return $percentage;
	}

	public function updatePanelVariableRequirements($vals = array())
	{
		if(empty($vals["userID"]))
		{
			return "<font color='#FF0000'><strong>Error: User ID is not supplied</strong></font>";
		}
		if(empty($vals["subpanelID"]))
		{
			return "<font color='#FF0000'><strong>Error: Subset Panel ID is not supplied</strong></font>";
		}
		$is_exists = $this->fetchById($vals["subpanelID"]);
		if(count($is_exists) == 0)
		{
			return "<font color='#FF0000'><strong>Error: No Subset Panel with ID ".$vals["subpanelID"]."</strong></font>";
		}
		$front_required = 0;
		$back_required = 0;
		if(!empty($vals["front_not_required"]) && $vals["front_not_required"]=="on")
		{
			$front_required = 1;
		}
		if(!empty($vals["back_not_required"]) && $vals["back_not_required"]=="on")
		{
			$back_required = 1;
		}
		$data_array = array(
								"variables_not_required_front" 	=> $front_required,
								"variables_not_required_back" 	=> $back_required,
								"updated_by"					=> $vals["userID"]
							);
		$is_exists->setFromArray($data_array);
		$return_value = $is_exists->save();
		if($return_value)
		{
			return "<font color='#FF0000'><strong>Requirement updated successfully</strong></font>";
		}
		else
		{
			return "<font color='#FF0000'><strong>Error: In updating data</strong></font>";
		}
	}
}
