<?php

require_once('../includes/class.Projects.php');
require_once('../includes/class.CardImagesCumulusData.php');
require_once('../includes/CumulusCIPFuncs.php');
require_once(PATH_APPLICATION_BASE . 'includes/class.PickupHelper.php');
require_once('../includes/config.inc.php');

class CardImagesNoZ
{
    public $id;
    public $image_name;
    public $pickup_image;
    public $pickup_image_name;
    public $override_frame_name;
    public $card_panel_side;
    public $card_panel_side_long;
    public $subset_image_id;
    public $card_panel_id;
    public $image_position;
    public $cropster_data;
    public $needs_recropping;
    public $cropster_dt;
    public $panel_code;
    public $cropster_dt_disp = '';
    public $cropster_lock_front;
    public $cropster_lock_back;
    public $is_pipped;
    public $hide_from_cropster;
    public $image_received;
    public $retouched;

    public $default_frame_front_vertical;
    public $default_frame_back_vertical;
    public $default_frame_front_horizontal;
    public $default_frame_back_horizontal;
    public $orientation;
    public $card_active;
    public $board;
    public $dnc = DNCStatus::NoDNC;

    public $status = 'Not received';
    public $pickup_info_str = 'Not a pickup';
    public $rex_status = 'Not received';
    public $received_date_str = '';
    public $is_pickup = false;
    public $is_pickup_card = false;
    public $is_pickup_card_approved = false;
    public $is_pickup_card_front = false;
    public $is_pickup_card_back = false;
    public $pickup_card;
    public $pickup_card_front;
    public $pickup_card_back;
    public $pickup_card_matching_image;
    public $is_received = false;
    public $is_staged = null;
    public $source_from_sell_sheet = false;
    public $source_rex_status = '';
    public $source_received_date_str = '';
    public $subset = array();
    public $status_arr = array();
    protected $status_arr_attempted = false;
    public $cropster_status_str = '';
    public $needs_crop = null;
    public $source_subset = array();
    public $source_production_status = '';
    public $production_status = '';
    public $project_code = '';
    public $last_retouching_date_str = 'N/A';
    public $last_retouching_user_str = '';
    public $subset_display_str = '';
    public $picks_up_self = false;
    public $replacement_date;
    public $checked_replacement_date = false;
    public $replacement_was_retouched = false;
    protected $has_been_built = false;

    public $pickup_status_ = 'not_copied';
    public $pickup_image_obj;
    public $pu_image; // this is the pickup image name as shown on the CardImage database record. poorly named.

    public $isTPIA;
    public $cumulus_data;
    public $puLevel = 1;
    public $maxPuLevel = null;

    /**
     * @var CardImagesCumulusData
     */
    protected $tpia;

    protected $dont_follow_pu = array();

    // cache arrays so that we never load images twice
    protected static $images_examined = array();

    public static $to_select = "SELECT
                                    ci.*,
                                    sp.panel_code,
                                    sp.default_frame_front_vertical,
                                    sp.default_frame_back_vertical,
                                    sp.default_frame_front_horizontal,
                                    sp.default_frame_back_horizontal,
                                    cp.orientation,
                                    cp.board,
                                    cp.cropster_lock_front,
                                    cp.cropster_lock_back,
                                    cp.pickup_card_front,
                                    cp.pickup_card_back,
                                    ca.active AS card_active,
                                    ca.do_not_compose dnc,
                                    ci.pickup_image AS pu_image,
                                    ci.subset_image_id 
                                FROM subset_panels sp
                                INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                                INNER JOIN card_images ci ON cp.id = ci.card_panel_id
                                INNER JOIN cards ca ON cp.card_id = ca.id";

    public static $where = " AND ca.active=1";

    public function __construct($arr)
    {
        foreach ($arr as $k => $v) {
            if (property_exists($this, "{$k}")) {
                $this->{$k} = $v;
            }
        }

        $this->dnc = trim($this->dnc);
        $this->dnc = (!empty($this->dnc)) ? DNCStatus::AllDNC : DNCStatus::NoDNC;
        $this->card_panel_side_long = ($this->card_panel_side == 'F') ? 'front' : 'back';
        $this->pickup_card_front = trim($this->pickup_card_front);
        $this->pickup_card_back = trim($this->pickup_card_back);
        $this->pickup_image = trim($this->pickup_image);

        if (!empty($this->pickup_card_front)) $this->is_pickup_card_front = true;
        if (!empty($this->pickup_card_back)) $this->is_pickup_card_back = true;
        $is_pu_card_bool_str = "is_pickup_card_{$this->card_panel_side_long}";
        if ($this->{$is_pu_card_bool_str}) {
            $pu_card_source_str = "pickup_card_{$this->card_panel_side_long}";
            $this->pickup_card = $this->{$pu_card_source_str};
            $this->is_pickup_card = true;
        }
        $this->getIsTPIA();
    }

    public function getIsTPIA()
    {
        if ($this->isTPIA !== null) return $this->isTPIA;

        if ($tpia = $this->getTPIA()) {
            $this->isTPIA = $tpia->getIsTPIA();
        } else {
            $this->isTPIA = 0;
        }

        return $this->isTPIA;
    }

    public function getTPIA()
    {
        if ($this->tpia === null && !empty($this->cumulus_data)) {
            $this->tpia = new CardImagesCumulusData((int)$this->id);
        }

        return $this->tpia;
    }

    public static function clear_z_cache()
    {
        self::$images_examined = array();
    }

    public static function getImageStatusDisplay($subset, $side = null, $only_with_pickups = false)
    {
        $q = self::$to_select . "
             WHERE sp.subset_id={$subset->id}" . self::$where;

        if ($only_with_pickups) {
            $q .= " AND ci.pickup_image != '' ";
        }

        if ($side) {
            $q .= " AND ci.card_panel_side = '{$side}' ";
        }

        $q .= ' ORDER BY ci.image_name ASC';

        return mysql_query($q);
    }

    public static function getImageStatusDisplayByBoard($projectId, $board)
    {
        $q = self::$to_select . "
            INNER JOIN subsets su ON sp.subset_id = su.id
            INNER JOIN components co ON su.component_id = co.id
            INNER JOIN projects pr ON co.project_id = pr.id
             WHERE pr.id = {$projectId}
                AND cp.board = {$board} " . self::$where;

        $q .= ' ORDER BY ci.image_name ASC';

        return mysql_query($q);
    }

    public static function getImageStatusDisplayCardPanelSide($cardPanelId, $side)
    {
        $q = self::$to_select
            . " WHERE cp.id={$cardPanelId}"
            . self::$where
            . " AND ci.card_panel_side = '{$side}' "
            . ' ORDER BY ci.image_name ASC';

        return mysql_query($q);
    }

    public static function getImageStatusDisplayComponent($component)
    {
        $res = mysql_query(self::$to_select . "
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            WHERE su.component_id={$component->id}" . self::$where);
        return $res;
    }

    public static function getImageStatusDisplayProject($project)
    {
        return mysql_query(self::$to_select . "
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            WHERE co.project_id={$project->id} " . self::$where . " AND ca.active = 1 AND ca.do_not_compose=''");
    }

    public static function getImageStatusDisplayProjectForDaily($project)
    {
        $res = mysql_query(self::$to_select . "
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            WHERE
                                co.project_id={$project['id']}
                                AND ca.active=1
                                AND ci.cropster_data IS NOT NULL
                                AND DATE_FORMAT(FROM_UNIXTIME(ci.dt_updated),'%m-%d') = DATE_FORMAT(NOW(),'%m-%d')");

        return $res;
    }

    public static function fetchBySubset($subset, $project, $side = null, $panel_code = null, $get_crop = false, $get_res = false)
    {
        $side = ($side) ? " AND ci.card_panel_side = '{$side}' " : '';
        $panel_code = ($panel_code) ? " AND sp.panel_code = '{$panel_code}' " : '';

        $res = mysql_query(self::$to_select . "
                            WHERE sp.subset_id={$subset->id}{$panel_code}{$side}" . self::$where);

        if ($get_res)
            return $res;
        else
            return self::load_res_full_info($res, $project, $get_crop);
    }

    public static function fetchByBoard($project, $board_number, $side = null, $panel_code = null, $get_crop = false, $get_res = false)
    {
        $side = ($side) ? " AND ci.card_panel_side = '{$side}' " : '';
        $panel_code = ($panel_code) ? " AND sp.panel_code = '{$panel_code}' " : '';

        $res = mysql_query(self::$to_select . "
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE
                                pr.code = '{$project['code']}'
                                AND cp.board = {$board_number}
                                {$panel_code}
                                {$side}"
            . self::$where);

        if ($get_res)
            return $res;
        else
            return self::load_res_full_info($res, $project, $get_crop);
    }

    public static function fetchByImageName($image_name)
    {
        $res = mysql_query(self::$to_select . "
                            WHERE ci.image_name='{$image_name}'");
        return $res;
    }


    public static function fetchByCardPanelIdId($card_panel_id)
    {
        $res = mysql_query("SELECT card_subjects.id
                            FROM card_subjects
                            WHERE card_panel_id ='{$card_panel_id}'");
        return $res;
    }

    public static function fetchById($id)
    {
        $res = mysql_query(self::$to_select . "
                            WHERE ci.id={$id}");
        return $res;
    }

    public static function fetchByCardPanelId($id)
    {
        $res = mysql_query(self::$to_select . "
                            WHERE cp.id={$id}");
        return $res;
    }

    public static function fetchByCardPanelIdAndSide($id, $side)
    {
        $res = mysql_query(self::$to_select . "
                            WHERE
                                cp.id={$id}
                                AND ci.card_panel_side='{$side}'");
        return $res;
    }

    public static function fetchByUserMyProjects($user_id, $pu_only = false)
    {
        $projectsTable = new Projects();
        $showMyProjects = $projectsTable->getUsersMyProjects($user_id, true);
        $images = array();
        $where = '';

        if ($pu_only)
            $where .= "AND ci.pickup_image!=''";

        foreach ($showMyProjects as $project) {
            $res = mysql_query(self::$to_select . "
                               INNER JOIN subsets su ON sp.subset_id = su.id
                               INNER JOIN components co ON su.component_id = co.id
                               INNER JOIN projects pr ON co.project_id = pr.id
                               WHERE
                                   pr.id={$project['id']}
                                   {$where}" . self::$where);
            $images = array_merge($images, self::load_res_full_info($res, $project));
        }
        return $images;
    }

    public static function doesSubsetHaveImagesErrors($subset, $project)
    {
        $imagesWithWarnings = self::buildForImageWarningsPage($subset, $project);
        if (count($imagesWithWarnings['buildImagesThatPUSelf'])
            || count($imagesWithWarnings['buildImagesWithMultiplePULevels'])) {
            return true;
        }

        return false;
    }

    public static function buildForImageWarningsMyProjects($user_id)
    {
        $images = self::fetchByUserMyProjects($user_id, true);
        return self::buildImagesWarnings($images);
    }

    public static function buildForImageWarningsPage($subset, $project)
    {
        $images = self::fetchBySubset($subset, $project);
        return self::buildImagesWarnings($images);
    }

    public static function buildImagesWarnings($images)
    {
        $pu_self_images = array();
        $mult_pu_images = array();

        foreach ($images as $image) {
            if ($image->image_name == $image->pickup_image_name)
                $pu_self_images[] = $image;

            if ($image->is_pickup
                && $image->pickup_image_obj
                && $image->pickup_image_obj->is_pickup) {
                $mult_pu_images[] = $image;
            }
        }

        return array('buildImagesThatPUSelf' => $pu_self_images,
            'buildImagesWithMultiplePULevels' => $mult_pu_images);
    }

    public static function load_res_full_info($res, $project, $get_crop = false, $get_retouch = true, $avoid_production_status_overhead = false, $dont_follow_pu = array())
    {
        $images = array();
        while ($row = mysql_fetch_assoc($res)) {
            if (isset(self::$images_examined[$row['image_name']])) {
                $images[] = self::$images_examined[$row['image_name']];
            } else {
                $image = new CardImagesNoZ($row);

                if (is_array($project) || $project instanceof Project) {
                    $projectCode = $project['code'];
                } else {
                    $projectCode = $project;
                }

                $image->build_dependent($projectCode, $dont_follow_pu, $get_retouch, $avoid_production_status_overhead);
                if ($get_crop) $image->get_cropster_status();
                $images[] = $image;
            }
        }
        return $images;
    }

    public static function load_res($res)
    {
        $images = array();
        while ($row = mysql_fetch_assoc($res)) {
            if (isset(self::$images_examined[$row['image_name']])) {
                $images[] = self::$images_examined[$row['image_name']];
            } else {
                $images[] = new CardImagesNoZ($row);
            }
        }
        return $images;
    }

    // this method follows the PU tree for this image and checks if it has EVER been received
    // ONLY call this method if you are sure it is a PU AND this image object has been built
    public function are_any_pu_sources_received()
    {
        if (!$this->is_pickup) return null;
        $image = $this;

        while ($image) {
            if (strtolower($image->rex_status) === 'received' || strtolower($image->source_rex_status) === 'received') {
                return true;
            }
            if ($image->is_pickup && $image->image_name != $image->pickup_image_name) {
                $image = $image->get_pu_child();
            } else {
                $image = null;
            }
        }

        return false;
    }

    public function get_pu_child()
    {
        if ($this->is_pickup && $this->pickup_image_obj) {
            if (!$this->pickup_image_obj->has_been_built)
                $this->pickup_image_obj->build_dependent();

            return $this->pickup_image_obj;
        }

        return null;
    }

    public function set_essential_vars($project_code,
                                       $dont_follow_pu = array(),
                                       $avoid_pu_image_object_overhead = false,
                                       $avoid_production_status_overhead = false)
    {
        if ($this->getIsTPIA() && $this->getTPIA()->getIsPickup()) {
            $this->pickup_image = trim($this->getTPIA()->getSourceName());
        } else {
            $this->pickup_image = trim($this->pickup_image);
        }

        $this->pickup_image_name = str_ireplace('*', '', $this->pickup_image);

        if ($this->image_name == $this->pickup_image_name) {
            $this->picks_up_self = true;
        }

        $this->project_code = $project_code;
        $this->dont_follow_pu = $dont_follow_pu;
        $this->dont_follow_pu[$this->image_name] = true;
        if (!empty($this->pickup_image)) $this->is_pickup = true;

        if ($this->is_pickup) {
            if (stripos($this->pickup_image_name, '_9') !== false) {
                $this->source_from_sell_sheet = true;
            }
            $this->get_pickup_status($avoid_pu_image_object_overhead);
        }

        if ($this->is_pickup_card) {
            $pu_cps_ = PickupHelper::get_pickup_card_status($this->pickup_card, 'cps');
            if ($pu_cps_) {
                if ($pu_cps_->status === 'A') {
                    $this->is_pickup_card_approved = true;
                }

                $puCpsImageName = "{$pu_cps_->project_code}_{$pu_cps_->topps_card_id}{$pu_cps_->card_panel_code}{$pu_cps_->card_panel_side}{$this->image_position}";

                if (!isset($this->dont_follow_pu[$puCpsImageName])
                    && ($this->maxPuLevel === null || $this->maxPuLevel > $this->puLevel)) {
                    $pu_source_matching_image = CardImagesNoZ::load_full_image_by_image_name(
                        $puCpsImageName,
                        $pu_cps_->project_code,
                        $this->dont_follow_pu
                    );

                    if ($pu_source_matching_image) {
                        $pu_source_matching_image->maxPuLevel = $this->maxPuLevel;
                        $pu_source_matching_image->puLevel = $this->puLevel + 1;

                        $this->pickup_card_matching_image = $pu_source_matching_image;
                    }
                }
            }
        }

        $this->get_status($avoid_production_status_overhead);
    }

    public static $storeImagesExaminedCache = true;

    public function build_dependent($project_code,
                                    $dont_follow_pu = array(),
                                    $get_last_retouching_date = true,
                                    $avoid_production_status_overhead = false)
    {
        $this->set_essential_vars($project_code, $dont_follow_pu, false, $avoid_production_status_overhead);
        $this->get_production_status();
        $this->get_source_subset();
        $this->get_source_production_status();
        if ($get_last_retouching_date) {
            $this->get_last_retouching_date();
        }

        $this->has_been_built = true;

        if (self::$storeImagesExaminedCache) {
            self::$images_examined[$this->image_name] = $this;
        }
    }

    public function pu_has_star()
    {
        if (strpos($this->pickup_image, "*") === false) {
            return false;
        }

        return true;
    }

    /**
     * @param $image_name
     * @param $project_code
     * @param array $dont_follow_pu
     * @return CardImagesNoZ|null
     */
    public static function load_full_image_by_image_name($image_name, $project_code, $dont_follow_pu = array())
    {
        $card_image_z = CardImagesNoZ::load_res_full_info(
            CardImagesNoZ::fetchByImageName($image_name),
            array('code' => $project_code),
            false,
            false,
            true,
            $dont_follow_pu
        );

        if (count($card_image_z)) {
            return $card_image_z[0];
        }

        return null;
    }

    protected function get_replacement_versions($image)
    {
        $cumulusSearchInfo = CumulusCIPFuncs::searchInfoFromName($image, $this->isInActiveProduction());
        $versions = array();

        if ($cumulusSearchInfo) {
            $versions = CumulusCIPFuncs::searchVersions($cumulusSearchInfo);

            if (count($versions)) {
                // remove versions that are not related to replacements
                foreach ($versions as $verK => $version) {
                    if (strpos($version->getComment(), "REP") === false) {
                        unset($versions[$verK]);
                    }
                }

                // put the newest versions first
                $versions = array_reverse($versions);
            }
        }

        return $versions;
    }

    public function get_last_replacement_date()
    {
        if ($this->checked_replacement_date) {
            return;
        }

        $this->checked_replacement_date = true;
        $versions = $this->get_replacement_versions($this->image_name);

        if ($versions) {
            foreach ($versions as $version) {
                $action_arr = explode("\t", $version->getComment());

                if (count($action_arr) < 4) {
                    continue;
                }

                $action__str = $action_arr[3];

                if (strpos($action__str, 'REP') !== false) {
                    $this->replacement_date = date('m/d', strtotime($action_arr[1]));

                    if (strpos($action__str, 'RM') !== false) {
                        $this->replacement_was_retouched = true;
                    }

                    return;
                }
            }
        }
    }

    protected function get_retouch_versions($image)
    {
        $cumulusSearchInfo = CumulusCIPFuncs::searchInfoFromName($image, $this->isInActiveProduction());
        $versions = array();

        if ($cumulusSearchInfo) {
            $versions = CumulusCIPFuncs::searchVersions($cumulusSearchInfo);

            if (count($versions)) {
                // remove versions that are not related to retouching
                foreach ($versions as $verK => $version) {
                    if (!$version->getIsRetouchType()) {
                        unset($versions[$verK]);
                    }
                }

                // put the newest versions first
                $versions = array_reverse($versions);
            }
        }

        return $versions;
    }

    public function getRetouched()
    {
        if ($this->retouched !== null) {
            return $this->retouched;
        }

        $this->retouched = $this->getTPIA()->getRetouched();
        return $this->retouched;
    }

    public function get_last_retouching_date()
    {
        if ($this->getIsTPIA()) {
            // all pickup types should show N/A for last retouch date, since they are always pickup at least the retouch master.
            $tpiaPickupType = $this->getTPIA()->getPickupType();
            if (!empty($tpiaPickupType)) {
                $this->last_retouching_user_str = '';
                $this->last_retouching_date_str = 'N/A';

                return;
            }

            $this->last_retouching_date_str = "RT Req'd";

            if ($this->getRetouched() === 1) {
                $this->last_retouching_date_str = $this->getTPIA()->getLastRetouchedDate();
                $this->last_retouching_user_str = $this->getTPIA()->getLastRetouchedUser();
            }

            return;
        }

        $retouchVersions = $this->get_retouch_versions($this->image_name);

        if (!count($retouchVersions) && $this->is_pickup) {
            if ($this->source_from_sell_sheet) {
                $source_pickup_image_name = $this->pickup_image_name;
            } else if ($this->pickup_image_obj) {
                $source_pickup_image_name = $this->pickup_image_obj->image_name;
            } else {
                $source_pickup_image_name = null;
            }

            if ($source_pickup_image_name) {
                $retouchVersions = $this->get_retouch_versions($source_pickup_image_name);
            }
        }

        if (!$this->checked_replacement_date) {
            $this->get_last_replacement_date();
        }

        if ($this->replacement_was_retouched && $this->replacement_date) {
            $replacement_time = strtotime($this->replacement_date);
        } else {
            $replacement_time = null;
        }

        $firstRetouchVersionDt = null;

        foreach ($retouchVersions as $retouchVersion) {
            $firstRetouchVersionDt = $retouchVersion->getDate();
            $action_arr = explode("\t", $retouchVersion->getComment());

            if (count($action_arr) >= 4) {
                $action__str = $action_arr[3];

                if (stripos($action__str, ':RM:') !== false
                    || stripos($action__str, 'RT:') !== false
                    || stripos($action__str, 'OUCH MASTER') !== false) {
                    if ($replacement_time && $replacement_time > strtotime($action_arr[1])) {
                        $this->last_retouching_date_str = $this->replacement_date;
                    } else {
                        $this->last_retouching_date_str = $action_arr[1];
                    }

                    return;
                }
            }
        }

        if ($firstRetouchVersionDt
            && (!$this->last_retouching_date_str
                || $this->last_retouching_date_str === 'N/A')) {
            $this->last_retouching_date_str = date('m/d/Y', strtotime($firstRetouchVersionDt));
        }

        if ($replacement_time
            && (!$this->last_retouching_date_str
                || ($this->last_retouching_date_str === 'N/A' || $replacement_time > strtotime($this->last_retouching_date_str)))) {
            $this->last_retouching_date_str = $this->replacement_date;
        }
    }

    public $receivedStatus;
    public $receivedDate;

    public function setupReceivedStatusAndDate()
    {
        if ($this->getIsTPIA()) {
            $this->receivedStatus = $this->getTPIA()->getStatusDescription();
            $this->receivedDate = $this->getTPIA()->getLastStatusDate();
        } else {
            $this->receivedStatus = $this->rex_status;

            if (strtolower($this->receivedStatus) === 'received') {
                $this->receivedDate = $this->received_date_str;

                if ($this->is_pickup) {
                    $this->receivedStatus = 'Picked up';
                } else {
                    if (!$this->checked_replacement_date) {
                        $this->get_last_replacement_date();
                    }

                    if ($this->replacement_date) {
                        $this->receivedStatus = 'Replacement Received';
                        $this->receivedDate = $this->replacement_date;
                    }
                }
            }
        }
    }

    public function get_received_status_and_date($includeDate = true)
    {//DEV Necesito buscar por aqui
        $this->setupReceivedStatusAndDate();
        $status = $this->receivedStatus;

        if ($includeDate && $this->receivedDate) {
            $status = trim($status . ' ' . $this->receivedDate);
        }

        return $status;
    }

    public function isReadyForComposition()
    {
        $ready = false;

        if ($this->isTPIA && $tpia = $this->getTPIA()) {
            $status = $tpia->getStatus();

            if ($status === CardImagesCumulusData::STAGED
                || $status === CardImagesCumulusData::PIPD
                || ($status === CardImagesCumulusData::RETOUCHED
                    && !empty($this->cropster_data)
                    && !$this->needs_recropping)) {
                $ready = true;
            }
        }

        return $ready;
    }

    protected function get_status($avoid_production_status_overhead = false)
    {
        if ($this->is_pickup_card) {
            if ($this->pickup_card_matching_image && strtolower($this->pickup_card_matching_image->rex_status) === 'received') {
                $this->status = "Received";
                $this->rex_status = "Received";
                $this->received_date_str = $this->pickup_card_matching_image->received_date_str;
                $this->is_received = true;
            }
        } else if (($this->getIsTPIA() && $this->getTPIA()->getIsReceived())
            || (!$this->getIsTPIA() && !empty($this->image_received) && $this->image_received !== '0000-00-00 00:00:00')) {
            $this->status = "Received";
            $this->rex_status = "Received";

            $dateStr = $this->image_received;

            if ($this->getIsTPIA()) {
                $tpiaStatusDate = $this->getTPIA()->getLastStatusDate();
                if (!empty($tpiaStatusDate)) $dateStr = $tpiaStatusDate;
            }

            $this->received_date_str = date("n/j/y", strtotime($dateStr));

            if ($this->received_date_str === '12/31/69' || empty($this->received_date_str))
                $this->received_date_str = '';

            $this->is_received = true;

            if ($this->is_pickup && $this->pickup_status_ === 'not_copied') {
                $this->status .= ' (Not copied)';
                $this->rex_status = "Not Picked up";
            }
        }

        if (!$avoid_production_status_overhead)
            $this->get_card_panel_production_info();
    }

    // ex: used when you have a pickup and want to show the source subset
    protected function get_subset()
    {
        $res = mysql_query("SELECT su.*
                            FROM subset_images si
                            INNER JOIN 	subset_panels sp ON si.subset_panel_id = sp.id
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            WHERE si.id={$this->subset_image_id}");

        $this->subset = mysql_fetch_assoc($res);
    }

    public function get_source_subset_name()
    {
        if ($this->is_pickup && !empty($this->source_subset))
            $this->subset_display_str = $this->source_subset['name'];
        else if ($this->source_from_sell_sheet)
            $this->subset_display_str = 'Sell Sheet';
        else
            $this->subset_display_str = '';

        return $this->subset_display_str;
    }

    public function get_source_subset()
    {
        if ($this->is_pickup && $this->pickup_image_obj) {
            $this->pickup_image_obj->get_subset();
            $this->source_subset = $this->pickup_image_obj->subset;
        }
    }

    protected function get_card_panel_production_info()
    {
        if (!$this->status_arr_attempted) {
            $this->status_arr_attempted = true;

            $res = mysql_query("SELECT card_object
                            FROM subset_status_summary_panel_side
                            WHERE
                                card_panel_id={$this->card_panel_id}
                                AND card_panel_side='{$this->card_panel_side}'");

            $row = mysql_fetch_assoc($res);

            if ($row) {
                $this->status_arr = json_decode($row['card_object'], true);

                if (!$this->dnc && !empty($this->status_arr) && isset($this->status_arr['status'])) {
                    if ($this->status_arr['status'] === 'DNC'
                        || strtoupper($this->status_arr['status']) === 'DO NOT COMPOSE') {
                        $this->dnc = DNCStatus::AllDNC;
                    }
                }
            }
        }
    }

    /**
     * @return bool
     * The purpose of this is to guess if an image is in the production catalog to improve performance without having to fallback through the archives.
     * If the status makes it seem like is has not been proofed, then we only search the CIP production catalog and not all the archives as well.
     */
    public function isInActiveProduction()
    {
        $status = $this->production_status;

        if (empty($status)) {
            if (empty($this->status_arr) && !$this->status_arr_attempted) {
                $this->get_card_panel_production_info();
            }

            if (!empty($this->status_arr)) {
                $status = $this->status_arr['status'];
            }
        }

        return (stripos($status, 'pending') !== false
            || stripos($status, 'never proofed') !== false
            || stripos($status, 'source') !== false);
    }

    protected function get_production_status()
    {
        $prodStatus = '';

        if ($this->dnc === DNCStatus::AllDNC) {
            $prodStatus = '<font style="color: red">DNC</font>';
        } else if (!$this->card_active) {
            $prodStatus .= ' <font style="color: red">Inactive</font>';
        } else if (!empty($this->status_arr)) {
            $prodStatus = $this->status_arr['status'];
        }

        $this->production_status = $prodStatus;
    }

    protected function get_source_production_status()
    {
        if ($this->source_from_sell_sheet) {
            $this->source_production_status = 'None: Sell Sheet';
        } else if ($this->is_pickup && $this->pickup_image_obj && $this->pickup_image_obj->dnc === DNCStatus::AllDNC) {
            $this->source_production_status = '<font style="color: red">DNC</font>';
        } else if ($this->is_pickup && $this->pickup_image_obj && !$this->pickup_image_obj->card_active) {
            $this->source_production_status .= ' <font style="color: red">Inactive</font>';
        } else if ($this->is_pickup && $this->pickup_image_obj && !empty($this->pickup_image_obj->status_arr)) {
            $this->source_production_status = $this->pickup_image_obj->status_arr['status'];
        } else if ($this->is_pickup && $this->image_name == $this->pickup_image_name) {
            $this->source_production_status = 'PU Self Error';
        } else {
            $this->source_production_status = '';
        }
    }

    protected function get_pickup_status($avoid_pu_image_object_overhead = false)
    {
        $pu_img_popup_link = "<span id='puimgpopup-{$this->pickup_image}' class='card_image_popup_display_image_name blue_img_link'>{$this->pickup_image}</span>";
        $this->source_rex_status = 'Not received';
        $is_copied = $this->is_image_pickup_copied();

        if (!$avoid_pu_image_object_overhead) {
            $this->get_pickup_from_obj();
        }

        if ($is_copied) {
            $this->pickup_info_str = "Has been pickedup - Source: {$pu_img_popup_link}";
            $this->pickup_status_ = 'copied';
        } else {
            $this->pickup_info_str = "Not pickedup yet - Source: {$pu_img_popup_link}";
            $this->pickup_status_ = 'not_copied';

            if (!$avoid_pu_image_object_overhead) {
                if ($this->pickup_image_obj) {
                    $this->pickup_info_str .= " {$this->pickup_image_obj->status}";
                } else {
                    $this->pickup_info_str .= " Not found in CF";
                }
            }
        }
    }

    protected function get_pickup_from_obj()
    {
        if ((!isset(self::$images_examined[$this->pickup_image_name])
                && isset($this->dont_follow_pu[$this->pickup_image_name]))
            || ($this->maxPuLevel !== null && $this->maxPuLevel <= $this->puLevel)) {
            $this->pickup_image_obj = null;
            return false;
        }

        if (!$this->pickup_image_obj) {
            if (isset(self::$images_examined[$this->pickup_image_name])) {
                $this->pickup_image_obj = self::$images_examined[$this->pickup_image_name];
            } else {
                $res = self::fetchByImageName($this->pickup_image_name);

                if (mysql_num_rows($res)) {
                    $this->pickup_image_obj = new CardImagesNoZ(mysql_fetch_assoc($res));
                    $this->pickup_image_obj->maxPuLevel = $this->maxPuLevel;
                    $this->pickup_image_obj->puLevel = $this->puLevel + 1;
                }
            }
        }

        if ($this->pickup_image_obj) {
            if (!$this->pickup_image_obj->has_been_built) {
                $this->pickup_image_obj->build_dependent(substr($this->pickup_image_name, 0, 6), $this->dont_follow_pu);
            }

            $this->source_rex_status = $this->pickup_image_obj->rex_status;
            $this->source_received_date_str = $this->format_date($this->pickup_image_obj->image_received);

            if ($this->source_received_date_str === '12/31/69' || empty($this->source_received_date_str)) {
                $this->source_received_date_str = '';
            }
        } else if ($this->is_image_in_cumulus($this->pickup_image_name)) {
            $this->source_rex_status = 'Received';
            $this->fetch_source_received_date($this->pickup_image_name);
        } else {
            return false;
        }

        return true;
    }

    protected function fetch_source_received_date($image_name)
    {
        $this->source_received_date_str = '';
        $cumulusCIPProperties = CumulusCIPFuncs::searchAssetPropertiesFromName($image_name);

        if ($cumulusCIPProperties) {
            $recordCreationDate = $cumulusCIPProperties->getRecordCreated();

            if ($recordCreationDate) {
                $time = strtotime($recordCreationDate);

                if ($time) {
                    $this->source_received_date_str = date('n/j/y', $time);
                }
            }
        }
    }

    public function check_if_staged()
    {
        if ($this->getIsTPIA()) {
            $this->is_staged = $this->getTPIA()->getIsStaged();
        } else {
            $this->is_staged = false;
            $cumulusCIPProperties = CumulusCIPFuncs::searchAssetPropertiesFromName($this->image_name, $this->isInActiveProduction());

            if ($cumulusCIPProperties) {
                $this->is_staged = $cumulusCIPProperties->getStaged();
            }
        }

        return $this->is_staged;
    }

    protected function format_date($dt)
    {
        return date("n/j/y", strtotime($dt));
    }

    // can currently only be used after get_essential_vars()
    public function get_cropster_status($includeDateCropped = true)
    {
        $hideFromPickupType = false;

        if ($this->getIsTPIA()) {
            $tpiaPickupType = $this->getTPIA()->getPickupType();
            // all pickup types, except RM, should show hidden from cropster, because rm is the only one that will get cropped post-pickup
            if (!empty($tpiaPickupType) && $tpiaPickupType !== CardImagesCumulusData::PICKUP_TYPE_RM) {
                $hideFromPickupType = true;
            }
        }

        if (!empty($this->hide_from_cropster) || $hideFromPickupType) {
            $this->cropster_status_str = 'Hidden';
        } else if (!empty($this->cropster_data)) {
            $this->cropster_status_str = 'Cropping Data Received';

            if ($includeDateCropped) {
                $this->cropster_status_str .= ' ' . $this->get_last_date_cropped();
            }
        } else if ($this->is_pickup && !empty($this->is_pipped)) {
            $this->cropster_status_str = "PU Pip'd - Cropping Not Req";
        } else if ($this->dnc) {
            $this->cropster_status_str = 'DNC - Cropping Not Req';
        } else if ($this->is_pickup_card) {
            $this->cropster_status_str = 'PU Card - Cropping Not Req';
        } else {
            if (!empty($this->override_frame_name)) {
                $frame_name = $this->override_frame_name;
            } else {
                if ($this->card_panel_side === 'F') {
                    if ($this->orientation === 'V' || $this->orientation === 'L')
                        $frame_name = $this->default_frame_front_vertical;
                    else
                        $frame_name = $this->default_frame_front_horizontal;
                } else {
                    if ($this->orientation === 'V' || $this->orientation === 'L')
                        $frame_name = $this->default_frame_back_vertical;
                    else
                        $frame_name = $this->default_frame_back_horizontal;
                }
            }

            if (!strlen(trim($frame_name))
                || !file_exists(PATH_CROPSTER_FRAMES . '\\' . $this->project_code . '\\' . $frame_name)) {
                $this->cropster_status_str = 'Cropping Req - No Frame';
            } else if (($this->is_pickup && $this->pickup_status_ === 'copied') || (!$this->is_pickup && $this->is_received)) {
                $this->cropster_status_str = 'Cropping Req - Cropster Ready';
            } else {
                $this->cropster_status_str = 'Cropping Req - Not Ready';
            }
        }

        $crop_lock_prop = "cropster_lock_{$this->card_panel_side_long}";
        if ($this->{$crop_lock_prop}) {
            $this->cropster_status_str .= " (<span title='Cropster is currently locked' class='cropster_lock_prop crop_locked'>L</span>)";
        } else {
            $this->cropster_status_str .= " (<span title='Cropster is currently unlocked' class='cropster_lock_prop crop_unlocked'>UL</span>)";
        }

        if (stripos($this->cropster_status_str, 'Cropping Req') === false)
            $this->needs_crop = false;
        else
            $this->needs_crop = true;
    }

    public function get_last_date_cropped()
    {
        if (!empty($this->cropster_dt))
            $this->cropster_dt_disp = date("m/d/y", strtotime($this->cropster_dt));

        return $this->cropster_dt_disp;
    }

    // this function checks to see if THIS image, which is a pickup has been copied yet
    // it does not follow the actual pickup path to the source image
    // use get_pickup_from_obj() then build_dependent()
    public function is_image_pickup_copied()
    {
        return $this->is_image_in_cumulus($this->image_name);
    }

    protected function is_image_in_cumulus($image_name)
    {
        if ($this->getIsTPIA()) {
            $image_found = $this->getTPIA()->getIsReceived();
        } else {
            $image_found = CumulusCIPFuncs::searchInfoFromName($image_name, $this->isInActiveProduction());
        }

        return (bool)$image_found;
    }

    public static function split_image_name($img)
    {
        $arr = array();
        $arr['project_code'] = substr($img, 0, 6);
        $arr['topps_card_id'] = substr($img, 7, 4);
        $arr['panel_code'] = substr($img, 11, 1);
        $arr['card_panel_side'] = substr($img, 12, 1);
        $arr['image_position'] = substr($img, 13, 1);
        return $arr;
    }

    public static function getReportSourceImageStatus(CardImagesNoZ $image)
    {
        if ($image->getIsTPIA() && $image->getTPIA()->getIsPickup()) {
            $status_col = $image->getTPIA()->getSourceStatus();
        } else {
            if ($image->is_pickup && $image->pickup_image_obj) {
                $status_col = $image->pickup_image_obj->get_received_status_and_date();
            } else {
                $status_col = (string)($image->source_rex_status);

                if (!empty($image->source_received_date_str)) {
                    $status_col .= " {$image->source_received_date_str}";
                }
            }
        }

        return $status_col;
    }

    public $originalSLPickup;
    public $hasSLPickupOSLEChange;

    public function findOriginalSLPickup()
    {
        $this->originalSLPickup = $this->pu_image;
        $this->hasSLPickupOSLEChange = false;

        $lastSLUploadIdRes = mysql_query("SELECT sl.id 
            FROM subject_lists sl 
            INNER JOIN projects pr ON sl.project_id = pr.id 
            WHERE pr.code = '{$this->project_code}' 
              AND sl.completed_upload = 1 
              AND sl.faulty = 0
              AND sl.osle_download = 0
            ORDER BY sl.id DESC 
            LIMIT 1");

        $lastSLUploadIdRow = mysql_fetch_assoc($lastSLUploadIdRes);

        if ($lastSLUploadIdRow) {
            $colName = 'pickup_image_front';

            if ($this->card_panel_side === 'B') {
                $colName = 'pickup_image_back';
            }

            $lastOSLEHistoryRes = mysql_query("SELECT osle.changed_from puNameOriginalSL
                FROM osle_history osle 
                INNER JOIN card_subjects cs ON osle.subject_id = cs.id
                INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                INNER JOIN card_images ci ON ci.card_panel_id = cp.id 
                                                 AND ci.card_subject_number = cs.subject_number
                WHERE 
                    ci.id = {$this->id} 
                    AND osle.sl_id = {$lastSLUploadIdRow['id']}
                    AND osle.column_name = '{$colName}'
                ORDER BY osle.id
                LIMIT 1");

            $lastOSLEHistoryRow = mysql_fetch_assoc($lastOSLEHistoryRes);

            if ($lastOSLEHistoryRow && $lastOSLEHistoryRow['puNameOriginalSL']) {
                $this->originalSLPickup = $lastOSLEHistoryRow['puNameOriginalSL'];
                $this->hasSLPickupOSLEChange = true;
            }
        }
    }

    public function isPickupConflict()
    {
        $this->findOriginalSLPickup();

        if (empty($this->originalSLPickup) && !$this->hasSLPickupOSLEChange) {
            return false;
        }

        $puNameInferred = str_replace('*', '', $this->pickup_image);
        $originalSLPickup = str_replace('*', '', $this->originalSLPickup);
        $puNameCardImageRecord = str_replace('*', '', $this->pu_image);

        if ($puNameInferred !== $originalSLPickup) {
            return "{$puNameInferred} - SL: {$originalSLPickup}";
        }

        if ($puNameInferred !== $puNameCardImageRecord) {
            return "{$puNameInferred} - CF Img: {$puNameCardImageRecord}";
        }

        return false;
    }

    /**
     * @param CardImagesNoZ $image
     * @param $subset
     * @param bool $show_licensor_link
     * @return string
     */
    public static function display_image_as_report_row($image,
                                                       $subset,
                                                       $show_licensor_link = false)
    {
        $image_name_split = self::split_image_name($image->image_name);
        $topps_card_id = $image_name_split['topps_card_id'];
        $licensor_link = '';
        $source_subset = $image->get_source_subset_name();
        $class = '';
        $show_annos_on_click = '';
        $show_annos_info = '';

        if ($image->is_staged) {
            $staged = " (<span title='Image is staged' class='image_is_staged'>S</span>)";
        } else {
            $staged = '';
        }

        if ($image->getIsTPIA()) {
            $tpia = " (TPIA) ";
        } else {
            $tpia = "";
        }

        if ($image->source_production_status === 'Approved') {
            $class .= ' green_color_text';
        }

        $status_col = self::getReportSourceImageStatus($image);
        $tpia_pickup_status_col = '';
        $tpiaPickupType = '';
        $conflict = '';

        if ($image->getIsTPIA() && $image->getTPIA()->getIsPickup()) {
            $tpia_pickup_status_col = $image->getTPIA()->getSourceStatus();
            $tpiaPickupType = $image->getTPIA()->getPickupType();
        }

        $hasConflict = $image->isPickupConflict();

        if ($hasConflict !== false) {
            $conflict = " <span style='color: #df2c26;' title='{$hasConflict}'>Conflict</span>";
        }

        $tpia_pickup_status_col = trim($tpia_pickup_status_col);

        if ($image->source_production_status === 'Pending Revised Composition'
            && $image->is_pickup
            && $image->pickup_image_obj) {
            $show_annos_on_click .= ' show_annotations_on_click';
            $show_annos_info .= " cpsinfo_{$image->pickup_image_obj->card_panel_id}_{$image->pickup_image_obj->card_panel_side}";
        }

        if ($subset && $subset['proof_by_board']) {
            $board_col = "<td><a target='_blank' href='SubsetImagesInfo.php?viewType=board&project_id={$image->project_code}&board={$image->board}'>{$image->board}</a></td>";
        } else {
            $board_col = '';
        }

        $row_class = '';

        if ($image->dnc) {
            $dnc_row = " <span class='is_dnc_row'>DNC</span>";
            $row_class .= ' dnc_row_hilight';
        } else {
            $dnc_row = '';
        }

        if ($image->getIsTPIA()) {
            $row_class .= ' is_tpia';

            if (!empty($tpia_pickup_status_col)) {
                $row_class .= ' has_tpia_pickup_status';
            }
        }

        if ($image->is_pickup_card) {
            $pu_card_desc = ' <span style="color: #df2c26;">PUC (' . $image->pickup_card . ')</span>';
        } else {
            $pu_card_desc = '';
        }

        $statusDesc = $image->get_received_status_and_date();
        if (stripos($statusDesc, 'rejected') !== false) {
            $statusDesc = str_ireplace('rejected', "<span class='image-status-rejected'>Rejected</span>", $statusDesc);
        }

        if ($show_licensor_link === true) {
            $licPanelDisp = ($image->panel_code === 'A') ? '' : $image->panel_code;
            $panelSide = ($image->card_panel_side === 'F') ? 'FR' : 'BK';
            $licensor_link = " <a class='view_licensor' href=\"../Dashboard/ShowLicensor.php?name={$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}\"><img class='view_licensor_image' src='../images/eye2.png'/></a>";
        }

        $cps_source_proof_returned_date = $image->get_source_cps_return_date();
        if (!empty($cps_source_proof_returned_date)) {
            $cps_source_proof_returned_date = ' ' . $cps_source_proof_returned_date;
        }

        $sourceImageName = $image->pickup_image;

        if (!empty($tpiaPickupType) && !empty($sourceImageName)) {
            $sourceImageName .= " ({$tpiaPickupType})";
        }

        return "<tr class='{$row_class}' data-panel='{$image->panel_code}' data-side='{$image->card_panel_side}' data-position='{$image->image_position}' data-board='{$image->board}' data-toppscardid='{$topps_card_id}' data-tpiapustatus='{$tpia_pickup_status_col}'>
                  <td><b>{$image->image_name}</b>{$dnc_row}{$licensor_link}</td>
                  {$board_col}
                  <td>" . $statusDesc . "{$staged}{$tpia}</td>
                  <td title='{$image->last_retouching_user_str}'>{$image->last_retouching_date_str}{$pu_card_desc}</td>
                  <td>{$image->cropster_status_str}</td>
                  <td>{$image->production_status}</td>
                  <td class='source_subset{$class}'>{$source_subset}</td>
                  <td class='source_image_name{$class}'>{$sourceImageName}{$conflict}</td>
                  <td class='{$class}'>{$status_col}</td>
                  <td id='{$show_annos_info}' class='{$class}{$show_annos_on_click}'>{$image->source_production_status}{$cps_source_proof_returned_date}</td>
              </tr>";
    }

    public function get_source_cps_return_date()
    {
        $date = '';
        if ($this->is_pickup && $this->pickup_image_obj && !empty($this->pickup_image_obj->status_arr)) {
            $latest_psp = CardPanelSide::get_all_proof_cps($this->pickup_image_obj->card_panel_id,
                $this->pickup_image_obj->card_panel_side, true);
            if ($latest_psp) {
                $time = null;
                if ($latest_psp['date_checked_in']
                    && $latest_psp['date_checked_in'] !== '0000-00-00 00:00:00') {
                    $time = strtotime($latest_psp['date_checked_in']);
                }
                if (!$time) {
                    if ($latest_psp['date_published']
                        && $latest_psp['date_published'] !== '0000-00-00 00:00:00') {
                        $time = strtotime($latest_psp['date_published']);
                    }
                }
                if ($time) {
                    $date = date('n/j/y', $time);
                }
            }
        }
        return $date;
    }

    /**
     * @param CardImagesNoZ $image
     * @param $subset
     * @param bool $show_licensor_link
     * @return string
     */
    public static function display_image_as_pu($image, $subset, $show_licensor_link = false, $pu_image, $pickup_image_changed_dt, $read, $side)
    {


        // echo "<pre>";
        // var_dump($image->id);//die;

        $card_image_id = intval($image->id);

        $image_name_split = self::split_image_name($image->image_name);
        $topps_card_id = $image_name_split['topps_card_id'];
        $licensor_link = '';
        $source_subset = $image->get_source_subset_name();
        $class = '';
        $show_annos_on_click = '';
        $show_annos_info = '';

        if ($image->is_staged)
            $staged = " (<span title='Image is staged' class='image_is_staged'>S</span>)";
        else
            $staged = '';

        if ($image->getIsTPIA()) {
            $tpia = " (TPIA) ";
        } else {
            $tpia = "";
        }

        if ($image->source_production_status == 'Approved') {
            $class .= ' green_color_text';
        }

        $status_col = self::getReportSourceImageStatus($image);
        $tpia_pickup_status_col = '';
        $tpiaPickupType = '';

        if ($image->getIsTPIA() && $image->getTPIA()->getIsPickup()) {
            $tpia_pickup_status_col = $image->getTPIA()->getSourceStatus();
            $tpiaPickupType = $image->getTPIA()->getPickupType();
        }

        $tpia_pickup_status_col = trim($tpia_pickup_status_col);

        if ($image->source_production_status == 'Pending Revised Composition'
            && $image->is_pickup && $image->pickup_image_obj) {
            $show_annos_on_click .= ' show_annotations_on_click';
            $show_annos_info .= " cpsinfo_{$image->pickup_image_obj->card_panel_id}_{$image->pickup_image_obj->card_panel_side}";
        }

        //Update Board in Cumulus

        // var_dump($subset);die;
        if ($subset['proof_by_board'])
            $board_col = "<td>{$image->board} <img id='board_{$image->id}' data-board='{$image->image_name}' class='update_board_cumulus' src='../images/override.png' title='Update Board in Cumulus'/></td>";
        else
            $board_col = '';

        $row_class = '';

        if ($image->dnc) {
            $dnc_row = " <span class='is_dnc_row'>DNC</span>";
            $row_class .= ' dnc_row_hilight';
        } else {
            $dnc_row = '';
        }

        if ($image->getIsTPIA()) {
            $row_class .= ' is_tpia';

            if (!empty($tpia_pickup_status_col)) {
                $row_class .= ' has_tpia_pickup_status';
            }
        }

        if ($image->is_pickup_card) {
            $pu_card_desc = ' <span style="color: #df2c26;">PUC (' . $image->pickup_card . ')</span>';
        } else {
            $pu_card_desc = '';
        }

        $statusDesc = $image->get_received_status_and_date();

        if (stripos($statusDesc, 'rejected') !== false) {
            $statusDesc = str_ireplace('rejected', "<span class='image-status-rejected'>Rejected</span>", $statusDesc);
        }

        if ($show_licensor_link === true) {
            $licPanelDisp = ($image->panel_code === 'A') ? '' : $image->panel_code;
            $panelSide = ($image->card_panel_side === 'F') ? 'FR' : 'BK';
            $licensor_link = " <a class='view_licensor' href=\"../Dashboard/ShowLicensor.php?name={$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}\"><img class='view_licensor_image' src='../images/eye2.png'/></a>";
        }

        $cps_source_proof_returned_date = $image->get_source_cps_return_date();
        if (!empty($cps_source_proof_returned_date)) {
            $cps_source_proof_returned_date = ' ' . $cps_source_proof_returned_date;
        }

        $sourceImageName = $image->pickup_image;

        if (!empty($tpiaPickupType) && !empty($sourceImageName)) {
            $sourceImageName .= " ({$tpiaPickupType})";
        }


        $method = '';
        $update_TPIA = '';
        $image_card = array();
        $res = self::fetchByCardPanelIdId($image->card_panel_id);
        if ($a = mysql_num_rows($res)) {

            while ($image_c = mysql_fetch_assoc($res)) {
                array_push($image_card, $image_c);
            }

            $card_image_id = new CardImagesNoZ(mysql_fetch_assoc($res));
			$card_id = $image_card[0]["id"];
            // echo '<pre>';
            // var_dump($image_card);
            $update_TPIA = "<img id='$card_id' class='update_image_tpia' src='../images/override.png' title='Update Data in TPIA'/>";
        }


//DEV FROM TPIA
        if (isset($sourceImageName) && ($read == 2 || $read == 3 || $read == 4)) {
            $method = substr($sourceImageName, 14);

            if ((strpos($image->source_production_status, 'Inactive') === false) && ($statusDesc != "Not received")) {
                if (trim($method) == '**' || trim($method) == '(SE)') {
                    $method = "PU:SE";
                } elseif (trim($method) == '*' || trim($method) == '(CROP)') {
                    $method = "PU:CROP";
                } else if (trim($method) == '' || trim($method) == '(RM)') {
                    $method = "PU:RM";
                }
            } else {
                $method = "PU:ALL";
            }
        }
//DEV END FROM TPIA
//DEV FROM SL

        if (isset($image_card[$image->image_position - 1])) {
            $card_image_id = $image_card[$image->image_position - 1];
        } else {
            $card_image_id = $image_card[0];
        }


        $getSubjectsRes1 = mysql_query("        
                                SELECT 
                                card_subjects.id as cs_id,
                                card_subjects.pickup_image_front,   
                                card_subjects.pickup_image_back,        
                                card_panels.card_id,
                                projects.code,
                                cards.topps_card_id,
                                subset_panels.panel_code,
                                card_subjects.subject_number,
                                cards.id,
                                subset_panels.num_images_front,
                                subset_panels.num_images_back

                                from card_subjects
                                inner join card_panels on card_panels.id = card_subjects.card_panel_id
                                inner join cards on cards.id = card_panels.card_id
                                inner join subset_panels on subset_panels.id = card_panels.subset_panel_id
                                inner join subsets on subsets.id = subset_panels.subset_id
                                inner join components on components.id = subsets.component_id
                                inner join projects on projects.id = components.project_id					

                                WHERE 
                                    subset_panels.subset_id      = subsets.id AND
                                    subset_panels.id            = card_panels.subset_panel_id  AND
                                    card_subjects.card_panel_id  = card_panels.id AND
                                    card_subjects.inactive  NOT LIKE '1' AND
                                    card_subjects.id = '{$card_image_id['id']}' ");
        // card_subjects.id = '{$card_image_id->id}' ");

        $subjectListRow1 = mysql_fetch_assoc($getSubjectsRes1);


        $sin = explode("/", $subjectListRow1['pickup_image_front']);
        $back = explode("/", $subjectListRow1['pickup_image_back']);

        if (count($sin) == 1) {
            $img_pu = trim($sin[0]);
        } else {
            $pos = $image->image_position - 1;
            $img_pu = trim($sin[$pos]);
        }
        if ($side == 'B' && $subjectListRow1['pickup_image_back'] != '') {
            if (count($back) == 1) {
                $img_pu = trim($back[0]);
            } else {
                $pos = $image->image_position - 1;
                $img_pu = trim($back[$pos]);
            }

            // $img_pu = trim($subjectListRow1['pickup_image_back']);
        }

        if (isset($img_pu)) {
            $method = substr($img_pu, 14);
            if ((strpos($image->source_production_status, 'Inactive') === false) && ($statusDesc != "Not received")) {
                if (trim($method) == '*') {
                    $method = "PU:CROP";
                } else if (trim($method) == '**') {
                    $method = "PU:SE";
                } else if (trim($method) == '') {
                    $method = "PU:RM";
                }
            } else {
                $method = "PU:ALL";
            }
        }
//DEV END FROM SL

        $show_pu = '';
        $read_pu = '';
        if ($read == '' || $read == 1) {
            $show_pu = $img_pu;
            $read_pu = 'SL';
        } elseif ($read == 2) {

            $show_pu = $sourceImageName;
            $read_pu = 'TPIA';
        } elseif ($read == 3) {
            if ($img_pu != ''){
                $show_pu = $img_pu;
                $read_pu = 'SL';
            }else{
                $show_pu = $sourceImageName;
                $read_pu = 'TPIA';
            }
        } elseif ($read == 4) {
            if ($sourceImageName != ''){
                $show_pu = $sourceImageName;
                $read_pu = 'TPIA';
            }
        } elseif ($read == 5) {
            if ($image->image_name != $image->pickup_image_name) {
                $imagesGP = $image->get_pu_child();
                $imageGP = $imagesGP->pickup_image;
                $show_pu = $imageGP;
                $read_pu = 'TPIA';
            } else {
                $show_pu = $img_pu;
                $read_pu = 'SL';
            }
        } else {
            $show_pu = $img_pu;
            $read_pu = 'SL';
        }

        // $show_pu = $img_pu;
        $disabled = 'checked';

        $name = explode("|", $image->status_arr['name']);

        
        if ($image->image_position == 1) {
            $image_status_name = $name[0];
        } elseif ($image->image_position == 2) {
            $image_status_name = $name[1];
        } elseif ($image->image_position == 3) {
            $image_status_name = $name[2];
        } elseif ($image->image_position == 4) {
            $image_status_name = $name[3];
        }

        $assigned_TPIA = $image->cropster_status_str;
        if(strpos($image->cropster_status_str, 'ropping Data Received') > 0  && $image->receivedStatus == 'Not received'){

            $select = "SELECT id, record_name FROM cumulus_queue.pre_approved_cropster WHERE NameNoExt = '".$image->image_name."'";
            $data = mysql_fetch_assoc(mysql_query($select));
            $select2 = "SELECT id, record_name FROM cumulus_queue.action_queue WHERE image_name = '".$image->image_name."'";
            $data2 = mysql_fetch_assoc(mysql_query($select2));

            if($data2["id"] == '' || !isset($data2["id"])){
                // $assigned_TPIA = 'Not assigned in TPIA/ No Cropping Data, '.$image->cropster_status_str;
                $assigned_TPIA = 'In Queue/ '.$image->cropster_status_str;
            }elseif($data["id"] == '' || !isset($data["id"])){
                $assigned_TPIA = 'Not assigned in TPIA/ No Cropping Data';
            }else{
                $assigned_TPIA = "<img class='send_email_dev' data-img='".$image->image_name."' data-record='".$data["record_name"]."' src='../images/work.png' title='Send Email to DEV' style='width: 18px;'/> Needs attention,".$image->cropster_status_str ;
            }
        }

        return "<tr class='{$row_class}' data-panel='{$image->panel_code}' data-method='{$method}' data-side='{$image->card_panel_side}' data-position='{$image->image_position}' data-board='{$image->board}' data-toppscardid='{$topps_card_id}' data-tpiapustatus='{$tpia_pickup_status_col}' data-status='{$image->receivedStatus}' data-read='{$read_pu}'>
                  <td><span style='display:none;' class='idTPIA' id='{$card_image_id["id"]}'>{$card_image_id["id"]}</span><input type='checkbox' id='{$image->image_name}={$show_pu}/{$read_pu}' class='checkbox-case' data-tpia={$card_id} data-imgname='{$image->image_name}' data-tcfID='{$image->id}' {$disabled}/></td>
                  <td><b>{$image->image_name}</b>{$dnc_row}{$licensor_link}</td>
                  {$board_col}
                  <td>{$update_TPIA} {$image_status_name} @ {$image->status_arr['team']}</td>
                  <td  class='receivedStatus'>" . $statusDesc . "{$staged}{$tpia}<span id='image_status' style='display:none;'>{$image->receivedStatus}</span></td>
                  <td title='{$image->last_retouching_user_str}'>{$image->last_retouching_date_str}{$pu_card_desc}</td>
                  <td>{$assigned_TPIA}</td>
                  <td>{$image->production_status}</td>
                  <td class='source_subset{$class}'>{$source_subset}</td>
                  <td class='source_image_name{$class}'> $show_pu </td>
                  <td class='{$class}'>{$status_col}</td>
                  <td id='{$show_annos_info}' class='{$class}{$show_annos_on_click}'>{$image->source_production_status}{$cps_source_proof_returned_date}</td>
                  
              </tr>";
    }


    /**
     * @param CardImagesNoZ $image
     * @param $subset
     * @param bool $show_licensor_link
     * @return string
     */
    public static function display_image_as_staged($image, $subset, $show_licensor_link = false, $pu_image, $pickup_image_changed_dt, $read, $side)
    {

        $image_name_split = self::split_image_name($image->image_name);
        $topps_card_id = $image_name_split['topps_card_id'];
        $licensor_link = '';
        $class = '';
        $show_annos_on_click = '';
        $show_annos_info = '';

        if ($image->is_staged)
            $staged = " (<span title='Image is staged' class='image_is_staged'>S</span>)";
        else
            $staged = '';

        if ($image->getIsTPIA()) {
            $tpia = " (TPIA) ";
        } else {
            $tpia = "";
        }

        if ($image->source_production_status == 'Approved') {
            $class .= ' green_color_text';
        }

        $tpia_pickup_status_col = '';
        $tpiaPickupType = '';

        if ($image->getIsTPIA() && $image->getTPIA()->getIsPickup()) {
            $tpia_pickup_status_col = $image->getTPIA()->getSourceStatus();
            $tpiaPickupType = $image->getTPIA()->getPickupType();
        }

        $tpia_pickup_status_col = trim($tpia_pickup_status_col);

        if ($image->source_production_status == 'Pending Revised Composition'
            && $image->is_pickup && $image->pickup_image_obj) {
            $show_annos_on_click .= ' show_annotations_on_click';
            $show_annos_info .= " cpsinfo_{$image->pickup_image_obj->card_panel_id}_{$image->pickup_image_obj->card_panel_side}";
        }

        $row_class = '';

        if ($image->dnc) {
            $dnc_row = " <span class='is_dnc_row'>DNC</span>";
            $row_class .= ' dnc_row_hilight';
        } else {
            $dnc_row = '';
        }

        if ($image->getIsTPIA()) {
            $row_class .= ' is_tpia';

            if (!empty($tpia_pickup_status_col)) {
                $row_class .= ' has_tpia_pickup_status';
            }
        }

        if ($image->is_pickup_card) {
            $pu_card_desc = ' <span style="color: #df2c26;">PUC (' . $image->pickup_card . ')</span>';
        } else {
            $pu_card_desc = '';
        }

        $statusDesc = $image->get_received_status_and_date();

        if (stripos($statusDesc, 'rejected') !== false) {
            $statusDesc = str_ireplace('rejected', "<span class='image-status-rejected'>Rejected</span>", $statusDesc);
        }

        if ($show_licensor_link === true) {
            $licensor_link = "<img id='{$image->image_name}' style='width:60px' class='mb-2 card-img' src=\"https://toppscardfactory.rex3.com/api/getCropsterImage64.php?imageName={$image->image_name}\"";
        }

        $cps_source_proof_returned_date = $image->get_source_cps_return_date();
        if (!empty($cps_source_proof_returned_date)) {
            $cps_source_proof_returned_date = ' ' . $cps_source_proof_returned_date;
        }

        $sourceImageName = $image->pickup_image;

        if (!empty($tpiaPickupType) && !empty($sourceImageName)) {
            $sourceImageName .= " ({$tpiaPickupType})";
        }

        $card_image_id = intval($image->id);


        $res = self::fetchByCardPanelIdId($image->card_panel_id);
        if (mysql_num_rows($res)) {
            $card_image_id = new CardImagesNoZ(mysql_fetch_assoc($res));
        }


        $disabled = 'checked';


        $file_name = '\\\\192.168.14.195\\XMPieStorage\\' . $image->project_code . '\\raw\\' . $image->image_name . '.psd';
        $file_date = '';
        $file_name_silo = '\\\\192.168.14.195\\XMPieStorage\\' . $image->project_code . '\\raw\\' . $image->image_name . '_silo.psd';
        $file_date_silo = '';

        if (file_exists($file_name)) {
            $file_date = date("m/d/Y H:i:s.", filectime($file_name));
        }
        if (file_exists($file_name_silo)) {
            $file_date_silo = date("m/d/Y H:i:s.", filectime($file_name_silo));
        }

        return "<tr class='{$row_class}' data-panel='{$image->panel_code}'  data-side='{$image->card_panel_side}' data-position='{$image->image_position}'  data-toppscardid='{$topps_card_id}'>
            <td><span style='display:none;' class='idTPIA' id='{$card_image_id->id}' data-name='{$image->image_name}' >{$card_image_id->id}</span><input type='checkbox' id='{$image->image_name}' class='checkbox-case' {$disabled}/></td>
            <td>{$dnc_row}{$licensor_link}</td>
            <td><b>{$image->image_name}</b></td>
            <td>" . $statusDesc . "{$staged}{$tpia}</td>
            <td>{$image->last_retouching_date_str}{$pu_card_desc}</td>
            <td><b>{$image->image_name}.psd</b> - {$file_date} <br> <b>{$image->image_name}_silo.psd</b> - {$file_date_silo}</td>
            
        </tr>";
    }


    //DEV LICENSOR


    public static function getImageLicensorDisplay($subset)
    {

        $q = "SELECT
                                    ci.*,
                                    sp.panel_code,
                                    sp.default_frame_front_vertical,
                                    sp.default_frame_back_vertical,
                                    sp.default_frame_front_horizontal,
                                    sp.default_frame_back_horizontal,
                                    cp.orientation,
                                    cp.board,
                                    cp.cropster_lock_front,
                                    cp.cropster_lock_back,
                                    cp.pickup_card_front,
                                    cp.pickup_card_back,
                                    ca.active AS card_active,
                                    ca.do_not_compose dnc,
                                    ci.pickup_image AS pu_image,
                                    topps_card_id,
                                    cs.team,
                                    CONCAT(cs.first_name, cs.last_name) As full_name,
                                    cs.card_number,
                                    su.id as subset_id,
                                    su.name as subsets_name,
                                    su.rampage_name,
                                    co.name as componente_name,
                                    sp.num_images_back
                                   
                                FROM subset_panels sp
                                LEFT JOIN card_panels cp ON sp.id = cp.subset_panel_id
                                LEFT JOIN card_images ci ON cp.id = ci.card_panel_id
                                LEFT JOIN cards ca ON cp.card_id = ca.id 
                                LEFT JOIN card_subjects cs ON cs.card_panel_id = cp.id
                                INNER JOIN subsets su ON sp.subset_id = su.id
                                INNER JOIN components co ON su.component_id = co.id
             WHERE sp.subset_id={$subset} 
             ORDER BY topps_card_id ASC"; //  ORDER BY sp.panel_code ASC


                /*                
                            AND ca.active=1
                */

        return mysql_query($q);
    }

    public static function getImageLicensorByBoard($projectId, $board)
    {
        $q = "SELECT
                    ci.*,
                    sp.panel_code,
                    sp.default_frame_front_vertical,
                    sp.default_frame_back_vertical,
                    sp.default_frame_front_horizontal,
                    sp.default_frame_back_horizontal,
                    cp.orientation,
                    cp.board,
                    cp.cropster_lock_front,
                    cp.cropster_lock_back,
                    cp.pickup_card_front,
                    cp.pickup_card_back,
                    ca.active AS card_active,
                    ca.do_not_compose dnc,
                    ci.pickup_image AS pu_image,
                    topps_card_id,
                    cs.team,
                    CONCAT(cs.first_name, cs.last_name) As full_name,
                    cs.card_number, 
                    su.id as subset_id,
                    su.name as subsets_name,
                    su.rampage_name,
                    co.name as componente_name
                FROM subset_panels sp
                LEFT JOIN card_panels cp ON sp.id = cp.subset_panel_id
                LEFT JOIN card_images ci ON cp.id = ci.card_panel_id
                LEFT JOIN cards ca ON cp.card_id = ca.id 
                LEFT JOIN card_subjects cs ON cs.card_panel_id = cp.id
                INNER JOIN subsets su ON sp.subset_id = su.id
                INNER JOIN components co ON su.component_id = co.id
                INNER JOIN projects pr ON co.project_id = pr.id
                WHERE pr.id = {$projectId}
                AND (cs.board = {$board} OR cp.board = {$board})
                ORDER BY topps_card_id ASC";//AND cp.board = {$board} 

                /*                
                            AND ca.active=1
                */

        return mysql_query($q);
    }


    //DEV Pickup

    public static function getImageStatusDisplayString($subset, $side = null, $only_with_pickups = false)
    {
        $q = self::$to_select . "
             WHERE sp.subset_id={$subset}" . self::$where;

        if ($only_with_pickups) {
            $q .= " AND ci.pickup_image != '' ";
        }

        if ($side) {
            $q .= " AND ci.card_panel_side = '{$side}' ";
        }

        $q .= ' ORDER BY ci.image_name ASC';

        return mysql_query($q);
    }

    public static function getImageStatusDisplayByBoardString($projectId, $board)
    {
        $q = "SELECT
                    ci.*,
                    sp.panel_code,
                    sp.default_frame_front_vertical,
                    sp.default_frame_back_vertical,
                    sp.default_frame_front_horizontal,
                    sp.default_frame_back_horizontal,
                    cp.orientation,
                    cp.board,
                    cp.cropster_lock_front,
                    cp.cropster_lock_back,
                    cp.pickup_card_front,
                    cp.pickup_card_back,
                    ca.active AS card_active,
                    ca.do_not_compose dnc,
                    ci.pickup_image AS pu_image,
                    topps_card_id,
                    cs.team,
                    CONCAT(cs.first_name, cs.last_name) As full_name,
                    cs.card_number, 
                    su.id as subset_id,
                    su.rampage_name
                FROM subset_panels sp
                LEFT JOIN card_panels cp ON sp.id = cp.subset_panel_id
                LEFT JOIN card_images ci ON cp.id = ci.card_panel_id
                LEFT JOIN cards ca ON cp.card_id = ca.id 
                LEFT JOIN card_subjects cs ON cs.card_panel_id = cp.id
                INNER JOIN subsets su ON sp.subset_id = su.id
                INNER JOIN components co ON su.component_id = co.id
                INNER JOIN projects pr ON co.project_id = pr.id
                WHERE pr.id = {$projectId}
                AND cp.board = {$board} ";

        return mysql_query($q);
    }


    /**
     * @param CardImagesNoZ $image
     * @param $subset
     * @param bool $show_licensor_link
     * @return string
     */
    public static function display_image_as_licensor($image, $subset, $show_licensor_link = false, $pu_image, $pickup_image_changed_dt, $read, $side, $component)
    {


        // echo "<pre>";
        // var_dump($image->status_arr['name']);die;


        $image_name_split = self::split_image_name($image->image_name);
        $topps_card_id = $image_name_split['topps_card_id'];
        $licensor_link = '';
        $source_subset = $image->get_source_subset_name();
        $class = '';
        $show_annos_on_click = '';
        $show_annos_info = '';

        if ($image->is_staged)
            $staged = " (<span title='Image is staged' class='image_is_staged'>S</span>)";
        else
            $staged = '';

        if ($image->getIsTPIA()) {
            $tpia = " (TPIA) ";
        } else {
            $tpia = "";
        }

        if ($image->source_production_status == 'Approved') {
            $class .= ' green_color_text';
        }

        $status_col = self::getReportSourceImageStatus($image);
        $tpia_pickup_status_col = '';
        $tpiaPickupType = '';

        if ($image->getIsTPIA() && $image->getTPIA()->getIsPickup()) {
            $tpia_pickup_status_col = $image->getTPIA()->getSourceStatus();
            $tpiaPickupType = $image->getTPIA()->getPickupType();
        }

        $tpia_pickup_status_col = trim($tpia_pickup_status_col);

        if ($image->source_production_status == 'Pending Revised Composition'
            && $image->is_pickup && $image->pickup_image_obj) {
            $show_annos_on_click .= ' show_annotations_on_click';
            $show_annos_info .= " cpsinfo_{$image->pickup_image_obj->card_panel_id}_{$image->pickup_image_obj->card_panel_side}";
        }

        //Update Board in Cumulus
        if ($subset['proof_by_board'])
            $board_col = "<td>{$image->board} <img id='board_{$image->id}' data-board='{$image->image_name}' class='update_board_cumulus' src='../images/override.png' title='Update Board in Cumulus'/></td>";
        else
            $board_col = '';

        $row_class = '';

        if ($image->dnc) {
            $dnc_row = " <span class='is_dnc_row'>DNC</span>";
            $row_class .= ' dnc_row_hilight';
        } else {
            $dnc_row = '';
        }

        if ($image->getIsTPIA()) {
            $row_class .= ' is_tpia';

            if (!empty($tpia_pickup_status_col)) {
                $row_class .= ' has_tpia_pickup_status';
            }
        }

        if ($image->is_pickup_card) {
            $pu_card_desc = ' <span style="color: #df2c26;">PUC (' . $image->pickup_card . ')</span>';
        } else {
            $pu_card_desc = '';
        }

        $statusDesc = $image->get_received_status_and_date();

        if (stripos($statusDesc, 'rejected') !== false) {
            $statusDesc = str_ireplace('rejected', "<span class='image-status-rejected'>Rejected</span>", $statusDesc);
        }

        if ($show_licensor_link === true) {
            $licPanelDisp = ($image->panel_code === 'A') ? '' : $image->panel_code;
            $panelSide = ($image->card_panel_side === 'F') ? 'FR' : 'BK';
            $licensor_link = " <a class='view_licensor' href=\"../Dashboard/ShowLicensor.php?name={$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}\"><img class='view_licensor_image' src='../images/eye2.png'/></a>";
        }

        $cps_source_proof_returned_date = $image->get_source_cps_return_date();
        if (!empty($cps_source_proof_returned_date)) {
            $cps_source_proof_returned_date = ' ' . $cps_source_proof_returned_date;
        }

        $sourceImageName = $image->pickup_image;

        if (!empty($tpiaPickupType) && !empty($sourceImageName)) {
            $sourceImageName .= " ({$tpiaPickupType})";
        }

        $card_image_id = intval($image->id);

        $method = '';
        $update_TPIA = '';
        $res = self::fetchByCardPanelIdId($image->card_panel_id);
        if (mysql_num_rows($res)) {
            $card_image_id = new CardImagesNoZ(mysql_fetch_assoc($res));
            $update_TPIA = "<img id='$card_image_id->id' class='update_image_tpia' src='../images/override.png' title='Update Data in TPIA'/>";
        }


        $cropster_img = "<img id='{$image->image_name}' style='width:140px; margin-top: 8px;' class='mb-2 card-img' src=\"http://170.55.134.215/{$image->project_code}/{$image->project_code}_Forms/images/{$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}.jpg\" alt='{$image->status_arr['name']}'/>";


        // echo '<pre>';
        // var_dump($image);die;

        return "<div class='col-sm-12 col-md-4 col-lg-2 div-licensor' data-panel='{$image->panel_code}'  data-side='{$image->card_panel_side}' data-position='{$image->image_position}'  data-toppscardid='{$topps_card_id}'>
                    <div class='themed-container'>
                        <div class=''><input type='checkbox' id='{$image->image_name}' class='checkbox-case'/> <span class='image_name'>{$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}</span></div>
                        <div class='' style='text-align: center; height: 200px;'>{$cropster_img}</div>
                        <div class='' style='display: flex;'>
                            <button type='button' class='btn btn-outline-light'><i class='fa fa-download'></i> PDF</button>
                            <button type='button' class='btn btn-outline-light'><i class='fa fa-download'></i> JPG</button>
                                                  

                            <button type='button' class='btn btn-outline-light' placeholder='{$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}' data-tooltip='{$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}' data-tooltip-more='<p>Project: {$image->project_code} </p><p>Component: {$component}</p><p>Subset: {$image->status_arr['subset_name']}</p><p> </p><p>Card Number: {$image->status_arr['card_number']}</p><p>{$image->status_arr['team']}</p><p>{$image->status_arr['name']}</p>' data-tooltip-stickto='top' data-tooltip-maxwidth='200' data-tooltip-animate-function='foldin' data-tooltip-color='smoke'> <i class='fa fa-info'></i></button>

                        </div>
                    </div>
                </div>";


        //<div class='' style='text-align: center; height: 200px;'>{$cropster_img}<img src=' \\\\192.168.14.202\\main\\t\\topps\\CARDS\\{$image->project_code}\\{$image->project_code}_Forms\\images\\{$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}.jpg' /></div>

        // <div class=''><img src='http://170.55.134.215/{$image->project_code}/{$image->project_code}_Forms/images/{$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}.jpg' /></div>
        // <button type='button' class='btn btn-outline-light'  data-toggle='tooltip' data-html='true' title='<em>Tooltip</em> <u>with</u> <b>HTML</b>' disabled><i class='fa fa-info'></i></button>


        // <div class=''><img src=' \\\\192.168.14.202\\main\\t\\topps\\CARDS\\{$image->project_code}\\{$image->project_code}_Forms\\images\\{$image->project_code}_{$topps_card_id}{$licPanelDisp}_{$panelSide}.jpg' /></div>

        // return "<tr class='{$row_class}' data-panel='{$image->panel_code}' data-method='{$method}' data-side='{$image->card_panel_side}' data-position='{$image->image_position}' data-board='{$image->board}' data-toppscardid='{$topps_card_id}' data-tpiapustatus='{$tpia_pickup_status_col}' data-status='{$image->receivedStatus}'>
        //           <td><span style='display:none;' class='idTPIA' id='{$card_image_id->id}'>{$card_image_id->id}</span><input type='checkbox' id='{$image->image_name}={$show_pu}' class='checkbox-case' {$disabled}/></td>
        //           <td><b>{$image->image_name}</b>{$dnc_row}{$licensor_link}</td>
        //           {$board_col}
        //           <td>{$update_TPIA} {$image_status_name} @ {$image->status_arr['team']}</td>
        //           <td  class='receivedStatus'>" . $statusDesc . "{$staged}{$tpia}<span id='image_status' style='display:none;'>{$image->receivedStatus}</span></td>
        //           <td title='{$image->last_retouching_user_str}'>{$image->last_retouching_date_str}{$pu_card_desc}</td>
        //           <td>{$image->cropster_status_str}</td>
        //           <td>{$image->production_status}</td>
        //           <td class='source_subset{$class}'>{$source_subset}</td>
        //           <td class='source_image_name{$class}'> $show_pu</td>
        //           <td class='{$class}'>{$status_col}</td>
        //           <td id='{$show_annos_info}' class='{$class}{$show_annos_on_click}'>{$image->source_production_status}{$cps_source_proof_returned_date}</td>

        //       </tr>";
    }



    /**
     * @param string
     * @return string
     */
    public static function aprove_Status($project, $topps_card_id, $panel_code)
    {

        $q = mysql_query("SELECT CASE
                    WHEN latest_proof_info.card_panel_id iS NULL THEN 'Never Proofed'
                    WHEN latest_proof_info.status = 'P' OR latest_proof_info.date_checked_in = '0000-00-00 00:00:00'
                        THEN 'Out For Proof'
                    WHEN open_annos_info.card_panel_id IS NOT NULL THEN 'Rejected'
                    ELSE 'Approved'
                    END AS cps_status
            FROM projects pr
                    INNER JOIN components co ON pr.id = co.project_id
                    INNER JOIN subsets su ON co.id = su.component_id
                    INNER JOIN cards ca ON su.id = ca.subset_id
                    INNER JOIN card_panels cap ON ca.id = cap.card_id
                    INNER JOIN subset_panels sup ON cap.subset_panel_id = sup.id
                    LEFT JOIN (SELECT psp_in.card_panel_id,
                                    psp_in.status,
                                    ps_in.date_checked_in
                                FROM proof_set_pages psp_in
                                        INNER JOIN proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                    AND ps_in.licensor_num = 0
                                    AND ps_in.date_published != '0000-00-00 00:00:00'
                                WHERE psp_in.project_code = '{$project}'
                                AND psp_in.topps_card_id = '{$topps_card_id}'
                                AND psp_in.card_panel_code = 'A'
                                AND psp_in.card_panel_side = 'B'
                                AND psp_in.is_blank = 0
                                ORDER BY psp_in.id DESC
                                LIMIT 1) AS latest_proof_info ON latest_proof_info.card_panel_id = cap.id
                    LEFT JOIN (SELECT pspa_in.card_panel_id
                                FROM proof_set_pages psp_in
                                        INNER JOIN proof_sets ps_in ON psp_in.proof_set_id = ps_in.id
                                        INNER JOIN proof_set_page_annotations pspa_in ON psp_in.id = pspa_in.proof_set_page_id
                                WHERE psp_in.project_code = '{$project}'
                                AND psp_in.topps_card_id = '{$topps_card_id}'
                                AND psp_in.card_panel_code = 'A'
                                AND psp_in.card_panel_side = 'B'
                                AND psp_in.is_blank = 0
                                AND ps_in.date_published != '0000-00-00 00:00:00'
                                AND ps_in.licensor_num = 0
                                AND pspa_in.force_close = 0
                                AND pspa_in.is_verified = 0
                                AND pspa_in.is_stetted = 0
                                AND (pspa_in.is_ok_with_corx = 0 OR pspa_in.is_addressed = 0)
                                LIMIT 1) AS open_annos_info ON open_annos_info.card_panel_id = cap.id
            WHERE pr.code = '{$project}'
            AND ca.topps_card_id = '{$topps_card_id}'
            AND sup.panel_code = '{$panel_code}'");



        $status = mysql_fetch_assoc($q);

        return $status["cps_status"];

    }
}
