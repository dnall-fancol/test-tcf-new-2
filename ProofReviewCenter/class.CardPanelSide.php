<?php

require_once('class.Proof.php');
require_once('class.CardPanelSideAnnotation.php');
require_once('class.CardPanelSideComment.php');
require_once('class.MiscProof.php');
require_once(PATH_APPLICATION_BASE . 'includes/class.PickupHelper.php');
require_once(PATH_APPLICATION_BASE . 'includes/class.CardImagesCumulusData.php');

class CardPanelSide
{
    public $card_id;
    public $topps_card_id;
    public $card_active;
    public $subset_name;
    public $subset_id;
    public $project_id;
    public $project_code;
    public $component_id;
    public $board;
    public $team;
    public $orientation;
    public $rampage_name;
    public $card_panel_id;
    public $card_panel_side;
    public $card_panel_code;
    public $subset_panel_id = 0;
    public $licensor_version = 1;
    public $do_not_proof_side_id;
    public $composed = false;

    /**
     * @var array<CardPanelSideAnnotation>
     */
    public $annotations = array();

    public $comments = array();
    public $status;
    public $status_str;
    public $status_no_space;
    public $proof_by_board;
    public $proof_group_name;
    public $proof_group_name_for_proof_set;
    public $proof_group_name_for_proof_set_alternates = array();
    public $proof_group_name_short;
    public $proof_group_name_no_space;
    public $group_link_to_anno_center;
    public $group_type;
    public $group_type_unique;
    public $card_type_back_required = 1;
    public $card_type_front_required = 1;
    public $card_type_name;

    public $is_on_imposition;

    public $latest_proof_set_page = null;
    public $all_proof_set_pages = null;

    public $dt_created = null;

    // Annotation stats
    public $annotated = false;
    public $has_open_annotations = false;
    public $has_closed_annotations = false;
    // End anno stats

    public $subjects = array();

    public $is_card_common = false;
    public $is_card_panel_common = false;

    public $should_be_displayed = true;

    public $load_comments;
    public $latest_hybrid_url;
    public $clean_republish = false;

    public static $proof_set_cache = array();
    public static $cps_cache = array();

    public static $get_cps_query_short = "SELECT
                                            cp.id AS card_panel_id,
                                            cp.board,
                                            cp.common AS card_panel_common,
                                            cp.orientation,
                                            sp.panel_code AS card_panel_code,
                                            sp.id AS subset_panel_id,
                                            ca.id AS card_id,
                                            ca.topps_card_id,
                                            ca.active AS card_active,
                                            ca.common AS card_common,
                                            ca.dt_created,
                                            su.name AS subset_name,
                                            su.id AS subset_id,
                                            su.proof_by_board,
                                            su.rampage_name,
                                            pr.id AS project_id,
                                            pr.code AS project_code,
                                            co.id AS component_id,
                                            ct.back_required AS card_type_back_required,
                                            ct.front_required AS card_type_front_required,
                                            ct.name AS card_type_name,
                                            sp.composition_not_required_back,
                                            sp.composition_not_required_front,
                                            null AS do_not_proof_side_id
                                        FROM card_panels cp
                                        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                        INNER JOIN cards ca ON cp.card_id = ca.id
                                        INNER JOIN subsets su ON ca.subset_id = su.id
                                        INNER JOIN components co ON su.component_id = co.id
                                        INNER JOIN projects pr ON co.project_id = pr.id
                                        LEFT JOIN card_types ct ON su.card_type = ct.id
                                        ";

    public static function getCpsQueryShort($side, $extraSel = '')
    {
        return "SELECT
                    cp.id AS card_panel_id,
                    cp.board,
                    cp.common AS card_panel_common,
                    cp.orientation,
                    sp.panel_code AS card_panel_code,
                    sp.id AS subset_panel_id,
                    ca.id AS card_id,
                    ca.topps_card_id,
                    ca.active AS card_active,
                    ca.common AS card_common,
                    ca.dt_created,
                    su.name AS subset_name,
                    su.id AS subset_id,
                    su.proof_by_board,
                    su.rampage_name,
                    pr.id AS project_id,
                    pr.code AS project_code,
                    co.id AS component_id,
                    ct.back_required AS card_type_back_required,
                    ct.front_required AS card_type_front_required,
                    ct.name AS card_type_name,
                    sp.composition_not_required_back,
                    sp.composition_not_required_front,
                    {$extraSel}
                    (select dnps.id from do_not_proof_sides dnps where cp.id = dnps.card_panel_id and dnps.side = '{$side}' and dnps.active = 1) AS do_not_proof_side_id
                FROM card_panels cp
                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                INNER JOIN cards ca ON cp.card_id = ca.id
                INNER JOIN subsets su ON ca.subset_id = su.id
                INNER JOIN components co ON su.component_id = co.id
                INNER JOIN projects pr ON co.project_id = pr.id
                LEFT JOIN card_types ct ON su.card_type = ct.id
                ";
    }

    public function __construct($panel_arr, $load_annotations = true, $load_comments = true, $load_licensor_version = false)
    {
        if (!$load_annotations) {
            $load_comments = false;
        }

        $this->load_comments = $load_comments;
        $this->card_id = $panel_arr['card_id'];
        $this->topps_card_id = $panel_arr['topps_card_id'];
        $this->card_active = (!empty($panel_arr['card_active'])) ? true : false;
        $this->subset_name = $panel_arr['subset_name'];
        $this->subset_id = $panel_arr['subset_id'];
        $this->card_type_back_required = (int)$panel_arr['card_type_back_required'];
        $this->card_type_front_required = (int)$panel_arr['card_type_front_required'];
        $this->card_type_name = $panel_arr['card_type_name'];
        $this->subset_panel_id = $panel_arr['subset_panel_id'];
        $this->project_id = $panel_arr['project_id'];
        $this->project_code = $panel_arr['project_code'];
        $this->component_id = $panel_arr['component_id'];
        $this->board = $panel_arr['board'];
        $this->card_panel_id = $panel_arr['card_panel_id'];
        $this->card_panel_code = $panel_arr['card_panel_code'];
        $this->do_not_proof_side_id = $panel_arr['do_not_proof_side_id'];
        $this->proof_by_board = !empty($panel_arr['proof_by_board']);
        $cps_up = strtoupper($panel_arr['card_panel_side']);
        $this->card_panel_side = ($cps_up == 'B' || $cps_up == 'BK' || $cps_up == 'BACK') ? 'B' : 'F';

        $this->is_card_common = !empty($panel_arr['card_common']);
        $this->is_card_panel_common = !empty($panel_arr['card_panel_common']);

        $this->orientation = (!empty($panel_arr['orientation'])) ? $panel_arr['orientation'] : null;
        $this->rampage_name = (!empty($panel_arr['rampage_name'])) ? $panel_arr['rampage_name'] : null;
        $this->team = (!empty($panel_arr['team'])) ? $panel_arr['team'] : null;
        $this->dt_created = (!empty($panel_arr['dt_created'])) ? $panel_arr['dt_created'] : null;

        $this->get_latest_cps_proof();
        $this->check_if_composed();

        if ($load_annotations)
            $this->get_annotations();

        $this->get_proof_group_name();
        $this->build_dependant();

        if ($load_comments) {
            if ($this->status === 'NP') {
                $this->get_comments();
            } else {
                $this->get_comments(1);
            }
        }

        if ($load_licensor_version)
            $this->get_licensor_version();
    }

    // these perform updates when a possible status change can occur
    // ie if is an annotation is added, it's possible it went from approved to rejected, so we need to refresh
    public function build_dependant()
    {
        $this->set_annotation_stats();
        $this->get_status();
        $this->set_display_property();
        $this->status_no_space = self::no_space($this->status_str);
    }

    public function get_licensor_version()
    {
        $this->licensor_version = MiscProof::get_subset_panel_ink_max_version($this->subset_panel_id, $this->card_panel_side);
    }

    protected function set_display_property()
    {
        $this->should_be_displayed = true;

        if ($this->is_card_common && !$this->is_card_panel_common)
            $this->should_be_displayed = false;
        else if (!$this->card_type_back_required && $this->card_panel_side === 'B')
            $this->should_be_displayed = false;
        else if (!$this->card_type_front_required && $this->card_panel_side === 'F')
            $this->should_be_displayed = false;
    }

    public static function check_if_any_cps_approved($source_card_panel_sides)
    {
        foreach ($source_card_panel_sides as $source_cps) {
            if ($source_cps && $source_cps instanceof CardPanelSide && $source_cps->status == 'A')
                return true;
        }

        return false;
    }

    public function check_if_any_source_variables_approved()
    {
        $source_card_panel_sides = $this->check_pickup_group($this->card_panel_side);
        $source_card_panel_sides = array_merge($source_card_panel_sides['card'], $source_card_panel_sides['variable']);
        return self::check_if_any_cps_approved($source_card_panel_sides);
    }

    public function get_pickup_sources_list_cards($side_to_check, $type = 'card')
    {
        return self::source_list($this->card_panel_id, $side_to_check, $type, $this->project_code);
    }

    public static $_subsetStatusSummaryPanelSideCache = array();

    public static function source_list($cardPanelId, $side, $type, $projectCode, $specificLocationKey = null,
                                       $showCardInfo = true, $showApprovalStatus = true)
    {
        $list = array();

        $ssspsCacheKey = "{$cardPanelId}-{$side}";

        if (array_key_exists($ssspsCacheKey, self::$_subsetStatusSummaryPanelSideCache)) {
            $cardCacheRow = self::$_subsetStatusSummaryPanelSideCache[$ssspsCacheKey];
        } else {
            $cardCacheRes = mysql_query("SELECT sssps.card_object 
                        FROM subset_status_summary_panel_side sssps 
                         WHERE sssps.card_panel_id = {$cardPanelId} 
                                AND sssps.card_panel_side = '{$side}'");

            $cardCacheRow = mysql_fetch_assoc($cardCacheRes);
            self::$_subsetStatusSummaryPanelSideCache[$ssspsCacheKey] = $cardCacheRow;
        }

        if ($cardCacheRow) {
            $cardObject = json_decode($cardCacheRow['card_object'], true);

            if ($cardObject) {
                if (!empty($cardObject['pickupLocations'])
                    && is_array($cardObject['pickupLocations'])
                    && isset($cardObject['pickupLocations'][$type])
                    && is_array($cardObject['pickupLocations'][$type])) {
                    foreach ($cardObject['pickupLocations'][$type] as $PULocKey => $PULocInfo) {
                        if ($specificLocationKey && $specificLocationKey != $PULocKey) {
                            continue;
                        }

                        if (is_array($PULocInfo)) {
                            $sourceInfoParts = array();

                            if ($showCardInfo) {
                                if (isset($PULocInfo['projectCode'])
                                    && $PULocInfo['projectCode'] !== $projectCode) {
                                    $sourceInfoParts[] = $PULocInfo['projectCode'];
                                }

                                if (isset($PULocInfo['toppsCardId'])) {
                                    $sourceInfoParts[] = $PULocInfo['toppsCardId'];
                                }
                            }

                            if ($showApprovalStatus) {
                                if (isset($PULocInfo['status'])) {
                                    if ($PULocInfo['status'] === 'A') {
                                        $statusLong = 'Approved';
                                    } else if ($PULocInfo['status'] === 'R') {
                                        $statusLong = 'Rejected';
                                    } else if ($PULocInfo['status'] === 'P') {
                                        $statusLong = 'Out for proof';
                                    } else {
                                        $statusLong = 'Never proofed';
                                    }

                                    $sourceInfoParts[] = $statusLong;
                                }
                            }

                            if (isset($PULocInfo['subsetName'])) {
                                $sourceInfoParts[] = $PULocInfo['subsetName'];
                            }

                            if (count($sourceInfoParts)) {
                                $list[] = implode(" ", $sourceInfoParts);
                            }
                        }
                    }
                }
            }
        }

        return array_unique($list);
    }

    public function get_pickup_sources_list_images($side_to_check)
    {
        $list = array();

        $res = mysql_query("SELECT ci.id, ci.image_position, ci.pickup_image, ci.cumulus_data
            FROM card_images ci
            WHERE
                ci.card_panel_id = {$this->card_panel_id}
                AND ci.card_panel_side = '{$side_to_check}'");

        while ($row = mysql_fetch_assoc($res)) {
            $pu_img = '';
            $puSourceNameOnly = null;

            if (!empty($row['cumulus_data'])) {
                $tpia = new CardImagesCumulusData(intval($row['id']));

                if ($tpia->getIsTPIA() && $tpia->getIsPickup()) {
                    $source_name = $tpia->getSourceName();

                    if (!empty($source_name)) {
                        $puSourceNameOnly = str_replace('*', '', $source_name);
                        $pu_img = $source_name;
                        $pu_img .= " (" . $tpia->getPickupType() . ")";
                    }
                }
            }

            if (!empty($row['pickup_image'])) {
                if (empty($pu_img)) {
                    $pu_img = $row['pickup_image'];
                    $puSourceNameOnly = str_replace('*', '', $pu_img);
                } else if ($puSourceNameOnly && $puSourceNameOnly !== str_replace('*', '', $row['pickup_image'])) {
                    $pu_img .= " CONFLICT {$row['pickup_image']}";
                }
            }

            if (!empty($pu_img)) {
                $pickupCardImageRes = mysql_query("SELECT ci.id FROM card_images ci WHERE ci.image_name = '{$puSourceNameOnly}' LIMIT 1");
                $pickupCardImageRow = mysql_fetch_assoc($pickupCardImageRes);
                $sourceInfo = '';

                if ($pickupCardImageRow) {
                    $sourceInfoData = self::source_list($this->card_panel_id, $this->card_panel_side,
                        'image', $this->project_code, $pickupCardImageRow['id'], false);

                    if (count($sourceInfoData)) {
                        $sourceInfo = ' ' . implode(" ", $sourceInfoData);
                    }
                }

                $list[$row['image_position']] = $pu_img . $sourceInfo;
            }
        }

        return $list;
    }

    // This method will check if any of the subjects on the cps are labeled as PU cards.
    // It will return an array of the card panel side objects
    public function check_pickup($side_to_check = null, $type = 'card')
    {
        $this->get_subjects();
        return PickupHelper::check_pickup($this->project_code, $this->card_panel_code, $this->subjects, $side_to_check, $type);
    }

    // this is exactly the same as check_pickup except that it will check both cards and variables and return an array
    // of both types, instead of looping through each separately
    public function check_pickup_group($side_to_check = null)
    {
        $this->get_subjects();
        return PickupHelper::check_pickup_group($this->subjects, $this->project_code, $this->card_panel_code, $side_to_check);
    }

    public function check_subject_for_pu_col($subject_arr, $subject_column, $side_to_check)
    {
        return PickupHelper::check_subject_for_pu_col($subject_arr, $subject_column, $side_to_check, $this->project_code, $this->card_panel_code);
    }

    protected static function get_cp_id_from_card_group($project_code, $topps_card_id, $panel_code)
    {
        return PickupHelper::get_cp_id_from_card_group($project_code, $topps_card_id, $panel_code);
    }

    protected function parse_pickup_column($pu)
    {
        return PickupHelper::parse_pickup_column($pu);
    }

    protected function get_proof_group_name()
    {
        $sideTwo = (strtoupper($this->card_panel_side[0]) === 'F') ? 'FR' : 'BK';
        $codeFlag = (strtoupper($this->card_panel_code) === 'A' && $this->card_type_name === 'Normal' && empty($this->board)) ? '' : "_{$this->card_panel_code}";

        if (empty($this->proof_by_board) || $this->proof_by_board == '0') {
            $this->proof_group_name = "{$this->subset_name}_{$this->card_panel_code}_{$this->card_panel_side}";
            $this->proof_group_name_for_proof_set = "{$this->subset_name}{$codeFlag}_{$sideTwo}";

            if ($this->card_panel_code == 'A')
                $this->proof_group_name_short = "{$this->subset_name}";
            else
                $this->proof_group_name_short = "{$this->subset_name}_{$this->card_panel_code}";

            $grp_unq = "&group_type=subset&group_type_unique={$this->subset_id}";
            $this->group_type = 'subset';
            $this->group_type_unique = $this->subset_id;
        } else {
            $this->proof_group_name = "Board_{$this->board}_{$this->card_panel_code}_{$this->card_panel_side}";
            $this->proof_group_name_for_proof_set = "Board_{$this->board}{$codeFlag}_{$sideTwo}";

            if ($this->card_panel_code == 'A')
                $this->proof_group_name_short = "Board_{$this->board}";
            else
                $this->proof_group_name_short = "Board_{$this->board}_{$this->card_panel_code}";

            $grp_unq = "&group_type=board&group_type_unique={$this->board}";
            $this->group_type = 'board';
            $this->group_type_unique = $this->board;

            $this->proof_group_name_for_proof_set_alternates[] = "MULTISUBSET_BOARD_{$this->board}_{$sideTwo}";
            $this->proof_group_name_for_proof_set_alternates[] = "MULTISUBSET_{$this->card_panel_code}_PANEL_BOARD_{$this->board}_{$sideTwo}";
        }

        $this->proof_group_name_no_space = self::no_space($this->proof_group_name);
        $this->proof_group_name_for_proof_set = self::no_space($this->proof_group_name_for_proof_set);
        $this->group_link_to_anno_center = "<a target='_blank' href='../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$this->project_id}&component_id={$this->component_id}&panel_code={$this->card_panel_code}&panel_side={$this->card_panel_side}{$grp_unq}'>{$this->proof_group_name}</a>";
    }

    public static function no_space($val)
    {
        return str_replace(array(' ', "'", '"'), "_", $val);
    }

    protected function set_annotation_stats()
    {
        if (count($this->annotations) > 0)
            $this->annotated = true;

        foreach ($this->annotations as $anno) {
            if ($anno->status == 'open')
                $this->has_open_annotations = true;
            else if ($anno->status == 'closed')
                $this->has_closed_annotations = true;
        }
    }

    public function unaddress_open_addressed_annos()
    {
        foreach ($this->annotations as $anno) {
            if ($anno->status === 'open' && $anno->is_addressed) {
                mysql_query("UPDATE proof_set_page_annotations SET is_addressed=0 WHERE id={$anno->id}");
                $anno->is_addressed = false;
            }
        }
    }

    public static function get_all_proof_cps($card_panel_id, $side, $latest_only = false)
    {
        $cpsides = array();

        if ($card_panel_id && $side) {
            $q = "SELECT 
                        psp.*, 
                        ps.date_checked_in, 
                        ps.date_published, 
                        ps.version AS proof_set_version, 
                        ps.id AS proof_set_id, 
                        ps.imposition_id, 
                        ps.imposition_shipped, 
                        ps.imposition_shipped_date,
                        pst.name AS proof_set_type_name,
                        ps.file_name AS proof_set_file_name
                FROM proof_set_pages psp
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                         AND ps.licensor_num=0
                                         AND ps.date_published!='0000-00-00 00:00:00'
                LEFT JOIN proof_set_types pst on ps.proof_set_type = pst.id
                WHERE
                    psp.card_panel_id={$card_panel_id}
                    AND psp.card_panel_side='{$side}'
                    AND psp.is_blank=0
                ORDER BY psp.id DESC";

            $res = mysql_query($q);

            if ($res === false) {
                //error_log("Get all proof cps returned false: {$q}");
            } else {
                $i = 0;

                while ($row = mysql_fetch_assoc($res)) {
                    if ($i == 0 && $latest_only)
                        return $row;

                    $cpsides[] = $row;
                    $i++;
                }
            }
        }

        return $cpsides;
    }

    public static function get_latest_cps_proof_no_instance($card_panel_id, $side)
    {
        return self::get_all_proof_cps($card_panel_id, $side, true);
    }

    protected function get_latest_cps_proof()
    {
        $this->latest_proof_set_page = self::get_latest_cps_proof_no_instance($this->card_panel_id, $this->card_panel_side);
    }

    public function get_latest_version_number($returned_only = false)
    {
        if (!empty($this->latest_proof_set_page)) {
            if ($returned_only &&
                (empty($this->latest_proof_set_page['date_checked_in']) || $this->latest_proof_set_page['date_checked_in'] == '0000-00-00 00:00:00')) {
                $all_proofs = self::get_all_proof_cps($this->card_panel_id, $this->card_panel_side);
                foreach ($all_proofs as $pspage) {
                    if (!empty($pspage['date_checked_in']) && $pspage['date_checked_in'] != '0000-00-00 00:00:00') {
                        return intval($pspage['version']);
                    }
                }
            } else {
                return intval($this->latest_proof_set_page['version']);
            }
        }
        return 0;
    }

    public function get_subjects($force_new = false)
    {
        if (!$force_new && count($this->subjects) > 0) {
            return;
        }
        $this->subjects = array();

        $res = mysql_query("SELECT cs.*
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE cp.id={$this->card_panel_id}
                            ORDER BY cs.subject_number ASC");

        while ($row = mysql_fetch_assoc($res)) {
            $this->subjects[] = $row;
        }
    }

    public function get_subject_for_printable_page()
    {
        $this->get_subjects();
        $extra_n = "";
        $count_subs = count($this->subjects);

        if ($count_subs == 0) return '';

        $num_subs = $count_subs - 1;
        if ($num_subs > 0) $extra_n .= " + {$num_subs} more";

        return "{$this->subjects[0]['first_name']} {$this->subjects[0]['last_name']}{$extra_n}";
    }

    public function get_card_number_from_first_subject()
    {
        $this->get_subjects();

        if (!count($this->subjects)) {
            return '';
        } else {
            return trim($this->subjects[0]['card_number']);
        }
    }

    public function get_latest_page_proof_set()
    {
        if (empty($this->latest_proof_set_page)) {
            return null;
        }

        if (!isset($this->latest_proof_set_page['proof_set']) || empty($this->latest_proof_set_page['proof_set'])) {
            $this->latest_proof_set_page['proof_set'] = Proof::load($this->latest_proof_set_page['proof_set_id']);
        }

        return $this->latest_proof_set_page['proof_set'];
    }

    public function is_latest_ps_returned()
    {
        if (!empty($this->latest_proof_set_page)) {
            $this->get_latest_page_proof_set();
            if ($this->latest_proof_set_page['proof_set']->is_returned)
                return true;
        }

        return false;
    }

    public function get_all_cps_proof_pages($force_try_again = false)
    {
        if ($this->all_proof_set_pages !== null && !$force_try_again) {
            // pages already retrieved
            return;
        }

        $this->all_proof_set_pages = self::get_all_proof_cps($this->card_panel_id, $this->card_panel_side);
    }

    public function status_on_last_returned_ps()
    {
        foreach ($this->all_proof_set_pages as $psp) {
            if (isset($psp['proof_set'])
                && $psp['proof_set']
                && $psp['proof_set']->is_returned) {
                return $psp['status'];
            }
        }

        return false;
    }

    public function get_all_cps_proof_pages_and_sets($cache_proof_sets = false)
    {
        $this->get_all_cps_proof_pages();

        foreach ($this->all_proof_set_pages as $k => $v) {
            if ($cache_proof_sets && isset(self::$proof_set_cache[$v['proof_set_id']]))
                return self::$proof_set_cache[$v['proof_set_id']];

            $ps = Proof::load($v['proof_set_id']);

            if ($cache_proof_sets)
                self::$proof_set_cache[$v['proof_set_id']] = $ps;

            $this->all_proof_set_pages[$k]['proof_set'] = $ps;
        }
    }

    public function shown_on_imposition($round = false, $return_psp = false, $round_greater_ok = false, $returned_only = false, $shipped_only = false)
    {
        $this->get_all_cps_proof_pages();

        foreach ($this->all_proof_set_pages as $psp) {
            if ((isset($psp['imposition_id']) && !empty($psp['imposition_id'])) || (isset($psp['proof_set']) &&
                    (!empty($psp['proof_set']->imposition_id) || $psp['proof_set']->proof_set_type == 5))) {
                if (!$returned_only || (!empty($psp['date_checked_in']) && $psp['date_checked_in'] != '0000-00-00 00:00:00')) {
                    if (!$shipped_only || (isset($psp['imposition_shipped']) && !empty($psp['imposition_shipped'])) ||
                        (isset($psp['proof_set']) && !empty($psp['proof_set']->imposition_shipped))) {
                        if (!$round) {
                            return ($return_psp) ? $psp : true;
                        } else if ($round && ($round == $psp['proof_set']->version ||
                                ($round_greater_ok && $psp['proof_set']->version >= $round))) {
                            return ($return_psp) ? $psp : true;
                        }
                    }
                }
            }
        }

        return false;
    }

    public function get_specific_proof_round($round, $cache_proof_sets = false)
    {

        $this->get_all_cps_proof_pages_and_sets($cache_proof_sets);

        foreach ($this->all_proof_set_pages as $psp) {
            if (isset($psp['proof_set'])
                && $psp['proof_set']
                && $psp['proof_set']->version == $round) {
                return $psp['proof_set'];
            }
        }

        return false;
    }

    protected function check_if_composed()
    {
        if (empty($this->latest_proof_set_page))
            $this->composed = false;
        else
            $this->composed = true;
    }

    public static function get_all_annotations_cps_no_instance($card_panel_id, $side, $load_comments = true)
    {
        $annos = array();

        if ($card_panel_id && $side) {
            $q = "SELECT
                    pspa.id,
                    " . CardPanelSideAnnotation::$required_anno_columns . ",
                    CONCAT(u_.first_name, ' ', u_.last_name) AS updated_by_str
                FROM proof_set_page_annotations pspa
                LEFT JOIN users u_ ON pspa.updated_by = u_.id
                LEFT JOIN proof_set_pages psp ON pspa.proof_set_page_id = psp.id
                LEFT JOIN proof_sets ps ON psp.proof_set_id = ps.id
                WHERE
                    pspa.card_panel_id={$card_panel_id}
                    AND pspa.card_panel_side='{$side}'
                    AND (ps.licensor_num=0 OR ps.licensor_num IS NULL)
                    AND ps.date_published!='0000-00-00 00:00:00'
                ORDER BY pspa.dt_added";

            $res = mysql_query($q);

            if ($res === false) {
                //error_log("Get all annos for cps returned false: {$q}");
            } else {
                while ($row = mysql_fetch_assoc($res)) {
                    $annos[] = new CardPanelSideAnnotation($row, $load_comments);
                }
            }
        }

        return $annos;
    }

    /**
     * @param $card_panel_id
     * @param $side
     * @param $load_annotations
     * @param $use_cache
     * @return CardPanelSide
     */
    public static function get_card_panel_side($card_panel_id, $side, $load_annotations = true, $use_cache = false)
    {
        if ($use_cache) {
            $unique_str = "{$card_panel_id}_{$side}";
            if (isset(self::$cps_cache[$unique_str]))
                return self::$cps_cache[$unique_str];
        }

        $res = mysql_query(self::$get_cps_query_short . "
                            WHERE
                                cp.id={$card_panel_id}");

        $panel = mysql_fetch_assoc($res);
        $panel['card_panel_side'] = $side;
        $card_panel_side = new CardPanelSide($panel, $load_annotations);

        if ($use_cache)
            self::$cps_cache[$unique_str] = $card_panel_side;

        return $card_panel_side;
    }

    public static function get_card_panel_side_loader($project_code, $topps_card_id, $card_panel_code, $card_panel_side)
    {
        $res = mysql_query("SELECT
                                cp.id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN subset_panels sp ON su.id = sp.subset_id
                            INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                            INNER JOIN cards ca ON ca.id = cp.card_id
                            WHERE
                                pr.code='{$project_code}'
                                AND sp.panel_code='{$card_panel_code}'
                                AND ca.topps_card_id = '{$topps_card_id}'
                            ORDER BY ca.active DESC
                            LIMIT 1");

        $row = mysql_fetch_assoc($res);

        if ($row) return CardPanelSide::get_card_panel_side($row['id'], $card_panel_side);

        return null;
    }

    public static $_getAllCardPanelSidesGroupCache = array();

    /**
     * @param string $group_type
     * @param int $unique_group_type
     * @param string $panel_code
     * @param string $side
     * @param null|int|Project $project_id
     * @param bool $active_only
     * @return CardPanelSide[]
     */
    public static function get_all_card_panel_sides_group($group_type, $unique_group_type, $panel_code,
                                                          $side, $project_id = null, $active_only = false,
                                                          $useSideRequirement = false, $useCache = false)
    {
        $project = null;

        if ($project_id instanceof Project) {
            $project = $project_id;
            $project_id = $project_id->id;
        }

        $cacheKey = "{$group_type}_{$unique_group_type}_{$panel_code}_{$side}_{$project_id}_{$active_only}_{$useSideRequirement}";

        if ($useCache && array_key_exists($cacheKey, self::$_getAllCardPanelSidesGroupCache)) {
            return self::$_getAllCardPanelSidesGroupCache[$cacheKey];
        }

        $sideUp = strtoupper($side[0]);
        $group_type_where = "";
        $card_panel_sides = array();
        $project_where = "";
        $extraJoin = "";
        $extraSel = "";
        $extraGroup = "";

        if ($project_id) {
            $project_where = "pr.id={$project_id}";
        }

        if ($group_type === 'board') {
            $group_type_where = " AND cp.board={$unique_group_type} ";
        } else if ($group_type === 'subset_board') {
            $split = explode('_', $unique_group_type);

            if (count($split) !== 2) {
                throw new Exception("Unable to get subset and board for CPS fetch.");
            }

            if (empty($project_where)) {
                $group_type_where = " su.id={$split[0]} ";
            } else {
                $group_type_where = " AND su.id={$split[0]} ";
            }

            $group_type_where .= " AND cp.board={$split[1]} ";
        } else if ($group_type === 'subset') {
            if (empty($project_where)) {
                $group_type_where = " su.id={$unique_group_type} ";
            } else {
                $group_type_where = " AND su.id={$unique_group_type} ";
            }

            if ($project && $project['team_mode']) {
                $extraJoin .= " LEFT JOIN card_subjects cs ON cs.card_panel_id = cp.id ";
                $extraSel .= " GROUP_CONCAT(DISTINCT cs.team SEPARATOR ', ') AS team, ";
                $extraGroup = " GROUP BY cp.id ";
            }
        } else if ($group_type === 'team') {
            $extraJoin .= " INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id ";
            $extraSel .= " GROUP_CONCAT(DISTINCT cs.team SEPARATOR ', ') AS team, ";
            $group_type_where = " AND cs.team='{$unique_group_type}' ";
            $extraGroup = " GROUP BY cp.id ";
        }

        if ($active_only) {
            $active_where = " AND ca.active=1 ";
        } else {
            $active_where = "";
        }

        $res = mysql_query(self::getCpsQueryShort($sideUp, $extraSel) . "
                            {$extraJoin}
                            WHERE
                                {$project_where}
                                {$group_type_where}
                                AND sp.panel_code='{$panel_code}'
                                AND ca.do_not_compose=''
                                {$active_where}
                            {$extraGroup}
                            ORDER BY ca.topps_card_id, sp.panel_code");

        while ($panel = mysql_fetch_assoc($res)) {
            if ($useSideRequirement) {
                if ($sideUp === 'B' && (!$panel['card_type_back_required'] || $panel['composition_not_required_back'])) {
                    continue;
                }

                if ($sideUp === 'F' && (!$panel['card_type_front_required'] || $panel['composition_not_required_front'])) {
                    continue;
                }
            }

            $unq_cps = "{$panel['card_panel_id']}-{$side}";
            $panel['card_panel_side'] = $side;

            if (!isset($card_panel_sides[$unq_cps])) {
                $new_cps = new CardPanelSide($panel, true, true, true);

                if ($new_cps->should_be_displayed) {
                    $card_panel_sides[$unq_cps] = $new_cps;
                }
            }
        }

        if ($useCache) {
            self::$_getAllCardPanelSidesGroupCache[$cacheKey] = $card_panel_sides;
        }

        return $card_panel_sides;
    }

    protected function get_annotations()
    {
        $this->annotations = self::get_all_annotations_cps_no_instance($this->card_panel_id, $this->card_panel_side, $this->load_comments);
    }

    public function get_comments($persistAfterProof = null)
    {
        $this->comments = CardPanelSideComment::fetch_by_card_panel_side($this->card_panel_id, $this->card_panel_side, $persistAfterProof);
    }

    protected function get_status()
    {
        if (!$this->composed) {
            $this->status = 'NP';
            $this->status_str = "Never proofed";
        } else if ($this->latest_proof_set_page['status'] == 'P'
            || empty($this->latest_proof_set_page['date_checked_in'])
            || $this->latest_proof_set_page['date_checked_in'] == '0000-00-00 00:00:00') {
            $this->status = 'P';
            $this->status_str = "Out for proof";
        } else if ($this->has_open_annotations) {
            $this->status = 'R';
            $this->status_str = "Rejected";
        } else if (!$this->has_open_annotations) {
            $this->status = 'A';
            $this->status_str = "Approved";
        }
    }

    public function get_dash_status_str()
    {
        if ($this->status == 'A')
            return "Approved";
        else if ($this->status == 'R')
            return "Pending Revised Composition";
        else if ($this->status == 'P')
            return "Pending Review";
        else if ($this->status == 'NP')
            return "Never Proofed";
    }

    public static function get_cps_from_page($page_id)
    {
        $res = mysql_query("SELECT card_panel_id, card_panel_side FROM proof_set_pages WHERE id={$page_id}");
        $cps_ = mysql_fetch_assoc($res);
        return self::get_card_panel_side($cps_['card_panel_id'], $cps_['card_panel_side']);
    }

    public function create_annotation($txt, $by = 0, $categoryId = 1)
    {
        if (!empty($this->latest_proof_set_page) && !empty($this->latest_proof_set_page['id'])) {
            $setter = " proof_set_page_id={$this->latest_proof_set_page['id']}, ";
            if ($this->latest_proof_set_page['status'] != 'R')
                mysql_query("UPDATE proof_set_pages SET status='R' WHERE id={$this->latest_proof_set_page['id']}");
        } else {
            $setter = "";
        }

        $txt = mysql_real_escape_string($txt);
        mysql_query("INSERT INTO proof_set_page_annotations
                     SET
                        card_panel_id={$this->card_panel_id},
                        card_panel_side='{$this->card_panel_side}',
                        annotation='{$txt}',
                        {$setter}
                        updated_by={$by},
                        category_id={$categoryId},
                        dt_added=NOW()");

        $new_anno = CardPanelSideAnnotation::get_annotation(mysql_insert_id());
        $this->annotations[] = $new_anno;
        return $new_anno;
    }

    public function approve_last_page_if_current_status_approved()
    {
        if ($this->status == 'A' && $this->latest_proof_set_page && $this->latest_proof_set_page['status'] != 'A') {
            mysql_query("UPDATE proof_set_pages SET status='A' WHERE id={$this->latest_proof_set_page['id']}");
        }
    }

    public static function cps_out_for_proof($card_panel_id, $side)
    {
        $q = "SELECT ps.*
                FROM proof_set_pages psp
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                WHERE
                    psp.card_panel_id = {$card_panel_id}
                    AND psp.card_panel_side = '{$side}'
                    AND psp.is_blank = 0
                    AND (pst.name='subset' OR pst.name='board' OR pst.name='imposed' OR pst.name='scatter')
                    AND ps.date_published !='0000-00-00 00:00:00'
                    AND ps.date_checked_in='0000-00-00 00:00:00'";

        $res = mysql_query($q);
        if (mysql_num_rows($res)) {
            $row = mysql_fetch_assoc($res);
            if ($row) {
                return $row;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }
}

?>