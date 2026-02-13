<?php
require_once('class.SubsetVariables.php');
require_once('class.SubsetPanels.php');
require_once('class.Cards.php');
require_once('class.CardVariable.php');
require_once('class.CardPanels.php');
require_once('class.CardSubject.php');
require_once('class.Projects.php');
require_once('class.SourcedCardVariable.php');

class CardVariables extends HistoryTableAbstract
{
    protected $_name = 'card_variables';
	protected $_rowClass = 'CardVariable';
	protected $_historyTable = '_his_card_variables';
	protected $_historyKey = 'card_variable_id';

    public static $fetchByPanelId_cache = array();

    /**
     * @param int $id
     * @return CardVariable
     */
    public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchNonSourcedAndSLSourcedByCardPanelId($card_panel_object, $side = null, $convert_to_array = false, $subsetPanel = null)
	{
		$subsetVariablesClass = new SubsetVariables();
		if(!$subsetPanel)
		{
			$subsetPanelsClass = new SubsetPanels();
			$subsetPanel = $subsetPanelsClass->fetchById($card_panel_object->subset_panel_id);
		}
		$subsetVariables = $subsetVariablesClass->fetchBySubsetPanelIdAndSourceNull($card_panel_object->subset_panel_id, $side);
		$vars = array('nonsourced' => array(), 'sl' => array());
		foreach($subsetVariables as $subsetVariable)
		{
			$cardVariable = $this->fetchByPanelId($card_panel_object->id, $subsetVariable->id);
			if($cardVariable) {
				$cardVariable->subset_variable = $subsetVariable;
				$cardVariable->isMissing();
				$vars['nonsourced'][] = ($convert_to_array) ? $cardVariable->toArray() : $cardVariable;
			}
		}
		$vars['sl'] = SourcedCardVariable::fetch_by_cps($card_panel_object->id, $side, $card_panel_object, $subsetPanel, null, $convert_to_array);
		return $vars;
	}

	public function fetchByCard($cardId, $type = NULL, $cardPosition = NULL)
	{
		$select = $this->select()->where('card_id = ?', $cardId);

		if (!is_null($type))
		{
//			$projectVariableSelect = $this->getAdapter()
//											->select()
//											->from('project_variables', 'id')
//											->where('project_variables.variable_name LIKE ?', $type . '_%');
//
//			$subsetVariableSelect = $this->getAdapter()
//											->select()
//											->from('subset_variables', 'id')
//											->where('subset_variables.project_variable_id IN ?', $projectVariableSelect);

			$svSelectType = $this->getAdapter()
											->select()
											->from('subset_variables', 'id')
											->where('subset_variables.subtype = ?', $type);

			if (!is_null($cardPosition))
			{
				$svSelectType->where('subset_variables.card_position = ?', $cardPosition);
			}

			$select->where('card_variables.subset_variable_id IN ?', $svSelectType);
		}

		if (is_null($type) && !is_null($cardPosition))
		{
//			$projectVariableSelect = $this->getAdapter()
//											->select()
//											->from('project_variables', 'id')
//											->where('project_variables.variable_name LIKE ?', $type . '_%');
//
//			$subsetVariableSelect = $this->getAdapter()
//											->select()
//											->from('subset_variables', 'id')
//											->where('subset_variables.project_variable_id IN ?', $projectVariableSelect);

			$svSelectPosition = $this->getAdapter()
											->select()
											->from('subset_variables', 'id')
											->where('subset_variables.card_position = ?', $cardPosition);

			$select->where('card_variables.subset_variable_id IN ?', $svSelectPosition);
		}

		return $this->fetchAll($select);
	}

	public function fetchByToppsCardID($projectCode, $toppsCardId, $includeInactive = false, $with_variable_val_only = false)
	{
		$select = $this->select()
            ->from("projects", array())
            ->join("components", "projects.id = components.project_id", array())
            ->join("subsets", "components.id = subsets.component_id", array())
            ->join("cards", "subsets.id = cards.subset_id", array())
            ->join("card_panels", "cards.id = card_panels.card_id", array())
			->join("card_variables", "card_panels.id = card_variables.card_panel_id")
            ->where("projects.code = ?", $projectCode)
            ->where("cards.topps_card_id = ?", $toppsCardId);

        if($includeInactive)
            $select->where("cards.active = 1");

        if($with_variable_val_only)
            $select->where("(card_variables.variable_value != '' AND card_variables.variable_value IS NOT NULL)");

		return $this->fetchAll($select);
	}

	public function fetchBySubsetVariableId($cardId, $subsetVariableId)
	{
		return $this->fetchRow($this->select()->where('card_id = ?', $cardId)
											  ->where('subset_variable_id = ?', $subsetVariableId));
	}

	public function fetchBySubsetVariable($subset_variable_id)
	{
		return $this->fetchAll($this->select()->where('subset_variable_id = ?', $subset_variable_id));
	}

	public function fetchByPanelId($card_panel_id, $subset_variable_id, $use_cache = false)
	{
        if($use_cache === true) {
            $ident = $card_panel_id.'_'.$subset_variable_id;
            if(isset(self::$fetchByPanelId_cache[$ident])) {
                return self::$fetchByPanelId_cache[$ident];
            } else {
                self::$fetchByPanelId_cache[$ident] = $this->fetchRow($this->select()->where('card_panel_id = ?', $card_panel_id)
                    ->where('subset_variable_id = ?', $subset_variable_id));
                return self::$fetchByPanelId_cache[$ident];
            }
        }
		return $this->fetchRow($this->select()->where('card_panel_id = ?', $card_panel_id)
											  ->where('subset_variable_id = ?', $subset_variable_id));
	}

    /**
     * @param int $id
     * @return CardVariable[]
     */
    public function fetchByCardPanelId($id)
	{
		return $this->fetchAll($this->select()->where('card_panel_id = ?', $id));
	}

	/**
	 * @param int $cardPanelId
	 * @param int $variableTypeId
	 * @return CardVariable[]
	 */
	public function fetchByCardPanelIdAndVariableType($cardPanelId, $variableTypeId)
	{
		return $this->fetchAll(
			$this->select()->setIntegrityCheck(false)
				->from(array('sv' => 'subset_variables'), array())
				->join(array('cv' => 'card_variables'), 'sv.id = cv.subset_variable_id')
				->where('cv.card_panel_id = ?', $cardPanelId)
				->where('sv.variable_type = ?', $variableTypeId)
		);
	}

	/**
	 * @param int $cardPanelId
	 * @return CardVariable[]
	 */
	public function fetchByCardPanelIdAndValuePresent($cardPanelId)
	{
		return $this->fetchAll(
			$this->select()
				->where('card_panel_id = ?', $cardPanelId)
				->where('variable_value IS NOT NULL')
				->where('LENGTH(TRIM(variable_value)) > 0')
		);
	}

	public function isValueEmptyBySubsetVariableId($cardId, $subsetVariableId)
	{
		$row = $this->fetchRow($this->select()->where('card_id = ?', $cardId)
											  ->where('subset_variable_id = ?', $subsetVariableId)
											  ->where(' LENGTH(TRIM(variable_value)) > 0 '));

		return (bool) !$row;
	}
	
	
	public function syncCardVariablesBySubset($subsetId)
	{
		$subsetsTable = new Subsets();
		$cardVariablesTable = new CardVariables();
		$subsetVariablesTable = new SubsetVariables();

		$subset = $subsetsTable->fetchById($subsetId);

		foreach ($subset->getPanels() as $subsetPanel) {
			foreach ($subsetPanel->getCardPanels() as $cardPanel) {

				$cardVariablesSelect = $this->select()
					->where("card_panel_id = ?", $cardPanel->id);

				$cardVariables = $this->fetchAll($cardVariablesSelect);

				foreach ($cardVariables as $cardVariable) {

					$specificCardSubVarID = $cardVariable->subset_variable_id;

					//build query
					$subVarSelect = $subsetVariablesTable->select()
						->where("id = ?", $specificCardSubVarID);
					//execute query
					$subVarSelResult = $subsetVariablesTable->fetchRow($subVarSelect);

					if (!$subVarSelResult) {
						// if the subset variable no longer exists, delete the card variable that references it
						$cardVariable->delete();
					}

				}

				foreach ($subsetPanel->getVariables() as $subsetVariable) {
					//build query
					$cardVariableSelect = $this->select()
						->where("card_panel_id = ?", $cardPanel->id)
						->where("subset_variable_id = ?", $subsetVariable->id);
					//execute query
					$cardVar = $this->fetchRow($cardVariableSelect);

					//create card panel if it doesnt exist
					if (!$cardVar) {
						//build insert data
						$insertData['card_panel_id'] = $cardPanel->id;
						$insertData['subset_variable_id'] = $subsetVariable->id;
						//do insert
						$cardVariablesTable->insert($insertData);
					}
				}
			}
		}
	}
	

    public function are_source_variables_approved($subsetVariableDetails, $cps_f, $cps_b) {
        if($subsetVariableDetails['on_front'] && $subsetVariableDetails['on_back']) {
            $source_variables_approved = $cps_f->check_if_any_source_variables_approved();
            if(!$source_variables_approved)
                $source_variables_approved = $cps_b->check_if_any_source_variables_approved();
        } else if($subsetVariableDetails['on_front']) {
            $source_variables_approved = $cps_f->check_if_any_source_variables_approved();
        } else if($subsetVariableDetails['on_back']) {
            $source_variables_approved = $cps_b->check_if_any_source_variables_approved();
        } else {
            $source_variables_approved = false;
        }

        return $source_variables_approved;
    }

	public function getVariableStatus($project_id, $subset_variable_id, &$num_supplied, &$num_required)
	{
		$total_variables = 0;
		$total_variables_with_value = 0;
		$return_value = "";
		$error_flag = FALSE;
		$subsetVariablesClass = new SubsetVariables();
		$projectsClass = new Projects();
		$cardsClass = new Cards();
		$cardPanelsClass = new CardPanels();
		$subsetPanelsClass = new SubsetPanels();
		$subsetVariableDetails = $subsetVariablesClass->fetchById($subset_variable_id);
		$destination_variable_type = $subsetVariableDetails["variable_type"];
		$query  = "SELECT cv.variable_value, cp.id as cp_id, c.do_not_compose, c.id as c_id, c.topps_card_id, cp.subset_panel_id FROM ";
		$query .= "card_variables cv, card_panels cp, cards c ";
		$query .= "WHERE cv.card_panel_id = cp.id ";
		$query .= "  AND cp.card_id = c.id";
		$query .= "  AND cv.subset_variable_id = ".$subset_variable_id;
		$query .= "  AND c.active";
		$resultSet = mysql_query($query);
		//echo $query."<br>";
		if(mysql_num_rows($resultSet) > 0)
		{
			while($cardVariable = mysql_fetch_array($resultSet))
			{
				$total_variables++;

				if(empty($cardVariable["do_not_compose"]))
				{
                    $cps_f = CardPanelSide::get_card_panel_side($cardVariable['cp_id'], 'F', true, true);
                    $cps_b = CardPanelSide::get_card_panel_side($cardVariable['cp_id'], 'B', true, true);

                    $source_variables_approved = $this->are_source_variables_approved($subsetVariableDetails, $cps_f, $cps_b);

                    if(($cps_f->composed && $cps_b->composed && $cps_f->status == 'A' && $cps_b->status == 'A')
                        || $source_variables_approved)
                        $both_sides_approved = true;
                    else
                        $both_sides_approved = false;

					if(!empty($cardVariable["variable_value"]) || $both_sides_approved)
					{
						$total_variables_with_value++;
					}
				}
				else
				{
					if(strpos($cardVariable["do_not_compose"],"_") === FALSE)
					{
						$source_project_id = $project_id;
						$source_topps_card_id = $cardVariable["do_not_compose"];
					}
					else
					{
						$source_array = explode("_", $cardVariable["do_not_compose"]);
						$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
						$source_project_id = $sourceProjectDetails["id"];
						$source_topps_card_id = $source_array[1];
					}
					if(empty($source_project_id))
					{
						$error_flag = TRUE;
						$return_value = "Could not find source project for card ".$cardVariable["topps_card_id"];
						break;
					}
					$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
					if($sourceCardDetails)
					{
						if($sourceCardDetails["active"])
						{
							if(empty($sourceCardDetails["do_not_compose"]))
							{
								$panel_error_flag = FALSE;

								//$sourceSubestVariables = $subsetVariablesClass->fetchBySubset($sourceCardDetails["subset_id"]);

								$sourceCardPanels = $cardPanelsClass->fetchByCardId($sourceCardDetails["id"]);
								$destinationCardPanels = $cardPanelsClass->fetchByCardId($cardVariable["c_id"]);
								$destinationSubsetPanelDetail = $subsetPanelsClass->fetchById($cardVariable["subset_panel_id"]);
								if(count($sourceCardPanels) != count($destinationCardPanels))
								{
									$error_flag = TRUE;
									$return_value = "Panels do not match for card ".$cardVariable["topps_card_id"]." with source card ".$sourceCardDetails["topps_card_id"];
									break;
								}

								$sourceCardPanelID = 0;
								foreach($sourceCardPanels as $sourceCardPanel)
								{
									$sourceSubsetPanelDetail = $subsetPanelsClass->fetchById($sourceCardPanel->subset_panel_id);
									if($sourceSubsetPanelDetail["panel_code"] == $destinationSubsetPanelDetail["panel_code"])
									{
										$sourceCardPanelID = $sourceCardPanel->id;
									}
								}
								if($sourceCardPanelID == 0)
								{
									$error_flag = TRUE;
									$return_value = "Panels do not match for card ".$cardVariable["topps_card_id"]." with source card ".$sourceCardDetails["topps_card_id"];;
									break;
								}
								else
								{
									/*$sourceSubsetVariableID = 0;
									foreach($sourceSubestVariables as $sourceSubestVariable)
									{
										if($destination_variable_type == $sourceSubestVariable["variable_type"])
										{
											$sourceSubsetVariableID = $sourceSubestVariable["id"];
										}
									}
									if($sourceSubsetVariableID == 0)
									{
										$error_flag = TRUE;
										$return_value = "No matching variable found for ".$cardVariable["topps_card_id"]." source card (".$sourceCardDetails["topps_card_id"].")";
										break;
									}
									else
									{
										$sourceVariableDetails = $this->fetchByPanelId($sourceCardPanelID, $sourceSubsetVariableID);
										if( !empty($sourceVariableDetails["variable_value"]))
										{
											$total_variables_with_value++;
										}
									}*/
								}
							}
							else
							{
								$error_flag = TRUE;
								$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is also Do Not Compose for ".$cardVariable["topps_card_id"];
								break;
							}
						}
						else
						{
							$error_flag = TRUE;
							$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is inactive for ".$cardVariable["topps_card_id"];
							break;
						}
					}
					else
					{
						$error_flag = TRUE;
						$return_value = "Could not find source card of ".$cardVariable["topps_card_id"];
						break;
					}
				}
			}
			//echo "Subset variable ID - ".$subset_variable_id." Total variables - ".$total_variables." Total Variables with value - ".$total_variables_with_value."<br>";
			if($error_flag)
			{
				return $return_value;
			}
			if($total_variables > 0)
			{
                $num_supplied += $total_variables_with_value;
                $num_required += $total_variables;
				$return_value = (100 * $total_variables_with_value)/$total_variables;
			}
		}
		else
		{
			$return_value = "Card Variables Not Defined";
		}
		return $return_value;
	}

	public function getVariableStatusOfDoNotCompose($destinationProjectId, $destinationSubsetId, $side, &$num_supplied, &$num_required)
	{
		$cardsClass = new Cards();
		$cardsPanelsClass = new CardPanels();
		$subsetVariablesClass = new SubsetVariables();
		$projectsClass = new Projects();
		$total_variables = 0;
		$total_variables_with_value = 0;
		$error_flag = FALSE;

        $query = "SELECT c.id, c.do_not_compose, c.topps_card_id
                      FROM cards c
                      WHERE
                          c.subset_id={$destinationSubsetId}
                          AND c.do_not_compose<>''";

		$resultSet = mysql_query($query);
		if(mysql_num_rows($resultSet) > 0)
		{
			while($cards = mysql_fetch_array($resultSet))
			{
				if(strpos($cards["do_not_compose"],"_") === FALSE)
				{
					$source_project_id = $destinationProjectId;
					$source_topps_card_id = $cards["do_not_compose"];
				}
				else
				{
					$source_array = explode("_", $cards["do_not_compose"]);
					$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
					$source_project_id = $sourceProjectDetails["id"];
					$source_topps_card_id = $source_array[1];
				}
				if(empty($source_project_id))
				{
					$error_flag = TRUE;
					$return_value = "Could not find source project for card ".$cards["topps_card_id"];
					break;
				}
				//echo "Source Project ID - ".$source_project_id." Card ID - ".$source_topps_card_id."<br>";
				$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
				if($sourceCardDetails)
				{
					if($sourceCardDetails["active"])
					{
						if(empty($sourceCardDetails["do_not_compose"]))
						{
							$sourceCardPanels = $cardsPanelsClass->fetchByCardId($sourceCardDetails["id"]);
							foreach($sourceCardPanels as $sourceCardPanel)
							{
                                $sourceCardVariables = $this->fetchByCardPanelId($sourceCardPanel->id);

                                $cps_f = CardPanelSide::get_card_panel_side($sourceCardPanel['id'], 'F', true, true);
                                $cps_b = CardPanelSide::get_card_panel_side($sourceCardPanel['id'], 'B', true, true);

                                if($cps_f->composed && $cps_b->composed && $cps_f->status == 'A' && $cps_b->status == 'A')
                                    $both_sides_approved = true;
                                else
                                    $both_sides_approved = false;

								foreach($sourceCardVariables as $sourceCardVariable)
								{
									$subsetVariableDetails = $subsetVariablesClass->fetchById($sourceCardVariable->subset_variable_id);

                                    $source_variables_approved = $this->are_source_variables_approved($subsetVariableDetails, $cps_f, $cps_b);
                                    if($source_variables_approved) $both_sides_approved = true;

									if(strtolower($side) == "front")
									{
										if($subsetVariableDetails["on_front"])
										{
											if(empty($subsetVariableDetails["source_table"]))
											{
												$total_variables++;
												if(!empty($sourceCardVariable->variable_value) || $both_sides_approved)
												{
													$total_variables_with_value++;
												}
											}
										}
									}
									else
									{
										if($subsetVariableDetails["on_back"])
										{
											if(empty($subsetVariableDetails["source_table"]))
											{
												$total_variables++;
												if(!empty($sourceCardVariable->variable_value) || $both_sides_approved)
												{
													$total_variables_with_value++;
												}
											}
										}
									}
								}
							}
						}
						else
						{
							$error_flag = TRUE;
							$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is also Do Not Compose for ".$cards["topps_card_id"];
							break;
						}
					}
					else
					{
						$error_flag = TRUE;
						$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is inactive for ".$cards["topps_card_id"];
						break;
					}
				}
				else
				{
					$error_flag = TRUE;
					$return_value = "Could not find source card of ".$cards["topps_card_id"];
					break;
				}
			}
			if($error_flag)
			{
				return $return_value;
			}
			if($total_variables > 0)
			{
                $num_supplied += $total_variables_with_value;
                $num_required += $total_variables;
				$return_value = (100 * $total_variables_with_value)/$total_variables;
				return $return_value;
			}
			else
			{
				return "No source card has variables defined";
			}
		}
		else
		{
			return "Error in finding DNC cards";
		}
	}

	public function getBoardVariableStatus($subset_variable_id, $board_no, $side)
	{
		$total_variables = 0;
		$total_variables_with_value = 0;
		$return_value = "";
		$error_flag = FALSE;
		$subsetVariablesClass = new SubsetVariables();
		$cardPanelsClass = new CardPanels();
		$subsetVariableDetails = $subsetVariablesClass->fetchById($subset_variable_id);
		$variable_type = $subsetVariableDetails["variable_type"];
		$query  = "SELECT cv.variable_value, cp.id, c.do_not_compose, c.topps_card_id FROM ";
		$query .= "card_variables cv, card_panels cp, cards c ";
		$query .= "WHERE cv.card_panel_id = cp.id ";
		$query .= "  AND cp.card_id = c.id";
		$query .= "  AND cv.subset_variable_id = ".$subset_variable_id;
		$query .= "  AND c.active";
		$resultSet = mysql_query($query);
		//echo $query."<br>";
		if(mysql_num_rows($resultSet) > 0)
		{
			while($cardVariable = mysql_fetch_array($resultSet))
			{
				$cardPanelDetails = $cardPanelsClass->fetchById($cardVariable["id"]);
				if($cardPanelDetails["board"] == $board_no)
				{
					if(empty($cardVariable["do_not_compose"]))
					{
						$total_variables++;

                        $cps_f = CardPanelSide::get_card_panel_side($cardVariable['id'], 'F', true, true);
                        $cps_b = CardPanelSide::get_card_panel_side($cardVariable['id'], 'B', true, true);

                        $source_variables_approved = $this->are_source_variables_approved($subsetVariableDetails, $cps_f, $cps_b);

                        if(($cps_f->composed && $cps_b->composed && $cps_f->status == 'A' && $cps_b->status == 'A')
                            || ($source_variables_approved))
                            $both_sides_approved = true;
                        else
                            $both_sides_approved = false;

						if(!empty($cardVariable["variable_value"]) || $both_sides_approved)
						{
							$total_variables_with_value++;
						}
					}
					else
					{
						if(strpos($cardVariable["do_not_compose"],"_") === FALSE)
						{
							$source_project_id = $destinationProjectId;
							$source_topps_card_id = $cardVariable["do_not_compose"];
						}
						else
						{
							$source_array = explode("_", $cardVariable["do_not_compose"]);
							$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
							$source_project_id = $sourceProjectDetails["id"];
							$source_topps_card_id = $source_array[1];
						}
						if(empty($source_project_id))
						{
							$error_flag = TRUE;
							$return_value = "Could not find source project for ".$cardVariable["topps_card_id"];
							break;
						}
						$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
						if($sourceCardDetails)
						{
							if($sourceCardDetails["active"])
							{
								if(empty($sourceCardDetails["do_not_compose"]))
								{
									$sourceCardPanels = $cardsPanelsClass->fetchByCardId($sourceCardDetails["id"]);
									foreach($sourceCardPanels as $sourceCardPanel)
									{
										$sourceCardVariables = $this->fetchByCardPanelId($sourceCardPanel->id);
										foreach($sourceCardVariables as $sourceCardVariable)
										{
											$subsetVariableDetails = $subsetVariablesClass->fetchById($sourceCardVariable->subset_variable_id);
											if(strtolower($side) == "front")
											{
												if($subsetVariableDetails["on_front"])
												{
													if(empty($subsetVariableDetails["source_table"]))
													{
														$total_variables++;
														if(!empty($sourceCardVariable->variable_value))
														{
															$total_variables_with_value++;
														}
													}
												}
											}
											else
											{
												if($subsetVariableDetails["on_back"])
												{
													if(empty($subsetVariableDetails["source_table"]))
													{
														$total_variables++;
														if(!empty($sourceCardVariable->variable_value))
														{
															$total_variables_with_value++;
														}
													}
												}
											}
										}
									}
								}
								else
								{
									$error_flag = TRUE;
									$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is also Do Not Compose for ".$cards["topps_card_id"];
									break;
								}
							}
							else
							{
								$error_flag = TRUE;
								$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is inactive for ".$cards["topps_card_id"];
								break;
							}
						}
						else
						{
							$error_flag = TRUE;
							$return_value = "Could not find source card of ".$cards["topps_card_id"];
							break;
						}
					}
				}
			}
			//echo "Subset variable ID - ".$subset_variable_id." Total variables - ".$total_variables." Total Variables with value - ".$total_variables_with_value."<br>";
			if($total_variables > 0)
			{
				$return_value = round((100 * $total_variables_with_value)/$total_variables);
			}
		}
		else
		{
			$return_value = "Card Variables Not Defined";
		}
		return $return_value;
	}

	public function getVariableStatusOfDoNotComposeBoard($destinationSubsetId, $board_no, $side)
	{
		$cardsClass = new Cards();
		$cardsPanelsClass = new CardPanels();
		$subsetVariablesClass = new SubsetVariables();
		$projectsClass = new Projects();
		$subsetsClass = new Subsets();
		$componentsClass = new Components();
		$destinationSubsetDetails = $subsetsClass->fetchById($destinationSubsetId);
		$destinationComponentDetails = $componentsClass->fetchById($destinationSubsetDetails["component_id"]);
		$destinationProjectId = $destinationComponentDetails["project_id"];
		$total_variables = 0;
		$total_variables_with_value = 0;
		$error_flag = FALSE;
		$query = "SELECT c.id, c.do_not_compose, c.topps_card_id
                  FROM cards c
                  WHERE
                      c.subset_id={$destinationSubsetId}
                      AND c.do_not_compose<>''";

		$resultSet = mysql_query($query);
		if(mysql_num_rows($resultSet) > 0)
		{
			while($cards = mysql_fetch_array($resultSet))
			{
				if(strpos($cards["do_not_compose"],"_") === FALSE)
				{
					$source_project_id = $destinationProjectId;
					$source_topps_card_id = $cards["do_not_compose"];
				}
				else
				{
					$source_array = explode("_", $cards["do_not_compose"]);
					$sourceProjectDetails = $projectsClass->fetchByCode($source_array[0]);
					$source_project_id = $sourceProjectDetails["id"];
					$source_topps_card_id = $source_array[1];
				}
				if(empty($source_project_id))
				{
					$error_flag = TRUE;
					$return_value = "Could not find source project for card ".$cards["topps_card_id"];
					break;
				}
				//echo "Source Project ID - ".$source_project_id." Card ID - ".$source_topps_card_id."<br>";
				$sourceCardDetails = $cardsClass->fetchByToppsCardId($source_project_id, $source_topps_card_id, TRUE);
				if($sourceCardDetails)
				{
					if($sourceCardDetails["active"])
					{
						if(empty($sourceCardDetails["do_not_compose"]))
						{
							$sourceCardPanels = $cardsPanelsClass->fetchByCardId($sourceCardDetails["id"]);
							foreach($sourceCardPanels as $sourceCardPanel)
							{
								//check for board number match here
								if($sourceCardPanel->board == $board_no)
								{
                                    $cps_f = CardPanelSide::get_card_panel_side($sourceCardPanel['id'], 'F', true, true);
                                    $cps_b = CardPanelSide::get_card_panel_side($sourceCardPanel['id'], 'B', true, true);

                                    if($cps_f->composed && $cps_b->composed && $cps_f->status == 'A' && $cps_b->status == 'A')
                                        $both_sides_approved = true;
                                    else
                                        $both_sides_approved = false;

									$sourceCardVariables = $this->fetchByCardPanelId($sourceCardPanel->id);
									foreach($sourceCardVariables as $sourceCardVariable)
									{
										$subsetVariableDetails = $subsetVariablesClass->fetchById($sourceCardVariable->subset_variable_id);
                                        $source_variables_approved = $this->are_source_variables_approved($subsetVariableDetails, $cps_f, $cps_b);
                                        if($source_variables_approved) $both_sides_approved = true;

										if(strtolower($side) == "front")
										{
											if($subsetVariableDetails["on_front"])
											{
												if(empty($subsetVariableDetails["source_table"]))
												{
													$total_variables++;
													if(!empty($sourceCardVariable->variable_value) || $both_sides_approved)
													{
														$total_variables_with_value++;
													}
												}
											}
										}
										else
										{
											if($subsetVariableDetails["on_back"])
											{
												if(empty($subsetVariableDetails["source_table"]))
												{
													$total_variables++;
													if(!empty($sourceCardVariable->variable_value) || $both_sides_approved)
													{
														$total_variables_with_value++;
													}
												}
											}
										}
									}
								}
							}
						}
						else
						{
							$error_flag = TRUE;
							$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is also Do Not Compose for ".$cards["topps_card_id"];
							break;
						}
					}
					else
					{
						$error_flag = TRUE;
						$return_value = "Source card (".$sourceCardDetails["topps_card_id"].") is inactive for ".$cards["topps_card_id"];
						break;
					}
				}
				else
				{
					$error_flag = TRUE;
					$return_value = "Could not find source card of ".$cards["topps_card_id"];
					break;
				}
			}
			if($error_flag)
			{
				return $return_value;
			}
			if($total_variables > 0)
			{
				$return_value = (100 * $total_variables_with_value)/$total_variables;
				return $return_value;
			}
			else
			{
				return "No source card has variables defined";
			}
		}
		else
		{
			return "Error in finding DNC cards";
		}
	}
}

?>
