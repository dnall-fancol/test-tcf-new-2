<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Billing.php');
require_once('../includes/class.Proofsets.php');
require_once('ImageBillingHelper.php');
require_once('../includes/class.ImageBillingOptionsProject.php');
require_once('../includes/class.SubsetPlateStickerNotifications.php');

class CurrentBudgetNumbers {
    public $numbers = array();
    public $current_compositions_subset_board = 0;
    public $current_compositions_imposition = 0;

    public $store_composition_card_info = false;
    public $composition_card_info = array();

    protected $project;
    protected $subset_effect_prices = array();

    protected static $subsetsClass = null;

    public function __construct($project_id, $snapshot = false, $project_arr = null, $store_composition_card_info = false) {
        if(!self::$subsetsClass) self::$subsetsClass = new Subsets();

        if($project_arr) {
            $this->project = $project_arr;
        } else {
            $res_pr = mysql_query("SELECT * FROM projects WHERE id={$project_id}");
            $this->project = mysql_fetch_assoc($res_pr);
        }

        $this->store_composition_card_info = $store_composition_card_info;

        $this->get_num_impositions();
        $this->get_num_compositions();
        $this->get_num_forms();
        $this->get_num_templates_by_project();
        $this->get_printing_plate_sticker_hours_by_project();
        $this->get_num_pickup_cards();

        if(!$snapshot) {
            $this->get_subset_effect_prices();
            $this->get_num_image();
            $this->get_options();
        }
    }

    public function get_subset_numbers() {
        $subsets = self::$subsetsClass->fetchByProject($this->project['id']);

        $this->numbers['subset_numbers'] = array();

        foreach($subsets as $subset) {
            $this->get_num_templates_by_subset_id($subset);
            $this->get_num_composed_by_subset($subset);
            $this->get_num_pickup_cards_by_subset_id($subset);
            $this->get_num_stickers_by_subset_id($subset);
        }
    }

    protected function get_last_non_impo_proof_status($row)
    {
        $q = "SELECT psp.status
                FROM proof_set_pages psp
                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                WHERE
                    psp.project_code = '{$row['project_code']}'
                    AND psp.topps_card_id = '{$row['topps_card_id']}'
                    AND psp.card_panel_code = '{$row['card_panel_code']}'
                    AND psp.card_panel_side = '{$row['card_panel_side']}'
                    AND psp.is_blank = 0
                    AND (pst.name='subset' OR pst.name='board')
                    AND ps.date_published !='0000-00-00 00:00:00'
                ORDER BY psp.id DESC
                LIMIT 1";

        $res = mysql_query($q);
        $row = mysql_fetch_assoc($res);
        if($row) return $row['status'];
        else return 'NP';
    }

    protected function get_num_composed_by_subset($subset) {

        $res = mysql_query("SELECT proof_set_pages.id
                            FROM proof_sets
                            INNER JOIN proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id
                            INNER JOIN proof_set_types ON proof_sets.proof_set_type = proof_set_types.id
                            INNER JOIN card_panels cp ON proof_set_pages.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            WHERE
                                ca.subset_id = {$subset['id']}
                                AND proof_set_pages.is_blank=0
                                AND proof_sets.robot_round_letter=''
                                AND proof_sets.date_published !='0000-00-00 00:00:00'
                                AND (proof_set_types.name='subset' OR proof_set_types.name='board')");

        $this->numbers['subset_numbers'][$subset['id']]['current_compositions'] = mysql_num_rows($res);

        // per task 1246 we need to display composition instances for impositions
        $res = mysql_query("SELECT psp.*, ps.version as proof_version
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            INNER JOIN card_panels cp ON psp.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            WHERE
                                ca.subset_id = {$subset['id']}
                                AND ps.imposition_id != 0
                                AND psp.is_blank=0
                                AND ps.date_published !='0000-00-00 00:00:00'
                                AND pst.name='imposed'
                            ORDER BY
                                ps.imposition_id,
                                ps.version,
                                ps.date_published,
                                ps.imposition_revision,
                                psp.version");

        $impo_compositions = 0;
        $impo_cache = array();

        while($row = mysql_fetch_assoc($res)) {
            $this->parse_num_compositions_impo_res_row($row, $impo_compositions, $impo_cache);
        }

        $this->numbers['subset_numbers'][$subset['id']]['current_compositions'] += $impo_compositions;
    }

    protected function get_num_pickup_cards()
    {
        $q =
            "SELECT
                co.project_id id,
                SUM(IF(TRIM(cp.pickup_card_front) != '', 1, 0)) AS 'total_pu_card_front',
                SUM(IF(TRIM(cp.pickup_card_back) != '', 1, 0)) AS 'total_pu_card_back'
            FROM components co
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN proof_set_pages pspg ON pspg.id = (
              SELECT psp.id
              FROM proof_set_pages psp
              INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
              WHERE
                  psp.card_panel_id = cp.id
                  AND ps.date_published <> '0000-00-00 00:00:00'
                  AND ps.licensor_num = 0
                  AND psp.is_blank = 0
              LIMIT 1
            )
            WHERE
                co.project_id = {$this->project['id']}
                AND (TRIM(cp.pickup_card_front) != '' || TRIM(cp.pickup_card_back) != '')
            GROUP BY co.project_id
        ";
        $res = mysql_query($q);
        $row = mysql_fetch_assoc($res);
        if($row)
        {
            $this->numbers['num_pickup_card_fronts'] = $row['total_pu_card_front'];
            $this->numbers['num_pickup_card_backs'] = $row['total_pu_card_back'];
        }
        else
        {
            $this->numbers['num_pickup_card_fronts'] = 0;
            $this->numbers['num_pickup_card_backs'] = 0;
        }
    }

    protected function get_num_pickup_cards_by_subset_id($subset)
    {
        $q =
            "SELECT
                ca.subset_id id,
                SUM(IF(TRIM(cp.pickup_card_front) != '', 1, 0)) AS 'total_pu_card_front',
                SUM(IF(TRIM(cp.pickup_card_back) != '', 1, 0)) AS 'total_pu_card_back'
            FROM cards ca
            INNER JOIN card_panels cp ON ca.id = cp.card_id
            INNER JOIN proof_set_pages pspg ON pspg.id = (
              SELECT psp.id
              FROM proof_set_pages psp
              INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
              WHERE
                  psp.card_panel_id = cp.id
                  AND ps.date_published <> '0000-00-00 00:00:00'
                  AND ps.licensor_num = 0
                  AND psp.is_blank = 0
              LIMIT 1
            )
            WHERE
                ca.subset_id = {$subset['id']}
                AND (TRIM(cp.pickup_card_front) != '' || TRIM(cp.pickup_card_back) != '')
            GROUP BY ca.subset_id
        ";
        $res = mysql_query($q);
        $row = mysql_fetch_assoc($res);
        if($row)
        {
            $this->numbers['subset_numbers'][$subset['id']]['num_pickup_card_fronts'] = $row['total_pu_card_front'];
            $this->numbers['subset_numbers'][$subset['id']]['num_pickup_card_backs'] = $row['total_pu_card_back'];
        }
        else
        {
            $this->numbers['subset_numbers'][$subset['id']]['num_pickup_card_fronts'] = 0;
            $this->numbers['subset_numbers'][$subset['id']]['num_pickup_card_backs'] = 0;
        }
    }

    /**
     * @param Subset $subset
     */
    protected function get_num_templates_by_subset_id($subset) {
        $results = $this->get_num_templates_for_subset($subset);

        $this->numbers['subset_numbers'][$subset['id']]['num_templates_simple'] = $results['num_templates_simple'];
        $this->numbers['subset_numbers'][$subset['id']]['num_templates_complex'] = $results['num_templates_complex'];
        $this->numbers['subset_numbers'][$subset['id']]['num_templates_variations'] = $results['num_templates_variations'];
        $this->numbers['subset_numbers'][$subset['id']]['num_templates_manual'] = $results['num_templates_manual'];
    }

    protected function get_num_templates_for_subset($subset) {
        $results = array(
            'num_templates_simple' => 0,
            'num_templates_complex' => 0,
            'num_templates_variations' => 0,
            'num_templates_manual' => 0
        );

        foreach(array($subset->getTemplateBillingType('F'), $subset->getTemplateBillingType('B')) as $typeSide) {
            if($typeSide === TemplateBillingType::Simple) {
                $results['num_templates_simple']++;
            } else if($typeSide === TemplateBillingType::Complex) {
                $results['num_templates_complex']++;
            } else if($typeSide === TemplateBillingType::Variation) {
                $results['num_templates_variations']++;
            } else if($typeSide === TemplateBillingType::Manual) {
                $results['num_templates_manual']++;
            }
        }

        return $results;
    }

    protected function get_num_stickers_by_subset_id($subset) {
        $subsetWithSticker = self::$subsetsClass->fetchById($subset['id']);
        $this->numbers['subset_numbers'][$subset['id']]['plate_sticker_hours'] = 0;
        foreach($subsetWithSticker->getAllPlateStickerNotifications() as $notification) {
            $this->numbers['subset_numbers'][$subset['id']]['plate_sticker_hours'] += $notification['hours'];
        }
    }

    protected function get_num_templates_by_project() {
        $num_simple = 0;
        $num_complex = 0;
        $num_variations = 0;
        $num_manual = 0;

        foreach(self::$subsetsClass->fetchByProject($this->project['id']) as $subset) {
            $results = $this->get_num_templates_for_subset($subset);
            $num_simple += $results['num_templates_simple'];
            $num_complex += $results['num_templates_complex'];
            $num_variations += $results['num_templates_variations'];
            $num_manual += $results['num_templates_manual'];
        }

        $this->numbers['num_templates_simple'] = $num_simple;
        $this->numbers['num_templates_complex'] = $num_complex;
        $this->numbers['num_templates_variations'] = $num_variations;
        $this->numbers['num_templates_manual'] = $num_manual;

        $this->numbers['current_ct_simple'] = $this->numbers['num_templates_simple'];
        $this->numbers['current_ct_complex'] = $this->numbers['num_templates_complex'];
        $this->numbers['current_ct_variations'] = $this->numbers['num_templates_variations'];
        $this->numbers['current_ct_manual'] = $this->numbers['num_templates_manual'];
    }

    protected function get_printing_plate_sticker_hours_by_project() {
        $subsetsWithStickers = self::$subsetsClass->getSubsetsWithStickers($this->project['id']);
        $this->numbers['plate_sticker_hours'] = 0;
        foreach($subsetsWithStickers as $subsetsWithSticker) {
            foreach($subsetsWithSticker->getAllPlateStickerNotifications() as $notification) {
                $this->numbers['plate_sticker_hours'] += $notification['hours'];
            }
        }
    }

    protected function get_options() {
        $ops = ImageBillingOptionsProject::get_image_billing_option($this->project['id']);
        $this->numbers['current_designs'] = $ops->designs;
        $this->numbers['current_templates'] = $ops->templates;
        $this->numbers['current_templatesnonrex'] = $ops->templatesnonrex;
        $this->numbers['current_miscs'] = $ops->miscs;
    }

    protected function get_subset_effect_prices() {
        $res = mysql_query("SELECT
                                su.id AS subset_id,
                                ibo.effect_price
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            LEFT JOIN image_billing_options ibo ON su.id = ibo.subset_id
                            WHERE
                                pr.id={$this->project['id']}");

        while($row = mysql_fetch_assoc($res)) {
            $this->subset_effect_prices[$row['subset_id']] = (empty($row['effect_price'])) ? 0 : $row['effect_price'];
        }
    }

    protected function parse_num_compositions_impo_res_row(&$row, &$impo_compositions, &$impo_cache) {
        $unq_str = "{$row['topps_card_id']}-{$row['card_panel_code']}-{$row['card_panel_side']}";

        if($row['proof_version'] == 1
            || !isset($impo_cache[$unq_str])) {

            $previous_status = $this->get_last_non_impo_proof_status($row);

            if($previous_status == 'NP' || $previous_status == 'R') {
                $impo_compositions++;
                if($this->store_composition_card_info) {
                    $this->composition_card_info[$unq_str][] = $row;
                }
            }

            $impo_cache[$unq_str] = array (
                'first_time_on_impo_counted' => true
            );

            if($row['status'] == 'R')
                $impo_cache[$unq_str]['rejected_and_not_reproofed_yet'] = true;
        } else if(isset($impo_cache[$unq_str]['rejected_and_not_reproofed_yet'])
            && $impo_cache[$unq_str]['rejected_and_not_reproofed_yet']) {
            // if it was previously rejected and then proofed again, it is a new composition
            $impo_compositions++;
            if($this->store_composition_card_info) {
                $this->composition_card_info[$unq_str][] = $row;
            }
            if($row['status'] == 'A')
                $impo_cache[$unq_str]['rejected_and_not_reproofed_yet'] = false;
        } else {
            if($row['status'] == 'R')
                $impo_cache[$unq_str]['rejected_and_not_reproofed_yet'] = true;
        }
    }

    protected function get_num_compositions() {
        $res = self::get_res_num_compositions_subset_board($this->project['code']);
        $this->numbers['current_compositions'] = mysql_num_rows($res);
        $this->current_compositions_subset_board = $this->numbers['current_compositions'];

        if($this->store_composition_card_info) {
            while($row_current_comp = mysql_fetch_assoc($res)) {
                $unq_cps_str = "{$row_current_comp['topps_card_id']}-{$row_current_comp['card_panel_code']}-{$row_current_comp['card_panel_side']}";
                $this->composition_card_info[$unq_cps_str][] = $row_current_comp;
            }
        }

        // per task 1246 we need to display composition instances for impositions
        $res = self::get_res_num_compositions_imposition($this->project['code']);

        $impo_compositions = 0;
        $impo_cache = array();

        while($row = mysql_fetch_assoc($res)) {
            $this->parse_num_compositions_impo_res_row($row, $impo_compositions, $impo_cache);
        }

        $this->numbers['current_compositions'] += $impo_compositions;
        $this->current_compositions_imposition += $impo_compositions;
    }

    public static function get_res_num_compositions_imposition($projectCode) {
        return mysql_query("SELECT psp.*, ps.version as proof_version
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                            WHERE
                                psp.project_code='{$projectCode}'
                                AND ps.imposition_id != 0
                                AND psp.is_blank=0
                                AND ps.date_published !='0000-00-00 00:00:00'
                                AND pst.name='imposed'
                            ORDER BY
                                ps.imposition_id,
                                ps.version,
                                ps.date_published,
                                ps.imposition_revision,
                                psp.version");
    }

    public static function get_res_num_compositions_subset_board($projectCode, $round = null) {
        if($round) {
            $pspRound = " AND proof_sets.version={$round}";
        } else {
            $pspRound = '';
        }

        return mysql_query("SELECT
                                proof_set_pages.id,
                                proof_set_pages.topps_card_id,
                                proof_set_pages.card_panel_code,
                                proof_set_pages.card_panel_side,
                                proof_set_pages.version
							FROM proof_sets
							INNER JOIN proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id
							INNER JOIN proof_set_types ON proof_sets.proof_set_type = proof_set_types.id
							WHERE
							    proof_set_pages.project_code='{$projectCode}'
							    AND proof_set_pages.is_blank=0
							    AND proof_sets.robot_round_letter=''
							    AND proof_sets.date_published !='0000-00-00 00:00:00'
                                AND (proof_set_types.name='subset' OR proof_set_types.name='board')
                                {$pspRound}");
    }

    protected function get_num_impositions() {
        $res = mysql_query("SELECT ps.id
							FROM proof_sets ps
							INNER JOIN proof_set_pages psp ON psp.id = (SELECT psp_in.id
                                                                        FROM proof_set_pages psp_in
                                                                        WHERE
                                                                            psp_in.proof_set_id=ps.id
                                                                            AND psp_in.is_blank=0
                                                                        LIMIT 1)
							INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
							WHERE
							    psp.project_code='{$this->project['code']}'
							    AND ps.date_published !='0000-00-00 00:00:00'
                                AND pst.name='imposed'");

        $this->numbers['current_imposed'] = mysql_num_rows($res);
    }

    protected function get_num_image() {
        $use_archive = false;

        $res_check_if_project_archived = mysql_query("SELECT ib.id
                                                      FROM cumulus_mirror_topps_production.image_billing ib
                                                      WHERE ib.project_code='{$this->project['code']}'
                                                      LIMIT 1");

        if(mysql_num_rows($res_check_if_project_archived) == 0)
            $use_archive = true; // cant find in production. use archive

        ImageBillingHelper::get_billings($this->project['id'], $use_archive);
        ImageBillingHelper::setup_billing_summary('normal');
        ImageBillingHelper::parse_billing_summary('normal');
        if(array_key_exists($this->project['id'], ImageBillingHelper::$billing_summary)) {
            $this->numbers['current_level4'] = ImageBillingHelper::$billing_summary[$this->project['id']]['level4'];
            $this->numbers['current_level3'] = ImageBillingHelper::$billing_summary[$this->project['id']]['level3'];
            $this->numbers['current_level2'] = ImageBillingHelper::$billing_summary[$this->project['id']]['level2'];
            $this->numbers['current_level1'] = ImageBillingHelper::$billing_summary[$this->project['id']]['level1'];
            $this->numbers['current_pickups'] = ImageBillingHelper::$billing_summary[$this->project['id']]['pickups'];
            $this->numbers['current_effects'] = ImageBillingHelper::$billing_summary[$this->project['id']]['effects'];
        } else {
            $this->numbers['current_level4'] = 0;
            $this->numbers['current_level3'] = 0;
            $this->numbers['current_level2'] = 0;
            $this->numbers['current_level1'] = 0;
            $this->numbers['current_pickups'] = 0;
            $this->numbers['current_effects'] = 0;
        }

        $total_effects_cost = 0;

        if(isset(ImageBillingHelper::$billing_summary[$this->project['id']])
           && isset(ImageBillingHelper::$billing_summary[$this->project['id']]['subsets'])) {
            $subs = ImageBillingHelper::$billing_summary[$this->project['id']]['subsets'];

            if(count($subs) > 0) {
                foreach($subs as $subset_id => $subset) {
                    if(array_key_exists($subset_id, $this->subset_effect_prices))
                        $total_effects_cost += $subset['effects'] * $this->subset_effect_prices[$subset_id];
                }
            }
        }

        $this->numbers['current_effects_cost'] = $total_effects_cost;
    }

    protected function get_num_forms() {
        $res = mysql_query("SELECT i.id FROM imposition i WHERE i.project_id={$this->project['id']}");
        $num_impos = mysql_num_rows($res);
        $this->numbers['current_forms'] = $num_impos;
    }

    public static function get_current_totals_json_all_active() {
        $res = mysql_query("SELECT id FROM projects WHERE active=1");
        $projects = array();
        while($row = mysql_fetch_assoc($res)) {
            $numbers = new CurrentBudgetNumbers($row['id'], true);
            $projects[$row['id']] = $numbers->numbers;
        }

        return json_encode($projects);
    }

    public static function get_current_totals_json_range($projects) {
        $res = mysql_query("SELECT * FROM projects WHERE id IN ({$projects})");
        $projects = array();

        while($row = mysql_fetch_assoc($res)) {
            $numbers = new CurrentBudgetNumbers($row['id'], true, $row);
            $numbers->get_subset_numbers();
            $projects[$row['id']] = $numbers->numbers;
        }

        echo json_encode($projects);
    }
}

if(isset($_REQUEST)) {
    if(isset($_REQUEST['get_current_budget_numbers'])) {
        $cbn = new CurrentBudgetNumbers($_REQUEST['get_current_budget_numbers']);
        echo json_encode(array('numbers' => $cbn->numbers));
    } else if(isset($_REQUEST['get_current_budget_numbers_range'])) {
        CurrentBudgetNumbers::get_current_totals_json_range($_REQUEST['get_current_budget_numbers_range']);
    }
}

?>