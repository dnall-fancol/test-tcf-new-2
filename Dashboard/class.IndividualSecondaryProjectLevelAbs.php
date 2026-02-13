<?php
require_once('../includes/config.inc.php');
require_once('class.DashboardMain.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.SubsetPanels.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.Cards.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.CardPanels.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.CardSubjects.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.CardVariables.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.CardImages.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.SubsetVariables.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.CumulusAssetRecords.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.MilestoneResolutionFunctions.php');
require_once(PATH_APPLICATION_BASE . 'includes\\class.ToppsDailyScheduleRows.php');
require_once(PATH_APPLICATION_BASE . 'Dashboard\\class.IndividualSubset.php');
require_once(PATH_APPLICATION_BASE . 'Dashboard\\class.CardImagesNoZ.php');

require_once('../ProofReviewCenter/class.ProofDisplayHelper.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../ProofReviewCenter/class.DesignMaster.php');
require_once('../ProofReviewCenter/class.DetectGlobalsForSubset.php');

abstract class IndividualSecondaryProjectLevelAbs
{
    // subset level variables
    public $subsetId;
    public $subsetName;
    public $componentName;
    public $cardType;
    public $numTotalCards = 0;
    public $numTotalPanels = 0;
    public $numTotalPanelSides = 0;
    public $numTotalPanelSidesNotAlt = 0;
    public $numOutForProofCombined = 0;
    public $numComposedCombined = 0;
    public $numOnImpositionCombined = 0;
    public $numImagesCombined = 0;
    public $numImagesCombinedReceived = 0;
    public $numApprovedCombined = 0;
    public $numShownOnImpoCombined = 0;
    public $numShippedCombined = 0;
    public $all_subjects_empty = 0;
    public $componentId;
    public $projectId;
    public $board = null;
    public $projectCode;
    public $variableStatus = "";
    public $subsetInfoArr = array();
    public $loadedFromCache = false;
    public $totalDetailsResultSet;
    public $getCardsResultSet;
    public $getTotalImagesReceivedResultSet;
    public $cropsterPending = 0;
    public $cropsterPending_total = 0;
    public $cropsterPending_b = 0;
    public $cropsterPending_f = 0;
    public $num_rejected_front = 0;
    public $num_rejected_back = 0;

    public $num_total_front = 0;
    public $num_total_back = 0;

    public $num_approved_front = 0;
    public $num_approved_back = 0;
    public $num_never_proofed_front = 0;
    public $num_never_proofed_back = 0;

    public $num_out_for_proof_front = 0;
    public $num_out_for_proof_back = 0;

    public $pickupImagesExpected = 0;
    public $new_images = 0;
    public $new_images_front = 0;
    public $new_images_back = 0;

    public $pickupImagesReceived = 0;
    public $numBillingComposed = 0;
    public $frame = '';
    public $front_composition_method = '';
    public $back_composition_method = '';

    public $front_images_expected = 0;
    public $back_images_expected = 0;
    public $total_images_expected_with_inactives = 0;
    public $front_pickups = 0;
    public $back_pickups = 0;
    public $front_images_received = 0;
    public $back_images_received = 0;
    public $front_images_missing = 0;
    public $back_images_missing = 0;
    public $front_images_ready_comp = 0;
    public $back_images_ready_comp = 0;
    public $totalImagesReceivedRex = 0;
    public $dash_project_pickup_sources_received = 0;
    public $dash_project_pickup_sources_received_front = 0;
    public $dash_project_pickup_sources_received_back = 0;
    public $dash_hi_low_topps_card_id = '';

    public $all_dnc = 0;

    public static $cardSubjectsTableS = null;
    public static $cardPanelsTableS = null;
    public static $cardImagesTableS = null;
    public static $subsetPanelsTableS = null;
    public static $subsetsTable = null;
    public static $tdsRowsTable = null;
    public static $tdsColumnsTable = null;

    public $pickupCards = 0;
    public $pickupCardsF = 0;
    public $pickupCardsB = 0;
    public $has_vars_setup = false;
    public $schedule_getSubsetVariablesStatus = null;
    public $schedule_getSubjectListStatus = null;
    public $schedule_getFilesToPrinter = null;
    public $schedule_imagesSent = null;
    //public $schedule_frameAssigned = null;
    public $schedule_getProofStatusR1 = null;
    public $schedule_getProofStatusR2 = null;
    public $schedule_getReturnedStatusR1 = null;
    public $schedule_getReturnedStatusR2 = null;
    public $schedule_getImposedStatusR1 = null;
    public $schedule_getLicensorStatus = null;
    public $milestone_response_cache = array();
    public $milestone_response_cache_json = '';
    public $annotationCategoriesF = array();
    public $annotationCategoriesB = array();

    public $tds_date_due = null;
    public $tds_date_due_back = null;

    /**
     * @var Subset
     */
    public $subset_zend_o = null;

    public $variables_expected = 0;
    public $variables_received = 0;

    public abstract function setEssentialSecondaryLevelVariables();

    public function __construct($subsetId, $cron = null, $useLog = false)
    {
        if ($useLog) {
            $unq = uniqid("", true);
            $this->fpLog = fopen(PATH_APPLICATION_BASE . "logs\\dashboard_refresh_queue\\subset_main\\{$subsetId}_indv_{$unq}.log", 'w');
        }

        $this->addToLog("Starting indv {$subsetId}");

        $this->subsetId = $subsetId;

        $this->getSubsetInfo();

        $this->addToLog("End get sub info {$subsetId}");

        $this->getStatuses();

        $this->addToLog("End get statuses {$subsetId}");

        if (!self::$subsetsTable) {
            self::$subsetsTable = new Subsets();
        }

        $this->subset_zend_o = self::$subsetsTable->fetchById($this->subsetId);

        // don't use cache if cron is attempting to update
        if ($cron == null) {
            $this->tryToLoadFromCachedTable();
        }

        // if data cannot be loaded from cache, load it normally
        if (!$this->loadedFromCache) {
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

            $this->addToLog("End set secondary vars {$subsetId}");

            $obj = mysql_fetch_object($this->totalDetailsResultSet);

            if (is_object($obj)) {
                $this->numTotalCards = $obj->countCards;
                $this->numTotalPanels = $obj->countPanels;
            } else {
                $this->numTotalCards = 0;
                $this->numTotalPanels = 0;
            }

            $this->numImagesCombinedReceived = DashboardMain::getTotalImagesReceived_($subsetId);

            $this->addToLog("End get total img rec {$subsetId}");

            $res = mysql_query(CardPanelSide::$get_cps_query_short . "
                                WHERE
                                    su.id={$this->subsetId}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''");

            $numImpoCompleteForTds = 0;
            $numImpoCompleteRequiredForTds = 0;
            $altCardIds = $this->getAlternateCards();
            $panelIdsPlacedOnImpos = $this->getPanelsPlacedOnImpositions();
            $allCardPanelSides = array();

            while ($panel = mysql_fetch_assoc($res)) {
                $cps_card_is_alt = in_array($panel['card_id'], $altCardIds);

                foreach (array('F', 'B') as $side) {
                    $panel['card_panel_side'] = $side;
                    $cps = new CardPanelSide($panel, true, false, false);

                    if (($side === 'F' && $cps->card_type_front_required && !$panel['composition_not_required_front'])
                        || ($side === 'B' && $cps->card_type_back_required && !$panel['composition_not_required_back'])) {
                        $allCardPanelSides[$cps->card_panel_code][$cps->card_panel_side][] = $cps;
                        $this->numTotalPanelSides++;

                        if (!$cps_card_is_alt) {
                            $this->numTotalPanelSidesNotAlt++;
                            $numImpoCompleteRequiredForTds++;
                        }

                        if ($side === 'F') {
                            $this->num_total_front++;
                        } else if ($side === 'B') {
                            $this->num_total_back++;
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

                    if ($cps->status !== 'NP')
                        $this->numComposedCombined++;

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

            if ($this->subset_zend_o) {
                $detectGlobals = new DetectGlobalsForSubset($this->subset_zend_o, $allCardPanelSides);
                $detectGlobals->detect();
            }

            $this->addToLog("End cps loop {$subsetId}");

            $this->getSubsetFullCPSComposed();

            $this->addToLog("End get sub cps comp {$subsetId}");

            $this->getImageInfoBySides();

            $this->addToLog("End get img info sides {$subsetId}");

            $this->get_cropster_data($this->projectId, $this->subsetId, null);

            $this->addToLog("End get crop data {$subsetId}");

            $this->numImagesCombined = $this->front_images_expected + $this->back_images_expected;
            $this->totalImagesReceivedRex = $this->new_images + $this->dash_project_pickup_sources_received;

            if ($this->subset_zend_o) {
                $this->all_subjects_empty = ($this->subset_zend_o->hasSubjectInfo()) ? 0 : 1;
            }

            $this->addToLog("End get subj info {$subsetId}");

            if ($this->subset_zend_o && $this->subset_zend_o->all_dnc()) {
                $this->all_dnc = $this->subset_zend_o->all_dnc();
            } else {
                $this->all_dnc = 0;
            }

            $this->addToLog("End get dnc {$subsetId}");
            $this->addToLog("End get sched {$subsetId}");
            $this->getHiLowCardId();
            $this->addToLog("End get hilow card {$subsetId}");
            $this->create_cards_for_parallels();
            $this->addToLog("End create parallels {$subsetId}");

            if ($numImpoCompleteRequiredForTds > 0
                && $numImpoCompleteRequiredForTds <= $numImpoCompleteForTds) {
                $front_back_impo_complete = 1;
            } else {
                $front_back_impo_complete = 0;
            }

            $tdsRowsT = new ToppsDailyScheduleRows();

            if ($tdsRow = $tdsRowsT->fetchByGroup($this->projectId, $this->subsetId)) {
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

            $this->addToLog("End set tds fr bk impo comp {$subsetId}");

            if (!self::$tdsColumnsTable) {
                self::$tdsColumnsTable = new ToppsDailyScheduleColumns();
            }

            $this->tds_date_due = $this->getDateDue(self::$tdsColumnsTable->fetchByName('date_due'));
            $this->tds_date_due_back = $this->getDateDue(self::$tdsColumnsTable->fetchByName('date_due_back'));
        }

        $this->buildSubsetInfoArr($cron);

        $this->addToLog("End build sub info arr {$subsetId}");

        if ($this->fpLog) {
            fclose($this->fpLog);
        }
    }

    public function getSubsetFullCPSComposed()
    {
        $res = mysql_query("SELECT psp.id
							FROM proof_sets ps
							INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
							INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
							INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
							INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
							WHERE
							    sp.subset_id={$this->subsetId}
							    AND psp.is_blank=0
							    AND ps.date_published !='0000-00-00 00:00:00'
                                AND (pst.name='subset' OR pst.name='board')");

        $this->numBillingComposed = mysql_num_rows($res);
    }

    public function buildSubsetInfoArr($cron)
    {
        $this->subsetInfoArr['totalCards'] = $this->numTotalCards;
        $this->subsetInfoArr['totalCardPanelSides'] = $this->numTotalPanelSides;
        $this->subsetInfoArr['totalApproved'] = $this->numApprovedCombined;
        $this->subsetInfoArr['totalImposed'] = $this->numShownOnImpoCombined;
        $this->subsetInfoArr['totalOnImposition'] = $this->numOnImpositionCombined;
        $this->subsetInfoArr['totalShipped'] = $this->numShippedCombined;
        $this->subsetInfoArr['totalComposed'] = $this->numComposedCombined;
        $this->subsetInfoArr['totalOutForProof'] = $this->numOutForProofCombined;
        $this->subsetInfoArr['totalBillingComposed'] = $this->numBillingComposed;
        $this->subsetInfoArr['totalImages'] = $this->numImagesCombined;
        $this->subsetInfoArr['all_subjects_empty'] = $this->all_subjects_empty;
        $this->subsetInfoArr['totalImagesReceived'] = $this->numImagesCombinedReceived;
        $this->subsetInfoArr['totalImagesReceivedRex'] = $this->totalImagesReceivedRex;
        $this->subsetInfoArr['cardType'] = $this->cardType;
        $this->subsetInfoArr['textContent'] = $this->variableStatus;
        $this->subsetInfoArr['component'] = $this->componentName;
        $this->subsetInfoArr['cropsterPending'] = $this->cropsterPending;
        $this->subsetInfoArr['cropsterPending_total'] = $this->cropsterPending_total;
        $this->subsetInfoArr['cropsterPending_b'] = $this->cropsterPending_b;
        $this->subsetInfoArr['cropsterPending_f'] = $this->cropsterPending_f;
        $this->subsetInfoArr['pickupImagesExpected'] = $this->pickupImagesExpected;
        $this->subsetInfoArr['pickupImagesReceived'] = $this->pickupImagesReceived;
        $this->subsetInfoArr['frame'] = $this->frame;
        $this->subsetInfoArr['all_dnc'] = $this->all_dnc;
        $this->subsetInfoArr['dash_project_pickup_sources_received'] = $this->dash_project_pickup_sources_received;
        $this->subsetInfoArr['dash_project_pickup_sources_received_front'] = $this->dash_project_pickup_sources_received_front;
        $this->subsetInfoArr['dash_project_pickup_sources_received_back'] = $this->dash_project_pickup_sources_received_back;
        $this->subsetInfoArr['new_images'] = $this->new_images;
        $this->subsetInfoArr['new_images_front'] = $this->new_images_front;
        $this->subsetInfoArr['new_images_back'] = $this->new_images_back;

        $this->subsetInfoArr['front_images_expected'] = $this->front_images_expected;
        $this->subsetInfoArr['back_images_expected'] = $this->back_images_expected;
        $this->subsetInfoArr['total_images_expected_with_inactives'] = $this->total_images_expected_with_inactives;

        $this->subsetInfoArr['front_pickups'] = $this->front_pickups;
        $this->subsetInfoArr['back_pickups'] = $this->back_pickups;
        $this->subsetInfoArr['front_images_received'] = $this->front_images_received;
        $this->subsetInfoArr['back_images_received'] = $this->back_images_received;
        $this->subsetInfoArr['front_images_missing'] = $this->front_images_missing;
        $this->subsetInfoArr['back_images_missing'] = $this->back_images_missing;
        $this->subsetInfoArr['back_images_ready_comp'] = $this->back_images_ready_comp;
        $this->subsetInfoArr['front_images_ready_comp'] = $this->front_images_ready_comp;
        $this->subsetInfoArr['pickupCards'] = $this->pickupCards;
        $this->subsetInfoArr['pickupCardsF'] = $this->pickupCardsF;
        $this->subsetInfoArr['pickupCardsB'] = $this->pickupCardsB;

        $this->subsetInfoArr['variables_expected'] = $this->variables_expected;
        $this->subsetInfoArr['variables_received'] = $this->variables_received;
        $this->subsetInfoArr['dash_hi_low_topps_card_id'] = $this->dash_hi_low_topps_card_id;

        $this->subsetInfoArr['num_rejected_front'] = $this->num_rejected_front;
        $this->subsetInfoArr['num_rejected_back'] = $this->num_rejected_back;

        $this->subsetInfoArr['num_total_front'] = $this->num_total_front;
        $this->subsetInfoArr['num_total_back'] = $this->num_total_back;

        $this->subsetInfoArr['num_approved_front'] = $this->num_approved_front;
        $this->subsetInfoArr['num_approved_back'] = $this->num_approved_back;

        $this->subsetInfoArr['num_out_for_proof_front'] = $this->num_out_for_proof_front;
        $this->subsetInfoArr['num_out_for_proof_back'] = $this->num_out_for_proof_back;

        $this->subsetInfoArr['num_never_proofed_front'] = $this->num_never_proofed_front;
        $this->subsetInfoArr['num_never_proofed_back'] = $this->num_never_proofed_back;

        if ($cron != null) {
            $this->subsetInfoArr['textContent'] = mysql_real_escape_string($this->subsetInfoArr['textContent']);
        }
    }

    public function tryToLoadFromCachedTable()
    {
        $res = mysql_query("{$this->cacheSql}");

        if ($row = mysql_fetch_assoc($res)) {
            $this->numTotalCards = $row['dash_total_cards'];
            $this->numTotalPanelSides = $row['dash_total_card_panel_sides'];
            $this->numApprovedCombined = $row['dash_total_approved'];
            $this->numShownOnImpoCombined = $row['dash_total_imposed'];
            $this->numOnImpositionCombined = $row['dash_total_on_imposition'];
            $this->numShippedCombined = $row['dash_total_shipped'];
            $this->numComposedCombined = $row['dash_total_composed'];
            $this->numOutForProofCombined = $row['dash_out_for_proof'];
            $this->numImagesCombined = $row['dash_total_images'];
            $this->all_subjects_empty = $row['all_subjects_empty'];
            $this->numImagesCombinedReceived = $row['dash_images_received'];
            $this->totalImagesReceivedRex = $row['totalImagesReceivedRex'];
            $this->cardType = $row['dash_card_type'];
            $this->variableStatus = $row['dash_text_content_status'];
            $this->cropsterPending = $row['dash_cropster_pending'];
            $this->cropsterPending_total = $row['dash_cropster_pending_total'];
            $this->cropsterPending_f = $row['dash_cropster_pending_f'];
            $this->cropsterPending_b = $row['dash_cropster_pending_b'];
            $this->pickupImagesExpected = $row['dash_pickups_expected'];
            $this->pickupImagesReceived = $row['dash_pickups_received'];
            $this->numBillingComposed = $row['dash_total_billing_composed'];
            $this->frame = $row['frame'];
            $this->all_dnc = $row['all_dnc'];
            $this->dash_project_pickup_sources_received = $row['dash_project_pickup_sources_received'];
            $this->dash_project_pickup_sources_received_front = $row['dash_project_pickup_sources_received_front'];
            $this->dash_project_pickup_sources_received_back = $row['dash_project_pickup_sources_received_back'];
            $this->new_images = $row['new_images'];
            $this->new_images_front = $row['new_images_front'];
            $this->new_images_back = $row['new_images_back'];
            $this->dash_hi_low_topps_card_id = $row['dash_hi_low_topps_card_id'];

            $this->front_images_expected = $row['front_images_expected'];
            $this->back_images_expected = $row['back_images_expected'];
            $this->total_images_expected_with_inactives = $row['total_images_expected_with_inactives'];

            $this->front_pickups = $row['front_pickups'];
            $this->back_pickups = $row['back_pickups'];
            $this->front_images_received = $row['front_images_received'];
            $this->back_images_received = $row['back_images_received'];
            $this->front_images_missing = $row['front_images_missing'];
            $this->back_images_missing = $row['back_images_missing'];
            $this->front_images_ready_comp = $row['front_images_ready_comp'];
            $this->back_images_ready_comp = $row['back_images_ready_comp'];
            $this->pickupCards = $row['pickup_cards'];
            $this->pickupCardsF = $row['pickup_cards_f'];
            $this->pickupCardsB = $row['pickup_cards_b'];

            $this->num_rejected_front = $row['num_rejected_front'];
            $this->num_rejected_back = $row['num_rejected_back'];

            $this->num_total_front = $row['num_total_front'];
            $this->num_total_back = $row['num_total_back'];

            $this->num_approved_front = $row['num_approved_front'];
            $this->num_approved_back = $row['num_approved_back'];

            $this->num_out_for_proof_front = $row['num_out_for_proof_front'];
            $this->num_out_for_proof_back = $row['num_out_for_proof_back'];

            $this->num_never_proofed_front = $row['num_never_proofed_front'];
            $this->num_never_proofed_back = $row['num_never_proofed_back'];

            $this->variables_expected = $row['variables_expected'];
            $this->variables_received = $row['variables_received'];

            if ($this->board) {
                $this->schedule_getBoardVariablesStatus = $row['schedule_getBoardVariablesStatus'];
            } else {
                $this->schedule_getSubsetVariablesStatus = $row['schedule_getSubsetVariablesStatus'];
            }

            $this->schedule_getSubjectListStatus = $row['schedule_getSubjectListStatus'];
            $this->schedule_getFilesToPrinter = $row['schedule_getFilesToPrinter'];
            $this->schedule_imagesSent = $row['schedule_imagesSent'];
            //$this->schedule_frameAssigned = $row['schedule_frameAssigned'];
            $this->milestone_response_cache_json = $row['milestone_response_cache'];
            $this->milestone_response_cache = json_decode($this->milestone_response_cache_json, true);
        }

        $this->loadedFromCache = true;
        return true;
    }

    public function summarizeVariables($subset_id = null, $board = null)
    {
        $has_vars_in_repo = false;

        if ($this->variables_expected == 0) {
            if ($subset_id) {
                $res_repo = mysql_query("SELECT dr.id
                                         FROM cards ca
                                         INNER JOIN subsets su ON ca.subset_id = su.id
                                         INNER JOIN components co ON su.component_id = co.id
                                         INNER JOIN data_repository dr ON co.project_id = dr.project_id
                                                                       AND dr.topps_card_id = ca.topps_card_id
                                         WHERE
                                             ca.subset_id={$subset_id}");
            } else {
                $res_repo = mysql_query("SELECT dr.id
                                         FROM cards ca
                                         INNER JOIN card_panels cp ON ca.id = cp.card_id
                                         INNER JOIN subsets su ON ca.subset_id = su.id
                                         INNER JOIN components co ON su.component_id = co.id
                                         INNER JOIN data_repository dr ON co.project_id = dr.project_id
                                                                       AND dr.topps_card_id = ca.topps_card_id
                                         WHERE
                                             co.project_id={$this->projectId}
                                             AND cp.board={$board}");
            }

            if ($res_repo && mysql_num_rows($res_repo) > 0) {
                $has_vars_in_repo = true;
            }
        }

        if (!$this->has_vars_setup && $has_vars_in_repo) {
            $this->variableStatus = "<img width=\"20\" class=\"imageStatus varstatus_not_setup\" title=\"Not setup and variables in repo\" src=\"../ProofReviewCenter/img/yellowCircle.png\"><img width=\"20\" src=\"../images/excla.png\" alt=\"Not setup and variables in repo\" title=\"Not setup and variables in repo\">";
        } else if ($this->variables_expected == 0) {
            $this->variableStatus = "<img width=\"20\" class=\"imageStatus varstatus_not_required\" title=\"Not Required\" src=\"../ProofReviewCenter/img/lightGreenCircle.png\">";
        } else if ($this->variables_received >= $this->variables_expected) {
            $this->variableStatus = "<img width=\"20\" class=\"imageStatus varStatus varstatus_received\" title=\"Received\" src=\"../ProofReviewCenter/img/greenCircle.png\">";
        } else if ($this->variables_received == 0) {
            $this->variableStatus = "<img width=\"20\" class=\"imageStatus varstatus_not_received\" title=\"Not Received\" src=\"../ProofReviewCenter/img/redCircle.png\">";
        } else {
            $this->variableStatus = "<img width=\"20\" class=\"imageStatus varStatus varstatus_some_received\" title=\"Some Received\" src=\"../ProofReviewCenter/img/yellowCircle.png\">";
        }
    }

    public function buildTextVariableArray($cardPanelId)
    {
        $res = mysql_query("SELECT
								subset_variables.name,
								subset_variables.on_front,
								subset_variables.on_back,
								card_variables.variable_value AS card_var_val
							FROM card_variables
							INNER JOIN subset_variables ON card_variables.subset_variable_id = subset_variables.id
							INNER JOIN card_panels ON card_variables.card_panel_id = card_panels.id
							WHERE
								card_variables.card_panel_id={$cardPanelId}
							   AND subset_variables.source_field=''");

        $resCheckIfPickupCard = mysql_query("SELECT pickup_card_front, pickup_card_back, pickup_variable_front, pickup_variable_back
			 								FROM card_subjects WHERE card_panel_id='{$cardPanelId}'");
        $back_is_pickup = false;
        $front_is_pickup = false;
        $back_is_pickup_var = false;
        $front_is_pickup_var = false;

        $cps_ = CardPanelSide::get_card_panel_side($cardPanelId, 'F', true, true);
        $cps_opposite = CardPanelSide::get_card_panel_side($cardPanelId, 'B', true, true);

        if ($cps_->composed && $cps_opposite->composed && $cps_->status == 'A' && $cps_opposite->status == 'A')
            $both_sides_approved = true;
        else
            $both_sides_approved = false;

        while ($puCheckRow = mysql_fetch_assoc($resCheckIfPickupCard)) {
            if (!empty($puCheckRow['pickup_card_front'])) {
                $front_is_pickup = true;
            }
            if (!empty($puCheckRow['pickup_card_back'])) {
                $back_is_pickup = true;
            }
            if (!empty($puCheckRow['pickup_variable_back'])) {
                $back_is_pickup_var = true;
            }
            if (!empty($puCheckRow['pickup_variable_front'])) {
                $front_is_pickup_var = true;
            }
        }

        while ($row = mysql_fetch_assoc($res)) {
            $this->has_vars_setup = true;

            if ($row['on_front'] == '1' && ($front_is_pickup || $front_is_pickup_var)) {
                continue;
            } else if ($row['on_back'] == '1' && ($back_is_pickup || $back_is_pickup_var)) {
                continue;
            }

            $this->variables_expected++;
            if (!empty($row['card_var_val']) || $both_sides_approved) {
                $this->variables_received++;
            }
        }
    }

    public function get_cropster_data($project_id, $subset_id = null, $board = null)
    {
        $cropster_ready = self::$cardImagesTableS->getCropsterImagesByProjectForDash($project_id, $subset_id, $board);
        foreach ($cropster_ready as $image) {
            if (!empty($image['locked_for_retouching'])) {
                if ($image['card_panel_side'] == 'F') {
                    if (!empty($image['cropster_lock_front']))
                        continue;
                } else if ($image['card_panel_side'] == 'B') {
                    if (!empty($image['cropster_lock_back']))
                        continue;
                }
            }

            if ($image['card_panel_side'] == 'F' && !empty($image['cropster_hide_front_panel']))
                continue;
            else if ($image['card_panel_side'] == 'B' && !empty($image['cropster_hide_back_panel']))
                continue;

            $cps = CardPanelSide::get_card_panel_side($image['card_panel_id'], $image['card_panel_side'], true, true);

            if ($cps && $cps->status == 'A')
                continue;

            $this->cropsterPending++;
            if ($image['card_panel_side'] == 'F')
                $this->cropsterPending_f++;
            else if ($image['card_panel_side'] == 'B')
                $this->cropsterPending_b++;
        }
    }

    public function getShippedDashboardLED()
    {
        if ($this->numTotalPanelSides && $this->numShippedCombined) {
            if ($this->numShippedCombined >= $this->numTotalPanelSides) {
                return '<img class="dash-led-light" title="All card panel sides have been shipped on an imposition" src="../ProofReviewCenter/img/greenCircle.png">';
            } else {
                return '<img class="dash-led-light" title="Some (not all) card panel sides have been shipped on an imposition" src="../ProofReviewCenter/img/lightGreenCircle.png">';
            }
        }
    }

    public function getOnImpositionDashboardLED()
    {
        if ($this->numTotalPanelSides && $this->numOnImpositionCombined) {
            if ($this->numOnImpositionCombined >= $this->numTotalPanelSides) {
                return "<img class='dash-led-light on-impo-led' title='All card panel sides are assigned to an imposition' src='../ProofReviewCenter/img/greenCircle.png'>";
            } else {
                return "<img class='dash-led-light on-impo-led' title='Some (not all) card panel sides are assigned to an imposition' src='../ProofReviewCenter/img/lightGreenCircle.png'>";
            }
        }
    }

    public function parseSingleImgInfo(CardImagesNoZ $card_image_z)
    {
        if ($card_image_z->is_pickup) {
            if (strtolower($card_image_z->rex_status) === 'received'
                || $card_image_z->are_any_pu_sources_received()) {
                $this->dash_project_pickup_sources_received++;

                if ($card_image_z->card_panel_side === 'F')
                    $this->dash_project_pickup_sources_received_front++;
                else if ($card_image_z->card_panel_side === 'B')
                    $this->dash_project_pickup_sources_received_back++;
            }
        } else if (strtolower($card_image_z->rex_status) === 'received') {
            $this->new_images++;

            if ($card_image_z->card_panel_side === 'F')
                $this->new_images_front++;
            else if ($card_image_z->card_panel_side === 'B')
                $this->new_images_back++;
        }

        if ($card_image_z->isReadyForComposition()) {
            if ($card_image_z->card_panel_side === 'F') {
                $this->front_images_ready_comp++;
            } else if ($card_image_z->card_panel_side === 'B') {
                $this->back_images_ready_comp++;
            }
        }

        if (!empty($card_image_z->pickup_image)) {
            $isPickup = true;
            $this->pickupImagesExpected++;
        } else {
            $isPickup = false;
        }

        if (!empty($card_image_z->image_received)
            && $card_image_z->image_received !== '0000-00-00 00:00:00'
            && $card_image_z->hide_from_cropster == '0'
            && $isPickup) {
            $this->pickupImagesReceived++;
        }
    }

    public function getVariableStatus()
    {
        return $this->variableStatus;
    }

    protected function getSubsetInfo()
    {
        $query = "SELECT
                    subsets.component_id,
                    subsets.name AS subsetName,
                    components.name AS componentName,
                    projects.id AS projectId,
                    projects.code AS projectCode,
                    subsets.component_id AS componentId,
                    basic_card_types.name AS cardType,
                    cm.method AS front_composition_method,
                    cm_back.method AS back_composition_method
                  FROM subsets
                  LEFT JOIN components ON subsets.component_id = components.id
                  LEFT JOIN projects ON components.project_id = projects.id
                  LEFT JOIN basic_card_types ON subsets.card_type = basic_card_types.id
                  LEFT JOIN composition_methods cm ON subsets.composition_method_id = cm.id
                  LEFT JOIN composition_methods cm_back ON subsets.back_composition_method_id = cm_back.id
                  WHERE subsets.id={$this->subsetId}";

        $res = mysql_query($query);
        $obj = mysql_fetch_object($res);

        if (is_object($obj)) {
            $this->subsetName = $obj->subsetName;
            $this->componentName = $obj->componentName;
            $this->componentId = $obj->componentId;
            $this->projectId = $obj->projectId;
            $this->projectCode = $obj->projectCode;
            $this->cardType = ($obj->cardType == '') ? 'Normal' : $obj->cardType;
            $this->front_composition_method = $obj->front_composition_method;
            $this->back_composition_method = $obj->back_composition_method;
        }
    }

    public function addToLog($msg)
    {
        if ($this->fpLog) {
            $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
            fwrite($this->fpLog, $line);
        }
    }

    public $fpLog = null;
}
