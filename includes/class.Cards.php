<?php

require_once('class.CardImages.php');
require_once('class.CardSubjects.php');
require_once('class.CardVariables.php');
require_once('class.CardPanels.php');
require_once('class.SubsetPanels.php');
require_once('class.SubsetImages.php');
require_once('class.SubsetVariables.php');
require_once('class.SubsetImagePlates.php');
require_once('class.Card.php');

class Cards extends HistoryTableAbstract
{
    protected $_name = 'cards';
	protected $_rowClass = 'Card';
	protected $_historyTable = '_his_cards';
	protected $_historyKey = 'card_id';

    public static $cards_cache = array();

    /**
     * @param int $id
     * @param bool $use_cache
     * @return Card|null
     */
    public function fetchById($id, $use_cache = false)
	{
        if($use_cache === true)
        {
            if(isset(self::$cards_cache[$id]))
            {
                return self::$cards_cache[$id];
            }
            else
            {
                self::$cards_cache[$id] = $this->fetchRow($this->select()->where('id = ?', $id));
                return self::$cards_cache[$id];
            }
        }
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByToppsIdAndSubset($toppsCardId, $SubsetId)
	{
		return $this->fetchRow($this->select()->where('topps_card_id = ?', $toppsCardId)
                                              ->where('subset_id = ?', $SubsetId));
	}

    /**
     * @param $subsetId
     * @param bool $excludeInactive
     * @param bool $exlcudeDoNotCompose
     * @param array|null $order
     * @return Card[]
     */
    public function fetchBySubset($subsetId, $excludeInactive = false, $exlcudeDoNotCompose = FALSE, $order = null)
	{
		$select = $this->select()->where('subset_id = ?', $subsetId);
		if($excludeInactive)
		{
			$select->where('active = 1');
		}
		if($exlcudeDoNotCompose)
		{
			$select->where('do_not_compose = ""');
		}
        if($order)
        {
            $select->order($order);
        }
		return $this->fetchAll($select);
	}

    /**
     * @param $subset_id
     * @return Card[]
     */
	public function fetchDeactivatedCardsBySubest($subset_id)
	{
		$select = $this->select()->where('subset_id = ?', $subset_id)->where('active = 0');
		return $this->fetchAll($select);
	}

	public function fetchCardByToppsIdAndSubsetPanel($toppsCardId, $subsetPanelId)
    {
        $subsetPanelsTable = new SubsetPanels();
        $projectsTable = new Projects();

        $subsetPanel = $subsetPanelsTable->fetchById($subsetPanelId);
        $projectId = $projectsTable->getProjectIdBySubsetid($subsetPanel['subset_id']);

        return $this->fetchByToppsCardId($projectId, $toppsCardId);
    }

    public function fetchBySubsetAndGetSubject($subsetId, $viewType = null, $projectId = null, $showByBoard = false)
	{
	   if(is_null($viewType) || $viewType == 'Subset Summary View')
	       $groupBy = " AND (card_subjects.plate_number='1' OR card_subjects.plate_number='') GROUP BY card_subjects.plate_number, cards.id ";
       else if($viewType == 'Subset Panel View')
           $groupBy = "  AND (card_subjects.plate_number='1' OR card_subjects.plate_number='') GROUP BY cards.id, subset_panels.id, card_subjects.plate_number ";
	   else if($viewType == 'Subset Panel Side View')
           $groupBy = " AND (card_subjects.plate_number='1' OR card_subjects.plate_number='') GROUP BY cards.id, subset_panels.id, card_subjects.plate_number "	;

	   if(!$projectId)
	   		$projectId = GetMiscInfo::getProjectFromSubset($subsetId);

	   if($showByBoard)
       {
			$boardWhere = " AND card_panels.board='{$showByBoard}' ";
	   }
	   else
	   {
			$boardWhere = "";
	   }

       $res = mysql_query("    SELECT
                                    subset_panels.panel_code,
                                    cards.topps_card_id,
                                    cards.id AS cardId,
                                    card_subjects.card_number,
                                    card_subjects.plate_number,
                                    card_subjects.subject_number,
                                    SUBSTRING_INDEX(card_subjects.first_name, '/', 1) AS first_name,
                                    SUBSTRING_INDEX(card_subjects.last_name, '/', 1) AS last_name,
                                    SUBSTRING_INDEX(card_subjects.team, '/', 1) AS team,
                                    SUBSTRING_INDEX(card_subjects.position, '/', 1) AS position,
                                    card_subjects.card_title,
                                    card_subjects.legal,
                                    card_subjects.id AS cardSubjectId,
                                    basic_card_types.name AS cardTypeName,
									card_subjects.board,
									COUNT(DISTINCT data_repository.id) AS variable_count
                                FROM
                                    subsets
								INNER JOIN
	                                components ON subsets.component_id = components.id
                                INNER JOIN
                                    subset_panels ON subsets.id = subset_panels.subset_id
                                INNER JOIN
                                    card_panels ON subset_panels.id = card_panels.subset_panel_id
                                INNER JOIN
                                    cards ON card_panels.card_id = cards.id
                                LEFT JOIN
                                    card_subjects ON card_panels.id = card_subjects.card_panel_id AND (card_subjects.subject_number = '' OR card_subjects.subject_number = '1')
                                LEFT JOIN
                                    basic_card_types ON subsets.card_type = basic_card_types.id
								LEFT JOIN
									data_repository ON cards.topps_card_id = data_repository.topps_card_id
									AND
										data_repository.project_id='$projectId'
									AND
										data_repository.variable_value!=''
								LEFT JOIN
									variable_types ON data_repository.variable_type_id = variable_types.id
									AND
										(variable_types.name='Text'
										OR
										variable_types.name='Stats'
										OR
										variable_types.name='Vitals')
                                WHERE
									components.project_id='$projectId'
								AND
                                    subset_panels.subset_id='$subsetId'
                                AND
                                    cards.active='1'
								$boardWhere
                                $groupBy
                                ORDER BY
                                    cards.topps_card_id");

        return $res;
	}

    public function fetchBySubsetAndGetSingleSubject($subsetId, $cardId, $viewType = null, $projectId = null)
	{
	   	if(is_null($viewType) || $viewType == 'Subset Summary View')
	       $groupBy = " AND (card_subjects.plate_number='1' OR card_subjects.plate_number='') GROUP BY card_subjects.plate_number, cards.id ";
      	else if($viewType == 'Subset Panel View')
          $groupBy = ' GROUP BY cards.id, subset_panels.id, card_subjects.plate_number ';
	   	else if($viewType == 'Subset Panel Side View')
          $groupBy = ' GROUP BY cards.id, subset_panels.id, card_subjects.plate_number ';


	   if(!$projectId)
	   		$projectId = GetMiscInfo::getProjectFromSubset($subsetId);

       $res = mysql_query("    SELECT
                                    subset_panels.panel_code,
                                    cards.topps_card_id,
                                    cards.id AS cardId,
                                    card_subjects.card_number,
                                    card_subjects.plate_number,
                                    card_subjects.subject_number,
                                    SUBSTRING_INDEX(card_subjects.first_name, '/', 1) AS first_name,
                                    SUBSTRING_INDEX(card_subjects.last_name, '/', 1) AS last_name,
                                    SUBSTRING_INDEX(card_subjects.team, '/', 1) AS team,
                                    SUBSTRING_INDEX(card_subjects.position, '/', 1) AS position,
                                    card_subjects.card_title,
                                    card_subjects.legal,
                                    card_subjects.id AS cardSubjectId,
                                    basic_card_types.name AS cardTypeName,
									COUNT(DISTINCT data_repository.id) AS variable_count
                                FROM
                                    subsets
								INNER JOIN
	                                components ON subsets.component_id = components.id
                                INNER JOIN
                                    subset_panels ON subsets.id = subset_panels.subset_id
                                INNER JOIN
                                    card_panels ON subset_panels.id = card_panels.subset_panel_id
                                INNER JOIN
                                    cards ON card_panels.card_id = cards.id
                                LEFT JOIN
                                    card_subjects ON card_panels.id = card_subjects.card_panel_id AND (card_subjects.subject_number = '' OR card_subjects.subject_number = '1')
                                LEFT JOIN
                                    basic_card_types ON subsets.card_type = basic_card_types.id
								LEFT JOIN
									data_repository ON cards.topps_card_id = data_repository.topps_card_id
									AND
										data_repository.project_id='$projectId'
									AND
										data_repository.variable_value!=''
								LEFT JOIN
									variable_types ON data_repository.variable_type_id = variable_types.id
									AND
										(variable_types.name='Text'
										OR
										variable_types.name='Stats'
										OR
										variable_types.name='Vitals')
                                WHERE
									components.project_id='$projectId'
								AND
                                    subset_panels.subset_id='$subsetId'
                                AND
                                    cards.id='$cardId'
                                 AND
                                    subset_panels.subset_id='$subsetId'
                                 AND
                                    cards.active='1'
                                $groupBy
                                ORDER BY
                                    cards.topps_card_id
                                LIMIT 1");

        return mysql_fetch_assoc($res);
	}

	public function fetchCardVariablesMissingCount($id)
	{
		$cardPanelClass = new CardPanels();
		$subsetVariablesClass = new SubsetVariables();
		$sourced_missing = 0;
		$non_sourced_missing = 0;
		$total_missing = 0;
		$cardPanels = $cardPanelClass->fetchByCardId($id);
		foreach($cardPanels as $cardPanel)
		{
			$sourced_missing = $subsetVariablesClass->fetchMissingCountWithSourceNull($cardPanel->subset_panel_id, $cardPanel->id);
			$non_sourced_missing = $subsetVariablesClass->fetchMissingCountWithSourceNotNull($cardPanel->subset_panel_id, $cardPanel->id);
			$total_missing = $sourced_missing + $non_sourced_missing;
		}
		return $total_missing;
	}

	public function fetchByToppsCardId($projectId, $toppsCardId, $includeInactive = null)
	{
		$componentSelect = $this->getAdapter()
								->select()
								->from('components', 'id')
								->where('components.project_id = ?', $projectId);

		$subsetSelect = $this->getAdapter()
								->select()
								->from('subsets', 'id')
								->where('subsets.component_id IN ?', $componentSelect);

        if($includeInactive)
        {
            $cardSelect = $this->select()
							->where('cards.topps_card_id = ?', $toppsCardId)
							->where('cards.subset_id IN ?', $subsetSelect);
        }
        else
        {
            $cardSelect = $this->select()
							->where('cards.topps_card_id = ?', $toppsCardId)
							->where('cards.subset_id IN ?', $subsetSelect)
							->where('active');
        }

		return $this->fetchRow($cardSelect);
	}

    /**
     * @param string $projectCode
     * @param string $toppsCardId
     * @return Card
     */
    public function fetchByProjectCodeAndToppsCardId($projectCode, $toppsCardId) {
        $sel = $this->select()->setIntegrityCheck(false)
            ->from(array('pr' => 'projects'), array())
            ->join(array('co' => 'components'), 'pr.id = co.project_id', array())
            ->join(array('su' => 'subsets'), 'co.id = su.component_id', array())
            ->join(array('ca' => 'cards'), 'su.id = ca.subset_id')
            ->where('pr.code = ?', $projectCode)
            ->where('ca.topps_card_id = ?', $toppsCardId)
            ->order(array('ca.active DESC'))
            ->limit(1);
        return $this->fetchRow($sel);
    }

	public function fetchByProject($projectId, $onlyActive = false)
    {
		if($onlyActive) {
			$onlyActive = " AND cards.active='1' ";
		} else {
			$onlyActive = '';
		}

        return mysql_query("SELECT
                                cards.id AS card_id,
								cards.topps_card_id,
								cards.subset_id,
								cards.common
                            FROM cards
                            INNER JOIN subsets ON cards.subset_id = subsets.id
                            INNER JOIN components ON subsets.component_id = components.id
                            INNER JOIN projects ON components.project_id = projects.id
                            WHERE projects.id='{$projectId}'
							{$onlyActive}");
    }

    public function fetchByBoard($projectId, $board, $excludeInactive = false, $exlcudeDoNotCompose = false)
    {
        $excludeInactive = ($excludeInactive) ? " AND ca.active=1 " : '';
        $exlcudeDoNotCompose = ($exlcudeDoNotCompose) ? ' AND ca.do_not_compose="" ' : '';

        return mysql_query("SELECT ca.*
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                pr.id={$projectId}
                                AND cp.board={$board}
                                {$excludeInactive}
                                {$exlcudeDoNotCompose}
                            GROUP BY ca.id
                            ORDER BY ca.topps_card_id");
    }

    public function fetchBySubsetRes($subsetId, $excludeInactive = false, $exlcudeDoNotCompose = FALSE, $order = null)
    {
        $excludeInactive = ($excludeInactive) ? " AND ca.active=1 " : '';
        $exlcudeDoNotCompose = ($exlcudeDoNotCompose) ? ' AND ca.do_not_compose="" ' : '';

        return mysql_query("SELECT ca.*
                            FROM cards ca
                            WHERE
                                ca.subset_id={$subsetId}
                                {$excludeInactive}
                                {$exlcudeDoNotCompose}
                            ORDER BY ca.topps_card_id");
    }

    public function fetchBySubsetAndBoard($subsetId, $projectId, $board, $excludeInactive = false, $exlcudeDoNotCompose = false)
    {
        $excludeInactive = ($excludeInactive) ? " AND ca.active=1 " : '';
        $exlcudeDoNotCompose = ($exlcudeDoNotCompose) ? ' AND ca.do_not_compose="" ' : '';

        return mysql_query("SELECT ca.*
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                                pr.id={$projectId}
                                AND su.id={$subsetId}
                                AND cp.board={$board} 
                                {$excludeInactive}
                                {$exlcudeDoNotCompose}
                            GROUP BY ca.id
                            ORDER BY ca.topps_card_id");
    }

    public function fetchAllByToppsCardId($toppsCardIdsArr, $projectId = null)
    {
        if(!is_array($toppsCardIdsArr))
        {
            $tmpTCI = $toppsCardIdsArr;
            $toppsCardIdsArr = array($tmpTCI);
        }

        $inStr = '';
        $i = 1;
        $numCards = count($toppsCardIdsArr);

        foreach($toppsCardIdsArr as $toppsCardId)
        {
            $inStr .= "'$toppsCardId'";

            if($numCards != $i)
                $inStr .= ", ";

            $i++;
        }

		if($projectId) {
			$projectId = " AND projects.id='{$projectId}' ";
		} else {
			$projectId = " AND projects.shipped_product=0 ";
		}

        $res = mysql_query("SELECT
                                cards.topps_card_id,
                                cards.id AS cardId,
                                cards.subset_id,
                                subsets.name AS subset_name,
                                projects.code AS project_code,
                                projects.id AS project_id
                            FROM
                                cards
                            INNER JOIN
                                subsets ON cards.subset_id = subsets.id
                            INNER JOIN
                                components ON subsets.component_id = components.id
                            INNER JOIN
                                projects ON components.project_id = projects.id
                            WHERE
                                cards.active='1'
                              AND
                                projects.active='1'
                              AND
                                cards.topps_card_id IN ($inStr)
							{$projectId}
                            ORDER BY
                                cards.topps_card_id, projects.code, subsets.name");

        return $res;
    }

    public function isCardActive($toppsCardId, $projectId)
    {
        $card = $this->fetchByToppsCardId($projectId, $toppsCardId);

        if($card && $card['active'] == 1)
            return true;
        else
            return false;
    }

	public function deActivateCard($card_id, $user_id)
	{
		$is_exists = $this->fetchById($card_id);
		if(count($is_exists) > 0)
		{
			$data_array = array("active" => "0", "updated_by" => $user_id);
			$is_exists->setFromArray($data_array);
			$return_result = $is_exists->save();
			return TRUE;
		}
		else
		{
			return FALSE;
		}
	}

	public function deactivateCards($vals = array())
	{
		$project_id = $vals["project"];
		$exploded_value = explode("-", $vals["component"]);
		$component_id = $exploded_value[0];
		$old_subset_id = $exploded_value[1];
		$userID = $vals["userID"];
		for($i=1; $i<$vals["rows"]; $i++)
		{
			if(!empty($vals["check_".$i]))
			{
				$deactivate = $this->deActivateCard($vals["check_".$i], $userID);
				if(!$deactivate)
				{
					return "<center><font color=\"#FF0000\"><strong>Error occurred while deactivating Card ID ".$vals["check_".$i]."</strong></font></center>";
				}
			}
		}
		return "<center><font color=\"#FF0000\"><strong>Selected card(s) have been deactivated successfully</strong></font></center>";
	}

	public function getCardStatus($card_id)
	{
		$cardVariablesClass = new CardVariables();
		$cardImagesClass = new CardImages();
		$card_variables_status = $cardVariablesClass->getCardVariablesStatus($card_id);
		return $card_variables_status;
		//$card_images_status = $cardImagesClass->getCardImagesStatus($card_id);
		//$card_status = round(($card_variables_status + $card_images_status) / (2));
		//return $card_status;
	}

	public function getCardStatusDetails($card_id)
	{
		$cardVariablesClass = new CardVariables();
		$card_status_details = $cardVariablesClass->getCardVariablesDetails($card_id);
		return $card_status_details;
	}

	//override update function to put entry into cumulus mirror if the card status (active/inactive) changes
	/*
	THE OVERRIDDEN update FUNCTION HAS BEEN REMOVED
	it is now being handled through a DB tigger
	*/

	public function fetchCards($vals = array(), $from = NULL)
	{
		$response = "";
		$sr_no = 1;
		$current_card_id = 0;
		$previous_card_id = 0;
		$project_id = $vals["project"];
		$exploded_value = explode("-", $vals["component"]);
		$component_id = $exploded_value[0];
		$subset_id = $exploded_value[1];
		$cardPanelsClass = new CardPanels();
		$cardSubjectsClass = new CardSubjects();
		if($from == "reActivateCards")
		{
			$cards = $this->fetchDeactivatedCardsBySubest($subset_id);
		}
		else
		{
			$cards = $this->fetchBySubset($subset_id, TRUE);
		}
		$response .= "<form name=\"frmChangeCardTable\" method=\"post\" action=\"\" class=\"basic_filter\">";
			$response .= "<input type=\"hidden\" name=\"project\" value=\"".$project_id."\">";
			$response .= "<input type=\"hidden\" name=\"component\" value=\"".$vals["component"]."\">";
			$response .= "<input type=\"hidden\" name=\"userID\" value=\"".$vals["userID"]."\">";
			$response .= "<table >";
				if($from == "changeSubset")
				{
					$response .= "<tr><th colspan=\"2\" align=\"right\">New Subset Name:</th><th colspan=\"6\"><input type=\"text\" name=\"newSubsetName\" id=\"newSubsetName\"></th></tr>";
				}
				$response .= "<tr><th align=\"center\">Sr. No.</th><th align=\"center\">Check Box</th><th align=\"center\">Card ID</th><th>First Name</th><th>Last Name</th><th>Team Name</th><th align=\"center\">Form</th><th align=\"center\">Board</th></tr>";
				foreach($cards as $card)
				{
					$current_card_id = $card->id;
					$cardPanels = $cardPanelsClass->fetchByCardId($card->id);
					foreach($cardPanels as $cardPanel)
					{
						$cardSubjects = $cardSubjectsClass->fetchByCardPanelId($cardPanel->id);
						foreach($cardSubjects as $cardSubject)
						{
							$response .= "<tr class=\"initial\"  onMouseOver=\"this.className='highlight'\" onMouseOut=\"this.className='normal'\">";
								if($current_card_id == $previous_card_id)
								{
									$response .= "<td style=\"border-bottom:0px;border-top:0px;\">&nbsp;</td>";
									$response .= "<td style=\"border-bottom:0px;border-top:0px;\">&nbsp;</td>";
									$response .= "<td style=\"border-bottom:0px;border-top:0px;\">&nbsp;</td>";
								}
								else
								{
									$response .= "<td style=\"border-bottom:0px ;border-top:1px solid #d3d3d3;\" align=\"center\">".$sr_no."</td>";
									$response .= "<td style=\"border-bottom:0px ;border-top:1px solid #d3d3d3;\" align=\"center\"><input type=\"checkbox\" name=\"check_".$sr_no."\" value=\"".$card->id."\"></td>";
									$response .= "<td style=\"border-bottom:0px ;border-top:1px solid #d3d3d3;\" align=\"center\">".$card->topps_card_id."</td>";
									$sr_no++;
								}
								$response .= "<td>".$cardSubject->first_name."</td>";
								$response .= "<td>".$cardSubject->last_name."</td>";
								$response .= "<td>".$cardSubject->team."</td>";
								$response .= "<td align=\"center\">".$cardSubject->form."</td>";
								if($cardSubject->board == 0)
								{
									$response .= "<td align=\"center\">&nbsp;</td>";
								}
								else
								{
									$response .= "<td align=\"center\">".$cardSubject->board."</td>";
								}
							$response .= "</tr>";
							$previous_card_id = $current_card_id;
						}
					}
				}
				if($from == "changeSubset")
				{
					$response .= "<tr><td colspan=\"8\" align=\"center\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;\" value=\"Change Subset\" name=\"btnChange\" id=\"btnChange\" class=\"button2\" onclick=\"return validateChangeForm();\"/></td>";
				}
				if($from == "deActivateCard")
				{
					$response .= "<tr><td colspan=\"8\" align=\"center\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;\" value=\"Deactivate Card(s)\" name=\"btnChange\" id=\"btnChange\" class=\"button2\" onclick=\"return validateChangeForm();\"/></td>";
				}
				if($from == "reActivateCards")
				{
					$response .= "<tr><td colspan=\"8\" align=\"center\"><input type=\"submit\" style=\"margin-top: 5px; margin-bottom: 5px; margin-left: 15px;\" value=\"Reactivate Card(s)\" name=\"btnChange\" id=\"btnChange\" class=\"button2\" onclick=\"return validateChangeForm();\"/></td>";
				}
			$response .= "</table>";
			$response .= "<input type=\"hidden\" name=\"rows\" value=\"".$sr_no."\">";
		$response .= "</form>";
		return $response;
	}

	public function performCardSubsetChange($vals = array())
	{
		$subset_panel_mapping_array = array();
		$subset_variable_mapping_array = array();
		$subset_image_mapping_array = array();
		$project_id = $vals["project"];
		$exploded_value = explode("-", $vals["component"]);
		$component_id = $exploded_value[0];
		$old_subset_id = $exploded_value[1];
		$subsetsClass = new Subsets();
		$subsetPanelClass = new SubsetPanels();
		$subsetImagePlatesClass = new SubsetImagePlates();
		$subsetVariablesClass = new SubsetVariables();
		$cardPanelsClass = new CardPanels();
		$cardVariablesClass = new CardVariables();
		$cardSubjectsClass = new CardSubjects();
		$cardImagesClass = new CardImages();
		$subsetImagesClass = new SubsetImages();
		$new_subset_name = trim($vals["newSubsetName"]);
		$userID = $vals["userID"];
		if($subsetsClass->checkIfSubsetNameDuplicateInProject($new_subset_name, $component_id))
		{
			return "<center><font color=\"#FF0000\"><strong>Subset with name '".$new_subset_name."' already exists in this project<br>Please use a unique subset name</strong></font></center>";
		}
		$dbCardFactory = Zend_Registry::get('dbCardFactory');
		$dbCardFactory->beginTransaction();
		try
		{
			$data_array = array(
									"component_id"	=> $component_id,
									"name"			=> $new_subset_name,
									"updated_by"	=> $userID
								);
			$new_subset_id = $subsetsClass->createNewSubset($data_array);
			if($new_subset_id)
			{
				$oldSubsetPanels = $subsetPanelClass->fetchPanelsBySubsetId($old_subset_id, NULL);
				foreach($oldSubsetPanels as $oldSubsetPanel)
				{
					unset($data_array);
					$data_array = array(
											"subset_id"									=> $new_subset_id,
											"panel_code"								=> $oldSubsetPanel->panel_code,
											"panel_name"								=> $oldSubsetPanel->panel_name,
											"num_images_front"							=> $oldSubsetPanel->num_images_front,
											"num_images_back"							=> $oldSubsetPanel->num_images_back,
											"default_frame_front_vertical"				=> $oldSubsetPanel->default_frame_front_vertical,
											"default_frame_front_horizontal"			=> $oldSubsetPanel->default_frame_front_horizontal,
											"default_frame_back_vertical"				=> $oldSubsetPanel->default_frame_back_vertical,
											"default_frame_back_horizontal"				=> $oldSubsetPanel->default_frame_back_horizontal,
											"default_card_image_hide_from_cropster"		=> $oldSubsetPanel->default_card_image_hide_from_cropster,
											"updated_by"								=> $userID,
											"dimension1"								=> $oldSubsetPanel->dimension1,
											"dimension2"								=> $oldSubsetPanel->dimension2,
											"dimension3"								=> $oldSubsetPanel->dimension3,
											"dimension4"								=> $oldSubsetPanel->dimension4
										);
					$new_subset_panel_id = $subsetPanelClass->insert($data_array);
					if($new_subset_panel_id)
					{
						$subset_panel_mapping_array[$oldSubsetPanel->id] = $new_subset_panel_id;
						$oldSubsetVariables = $subsetVariablesClass->fetchBySubsetPanelId($oldSubsetPanel->id);
						foreach($oldSubsetVariables as $oldSubsetVariable)
						{
							unset($data_array);
							$data_array = array(
													"subset_panel_id"					=> $new_subset_panel_id,
													"name"								=> $oldSubsetVariable->name,
													"variable_type"						=> $oldSubsetVariable->variable_type,
													"source_table"						=> $oldSubsetVariable->source_table,
													"source_field"						=> $oldSubsetVariable->source_field,
													"source_position"					=> $oldSubsetVariable->source_position,
													"plate_number"						=> $oldSubsetVariable->plate_number,
													"composition_data_target_field"		=> $oldSubsetVariable->composition_data_target_field,
													"is_csv"							=> $oldSubsetVariable->is_csv,
													"data_parser_method"				=> $oldSubsetVariable->data_parser_method,
													"on_front"							=> $oldSubsetVariable->on_front,
													"on_back"							=> $oldSubsetVariable->on_back,
													"updated_by"						=> $userID
												);
							$new_subset_variable_id = $subsetVariablesClass->insert($data_array);
							if($new_subset_variable_id)
							{
								$subset_variable_mapping_array[$oldSubsetVariable->id] = $new_subset_variable_id;
							}
							else
							{
								$dbCardFactory->rollback();
								return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating subset variable ID ".$oldSubsetVariable->id."</strong></font></center>";
							}
						}
						$oldSubsetImagePlates = $subsetImagePlatesClass->fetchBySubsetPanelId($oldSubsetPanel->id);
						foreach($oldSubsetImagePlates as $oldSubsetImagePlate)
						{
							unset($data_array);
							$data_array = array(
                                "subset_panel_id"	=> $new_subset_panel_id,
                                "image_plate_id"	=> $oldSubsetImagePlate->image_plate_id,
                                "updated_by"		=> $userID,
                                "subset_panel_side" => $oldSubsetImagePlate->subset_panel_side
                            );
							$new_subset_image_plate_id = $subsetImagePlatesClass->insert($data_array);
							if(!$new_subset_image_plate_id)
							{
                                $dbCardFactory->rollback();
                                return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating subset image plate ID ".$oldSubsetImagePlate->id."</strong></font></center>";
							}
						}
						$oldSubsetImages = $subsetImagesClass->fetchBySubsetPanelId($oldSubsetPanel->id);
						foreach($oldSubsetImages as $oldSubsetImage)
						{
							unset($data_array);
							$data_array = array(
													"subset_panel_id" 	=> $new_subset_panel_id,
													"panel_side" 		=> $oldSubsetImage->panel_side,
													"image_position" 	=> $oldSubsetImage->image_position,
													"subject_number" 	=> $oldSubsetImage->subject_number,
													"updated_by" 		=> $userID
												);
							$new_subset_image_id = $subsetImagesClass->insert($data_array);
							if($new_subset_image_id)
							{
								$subset_image_mapping_array[$oldSubsetImage->id] = $new_subset_image_id;
							}
							else
							{
								$dbCardFactory->rollback();
								return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating subset image ID ".$oldSubsetImage->id."</strong></font></center>";
							}
						}
					}
					else
					{
						$dbCardFactory->rollback();
						return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating subset panel ID ".$oldSubsetPanel->id."</strong></font></center>";
					}
				}
				for($i=1; $i<$vals["rows"]; $i++)
				{
					if(!empty($vals["check_".$i]))
					{
						$selected_card_id = $vals["check_".$i];
						$is_exists = $this->fetchById($selected_card_id);
						if(count($is_exists) > 0)
						{
							unset($data_array);
							$data_array = array(
													"subset_id"			=> $new_subset_id,
													"topps_card_id"		=> $is_exists->topps_card_id,
													"active"			=> 1,
													"updated_by"		=> $userID
												);
							$new_card_id = $this->insert($data_array);
							if($new_card_id)
							{
								$oldCardPanels = $cardPanelsClass->fetchByCardId($is_exists->id);
								foreach($oldCardPanels as $oldCardPanel)
								{
									unset($data_array);
									$data_array = array(
															"card_id"			=> $new_card_id,
															"subset_panel_id"	=> $subset_panel_mapping_array[$oldCardPanel->subset_panel_id],
															"orientation"		=> $oldCardPanel->orientation,
															"board"				=> $oldCardPanel->board,
															"rampage_status"	=> $oldCardPanel->rampage_status,
															"lock_variables"	=> $oldCardPanel->lock_variables,
															"updated_by"		=> $userID
														);
									$new_card_panel_id = $cardPanelsClass->insert($data_array);
									if($new_card_panel_id)
									{
										$oldCardVariables = $cardVariablesClass->fetchByCardPanelId($oldCardPanel->id);
										foreach($oldCardVariables as $oldCardVariable)
										{
											unset($data_array);
											$data_array = array(
																	"card_panel_id"			=> $new_card_panel_id,
																	"subset_variable_id"	=> $subset_variable_mapping_array[$oldCardVariable->subset_variable_id],
																	"variable_value"		=> $oldCardVariable->variable_value,
																	"is_locked"				=> $oldCardVariable->is_locked,
																	"reason_empty"			=> $oldCardVariable->reason_empty,
																	"updated_by"		=> $userID
																);
											$new_card_variable_id = $cardVariablesClass->insert($data_array);
											if($new_card_variable_id)
											{

											}
											else
											{
												$dbCardFactory->rollback();
												return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating card variable ID ".$oldCardVariable->id."</strong></font></center>";
											}
										}
										$oldCardSubjects = $cardSubjectsClass->fetchByCardPanelId($oldCardPanel->id);
										foreach($oldCardSubjects as $oldCardSubject)
										{
											unset($data_array);
											$data_array = array(
																	"card_panel_id"				=> $new_card_panel_id,
																	"subject_number"			=> $oldCardSubject->subject_number,
																	"plate_number"				=> $oldCardSubject->plate_number,
																	"card_number"				=> $oldCardSubject->card_number,
																	"first_name"				=> $oldCardSubject->first_name,
																	"last_name"					=> $oldCardSubject->last_name,
																	"team"						=> $oldCardSubject->team,
																	"position"					=> $oldCardSubject->position,
																	"card_title"				=> $oldCardSubject->card_title,
																	"form"						=> $oldCardSubject->form,
																	"orientation"				=> $oldCardSubject->orientation,
																	"board"						=> $oldCardSubject->board,
																	"inactive"					=> $oldCardSubject->inactive,
																	"legal"						=> $oldCardSubject->legal,
																	"rex_var_1"					=> $oldCardSubject->rex_var_1,
																	"rex_var_2"					=> $oldCardSubject->rex_var_2,
																	"rex_var_3"					=> $oldCardSubject->rex_var_3,
																	"rex_var_4"					=> $oldCardSubject->rex_var_4,
																	"rex_var_5"					=> $oldCardSubject->rex_var_5,
																	"rex_var_6"					=> $oldCardSubject->rex_var_6,
																	"rex_var_7"					=> $oldCardSubject->rex_var_7,
																	"rex_var_8"					=> $oldCardSubject->rex_var_8,
																	"rex_var_9"					=> $oldCardSubject->rex_var_9,
																	"rex_var_10"				=> $oldCardSubject->rex_var_10,
																	"pickup_image_front"		=> $oldCardSubject->pickup_image_front,
																	"pickup_image_back"			=> $oldCardSubject->pickup_image_back,
																	"pickup_variable_front"		=> $oldCardSubject->pickup_variable_front,
																	"pickup_variable_back"		=> $oldCardSubject->pickup_variable_back,
																	"pickup_card_front"			=> $oldCardSubject->pickup_card_front,
																	"pickup_card_back"			=> $oldCardSubject->pickup_card_back,
																	"updated_by"				=> $userID
																);
											$new_card_subject_id = $cardSubjectsClass->insert($data_array);
											if($new_card_subject_id)
											{

											}
											else
											{
												$dbCardFactory->rollback();
												return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating card subject ID ".$oldCardSubject->id."</strong></font></center>";
											}
										}
										$oldCardImages = $cardImagesClass->fetchByPanelId($oldCardPanel->id);
										foreach($oldCardImages as $oldCardImage)
										{
											unset($data_array);
											$data_array = array(
																	"subset_image_id" 			=> $subset_image_mapping_array[$oldCardImage->subset_image_id],
																	"image_name" 				=> $oldCardImage->image_name,
																	"card_panel_id"				=> $new_card_panel_id,
																	"card_panel_side"			=> $oldCardImage->card_panel_side,
																	"image_position"			=> $oldCardImage->image_position,
																	"card_subject_number"		=> $oldCardImage->card_subject_number,
																	"cropster_data"				=> $oldCardImage->cropster_data,
																	"cropster_notes"			=> $oldCardImage->cropster_notes,
																	"image_received"			=> $oldCardImage->image_received,
																	"pickup_image"				=> $oldCardImage->pickup_image,
																	"locked_for_retouching"		=> $oldCardImage->locked_for_retouching,
																	"needs_recropping"			=> $oldCardImage->needs_recropping,
																	"needs_retouching"			=> $oldCardImage->needs_retouching,
																	"override_frame_name"		=> $oldCardImage->override_frame_name,
																	"hide_from_cropster"		=> $oldCardImage->hide_from_cropster,
																	"updated_by"				=> $userID
																);
											$new_card_image_id = $cardImagesClass->insert($data_array);
											if($new_card_image_id)
											{

											}
											else
											{
												$dbCardFactory->rollback();
												return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating card image ID ".$oldCardImage->id."</strong></font></center>";
											}
										}
									}
									else
									{
										$dbCardFactory->rollback();
										return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating card panel ID ".$oldCardPanel->id."</strong></font></center>";
									}
								}
								$deactivate = $this->deActivateCard($is_exists->id, $userID);
								if(!$deactivate)
								{
									$dbCardFactory->rollback();
									return "<center><font color=\"#FF0000\"><strong>Error occurred while deactivating card ID ".$is_exists->id."</strong></font></center>";
								}
							}
							else
							{
								$dbCardFactory->rollback();
								return "<center><font color=\"#FF0000\"><strong>Error occurred while replicating card ID ".$is_exists->id."</strong></font></center>";
							}
						}
					}
				}
			}
			else
			{
				$dbCardFactory->rollback();
				return "<center><font color=\"#FF0000\"><strong>Error occurred while creating new subset. Please try again</strong></font></center>";
			}
			$dbCardFactory->commit();
		}
		catch(Exception $e)
		{
			$dbCardFactory->rollback();
			throw $e;
		}
		return "<center><font color=\"#FF0000\"><strong>Card(s) have been transferred successfully</strong></font></center>";
	}


	private function var_dump_ret($mixed = null) {
		ob_start();
		var_dump($mixed);
		$content = ob_get_contents();
		ob_end_clean();
		return $content;
	}

	public function reactivateCards($vals = array())
	{
		$project_id = $vals["project"];
		$exploded_value = explode("-", $vals["component"]);
		$component_id = $exploded_value[0];
		$old_subset_id = $exploded_value[1];
		$userID = $vals["userID"];
		$messsage = "";
		$error_count = 0;
		for($i=1; $i<$vals["rows"]; $i++)
		{
			if(!empty($vals["check_".$i]))
			{
				$selected_card_id = $vals["check_".$i];
				$is_exists = $this->fetchById($selected_card_id);
				if(count($is_exists) > 0)
				{
					$cardsWithSameToppsCardID = $this->fetchByToppsCardId($project_id, $is_exists->topps_card_id, FALSE);
					if(count($cardsWithSameToppsCardID) == 0)
					{
						$data_array = array("active" => "1", "updated_by" => $userID);
						$is_exists->setFromArray($data_array);
						$return_result = $is_exists->save();
					}
					else
					{
						$error_count ++;
						$messsage .= "<center><font color=\"#FF0000\"><strong>Card with ID ".$is_exists->topps_card_id." can not be activated as there is another active card with same ID</strong></font></center><br>";
					}
				}
			}
		}
		if($error_count > 0)
		{
			return $messsage."<br><center><font color=\"#FF0000\"><strong>Other Card(s), if selected, have been reactivated successfully</strong></font></center>";
		}
		else
		{
			return "<center><font color=\"#FF0000\"><strong>Selected Card(s) have been reactivated successfully</strong></font></center>";
		}
	}
}

?>