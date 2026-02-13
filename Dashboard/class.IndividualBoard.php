<?php

require_once('../includes/config.inc.php');
require_once('class.DashboardMain.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardVariables.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.SubsetVariables.php');
require_once('../includes/class.ProofgroupMilestones.php');
require_once('../includes/class.ProjectBoards.php');
require_once('class.IndividualSecondaryProjectLevelAbs.php');

class IndividualBoard extends IndividualSecondaryProjectLevelAbs
{
    public $board;
    public $cacheSql = '';
    public $schedule_getBoardVariablesStatus;

    public function __construct($project_id, $board, $cron = false)
    {
        $this->projectId = $project_id;
        $this->board = $board;

        if (!self::$subsetsTable) {
            self::$subsetsTable = new Subsets();
        }

        $this->getBoardInfo();
        $this->getStatuses();

        // don't use cache if cron is attempting to update
        if ($cron === false) {
            $this->tryToLoadFromCachedTable();
        }

        // if data cannot be loaded from cache, load it normally
        if ($this->loadedFromCache === false) {
            if (!self::$cardSubjectsTableS) {
                self::$cardSubjectsTableS = new CardSubjects();
            }

            if (!self::$cardPanelsTableS) {
                self::$cardPanelsTableS = new CardPanels();
            }

            if (!self::$cardImagesTableS) {
                self::$cardImagesTableS = new CardImages();
            }

            if (!self::$subsetPanelsTableS) {
                self::$subsetPanelsTableS = new SubsetPanels();
            }

            $this->setEssentialSecondaryLevelVariables();

            $obj = mysql_fetch_object($this->totalDetailsResultSet);

            if ($obj) {
                $this->numTotalCards = $obj->countCards;
                $this->numTotalPanels = $obj->countPanels;
                $this->numImagesCombined = $obj->countImages;
            } else {
                $this->numTotalCards = 0;
                $this->numTotalPanels = 0;
                $this->numImagesCombined = 0;
            }

            $this->numImagesCombinedReceived = mysql_num_rows($this->getTotalImagesReceivedResultSet);

            $res = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    pr.id={$this->projectId}
                                    AND cp.board={$this->board}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''");

            $numImpoCompleteForTds = 0;
            $numImpoCompleteRequiredForTds = 0;
            $altCardIds = $this->getAlternateCards();
            $panelIdsPlacedOnImpos = $this->getPanelsPlacedOnImpositions();

            while ($panel = mysql_fetch_assoc($res)) {
                $cps_card_is_alt = in_array($panel['card_id'], $altCardIds);

                foreach (array('F', 'B') as $side) {
                    $panel['card_panel_side'] = $side;
                    $cps = new CardPanelSide($panel, true, false, false);

                    if (($side === 'F' && $cps->card_type_front_required && !$panel['composition_not_required_front'])
                        || ($side === 'B' && $cps->card_type_back_required && !$panel['composition_not_required_back'])) {
                        $this->numTotalPanelSides++;

                        if (!$cps_card_is_alt) {
                            $numImpoCompleteRequiredForTds++;
                        }

                        if ($cps->status === 'R') {
                            if ($side === 'F') {
                                $this->num_rejected_front++;
                            } else if ($side === 'B') {
                                $this->num_rejected_back++;
                            }
                        } else if ($cps->status === 'P') {
                            if ($side === 'F') {
                                $this->num_out_for_proof_front++;
                            } else if ($side === 'B') {
                                $this->num_out_for_proof_back++;
                            }
                        } else if ($cps->status === 'A') {
                            if ($side === 'F') {
                                $this->num_approved_front++;
                            } else if ($side === 'B') {
                                $this->num_approved_back++;
                            }
                        } else if ($cps->status === 'NP') {
                            if ($side === 'F') {
                                $this->num_never_proofed_front++;
                            } else if ($side === 'B') {
                                $this->num_never_proofed_back++;
                            }
                        }
                    }

                    if ($cps->status === 'A') {
                        $this->numApprovedCombined++;
                    } else if ($cps->status === 'P') {
                        $this->numOutForProofCombined++;
                    }

                    if ($cps->status === 'R' && $cps->has_open_annotations) {
                        foreach ($cps->annotations as $anno) {
                            if ($anno->status === 'open' && $anno->category->name !== 'Normal') {
                                if ($cps->card_panel_side === 'F') {
                                    $this->annotationCategoriesF[$anno->category->full_path_name] = true;
                                } else {
                                    $this->annotationCategoriesB[$anno->category->full_path_name] = true;
                                }
                            }
                        }
                    }

                    if ($cps->status !== 'NP') {
                        $this->numComposedCombined++;
                    }

                    if ($cps->shown_on_imposition()) {
                        $this->numShownOnImpoCombined++;

                        if (!$cps_card_is_alt) {
                            $numImpoCompleteForTds++;
                        }
                    }

                    if ($cps->shown_on_imposition(false, false, false, false, true)) {
                        $this->numShippedCombined++;
                    }

                    if (in_array($cps->card_panel_id, $panelIdsPlacedOnImpos)) {
                        $this->numOnImpositionCombined++;
                    }
                }
            }

            $this->getBoardFullCPSComposed();
            $this->getImageInfoBySides();
            $this->get_cropster_data($this->projectId, null, $this->board);
            $this->getHiLowCardId();

            if ($numImpoCompleteRequiredForTds > 0
                && $numImpoCompleteRequiredForTds <= $numImpoCompleteForTds) {
                $front_back_impo_complete = 1;
            } else {
                $front_back_impo_complete = 0;
            }

            if (!self::$tdsRowsTable) {
                self::$tdsRowsTable = new ToppsDailyScheduleRows();
            }

            if ($tdsRow = self::$tdsRowsTable->fetchByGroup($this->projectId, null, null, null, $this->board)) {
                $prevFBImpoComplete = (int)$tdsRow->front_back_impo_complete;
                // if the user sets force unset to true, then this will stop rows with impositions from being hidden
                if ($tdsRow->force_front_back_impo_unset) {
                    $tdsRow->front_back_impo_complete = 0;
                } else {
                    $tdsRow->front_back_impo_complete = $front_back_impo_complete;
                }

                if ($prevFBImpoComplete != (int)$tdsRow->front_back_impo_complete) {
                    $tdsRow->save();
                }
            }

            if (!self::$tdsColumnsTable) {
                self::$tdsColumnsTable = new ToppsDailyScheduleColumns();
            }

            $this->tds_date_due = $this->getDateDue(self::$tdsColumnsTable->fetchByName('date_due'));
            $this->tds_date_due_back = $this->getDateDue(self::$tdsColumnsTable->fetchByName('date_due_back'));
        }

        $this->buildSubsetInfoArr($cron);
    }

    public function getDateDue($dueDateColumn)
    {
        if ($dueDateColumn) {
            if (!self::$tdsRowsTable) {
                self::$tdsRowsTable = new ToppsDailyScheduleRows();
            }

            $tdsRow = self::$tdsRowsTable->fetchByGroup($this->projectId, null,
                null, null, $this->board);

            if ($tdsRow) {
                $dueDateCell = $tdsRow->getCellByColumn($dueDateColumn);

                if ($dueDateCell) {
                    $dueDatePart = $dueDateCell->fetchCurrentSystemPart();

                    if ($dueDatePart && !empty($dueDatePart->value)) {
                        $valTime = strtotime($dueDatePart->value);

                        if ($valTime) {
                            return date('Y-m-d', $valTime);
                        }
                    }
                }
            }
        }

        return null;
    }

    public function getPanelsPlacedOnImpositions()
    {
        $panelIds = array();

        $res = mysql_query("SELECT DISTINCT cp.id
                            FROM components co
                            INNER JOIN subsets su ON co.id = su.component_id AND su.proof_by_board = 1
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id AND cp.board = {$this->board}
                            INNER JOIN imposlots sl ON sl.card_panel_id = cp.id
                            WHERE
                                co.project_id = {$this->projectId}");

        while ($row = mysql_fetch_assoc($res)) {
            $panelIds[] = $row['id'];
        }

        return $panelIds;
    }

    public function getAlternateCards()
    {
        $alternateCardIds = array();

        $res = mysql_query("SELECT DISTINCT ca.id
                            FROM components co
                            INNER JOIN subsets su ON co.id = su.component_id AND su.proof_by_board = 1
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id AND cp.board = {$this->board}
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                co.project_id = {$this->projectId}
                                AND cs.alternate <> ''
                                AND cs.alternate IS NOT NULL");

        while ($row = mysql_fetch_assoc($res)) {
            $alternateCardIds[] = $row['id'];
        }

        return $alternateCardIds;
    }

    public function getBoardFullCPSComposed()
    {
        $res = mysql_query("SELECT psp.id
							FROM proof_sets ps
							INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
							INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
							INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
							WHERE
							    psp.project_code='{$this->projectCode}'
							    AND cp.board={$this->board}
							    AND psp.is_blank=0
							    AND ps.date_published !='0000-00-00 00:00:00'
                                AND (pst.name='subset' OR pst.name='board')");

        $this->numBillingComposed = mysql_num_rows($res);
    }

    protected function getBoardInfo()
    {
        $query = "SELECT
                    subsets.name AS subsetName,
                    components.name AS componentName,
                    projects.id AS projectId,
                    projects.code AS projectCode,
                    subsets.component_id AS componentId,
                    basic_card_types.name AS cardType
                  FROM subsets
                  INNER JOIN  components ON subsets.component_id = components.id
                  INNER JOIN projects ON components.project_id = projects.id
                  INNER JOIN subset_panels ON subsets.id = subset_panels.subset_id
                  INNER JOIN card_panels ON subset_panels.id = card_panels.subset_panel_id
                  LEFT JOIN basic_card_types ON subsets.card_type = basic_card_types.id
                  WHERE
                    projects.id ='{$this->projectId}'
                    AND card_panels.board='{$this->board}'
                  LIMIT 1";

        $res = mysql_query($query);
        $obj = mysql_fetch_object($res);

        if ($obj) {
            $this->subsetName = $obj->subsetName;
            $this->componentName = $obj->componentName;
            $this->componentId = $obj->componentId;
            $this->projectId = $obj->projectId;
            $this->projectCode = $obj->projectCode;
            $this->cardType = (empty($obj->cardType)) ? 'Normal' : $obj->cardType;
        }
    }

    public static function getBoardNumbersInProject($projectId = null, $board = null)
    {
        if ($projectId) {
            $where_proj = " projects.id={$projectId} AND";
        } else {
            $where_proj = "";
        }

        if ($board) {
            $where_board = " AND card_panels.board = {$board}";
        } else {
            $where_board = "";
        }

        return mysql_query("SELECT
								card_panels.board,
								projects.id AS project_id
							FROM projects
						    INNER JOIN components ON projects.id = components.project_id
						    INNER JOIN subsets ON components.id = subsets.component_id
							INNER JOIN cards ON subsets.id = cards.subset_id
							INNER JOIN card_panels ON cards.id = card_panels.card_id
							WHERE
                                {$where_proj}
                                projects.active=1
                                AND card_panels.board!=0
                                {$where_board}
							    AND cards.active=1
							    AND cards.do_not_compose=''
                            GROUP BY projects.id, card_panels.board
                            ORDER BY projects.shipped_product ASC, projects.id, card_panels.board");
    }

    public function getStatuses()
    {
        $this->cacheSql = "SELECT *
                           FROM board_status
                           WHERE
                               project_id='{$this->projectId}'
							   AND board='{$this->board}'
						   LIMIT 1";
    }

    public function setEssentialSecondaryLevelVariables()
    {
        $this->totalDetailsResultSet = mysql_query("SELECT
                                						COUNT(DISTINCT cards.id) AS countCards,
						                                COUNT(DISTINCT card_panels.id) AS countPanels,
						                                COUNT(DISTINCT card_images.id) AS countImages
						                           FROM projects
						                           INNER JOIN components ON projects.id = components.project_id
						                           INNER JOIN subsets ON components.id = subsets.component_id
						                           INNER JOIN cards ON subsets.id = cards.subset_id
						                           INNER JOIN card_panels ON cards.id = card_panels.card_id
						                           LEFT JOIN card_images ON card_panels.id = card_images.card_panel_id
						                           WHERE
						                               projects.id={$this->projectId}
						                               AND cards.active=1
						                               AND cards.do_not_compose=''
						                               AND card_panels.board={$this->board}");

        $this->getCardsResultSet = mysql_query("SELECT
				                                     cards.topps_card_id, cards.id
				                                 FROM projects
						                         INNER JOIN components ON projects.id = components.project_id
						                         INNER JOIN subsets ON components.id = subsets.component_id
						                         INNER JOIN cards ON subsets.id = cards.subset_id
												 INNER JOIN card_panels ON cards.id = card_panels.card_id
				                                 WHERE
				                                     projects.id={$this->projectId}
				                                     AND cards.active=1
				                                     AND cards.do_not_compose=''
				                                     AND card_panels.board={$this->board}");

        $this->getTotalImagesReceivedResultSet = mysql_query("SELECT
			                    								card_images.id
											                  FROM projects
						                                      INNER JOIN components ON projects.id = components.project_id
						                                      INNER JOIN subsets ON components.id = subsets.component_id
											                  INNER JOIN cards ON subsets.id = cards.subset_id
											                  INNER JOIN card_panels ON cards.id = card_panels.card_id
											                  INNER JOIN card_images ON card_panels.id = card_images.card_panel_id
											                  WHERE
											                    projects.id ={$this->projectId}
											                    AND cards.active=1
											                    AND cards.do_not_compose=''
																AND card_images.image_received IS NOT NULL
																AND card_panels.board={$this->board}");
    }

    public function getPickupCards()
    {
        $cardSubjects = mysql_query("SELECT
                    cs.card_panel_id,
                    cs.pickup_card_back,
                    cs.pickup_card_front
                  FROM components co
                  INNER JOIN subsets su ON co.id = su.component_id
                                               AND su.proof_by_board = 1
                  INNER JOIN cards ca ON su.id = ca.subset_id
                  INNER JOIN card_panels cap ON ca.id = cap.card_id
                                                AND cap.board={$this->board}
                  INNER JOIN card_subjects cs ON cap.id = cs.card_panel_id
                  WHERE
                    co.project_id={$this->projectId}
                    AND ca.active=1
                    AND ca.do_not_compose=''
                    AND (cs.pickup_card_front != '' OR cs.pickup_card_back != '')");

        $pickups = array();

        while ($cardSubRow = mysql_fetch_assoc($cardSubjects)) {
            $puf = trim($cardSubRow['pickup_card_front']);
            $pub = trim($cardSubRow['pickup_card_back']);
            $fKey = "{$cardSubRow['card_panel_id']}_F";
            $bKey = "{$cardSubRow['card_panel_id']}_B";

            if (!empty($puf) && !isset($pickups[$fKey])) {
                $pickups[$fKey] = $puf;
                $this->pickupCards += 1;
                $this->pickupCardsF += 1;
            }

            if (!empty($pub) && !isset($pickups[$bKey])) {
                $pickups[$bKey] = $pub;
                $this->pickupCards += 1;
                $this->pickupCardsB += 1;
            }
        }

        return $pickups;
    }

    public function getImageInfoBySides()
    {
        $pickupCardsMap = $this->getPickupCards();

        $cardImages = mysql_query(CardImagesNoZ::$to_select . "
                            INNER JOIN subsets su ON ca.subset_id = su.id 
                                                AND su.proof_by_board = 1
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE
                                pr.id = {$this->projectId}
                                AND cp.board = {$this->board}
                                AND ca.active=1
                                AND ca.do_not_compose=''");

        if (mysql_num_rows($cardImages) > 0) {
            $allImageNames = array();

            while ($cardImageForPrecache = mysql_fetch_assoc($cardImages)) {
                if (!in_array($cardImageForPrecache['image_name'], $allImageNames, true)) {
                    $allImageNames[] = $cardImageForPrecache['image_name'];
                }

                if ($cardImageForPrecache['pickup_image'] && !in_array($cardImageForPrecache['pickup_image'], $allImageNames, true)) {
                    $allImageNames[] = $cardImageForPrecache['pickup_image'];
                }
            }

            if (count($allImageNames)) {
                $cipGather = new CumulusCIPImageInfoGatherer($allImageNames);
                $cipGather->search();
            }

            mysql_data_seek($cardImages, 0);
        }

        /**
         * @var CardImagesNoZ[] $cardImageZ
         */
        $cardImageZ = CardImagesNoZ::load_res_full_info(
            $cardImages,
            array('code' => $this->projectCode),
            false,
            false,
            true
        );

        $shownCardPanelIds = array();

        foreach ($cardImageZ as $cardImgZ) {
            if (!in_array($cardImgZ->card_panel_id, $shownCardPanelIds, true)) {
                $shownCardPanelIds[] = $cardImgZ->card_panel_id;
                $this->buildTextVariableArray($cardImgZ->card_panel_id);
            }

            if (!array_key_exists("{$cardImgZ->card_panel_id}_{$cardImgZ->card_panel_side}", $pickupCardsMap)) {
                // not a pickup card
                $this->parseSingleImgInfo($cardImgZ);

                if ($cardImgZ->card_panel_side === 'F') {
                    $this->front_images_expected++;
                } else {
                    $this->back_images_expected++;
                }

                if (!empty($cardImgZ->pickup_image)) {
                    if ($cardImgZ->card_panel_side === 'F') {
                        $this->front_pickups++;
                    } else {
                        $this->back_pickups++;
                    }
                } else if (!empty($cardImgZ->image_received)) {
                    if ($cardImgZ->card_panel_side === 'F') {
                        $this->front_images_received++;
                    } else {
                        $this->back_images_received++;
                    }
                }
            }
        }

        $this->front_images_missing = $this->front_images_expected
            - $this->front_pickups //- $duplicate_F_pu_images
            - $this->front_images_received;

        $this->back_images_missing = $this->back_images_expected
            - $this->back_pickups //- $duplicate_B_pu_images
            - $this->back_images_received;

        if ($this->front_images_missing < 0) {
            $this->front_images_missing = 0;
        }

        if ($this->back_images_missing < 0) {
            $this->back_images_missing = 0;
        }

        $this->summarizeVariables(null, $this->board);
    }

    public function getTeamName()
    {
        $resCardSubjectInGroup = mysql_query("SELECT cs.team
                            FROM subsets su
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                su.proof_by_board = 1
                                AND co.project_id = {$this->projectId}
                                AND cp.board = {$this->board}
                                AND ca.active = 1
                                AND LENGTH(cs.team) > 0
                            ORDER BY cs.id
                            LIMIT 1");

        $rowCardSubjectInGroup = mysql_fetch_assoc($resCardSubjectInGroup);

        if ($rowCardSubjectInGroup) {
            return $rowCardSubjectInGroup['team'];
        }

        return null;
    }

    public function getVariableStatus()
    {
        $res = mysql_query("SELECT COUNT(DISTINCT data_repository.id) AS variable_count
						   FROM data_repository
						   INNER JOIN variable_types ON data_repository.variable_type_id = variable_types.id
						   INNER JOIN card_variables ON data_repository.card_variable_id = card_variables.id
						   INNER JOIN subset_variables ON card_variables.subset_variable_id = subset_variables.id
						   INNER JOIN subset_panels ON subset_variables.subset_panel_id = subset_panels.id
						   INNER JOIN card_panels ON card_panels.id = card_variables.card_panel_id AND card_panels.board='{$this->board}'
						   WHERE
							   data_repository.project_id='{$this->projectId}'
						       AND subset_panels.subset_id='{$this->subsetId}'
							   AND
                                    (variable_types.name='Text'
                                    OR variable_types.name='Stats'
                                    OR variable_types.name='Vitals')
							    AND data_repository.variable_value!=''");

        $row = mysql_fetch_assoc($res);

        if ($row['variable_count'] == 0) {
            return "<span class='NoneReceived'>None Received</span>";
        }

        return "<a title=\"View Variable Info\" target=\"_blank\"  href=\"../DataRepository/dataRepositoryReport.php?project={$this->projectId}&component={$this->componentId}-{$this->subsetId}&subset={$this->subsetId}&type=&sort_by=cardid&btnSubmit=1\"><span class='SomeReceived'>Some Received</span></a>";
    }

    public function getHiLowCardId()
    {
        $res = mysql_query("SELECT
                                MAX(cards.topps_card_id) hi,
                                MIN(cards.topps_card_id) low
                              FROM cards
                              INNER JOIN subsets ON subsets.id = cards.subset_id
                              INNER JOIN components ON subsets.component_id = components.id
                              INNER JOIN projects ON components.project_id = projects.id
                              INNER JOIN subset_panels ON subsets.id = subset_panels.subset_id
                              INNER JOIN card_panels ON subset_panels.id = card_panels.subset_panel_id
                                                       AND card_panels.card_id = cards.id
                              WHERE
                                 projects.id={$this->projectId}
                                 AND cards.active=1
                                 AND card_panels.board={$this->board}
                              GROUP BY projects.id={$this->projectId}, card_panels.board={$this->board}");

        $row = mysql_fetch_assoc($res);

        if ($row && !empty($row['low']) && !empty($row['hi'])) {
            $this->dash_hi_low_topps_card_id = "{$row['low']}-{$row['hi']}";
        } else {
            $this->dash_hi_low_topps_card_id = '';
        }
    }

    protected function doesHaveImagesErrors()
    {
        return 0;
    }
}
