<?php

require_once('class.IndividualSecondaryProjectLevelAbs.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.ParallelSubsetManager.php');

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

class IndividualSubset extends IndividualSecondaryProjectLevelAbs
{
    public $cacheSql = '';
    public $test_cell = 0;

    public function setEssentialSecondaryLevelVariables()
    {
        $this->totalDetailsResultSet = DashboardMain::getSubsetsDataBySubset($this->subsetId);
    }

    public function create_cards_for_parallels()
    {
        $psManager = new ParallelSubsetManager($this->subset_zend_o);
        $psManager->deleteInactiveCardsAndSetAltRequirementTo0();
        foreach ($psManager->parallel_subsets as $parallel_subset) {
            $parallel_subset->create_cards($this->subset_zend_o);
        }
    }

    public function getDesignMasterStatusLED()
    {
        if (!$this->subset_zend_o) return '';
        return $this->subset_zend_o->getDesignMasterStatusLED();
    }

    public function getPanelsPlacedOnImpositions()
    {
        $panelIds = array();

        $res = mysql_query("SELECT DISTINCT cp.id
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN imposlots sl ON sl.card_panel_id = cp.id
                            WHERE
                                ca.subset_id = {$this->subsetId}");

        while ($row = mysql_fetch_assoc($res)) {
            $panelIds[] = $row['id'];
        }

        return $panelIds;
    }

    public function getAlternateCards()
    {
        $alternateCardIds = array();

        $res = mysql_query("SELECT DISTINCT ca.id
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                ca.subset_id = {$this->subsetId}
                                AND cs.alternate <> ''
                                AND cs.alternate IS NOT NULL");

        while ($row = mysql_fetch_assoc($res)) {
            $alternateCardIds[] = $row['id'];
        }

        return $alternateCardIds;
    }

    public function get_frame_details()
    {
        $frame_cache_checker = array();
        $frame_status = array();

        if (!self::$subsetPanelsTableS) {
            self::$subsetPanelsTableS = new SubsetPanels();
        }

        $subset_panels = self::$subsetPanelsTableS->fetchPanelsBySubsetId($this->subsetId);

        foreach ($subset_panels as $subset_panel) {
            if (!isset($frame_cache_checker[$subset_panel['panel_code']])) {
                $frame_cache_checker[$subset_panel['panel_code']] = array();
                $frame_cache_checker[$subset_panel['panel_code']]['has_image_front'] = ($subset_panel['num_images_front'] > 0) ? true : false;
                $frame_cache_checker[$subset_panel['panel_code']]['has_image_back'] = ($subset_panel['num_images_back'] > 0) ? true : false;
                $frame_cache_checker[$subset_panel['panel_code']]['has_frame_assigned_front'] = false;
                $frame_cache_checker[$subset_panel['panel_code']]['has_frame_assigned_back'] = false;
                $frame_cache_checker[$subset_panel['panel_code']]['panel_code'] = $subset_panel['panel_code'];
                $frame_cache_checker[$subset_panel['panel_code']]['subset_panel_id'] = $subset_panel['id'];
            }

            if (!empty($subset_panel["default_frame_front_vertical"]) || !empty($subset_panel["default_frame_front_horizontal"]))
                $frame_cache_checker[$subset_panel['panel_code']]['has_frame_assigned_front'] = true;

            if (!empty($subset_panel["default_frame_back_vertical"]) || !empty($subset_panel["default_frame_back_horizontal"]))
                $frame_cache_checker[$subset_panel['panel_code']]['has_frame_assigned_back'] = true;
        }

        $frame_status['status'] = 'none_required';
        $frame_status['stats']['total_frames_front'] = 0;
        $frame_status['stats']['total_frames_back'] = 0;

        if (stripos($this->front_composition_method, 'manual') === false
            || stripos($this->back_composition_method, 'manual') === false) {
            $frame_status['is_manual_comp'] = false;

            foreach ($frame_cache_checker as $key => $panel_info) {
                foreach (array('front', 'back') as $sd_disp) {
                    $frame_cache_checker[$key]["{$sd_disp}_required"] = false;
                    $frame_cache_checker[$key]["{$sd_disp}_received"] = false;
                    $compositionMethodSide = "{$sd_disp}_composition_method";

                    if (stripos($this->{$compositionMethodSide}, 'manual') === false) {
                        if ($frame_cache_checker[$key]["has_image_{$sd_disp}"]) {
                            $frame_cache_checker[$key]["{$sd_disp}_required"] = true;
                        }

                        if ($frame_cache_checker[$key]["has_frame_assigned_{$sd_disp}"]) {
                            $frame_cache_checker[$key]["{$sd_disp}_received"] = true;
                        }

                        if (!$frame_cache_checker[$key]["{$sd_disp}_required"]) {
                            $frame_cache_checker[$key]["panel_status_{$sd_disp}"] = 'none_required';
                        } else if ($frame_cache_checker[$key]["{$sd_disp}_received"]) {
                            $frame_cache_checker[$key]["panel_status_{$sd_disp}"] = 'all_present';
                        } else {
                            $frame_cache_checker[$key]["panel_status_{$sd_disp}"] = 'none_present';
                        }

                        if ($frame_cache_checker[$key]["panel_status_{$sd_disp}"] != 'none_required') {
                            $frame_status['stats']["total_frames_{$sd_disp}"]++;
                        }

                        $frame_cache_checker[$key]["{$sd_disp}_is_manual_comp"] = false;
                    } else {
                        $frame_cache_checker[$key]["panel_status_{$sd_disp}"] = 'none_required';
                        $frame_cache_checker[$key]["{$sd_disp}_is_manual_comp"] = true;
                    }
                }

                if ($frame_cache_checker[$key]["panel_status_front"] == $frame_cache_checker[$key]["panel_status_back"])
                    $frame_cache_checker[$key]["panel_status"] = $frame_cache_checker[$key]["panel_status_front"];
                else if ($frame_cache_checker[$key]["panel_status_front"] == 'none_required')
                    $frame_cache_checker[$key]["panel_status"] = $frame_cache_checker[$key]["panel_status_back"];
                else if ($frame_cache_checker[$key]["panel_status_back"] == 'none_required')
                    $frame_cache_checker[$key]["panel_status"] = $frame_cache_checker[$key]["panel_status_front"];
                else if ($frame_cache_checker[$key]["panel_status_front"] == 'all_present' || $frame_cache_checker[$key]["panel_status_back"] == 'all_present')
                    $frame_cache_checker[$key]["panel_status"] = 'some_present';
                else
                    $frame_cache_checker[$key]["panel_status"] = 'none_present';
            }

            $frame_total_panels = 0;
            $frame_some_present = 0;
            $frame_all_present = 0;
            $frame_none_required = 0;
            $frame_none_present = 0;

            foreach ($frame_cache_checker as $panel_info) {
                if ($panel_info['panel_status'] == 'none_required')
                    $frame_none_required++;
                else if ($panel_info['panel_status'] == 'all_present')
                    $frame_all_present++;
                else if ($panel_info['panel_status'] == 'none_present')
                    $frame_none_present++;
                else if ($panel_info['panel_status'] == 'some_present')
                    $frame_some_present++;

                $frame_total_panels++;
            }

            if (!$frame_total_panels)
                $frame_status['status'] = 'none_required';
            else if ($frame_none_present == $frame_total_panels)
                $frame_status['status'] = 'none_present';
            else if ($frame_all_present == $frame_total_panels)
                $frame_status['status'] = 'all_present';
            else if ($frame_all_present == $frame_total_panels - $frame_none_required)
                $frame_status['status'] = 'all_present';
            else
                $frame_status['status'] = 'some_present';
        } else {
            $frame_status['status'] = 'none_required';
            $frame_status['is_manual_comp'] = true;
        }

        if ($this->subset_zend_o && $this->subset_zend_o->all_dnc() === DNCStatus::AllDNC) {
            $frame_status['status'] = 'none_required';
        }

        $frame_status['checker'] = $frame_cache_checker;
        $this->frame = json_encode($frame_status);
        return $frame_status;
    }

    public function getPickupCards()
    {
        $cardSubjects = mysql_query("SELECT
                    cs.card_panel_id,
                    cs.pickup_card_back,
                    cs.pickup_card_front
                  FROM cards ca
                  INNER JOIN card_panels cap ON ca.id = cap.card_id
                  INNER JOIN card_subjects cs ON cap.id = cs.card_panel_id
                  WHERE
                    ca.subset_id={$this->subsetId}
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
        $this->addToLog("End pu cards");

        $cardImages = mysql_query(CardImagesNoZ::$to_select . "
                            WHERE
                                ca.subset_id={$this->subsetId}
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

        $this->addToLog("End card img query");
        $shownCardPanelIds = array();

        foreach ($cardImageZ as $cardImgZ) {
            $this->total_images_expected_with_inactives++;

            if (!$cardImgZ->card_active) {
                continue;
            }

            if (!in_array($cardImgZ->card_panel_id, $shownCardPanelIds, true)) {
                $shownCardPanelIds[] = $cardImgZ->card_panel_id;
                $this->buildTextVariableArray($cardImgZ->card_panel_id);
                $this->addToLog("End text var arr");
            }

            // check if the panel side pickups up a card
            if (array_key_exists("{$cardImgZ->card_panel_id}_{$cardImgZ->card_panel_side}", $pickupCardsMap)) {
                $is_pickup_card = true;
            } else {
                $is_pickup_card = false;
            }

            if (!$is_pickup_card) { // if image record exists it is expected, unless PU card
                $this->parseSingleImgInfo($cardImgZ);

                if ($cardImgZ->card_panel_side === 'F') {
                    $this->front_images_expected++;
                } else {
                    $this->back_images_expected++;
                }
            }

            if ($is_pickup_card) {

            } else if (!empty($cardImgZ->pickup_image)) {
                if ($cardImgZ->card_panel_side === 'F') {
                    $this->front_pickups++;
                } else {
                    $this->back_pickups++;
                }
            } else {
                if (!empty($cardImgZ->image_received)) {
                    if ($cardImgZ->card_panel_side === 'F') {
                        $this->front_images_received++;
                    } else {
                        $this->back_images_received++;
                    }
                }
            }
        }

        $this->addToLog("End img info loop");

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

        $this->summarizeVariables($this->subsetId, null);
        $this->addToLog("End summarize var");
        $this->get_frame_details();
        $this->addToLog("End get fr det");
    }

    public function getStatuses()
    {
        $this->cacheSql = "SELECT *
                            FROM subset_status
                            WHERE subset_id='{$this->subsetId}'
							LIMIT 1";
    }

    public function getHiLowCardId()
    {
        $res = mysql_query("SELECT MAX(topps_card_id) hi, MIN(topps_card_id) low
                            FROM cards
                            WHERE
                                subset_id = {$this->subsetId}
                                AND active = 1
                            GROUP BY subset_id");
        $row = mysql_fetch_assoc($res);
        if ($row && !empty($row['low']) && !empty($row['hi']))
            $this->dash_hi_low_topps_card_id = "{$row['low']}-{$row['hi']}";
        else
            $this->dash_hi_low_topps_card_id = '';
    }

    protected function doesHaveImagesErrors()
    {
        if (CardImagesNoZ::doesSubsetHaveImagesErrors($this->subset_zend_o, $this->projectCode)) {
            return 1;
        }

        return 0;
    }

    public function getDateDue($dueDateColumn)
    {
        if ($dueDateColumn) {
            if (!self::$tdsRowsTable) {
                self::$tdsRowsTable = new ToppsDailyScheduleRows();
            }

            $tdsRow = self::$tdsRowsTable->fetchByGroup($this->projectId, $this->subsetId);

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
}
