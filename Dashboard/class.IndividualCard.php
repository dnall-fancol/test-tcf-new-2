<?php
ini_set("max_execution_time", 0);
set_time_limit(0);
ini_set("memory_limit", "3G");

require_once('class.DashboardMain.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.CardSubjects.php');
require_once('../includes/class.ProofSets.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../includes/class.CardVariables.php');
require_once('../includes/class.CardImagesCumulusData.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/class.VariableTypes.php');
require_once('class.CardImagesNoZ.php');
require_once('../includes/CumulusCIPFuncs.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

class IndividualCard
{
    public $cardObj;
    public $cardId;
    public $viewType;
    public $projectCode;
    public $project_id;
    public $card_panel_id;
    public $component_id;
    public $panelCode;
    public $panelSide;
    public $isPendingImages = false;
    public $cropsterReady = '';
    public $jsonString;
    public $subsetId;
    public $cardSubjectInfoArr = array();

    public $textInfo = array();
    public $has_pickup_vars = array('front' => false, 'back' => false);
    public $pickup_vars = array('front' => array(), 'back' => array());
    public $needText = false;
    public $subset_panel;
    public $pickup_image_status = '';
    public $variables_setup = false;
    public $front_is_pickup_card = false;
    public $back_is_pickup_card = false;

    public $opposite_side = 'F';
    public $card_panel_o;

    public static $card_variables_class;
    public static $card_panels_class;

    public static $cardSubjectsTable;
    public static $subsetPanelsTable;
    public static $cardImagesTable;

    public function __construct($cardId, $viewType, $panelCode = null, $panelSide = null)
    {
        $this->cardId = $cardId;
        $this->viewType = $viewType;

        if ($panelCode != null) {
            $this->panelCode = $panelCode;
        }

        if ($panelSide != null) {
            $this->panelSide = $panelSide;

            if ($this->panelSide === 'FR') {
                $this->panelSide = 'F';
                $this->opposite_side = 'B';
            } else if ($this->panelSide === 'BK') {
                $this->panelSide = 'B';
                $this->opposite_side = 'F';
            }
        }

        if (self::$card_panels_class === null) {
            self::$card_panels_class = new CardPanels();
        }
    }

    public function get_subjects_names()
    {
        $res = mysql_query("SELECT cs.first_name, cs.last_name
                            FROM card_subjects cs
                            WHERE cs.card_panel_id={$this->card_panel_id}");

        $is_multi = mysql_num_rows($res) > 1;
        $names = array();

        while ($row = mysql_fetch_assoc($res)) {
            $first = trim($row['first_name']);
            $last = trim($row['last_name']);

            if ($is_multi && !empty($first)) {
                $first = mb_substr($first, 0, 1) . '.';
            }

            $full = trim($first . ' ' . $last);

            if (!empty($full)) {
                $names[] = $full;
            }
        }

        return implode(' | ', $names);
    }

    protected function setPickupCardVar($pickupCard, $side)
    {
        if ($side === 'front') {
            $this->front_is_pickup_card = $pickupCard;
        } else {
            $this->back_is_pickup_card = $pickupCard;
        }

        $desc = $pickupCard;
        $projId = null;
        $TCID = null;
        $panelCode = null;
        $puSide = null;
        $cardInfoSplit = explode("_", $pickupCard);

        if (count($cardInfoSplit) === 2
            && strlen($cardInfoSplit[0]) === 6) {
            $projCode = $cardInfoSplit[0];
            $TCID = substr($cardInfoSplit[1], 0, 4);
            $puSide = substr($cardInfoSplit[1], -1);
            $panelCode = substr($cardInfoSplit[1], -2, 1);

            $projIdRes = mysql_query("SELECT id FROM projects WHERE code = '{$projCode}' LIMIT 1");
            $projIdRow = mysql_fetch_assoc($projIdRes);

            if ($projIdRow) {
                $projId = $projIdRow['id'];
            }
        }

        if ($projId && $TCID && $panelCode && $puSide) {
            $desc = "<a target='_blank' href='routing.php?proj_tcid_to_sub_details_focus=1&project_id={$projId}&topps_card_id={$TCID}'>{$pickupCard}</a>";

            if (($side === 'front' && $this->panelSide === 'F') || ($side === 'back' && $this->panelSide === 'B')) {
                $pickupSubsetRes = mysql_query("SELECT pr.id AS project_id, pr.code project_code, su.id AS subset_id, su.name subset_name, ca.id AS card_id, ca.topps_card_id, cap.id AS card_panel_id, sup.panel_code 
                                                        FROM projects pr 
                                                        INNER JOIN components co ON pr.id = co.project_id
                                                        INNER JOIN subsets su ON co.id = su.component_id
                                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                                        INNER JOIN card_panels cap ON ca.id = cap.card_id 
                                                        INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
                                                        WHERE 
                                                            pr.id = {$projId} 
                                                            AND ca.topps_card_id = '{$TCID}'
                                                            AND sup.panel_code = '{$panelCode}'
                                                        LIMIT 1");

                $pickupSubsetRow = mysql_fetch_assoc($pickupSubsetRes);

                if ($pickupSubsetRow) {
                    $this->setPickupLocation(
                        $pickupSubsetRow['project_code'],
                        $pickupSubsetRow['subset_name'],
                        $pickupSubsetRow['topps_card_id'],
                        $pickupSubsetRow['card_panel_id'],
                        $pickupSubsetRow['panel_code'],
                        $puSide,
                        'card'
                    );
                }
            }
        }

        $this->pickup_vars[$side][] = array(
            'desc' => $desc,
            'pu_val' => $pickupCard,
        );
    }

    protected function setPickupVarVar($pickupVar, $subjectNumber, $side)
    {
        $PUCFLen = strlen($pickupVar);
        $desc = $pickupVar;

        if ($PUCFLen === 4 || $PUCFLen === 11) {
            $projId = null;
            $TCID = null;

            if ($PUCFLen === 11) {
                if (strpos($pickupVar, '_') !== false) {
                    $cardInfoSplit = explode("_", $pickupVar);

                    if (count($cardInfoSplit) === 2
                        && strlen($cardInfoSplit[0]) === 6
                        && strlen($cardInfoSplit[1]) === 4) {
                        $projCode = $cardInfoSplit[0];
                        $TCID = $cardInfoSplit[1];

                        $projIdRes = mysql_query("SELECT id FROM projects WHERE code = '{$projCode}' LIMIT 1");
                        $projIdRow = mysql_fetch_assoc($projIdRes);

                        if ($projIdRow) {
                            $projId = $projIdRow['id'];
                        }
                    }
                }
            } else {
                $projId = $this->project_id;
                $TCID = $pickupVar;
            }

            if ($projId && $TCID) {
                $desc = "Subject #{$subjectNumber} - <a target='_blank' href='routing.php?proj_tcid_to_sub_details_focus=1&project_id={$projId}&topps_card_id={$TCID}'>{$pickupVar}</a>";

                if (($side === 'front' && $this->panelSide === 'F') || ($side === 'back' && $this->panelSide === 'B')) {
                    $pickupSubsetRes = mysql_query("SELECT pr.id AS project_id, pr.code project_code, su.id AS subset_id, su.name subset_name, ca.id AS card_id, ca.topps_card_id, cap.id AS card_panel_id, sup.panel_code  
                                                        FROM projects pr 
                                                        INNER JOIN components co ON pr.id = co.project_id
                                                        INNER JOIN subsets su ON co.id = su.component_id
                                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                                        INNER JOIN card_panels cap ON ca.id = cap.card_id 
                                                        INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
                                                        WHERE 
                                                            pr.id = {$projId} 
                                                            AND ca.topps_card_id = '{$TCID}'
                                                            AND sup.panel_code = '{$this->panelCode}'
                                                        LIMIT 1");

                    $pickupSubsetRow = mysql_fetch_assoc($pickupSubsetRes);

                    if ($pickupSubsetRow) {
                        $this->setPickupLocation(
                            $pickupSubsetRow['project_code'],
                            $pickupSubsetRow['subset_name'],
                            $pickupSubsetRow['topps_card_id'],
                            $pickupSubsetRow['card_panel_id'],
                            $pickupSubsetRow['panel_code'],
                            null,
                            'var'
                        );
                    }
                }
            }
        }

        $this->has_pickup_vars[$side] = true;

        $this->pickup_vars[$side][] = array(
            'desc' => $desc,
            'pu_val' => $pickupVar,
            'sub_num' => $subjectNumber,
        );
    }

    public function buildTextVariableArray($cardPanelId)
    {
        if (!empty($this->card_panel_o['pickup_card_front'])) {
            $this->setPickupCardVar($this->card_panel_o['pickup_card_front'], 'front');
        }

        if (!empty($this->card_panel_o['pickup_card_back'])) {
            $this->setPickupCardVar($this->card_panel_o['pickup_card_back'], 'back');
        }

        $resCheckIfPickupCard = mysql_query("SELECT pickup_variable_front, pickup_variable_back, subject_number
											 FROM card_subjects WHERE card_panel_id='{$cardPanelId}'");

        while ($puCheckRow = mysql_fetch_assoc($resCheckIfPickupCard)) {
            if (!empty($puCheckRow['pickup_variable_back'])) {
                $this->setPickupVarVar($puCheckRow['pickup_variable_back'], $puCheckRow['subject_number'], 'back');
            }

            if (!empty($puCheckRow['pickup_variable_front'])) {
                $this->setPickupVarVar($puCheckRow['pickup_variable_front'], $puCheckRow['subject_number'], 'front');
            }
        }

        $res = mysql_query("SELECT
								subset_variables.name,
								subset_variables.on_front,
								subset_variables.on_back,
								card_variables.variable_value AS card_var_val
							FROM card_variables
							INNER JOIN subset_variables ON card_variables.subset_variable_id = subset_variables.id
							INNER JOIN card_panels ON card_variables.card_panel_id = card_panels.id
							WHERE
								card_variables.card_panel_id='{$cardPanelId}'
							    AND subset_variables.source_field=''");

        while ($row = mysql_fetch_assoc($res)) {
            $row['card_var_val'] = (empty($row['card_var_val'])) ? 0 : 1;

            if ($row['on_front'] == '1' && $this->panelSide === 'F') {
                $this->textInfo[] = $row;
            }

            if ($row['on_back'] == '1' && $this->panelSide === 'B') {
                $this->textInfo[] = $row;
            }

            $this->variables_setup = true;
        }
    }

    public function getVarsStatus()
    {
        $numVariables = count($this->textInfo);
        $not_req_str = "<img width=\"20\" class=\"imageStatus\" title=\"Not Required\" src=\"../ProofReviewCenter/img/lightGreenCircle.png\">";
        $not_req_str_puc_approved = "<img width=\"20\" class=\"imageStatus\" title=\"Not Required - PickUp Card\" src=\"../ProofReviewCenter/img/lightGreenCircle.png\">";

        if (strtoupper($this->panelSide) === 'B'
            || strtoupper($this->panelSide) === 'BK'
            || strtoupper($this->panelSide) === 'BACK') {
            $check_no_req_dis = "back";

            if ($this->back_is_pickup_card) {
                return $not_req_str_puc_approved;
            }
        } else {
            $check_no_req_dis = "front";

            if ($this->front_is_pickup_card) {
                return $not_req_str_puc_approved;
            }
        }

        if ($this->subset_panel["variables_not_required_{$check_no_req_dis}"] == 1) {
            return $not_req_str;
        }

        $numVariablesReceived = 0;
        foreach ($this->textInfo as $textInfo) {
            if ($textInfo['card_var_val']) {
                $numVariablesReceived++;
            }
        }

        $has_uncopied_repo_vars = false;

        $repo_q = mysql_query("SELECT dp.*, vt.name AS type_name
                     FROM data_repository dp
                     INNER JOIN variable_types vt ON dp.variable_type_id = vt.id
                     WHERE
                        dp.project_id={$this->project_id}
                        AND dp.topps_card_id='{$this->cardObj['topps_card_id']}'
                        AND dp.card_variable_id IS NULL");

        if (mysql_num_rows($repo_q) > 0) {
            $has_uncopied_repo_vars = true;
            while ($repo_row = mysql_fetch_assoc($repo_q)) {
                $this->textInfo[] = array('name' => "Vars in <a target='_blank' href='../DataRepository/dataRepositoryReport.php?project={$this->project_id}&component={$this->component_id}-{$this->subsetId}&type=&sort_by=cardid&btnSubmit=Show+Status#{$this->cardObj['topps_card_id']}'>Data Repo</a>",
                    'card_var_val' => 1,
                    'in_repo' => true);
            }
        }

        if ($numVariablesReceived == $numVariables && $numVariables != 0) {
            return "<img width=\"20\" class=\"imageStatus varStatus\" title=\"Received\" src=\"../ProofReviewCenter/img/greenCircle.png\">";
        }

        $cps_ = CardPanelSide::get_card_panel_side($this->card_panel_id, $this->panelSide, true, true);
        $cps_opposite = CardPanelSide::get_card_panel_side($this->card_panel_id, $this->opposite_side, true, true);

        if ($cps_->composed && $cps_opposite->composed
            && $cps_->status === 'A' && $cps_opposite->status === 'A')
            return "<img width=\"20\" class=\"imageStatus varStatus\" title=\"Received\" src=\"../ProofReviewCenter/img/greenCircle.png\">";

        if ($numVariablesReceived == 0 && !$has_uncopied_repo_vars) {
            if (!$this->variables_setup) {
                return "<img width=\"20\" class=\"imageStatus\" title=\"No text Received, Variables not set up\" src=\"../ProofReviewCenter/img/redCircle.png\"><img width=\"20\" src='../images/excla.png' alt='Variables not setup' title='Text not setup'/>";
            } else {
                $this->needText = true;
                return "<img width=\"20\" class=\"imageStatus\" title=\"No Text Received\" src=\"../ProofReviewCenter/img/redCircle.png\">";
            }
        }

        if (($numVariablesReceived > 0 && $numVariablesReceived < $numVariables)
            || $has_uncopied_repo_vars) {
            $this->needText = true;
            if (!$this->variables_setup) {
                return "<img width=\"20\" class=\"imageStatus varStatus\" title=\"Some text received, variables not set up\" src=\"../ProofReviewCenter/img/yellowCircle.png\"><img width=\"20\" src='../images/excla.png' title='Variables not setup' alt='Text not setup'/>";
            } else {
                return "<img width=\"20\" class=\"imageStatus varStatus\" title=\"Some text received\" src=\"../ProofReviewCenter/img/yellowCircle.png\">";
            }
        }

        if ($numVariablesReceived == $numVariables) {
            return "<img width=\"20\" class=\"imageStatus varStatus\" title=\"Received\" src=\"../ProofReviewCenter/img/greenCircle.png\">";
        }

        return '';
    }

    public static function getPickupSourcesToRefresh($projectCode, $projectId, $toppsCardId, $panelCode, $panelSide, $excludeSubsetId)
    {
        $pickupSubsetIds = array();
        $side_full = PickupHelper::get_side_from_str($panelSide, 'full');

        $puCardQ = "SELECT distinct su.id AS subset_id
                FROM card_panels cp
                INNER JOIN cards ca ON cp.card_id = ca.id
                INNER JOIN subsets su ON ca.subset_id = su.id
                INNER JOIN components co ON su.component_id = co.id
                INNER JOIN projects pr ON co.project_id = pr.id
                WHERE
                    ca.active = 1
                    AND pr.active = 1
                    AND pr.shipped_product = 0
                    AND cp.pickup_card_{$side_full} = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}'
                    AND su.id != {$excludeSubsetId}";

        $puCardRes = mysql_query($puCardQ);

        while ($puCardRow = mysql_fetch_assoc($puCardRes)) {
            if (!in_array($puCardRow['subset_id'], $pickupSubsetIds, true)) {
                $pickupSubsetIds[] = $puCardRow['subset_id'];
            }
        }

        /*$puVarQ = "SELECT distinct su.id AS subset_id
            FROM card_subjects cs
            INNER JOIN card_panels cp on cs.card_panel_id = cp.id
            INNER JOIN cards ca ON cp.card_id = ca.id
            INNER JOIN subsets su ON ca.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN projects pr ON co.project_id = pr.id
            WHERE
                ca.active = 1
                AND pr.active = 1
                AND pr.shipped_product = 0
                AND (cs.pickup_variable_{$side_full} = '{$projectCode}_{$toppsCardId}'
                        OR (pr.id = {$projectId} AND cs.pickup_variable_{$side_full} = '{$toppsCardId}'))
                AND su.id != {$excludeSubsetId}";

        $puVarRes = mysql_query($puVarQ);

        while ($puVarRow = mysql_fetch_assoc($puVarRes)) {
            if (!in_array($puVarRow['subset_id'], $pickupSubsetIds, true)) {
                $pickupSubsetIds[] = $puVarRow['subset_id'];
            }
        }*/

        $puImgQ = "SELECT distinct su.id AS subset_id
            FROM card_images ci
            INNER JOIN card_panels cp ON ci.card_panel_id = cp.id
            INNER JOIN cards ca ON cp.card_id = ca.id
            INNER JOIN subsets su ON ca.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN projects pr ON co.project_id = pr.id
            WHERE
                ca.active = 1
                AND pr.active = 1
                AND pr.shipped_product = 0
                AND (
                    ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}1'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}1*'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}1**'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}2'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}2*'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}2**'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}3'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}3*'
                    OR ci.pickup_image = '{$projectCode}_{$toppsCardId}{$panelCode}{$panelSide}3**'
                 )
                AND su.id != {$excludeSubsetId}";

        $puImgRes = mysql_query($puImgQ);

        while ($puImgRow = mysql_fetch_assoc($puImgRes)) {
            if (!in_array($puImgRow['subset_id'], $pickupSubsetIds, true)) {
                $pickupSubsetIds[] = $puImgRow['subset_id'];
            }
        }

        return $pickupSubsetIds;
    }

    public static function getGeneralPrepressInfo($projectId, $board, $subsetId, $milestoneSysName)
    {
        if ($board) {
            $date = ScheduleQuickDateFuncs::dateForMilestoneAndBoard($milestoneSysName, $projectId, $board, $subsetId, ScheduleQuickDateFuncs::DATE_TYPE_ACTUAL_AND_ESTIMATED, false, true);
        } else {
            $date = ScheduleQuickDateFuncs::dateForMilestoneAndSubset($milestoneSysName, $subsetId, ScheduleQuickDateFuncs::DATE_TYPE_ACTUAL_AND_ESTIMATED, false, true);
        }

        if ($milestoneSysName === 'r1_proofs') { // handle an old first implementation so the cache doesn't need to all be refreshed immediately
            $date['r1_proofs_estimated_date'] = $date['estimated_date'];
            $date['r1_proofs_actual_date'] = $date['actual_date'];
        }

        return $date;
    }

    protected function dataRepoVarsPresent()
    {
        if (!$this->card_panel_o) {
            $this->card_panel_o = self::$card_panels_class->fetchById($this->card_panel_id, true);
        }

        $varTypesT = new VariableTypes();
        $subVarsT = new SubsetVariables();

        $allVarTypes = $varTypesT->fetchAllVariableTypes();
        $ALV = array();

        foreach ($allVarTypes as $varType) {
            if (strtoupper($this->panelSide[0]) === 'F') {
                $onFront = 1;
                $onBack = null;
            } else {
                $onFront = null;
                $onBack = 1;
            }

            $dataRepoEntry = $subVarsT->fetchForDataRepoRequirement($this->card_panel_o['subset_panel_id'], $varType->id, $onFront, $onBack);

            if ($dataRepoEntry) {
                $DRQ = "SELECT dr.id
                        FROM data_repository dr
                        WHERE 
                            dr.variable_type_id = {$varType->id}
                            AND dr.project_id = {$this->project_id}
                            AND dr.topps_card_id = '{$this->cardObj['topps_card_id']}'";

                $DRRes = mysql_query($DRQ);
                $DRRow = mysql_fetch_assoc($DRRes);

                if ($DRRow) {
                    $varTypeStatus = 'Received';
                } else {
                    $varTypeStatus = 'Missing';
                }
            } else {
                $varTypeStatus = 'Not Required';
            }

            $ALV[$varType->name] = $varTypeStatus;
        }

        return $ALV;
    }

    protected $pickupLocations;

    protected function setPickupLocation($projectCode,
                                         $subsetName,
                                         $toppsCardId,
                                         $cardPanelId, $cardPanelCode, $side,
                                         $type, $locationTypeKey = null)
    {
        if (!$side) {
            $side = $this->panelSide;
        }

        if (!$locationTypeKey) {
            $locationTypeKey = $cardPanelId;
        }

        if ($this->pickupLocations === null) {
            $this->pickupLocations = array(
                'var' => array(),
                'card' => array(),
                'image' => array(),
            );
        }

        if (!isset($this->pickupLocations[$type])) {
            return;
        }

        if (!isset($this->pickupLocations[$type][$locationTypeKey])) {
            $cps = CardPanelSide::get_card_panel_side($cardPanelId, $side, true, true);
            $status = '';

            if ($cps) {
                $status = $cps->status;
            }

            $this->pickupLocations[$type][$locationTypeKey] = array(
                'projectCode' => $projectCode,
                'subsetName' => $subsetName,
                'toppsCardId' => $toppsCardId,
                'panelCode' => $cardPanelCode,
                'side' => $side,
                'status' => $status,
            );
        }
    }

    public function setSummaryViewVariables($logFp = null)
    {
        if (!$this->card_panel_o) {
            $this->card_panel_o = self::$card_panels_class->fetchById($this->card_panel_id, true);
        }

        addToRefreshSubsetCPSLog($logFp, "Start get image info by sides");
        $imageInfoBySides = $this->getImageInfoBySides($this->card_panel_id, $this->panelSide, $logFp);
        addToRefreshSubsetCPSLog($logFp, "End get image info by sides");
        $this->cardSubjectInfoArr['imageStatus'] = $imageInfoBySides['description'];
        $this->cardSubjectInfoArr['imageStatusInfo'] = $imageInfoBySides;
        addToRefreshSubsetCPSLog($logFp, "Start var status");
        $this->cardSubjectInfoArr['variable_count'] = $this->getVarsStatus();
        addToRefreshSubsetCPSLog($logFp, "End var status");

        addToRefreshSubsetCPSLog($logFp, "Start get cps");
        $cps_ = CardPanelSide::get_card_panel_side($this->card_panel_id, $this->panelSide, true, true);
        $cps_->get_all_cps_proof_pages();
        addToRefreshSubsetCPSLog($logFp, "End get cps");

        if ($this->panelSide === 'F' && $this->front_is_pickup_card) {
            $pu_card_cps_ = PickupHelper::get_pickup_card_status($this->front_is_pickup_card, 'cps');
        } else if ($this->panelSide === 'B' && $this->back_is_pickup_card) {
            $pu_card_cps_ = PickupHelper::get_pickup_card_status($this->back_is_pickup_card, 'cps');
        } else {
            $pu_card_cps_ = null;
        }

        addToRefreshSubsetCPSLog($logFp, "End get pickup card status");

        if ($pu_card_cps_ && $pu_card_cps_->status !== 'A') {
            $this->cardSubjectInfoArr['round'] = 0;
            $this->cardSubjectInfoArr['status'] = 'Source: ' . $pu_card_cps_->get_dash_status_str();
        } else if ($cps_->composed) {
            $this->cardSubjectInfoArr['round'] = $cps_->latest_proof_set_page['version'];
            $this->cardSubjectInfoArr['status'] = $cps_->get_dash_status_str();

            $this->cardSubjectInfoArr['latestProofPageInfo'] = array(
                'datePublished' => $cps_->latest_proof_set_page['date_published'],
                'proofFileName' => $cps_->latest_proof_set_page['proof_set_file_name'],
            );

            $this->cardSubjectInfoArr['r1Published'] = null;
            $numPsp = count($cps_->all_proof_set_pages);

            if ($numPsp) {
                $firstPsp = $cps_->all_proof_set_pages[$numPsp - 1];

                if ($firstPsp && $firstPsp['date_published']) {
                    $this->cardSubjectInfoArr['r1Published'] = $firstPsp['date_published'];
                }
            }
        } else {
            if ($this->isPendingImages || $this->isPendingText()) {
                $this->cardSubjectInfoArr['status'] = 'Pending Content';
            } else {
                $this->cardSubjectInfoArr['status'] = 'Pending Composition';
            }

            $this->cardSubjectInfoArr['round'] = 0;
        }

        $this->cardSubjectInfoArr['proof_status'] = $cps_->status;
        $this->cardSubjectInfoArr['do_not_compose'] = ($this->cardObj['do_not_compose']) ? $this->cardObj['do_not_compose'] : null;

        addToRefreshSubsetCPSLog($logFp, "End get status info");
        $this->cardSubjectInfoArr['dataRepoVarsPresent'] = $this->dataRepoVarsPresent();
        addToRefreshSubsetCPSLog($logFp, "End get data repo vars present");
        $this->cardSubjectInfoArr['pickupLocations'] = $this->pickupLocations;

        if ($this->panelSide === 'F') {
            $this->cardSubjectInfoArr['pu_info'] = array(
                'pu_variable' => $this->has_pickup_vars['front'],
                'pu_card' => $this->front_is_pickup_card,
            );
        } else {
            $this->cardSubjectInfoArr['pu_info'] = array(
                'pu_variable' => $this->has_pickup_vars['back'],
                'pu_card' => $this->back_is_pickup_card,
            );
        }

        foreach ($this->cardSubjectInfoArr as $key => $val) {
            if ($val === 'Not Received')
                $this->cardSubjectInfoArr[$key] = "<img width='20' class='enableOrDisableCardVar {$key}' title='Not Received' src='../ProofReviewCenter/img/redCircle.png'/>";
            else if ($val === 'Not Required')
                $this->cardSubjectInfoArr[$key] = "<img width='20' class='enableOrDisableCardVar {$key}' title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
            else if ($val === 'Received')
                $this->cardSubjectInfoArr[$key] = "<img width='20' class='enableOrDisableCardVar {$key}' title='Received' src='../ProofReviewCenter/img/greenCircle.png'/>";
            else if ($val === 'Some Received')
                $this->cardSubjectInfoArr[$key] = "<img width='20' class='enableOrDisableCardVar {$key}' title='Some Received' src='../ProofReviewCenter/img/yellowCircle.png'/>";
            else if ($val === 'Pending Setup' && $key !== 'status')
                $this->cardSubjectInfoArr[$key] = "<img width='20' class='enableOrDisableCardVar {$key}' title='Pending Setup' src='../ProofReviewCenter/img/greyCircle.png'/>";
        }

        if (isset($this->cardSubjectInfoArr['round']) && !is_numeric($this->cardSubjectInfoArr['round'])) {
            $this->cardSubjectInfoArr['round'] = '0';
        }

        if ($this->cropsterReady === 'ready') {
            $this->cropsterReady = "<a style='border: none;' target='_blank' href='../Cropster/'>
                                        <img style='margin-left: 4.5px !important;' width='15' alt='Ready for Cropping' title='Ready for Cropping' src='../images/warning.png'/>
                                    </a>";
        } else if ($this->cropsterReady === 'cropped') {
            $this->cropsterReady = "<img width='20' alt='Has Been Cropped' title='Has Been Cropped' src='../ProofReviewCenter/img/greenCircle.png'/>";
        } else if ($this->cropsterReady === 'noimagefound') {
            $this->cropsterReady = "<img width='20' alt='Not Ready for Cropping' title='Not Ready for Cropping' src='../ProofReviewCenter/img/redCircle.png'/>";
        } else if ($this->cropsterReady === 'noimageneeded') {
            $this->cropsterReady = "<img width='20' alt='No Cropping Required' title='No Cropping Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
        } else {
            $this->cropsterReady = "<img width='20' alt='Not Ready for Cropping' title='Not Ready for Cropping' src='../ProofReviewCenter/img/redCircle.png'/>";
        }

        $this->cardSubjectInfoArr['imageStatus'] .= $this->pickup_image_status;
        $this->cardSubjectInfoArr['cropster'] = $this->cropsterReady;

        if (self::$card_variables_class === null) {
            self::$card_variables_class = new CardVariables();
        }

        addToRefreshSubsetCPSLog($logFp, "Start var sources");
        $this->cardSubjectInfoArr['vars'] = self::$card_variables_class->fetchNonSourcedAndSLSourcedByCardPanelId($this->card_panel_o, $this->panelSide, true);

        $keepVarKeys = array(
            'id',
            'variable_value',
            'card_panel_id',
            'subset_variable_id',
        );

        foreach ($this->cardSubjectInfoArr['vars']['nonsourced'] as &$nsVar) {
            $nsVar['variable_value'] = substr($nsVar['variable_value'], 0, 75);

            foreach ($nsVar as $nsVarKey => $nsVarVal) {
                if (!in_array($nsVarKey, $keepVarKeys)) {
                    unset($nsVar[$nsVarKey]);
                }
            }
        }

        addToRefreshSubsetCPSLog($logFp, "End var sources");
    }

    public function setScheduleDates($logFp = null)
    {
        addToRefreshSubsetCPSLog($logFp, "Start get cps");
        $cps_ = CardPanelSide::get_card_panel_side($this->card_panel_id, $this->panelSide, true, true);
        addToRefreshSubsetCPSLog($logFp, "End get cps");
        addToRefreshSubsetCPSLog($logFp, "Start get r1");
        $this->cardSubjectInfoArr['r1PrepressInfo'] = IndividualCard::getGeneralPrepressInfo($cps_->project_id, $cps_->board, $cps_->subset_id, 'r1_proofs');
        addToRefreshSubsetCPSLog($logFp, "End get r1");
        $this->cardSubjectInfoArr['f2pPrepressInfo'] = IndividualCard::getGeneralPrepressInfo($cps_->project_id, $cps_->board, $cps_->subset_id, 'files_print');
        addToRefreshSubsetCPSLog($logFp, "End get files");
        $this->cardSubjectInfoArr['imgPrepressInfo'] = IndividualCard::getGeneralPrepressInfo($cps_->project_id, $cps_->board, $cps_->subset_id, 'img_supp');
        addToRefreshSubsetCPSLog($logFp, "End get img");
    }

    public function setImpositionInfo()
    {
        $impoQ = mysql_query("
                SELECT impo.id, impo.name
                FROM imposlots slot
                INNER JOIN imposition impo ON slot.imposition_id = impo.id
                WHERE slot.card_panel_id = {$this->card_panel_id}");

        $rowImpo = mysql_fetch_assoc($impoQ);

        if ($rowImpo) {
            $this->cardSubjectInfoArr['imposition_id'] = $rowImpo['id'];
            $this->cardSubjectInfoArr['imposition_name'] = $rowImpo['name'];
        } else {
            $this->cardSubjectInfoArr['imposition_id'] = 0;
            $this->cardSubjectInfoArr['imposition_name'] = '';
        }
    }

    public function makeJsonString()
    {
        $this->jsonString = json_encode($this->cardSubjectInfoArr);
    }

    public function checkIfCropsterFrameExists($frameName)
    {
        // check to see if we have a frame for the card image
        $frameLocation = "../CropsterFrames/{$this->projectCode}/{$frameName}";

        if (file_exists($frameLocation))
            return true;
        else
            return false;
    }

    public function getImageInfoBySides($cardPanelId, $panelSide, $logFp = null)
    {
        if (!self::$cardSubjectsTable) {
            self::$cardSubjectsTable = new CardSubjects();
        }

        if (!self::$subsetPanelsTable) {
            self::$subsetPanelsTable = new SubsetPanels();
        }

        if (!self::$cardImagesTable) {
            self::$cardImagesTable = new CardImages();
        }

        $imageStatusInfo = array(
            'expected' => 0,
            'pickups' => 0,
            'received' => 0,
            'description' => '',
            'last_image_received_on' => null,
            'last_retouch_on' => null,
            'images_info' => array(),
        );

        //$pickup_images = array();
        $pickup_images_statuses = array();
        $pickup_images_statuses_rec = array();
        $images_expected = 0;
        $pickups = 0;
        $images_received = 0;

        if (!$this->card_panel_o) {
            $this->card_panel_o = self::$card_panels_class->fetchById($cardPanelId, true);
        }

        $this->subset_panel = self::$subsetPanelsTable->fetchById($this->card_panel_o['subset_panel_id'], true);
        addToRefreshSubsetCPSLog($logFp, "Start build text var arr");
        $this->buildTextVariableArray($cardPanelId);
        addToRefreshSubsetCPSLog($logFp, "End build text var arr");

        if ($this->cardObj['do_not_compose'] !== ''
            || self::$cardSubjectsTable->is_panel_side_pickup_card($cardPanelId, $panelSide)) {
            $imageStatusInfo['description'] = "Not Required";
            return $imageStatusInfo;
        }

        $cardImages = self::$cardImagesTable->fetchByPanelId($cardPanelId, $panelSide);

        foreach ($cardImages as $cardImage) {
            addToRefreshSubsetCPSLog($logFp, "Start card image {$cardImage->image_name}");
            $ciZRes = CardImagesNoZ::fetchById($cardImage->id);
            $ciZRow = mysql_fetch_assoc($ciZRes);
            $ciZ = new CardImagesNoZ($ciZRow);
            addToRefreshSubsetCPSLog($logFp, "End inst");
            $ciZ->build_dependent($this->projectCode);
            addToRefreshSubsetCPSLog($logFp, "End build dep");
            $ciZ->get_cropster_status(false);
            addToRefreshSubsetCPSLog($logFp, "End check crop status");
            $ciZ->check_if_staged();
            addToRefreshSubsetCPSLog($logFp, "End check staged");
            $ciZ->setupReceivedStatusAndDate();
            addToRefreshSubsetCPSLog($logFp, "End build no z");

            $images_expected++;
            $isTPIA = false;
            $tpiaIsReceived = false;
            $statusDesc = $ciZ->receivedStatus;
            $statusDate = $ciZ->receivedDate;
            $lastRetouchDateT = null;
            $statusT = null;

            if ($statusDesc !== 'Staged' && $ciZ->is_staged) {
                $staged = ' (S)';
            } else {
                $staged = '';
            }

            if ($statusDate) {
                $statusT = strtotime($statusDate);

                if ($statusT) {
                    $statusDate = date('Y-m-d', $statusT);
                }
            }

            if (!$statusT) {
                $statusDate = '';
            }

            if ($ciZ->last_retouching_date_str) {
                $lastRetouchDateT = strtotime($ciZ->last_retouching_date_str);

                if ($lastRetouchDateT) {
                    if (!$imageStatusInfo['last_retouch_on']
                        || $lastRetouchDateT > $imageStatusInfo['last_retouch_on']) {
                        $imageStatusInfo['last_retouch_on'] = $lastRetouchDateT;
                    }
                }
            }

            $pickupTPIA = '';

            if ($ciZ->getIsTPIA()) {
                $isTPIA = true;

                if ($ciZ->getTPIA()->getIsPickup()) {
                    $puSourceName = $ciZ->getTPIA()->getSourceName();

                    if (!empty($puSourceName)) {
                        $pickupTPIA = $puSourceName;
                    }
                }

                if (empty($cardImage['pickup_image'])
                    && !empty($pickupTPIA)) {
                    $cardImage['pickup_image'] = $pickupTPIA;
                }

                $tpiaIsReceived = $ciZ->getTPIA()->getIsReceived();
            }

            $imageStatusInfo['images_info'][] = array(
                'image_name' => $cardImage->image_name,
                'status_description' => trim($statusDesc . $staged),
                'status_date' => $statusDate,
                'cropster_status' => strip_tags($ciZ->cropster_status_str),
                'retouch_on' => ($lastRetouchDateT) ? date('Y-m-d', $lastRetouchDateT) : '',
                'pickup_conflict' => $ciZ->isPickupConflict(),
                'pickup_sl' => $ciZ->originalSLPickup,
                'pickup_tpia' => $pickupTPIA,
            );

            addToRefreshSubsetCPSLog($logFp, "End images info");

            if (!empty($cardImage['pickup_image'])) {
                $pickups++;
                //$pickup_images[] = $cardImage['pickup_image'];

                $assetName = $this->projectCode . '_' . $this->cardObj['topps_card_id'] . $this->panelCode . $this->panelSide . $cardImage['image_position'];
                $pickup_image_name = self::$cardImagesTable->expandPickupImageName($cardImage['pickup_image'], $assetName, false);
                $pickupImage = self::$cardImagesTable->fetchByImageName($pickup_image_name);
                $is_pu_received = false;
                $isPickupTPIA = false;
                $cumulusDataPickup = null;

                if ($pickupImage) {
                    if (!empty($pickupImage['cumulus_data'])) {
                        $cumulusDataPickup = new CardImagesCumulusData($pickupImage);
                        if ($cumulusDataPickup->getIsTPIA()) $isPickupTPIA = true;
                    }

                    if (($isPickupTPIA && $cumulusDataPickup->getIsReceived())
                        || (!$isPickupTPIA
                            && !empty($pickupImage['image_received'])
                            && $pickupImage["image_received"] !== '0000-00-00 00:00:00')) {
                        $is_pu_received = true;
                    }

                    addToRefreshSubsetCPSLog($logFp, "Start set pickup location image");
                    $pickupSubsetNameRes = mysql_query("SELECT pr.code project_code, su.name subset_name, ca.topps_card_id, sup.panel_code 
                                                                FROM projects pr 
                                                                INNER JOIN components co ON pr.id = co.project_id
                                                                INNER JOIN subsets su ON co.id = su.component_id
                                                                INNER JOIN cards ca ON su.id = ca.subset_id 
                                                                INNER JOIN card_panels cap ON ca.id = cap.card_id 
                                                                INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
                                                                WHERE cap.id = {$pickupImage->card_panel_id} 
                                                                LIMIT 1");

                    $pickupSubsetNameRow = mysql_fetch_assoc($pickupSubsetNameRes);

                    if ($pickupSubsetNameRow) {
                        $this->setPickupLocation(
                            $pickupSubsetNameRow['project_code'],
                            $pickupSubsetNameRow['subset_name'],
                            $pickupSubsetNameRow['topps_card_id'],
                            $pickupImage->card_panel_id,
                            $pickupSubsetNameRow['panel_code'],
                            $pickupImage->card_panel_side,
                            'image',
                            $pickupImage->id
                        );

                        if (!DashCronAPI::does_panel_summary_exist_for_card_panel_id($pickupImage->card_panel_id)
                            && !$pickupImage->isProjectActive()) {
                            DashCronAPI::queueRefreshesForProjectCards($pickupSubsetNameRow['project_code'], array($pickupSubsetNameRow['topps_card_id']));
                        }
                    }

                    addToRefreshSubsetCPSLog($logFp, "End set pickup location image");
                }

                $cumulusAsset = null;

                if (!$isPickupTPIA) {
                    addToRefreshSubsetCPSLog($logFp, "Start check cumuluscipfuncs search info for copied");
                    $cumulusAsset = CumulusCIPFuncs::searchInfoFromName($assetName);
                    addToRefreshSubsetCPSLog($logFp, "End check cumuluscipfuncs search info from name for pickup");

                    if (!$is_pu_received) {
                        // pu image might not exist in our db for whatever reason... maybe it was inactive and never populated etc...
                        // in this case we check cumulus
                        addToRefreshSubsetCPSLog($logFp, "Start check cumuluscipfuncs search info from name for pickup");
                        $is_pu_received = CumulusCIPFuncs::searchInfoFromName($pickup_image_name);
                        addToRefreshSubsetCPSLog($logFp, "End check cumuluscipfuncs search info from name for pickup");
                    }
                }

                $pickup_images_statuses[] = ($cumulusAsset || $tpiaIsReceived) ? 'copied' : 'not_copied';
                $pickup_images_statuses_rec[] = ($is_pu_received) ? 'received' : 'not_received';
            } else if ($tpiaIsReceived
                || (!$isTPIA && !empty($cardImage['image_received'])
                    && $cardImage["image_received"] !== '0000-00-00 00:00:00')) {
                $images_received++;
                $imgReceivedTime = strtotime($cardImage["image_received"]);

                if (!$imageStatusInfo['last_image_received_on'] || $imgReceivedTime > $imageStatusInfo['last_image_received_on']) {
                    $imageStatusInfo['last_image_received_on'] = $imgReceivedTime;
                }
            }

            addToRefreshSubsetCPSLog($logFp, "End card image");
        }

        $images_missing = $images_expected - $pickups - $images_received;

        if ($images_missing < 0) {
            $images_missing = 0;
        }

        if ($images_expected === 0) {
            $imageStatusInfo['description'] = "Not Required";
            return $imageStatusInfo;
        }

        $have_pu_all = true;
        $have_pu_all_rec = true;

        if (in_array('not_copied', $pickup_images_statuses)) {
            $have_pu_all = false;
        }

        if (in_array('not_received', $pickup_images_statuses_rec)) {
            $have_pu_all_rec = false;
        }

        $num_not_received_pu = 0;
        foreach ($pickup_images_statuses_rec as $pu_rec) {
            if ($pu_rec === 'not_received') {
                $num_not_received_pu++;
            }
        }

        if (($have_pu_all_rec && $pickups && !$images_missing) || (!$images_missing && !$pickups))
            $cardImagesStatus = "Received";
        else if ($images_missing == $images_expected || $pickups == $num_not_received_pu)
            $cardImagesStatus = "Not Received";
        else
            $cardImagesStatus = "Some Received";

        if ($have_pu_all && $pickups && $have_pu_all_rec)
            $this->pickup_image_status = "<img style='margin-left: 0px !important; margin-right: 0px !important; ' width='20' class='enableOrDisableCardVar imageStatus' title='Pickup Complete' src='../ProofReviewCenter/img/greenCircle.png'/>";
        else if (!$pickups)
            $this->pickup_image_status = "";
        else
            $this->pickup_image_status = "<img style='margin-left: 0px !important; margin-right: 0px !important; ' width='23' class='enableOrDisableCardVar imageStatus' title='Pickup NOT Complete' src='../ProofReviewCenter/img/image_pickedup.png'/>";

        if ($cardImagesStatus === 'Some Received' || $cardImagesStatus === 'Not Received') {
            $this->isPendingImages = true;
        }

        $imageStatusInfo['expected'] = $images_expected;
        $imageStatusInfo['pickups'] = $pickups;
        $imageStatusInfo['received'] = $images_received;
        $imageStatusInfo['description'] = $cardImagesStatus;

        if ($imageStatusInfo['last_image_received_on']) {
            $imageStatusInfo['last_image_received_on'] = date("Y-m-d", $imageStatusInfo['last_image_received_on']);
        }

        if ($imageStatusInfo['last_retouch_on']) {
            $imageStatusInfo['last_retouch_on'] = date("Y-m-d", $imageStatusInfo['last_retouch_on']);
        }

        return $imageStatusInfo;
    }

    public function isPendingText()
    {
        if ($this->needText)
            return true; // need content
        else
            return false; // not pending content
    }

    public static function getCardsToEval($viewType = null, $showByBoard = false, $update_by_subset = false)
    {
        if ($showByBoard)
            $boardWhere = " AND card_panels.board={$showByBoard} ";
        else
            $boardWhere = "";

        if ($update_by_subset) {
            $subset_where = " AND subsets.id={$update_by_subset} ";
        } else {
            $subset_where = ' ';
        }

        if ($update_by_subset) {
            $projActive = '1=1';
        } else {
            $projActive = 'projects.active=1';
        }

        $res = mysql_query("    SELECT
                                    subset_panels.panel_code,
									subsets.id AS subset_id,
									subsets.name AS subset_name,
                                    cards.topps_card_id,
                                    cards.id AS cardId,
                                    cards.do_not_compose,
									cards.active,
									projects.code AS project_code,
									projects.id AS project_id,
									projects.active AS project_active,
									projects.dam_system AS project_dam_system,
									components.id AS component_id,
                                    card_subjects.card_number,
                                    card_subjects.plate_number,
                                    card_subjects.subject_number,
                                    SUBSTRING_INDEX(card_subjects.first_name, '/', 1) AS first_name,
                                    SUBSTRING_INDEX(card_subjects.last_name, '/', 1) AS last_name,
                                    SUBSTRING_INDEX(card_subjects.team, '/', 1) AS team,
                                    SUBSTRING_INDEX(card_subjects.position, '/', 1) AS `position`,
                                    card_subjects.card_title,
                                    card_subjects.legal,
                                    card_subjects.id AS cardSubjectId,
                                    (select case
                                               when count(cs_in.id) > 1 then group_concat(distinct
                                                                                              trim(concat(left(cs_in.first_name, 1), ' ', cs_in.last_name))
                                                                                              order by cs_in.subject_number separator ' | ')
                                               else trim(concat(cs_in.first_name, ' ', cs_in.last_name)) end
                                        from card_subjects cs_in
                                        where cs_in.card_panel_id = card_panels.id
                                        group by cs_in.card_panel_id)                    AS subject_names,
                                    basic_card_types.name AS cardTypeName,
                                    basic_card_types.back_required AS cardTypeBackRequired,
                                    basic_card_types.front_required AS cardTypeFrontRequired,
                                    subset_panels.composition_not_required_back,
                                    subset_panels.composition_not_required_front,
									card_panels.board,
									card_panels.id AS card_panel_id,
									(select 
									    group_concat(distinct trim(concat(ci_in.image_name, ' ', ci_in.pickup_image)) separator ' ') 
									    from card_images ci_in 
									    where ci_in.card_panel_id = card_panels.id 
									    group by ci_in.card_panel_id) as card_image_names_to_search
                                FROM projects
								INNER JOIN components ON projects.id = components.project_id
								INNER JOIN subsets ON components.id = subsets.component_id
                                INNER JOIN subset_panels ON subsets.id = subset_panels.subset_id
                                INNER JOIN card_panels ON subset_panels.id = card_panels.subset_panel_id
                                INNER JOIN cards ON card_panels.card_id = cards.id
                                LEFT JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id
                                                        AND card_subjects.subject_number=1
                                                        AND card_subjects.plate_number=1
                                LEFT JOIN basic_card_types ON subsets.card_type = basic_card_types.id
                                WHERE
									{$projActive}
                                    $boardWhere
                                    $subset_where
                                GROUP BY card_panels.id");

        return $res;
    }
}
