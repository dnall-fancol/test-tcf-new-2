<?php
require_once('../includes/config.inc.php');
require_once('get_licensor_image.php');
require_once('../includes/class.ImageBillingOptions.php');

class ImageBillingHelper {

    public static $billings = array();
    public static $billing_summary = array();
    public static $project_id_map = array();
    public static $subset_id_map = array();
    public static $types_of_new = array('NEW', 'REP', 'PU');
    public static $types_of_levels = array('RET', 'CX');
    public static $subs = array();
    public static $billOps = array();
    public static $filter_projects = array();
    public static $tdb;
    public static $cdb;

    public static function get_billings($specific_project = null, $force_archive = false, $year = null) {

        $tdb = 'topps_card_factory';
        self::$tdb = $tdb;
        $cdb = 'cumulus_mirror_topps_production';

        if($force_archive) {
            $cdb = 'cumulus_mirror_topps_archive';
        }

        self::$cdb = $cdb;

        if(!$year) {
            if($specific_project)
                $additional_where = " pr.id={$specific_project} ";
            else
                $additional_where = " pr.active=1 ";
        } else {
            $additional_where = " SUBSTRING(pr.name, 1, 4)='{$year}' ";
        }

        $res_get_subsets = mysql_query("SELECT
                                            pr.code AS project_code,
                                            pr.name AS project_name,
                                            pr.id AS project_id,
                                            su.id AS subset_id,
                                            REPLACE(su.name, '''', '') AS subset_name,
                                            (ss.front_images_expected + ss.back_images_expected) AS project_images,
                                            ss.total_images_expected_with_inactives AS all_project_images,
                                            ibo.pickup_rollup_disable,
                                            ibo.count_each_effect,
                                            ibo.count_each_retouch_correction
                                        FROM {$tdb}.projects pr
                                        INNER JOIN {$tdb}.components co ON pr.id = co.project_id
                                        INNER JOIN {$tdb}.subsets su ON co.id = su.component_id
                                        LEFT JOIN subset_status ss ON su.id = ss.subset_id
                                        LEFT JOIN image_billing_options ibo ON su.id = ibo.subset_id
                                        WHERE
                                            {$additional_where}");

        self::$subs = array();
        while($sub = mysql_fetch_assoc($res_get_subsets)) {
            self::$subs[$sub['project_id']]['subsets'][$sub['subset_name']] = $sub;

            // get the project/subsets out of the image_billings and into our formatted arrays for JS display
            self::$project_id_map[$sub['project_id']] = $sub['project_code'];
            self::$subset_id_map[$sub['subset_id']] = $sub['subset_name'];

            self::$billOps[$sub['subset_id']] = new ImageBillingOptions(array('subset_id' => $sub['subset_id'],
                                                                             'count_each_effect' => $sub['count_each_effect'],
                                                                             'count_each_retouch_correction' => $sub['count_each_retouch_correction'],
                                                                             'pickup_rollup_disable' => $sub['pickup_rollup_disable']));
        }

        $res_retouch_billing_summary = mysql_query("SELECT
                                                        pr.id AS project_id,
                                                        pr.code AS project_code,
                                                        pr.name AS project_name,
                                                        pr.shipped_product,
                                                        ib.file_type,
                                                        ib.highest_level_retouch,
                                                        ib.highest_level_correction,
                                                        ib.highest_level_special_effect,
                                                        ib.RECORD_ID,
                                                        ib.id AS image_billing_id,
                                                        REPLACE(ib.subset_name, '''', '') AS subset_name,
                                                        ib.image_name,
                                                        ib.num_pip,
                                                        ib.num_pct,
                                                        ib.num_rt_silo,
                                                        ib.num_rt_l1,
                                                        ib.num_rt_l2,
                                                        ib.num_rt_l3,
                                                        ib.num_rt_l4,
                                                        ib.num_cx_l1,
                                                        ib.num_cx_l2,
                                                        ib.num_cx_l3,
                                                        ib.num_cx_l4,
                                                        ib.num_se_l1,
                                                        ib.num_se_l2,
                                                        ib.num_se_l3,
                                                        ib.num_se_l4
                                                    FROM {$tdb}.projects pr
                                                    INNER JOIN {$cdb}.image_billing ib ON pr.code = ib.project_code
                                                    WHERE
                                                        {$additional_where}");


        // put together an initial array of the individual image_billings so we can sort through them next
        while($ib = mysql_fetch_assoc($res_retouch_billing_summary)) {

            if(!array_key_exists($ib['project_id'], self::$subs))
                continue;

            if(array_key_exists($ib['subset_name'], self::$subs[$ib['project_id']]['subsets'])) {
                $ib = array_merge(self::$subs[$ib['project_id']]['subsets'][$ib['subset_name']], $ib);
            } else {
                $ib['subset_id'] = 'Uncategorized';
                $ib['subset_name'] = 'Uncategorized';
                $ib = array_merge(array('project_images'=>0, 'pickup_rollup_disable'=>1, 'count_each_effect'=>1, 'count_each_retouch_correction'=>1), $ib);
            }

            self::$billOps[$ib['subset_id']] = new ImageBillingOptions(array('subset_id' => $ib['subset_id'],
                                                                             'count_each_effect' => $ib['count_each_effect'],
                                                                             'count_each_retouch_correction' => $ib['count_each_retouch_correction'],
                                                                             'pickup_rollup_disable' => $ib['pickup_rollup_disable']));

            self::$billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]['project_code'] = $ib['project_code'];
            self::$billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]['project_name'] = $ib['project_name'];
            self::$billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]['shipped_product'] = $ib['shipped_product'];
            // project_images column is the number of images we expect total for this subset. get it from dashboard cache
            if(empty($ib['project_images'])) {
                $ib['project_images'] = '';
            }

            if(empty($ib['all_project_images'])) {
                $ib['all_project_images'] = '';
            }
            self::$billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]['project_images'] = $ib['project_images'];
            self::$billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]['all_project_images'] = $ib['all_project_images'];
            self::$billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]['image_name'] = $ib['image_name'];
            // each billing event gets a row in the record
            self::$billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]['image_billings'][] = $ib;

            if(!isset(self::$filter_projects[$ib['project_code']]))
                self::$filter_projects[$ib['project_code']] = array('id'=>$ib['project_id'], 'code'=>$ib['project_code']);
        }

        ksort(self::$filter_projects);
    }

    public static function set_project_vars($project_id) {
        self::$billing_summary[$project_id] = array();
        self::$billing_summary[$project_id]['pickups'] = 0;
        self::$billing_summary[$project_id]['pickups_level1'] = 0;
        self::$billing_summary[$project_id]['pickups_level2'] = 0;
        self::$billing_summary[$project_id]['pickups_level3'] = 0;
        self::$billing_summary[$project_id]['pickups_level4'] = 0;
        self::$billing_summary[$project_id]['level1'] = 0;
        self::$billing_summary[$project_id]['level2'] = 0;
        self::$billing_summary[$project_id]['level3'] = 0;
        self::$billing_summary[$project_id]['level4'] = 0;
        self::$billing_summary[$project_id]['total_level1'] = 0;
        self::$billing_summary[$project_id]['total_level2'] = 0;
        self::$billing_summary[$project_id]['total_level3'] = 0;
        self::$billing_summary[$project_id]['total_level4'] = 0;
        self::$billing_summary[$project_id]['uploads'] = 0;
        self::$billing_summary[$project_id]['uploads_new'] = 0;
        self::$billing_summary[$project_id]['uploads_rep'] = 0;

        self::$billing_summary[$project_id]['uploads_new_level1'] = 0;
        self::$billing_summary[$project_id]['uploads_new_level2'] = 0;
        self::$billing_summary[$project_id]['uploads_new_level3'] = 0;
        self::$billing_summary[$project_id]['uploads_new_level4'] = 0;

        self::$billing_summary[$project_id]['uploads_rep_level1'] = 0;
        self::$billing_summary[$project_id]['uploads_rep_level2'] = 0;
        self::$billing_summary[$project_id]['uploads_rep_level3'] = 0;
        self::$billing_summary[$project_id]['uploads_rep_level4'] = 0;

        self::$billing_summary[$project_id]['files'] = 0;
        self::$billing_summary[$project_id]['effects'] = 0;
        self::$billing_summary[$project_id]['num_pip'] = 0;
        self::$billing_summary[$project_id]['num_pct'] = 0;
        self::$billing_summary[$project_id]['num_pu_pip'] = 0;
        self::$billing_summary[$project_id]['num_rt_silo'] = 0;
        self::$billing_summary[$project_id]['project_id'] = $project_id;
        self::$billing_summary[$project_id]['subsets'] = array();

        self::$billing_summary[$project_id]['project_code'] = self::$project_id_map[$project_id];
        self::$billing_summary[$project_id]['project_name'] = '';
        self::$billing_summary[$project_id]['shipped_product'] = 0;
    }

    public static function setup_subset_vars($project_id, $subset_id) {
        self::$billing_summary[$project_id]['subsets'][$subset_id] = array();
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'] = array();

        self::$billing_summary[$project_id]['subsets'][$subset_id]['level1'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['level2'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['level3'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['level4'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level1'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level2'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level3'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level4'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['pickups'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['uploads'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['uploads_new'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['uploads_rep'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['effects'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['num_pip'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['num_pct'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['num_pu_pip'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['num_rt_silo'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['files'] = 0;

        if(is_numeric($subset_id)) {
            $dnc = Subset::get_dnc_status_string(Subset::get_dnc_status($subset_id));
        } else {
            $dnc = '';
        }
        self::$billing_summary[$project_id]['subsets'][$subset_id]['dnc'] = $dnc;

        self::$billing_summary[$project_id]['subsets'][$subset_id]['project_images'] = '';
        self::$billing_summary[$project_id]['subsets'][$subset_id]['all_project_images'] = '';

        if(isset(self::$subset_id_map[$subset_id]))
            self::$billing_summary[$project_id]['subsets'][$subset_id]['name'] = self::$subset_id_map[$subset_id];
        else
            self::$billing_summary[$project_id]['subsets'][$subset_id]['name'] = 'Uncategorized';

        self::$billing_summary[$project_id]['subsets'][$subset_id]['subset_id'] = $subset_id;

        self::$billing_summary[$project_id]['subsets'][$subset_id]['billOps'] = array('rollup_pickups' => self::$billOps[$subset_id]->rollup_pickups());
    }

    public static function setup_record_vars($project_id, $subset_id, $record_id) {
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['pickups'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['uploads'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['uploads_new'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['uploads_rep'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['files'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level1'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level2'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level3'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level4'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level1'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level2'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level3'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level4'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['effects'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_pip'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_pct'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_pu_pip'] = 0;
        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_rt_silo'] = 0;
    }

    public static function setup_billing_summary($view_type) {
        if($view_type == 'low') {
            foreach(self::$billings as $project_id => $bill_project) {

                // setup billing summary
                self::set_project_vars($project_id);

                foreach($bill_project as $subset_id => $bill_subset) {

                    // setup project details
                    self::setup_subset_vars($project_id, $subset_id);

                    foreach($bill_subset as $record_id => $record) {

                        self::$billing_summary[$project_id]['project_code'] = $record['project_code'];
                        self::$billing_summary[$project_id]['project_name'] = $record['project_name'];
                        self::$billing_summary[$project_id]['shipped_product'] = $record['shipped_product'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id] = array();

                        // setup subset details
                        self::setup_record_vars($project_id, $subset_id, $record_id);
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_name'] = $record['image_name'];

                        // keep track of the last new type so we can filter out multiple PU sequentials
                        $last_new = '';
                        $last_new_level = 0;
                        $last_new_event_key;

                        $highest_level_since_new = 0;

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_billings'] = array();

                        foreach($record['image_billings'] as $image_event_k => $image_event) {
                            $current_level = ImageBillingHelper::get_level_max_comparison($image_event['highest_level_retouch'], $image_event['highest_level_correction']);

                            if($last_new == 'PU' && $image_event['file_type'] == 'PU') {
                                // if two PU's are made in a row, only keep the higher of the two
                                if($current_level > $last_new_level) {
                                    unset(self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_billings'][$last_new_event_key]);
                                    unset(self::$billings[$project_id][$subset_id][$record_id][$last_new_event_key]);
                                } else {
                                    unset(self::$billings[$project_id][$subset_id][$record_id][$image_event_k]);
                                    continue;
                                }
                            }

                            // we take the highest level for each upload
                            // if the previous level is higher, don't use this one
                            if($highest_level_since_new > $current_level) {
                                unset(self::$billings[$project_id][$subset_id][$record_id][$image_event_k]);
                                continue;
                            }

                            $image_event['high_level_since_new'] = $current_level;
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_billings'][$image_event_k] = $image_event;

                            // current level is higher than previos, so use current
                            $highest_level_since_new = $current_level;

                            if(in_array($image_event['file_type'], self::$types_of_new)) {
                                $last_new = $image_event['file_type'];
                                $last_new_level = $current_level;
                                $last_new_event_key = $image_event_k;
                            }
                        }

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['project_images'] = $record['project_images'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['all_project_images'] = $record['all_project_images'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['name'] = self::$subset_id_map[$subset_id];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['subset_id'] = $subset_id;
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['RECORD_ID'] = $record_id;
                    }
                }
            }
        } else if($view_type == 'normal') {
            foreach(self::$billings as $project_id => $bill_project) {

                // setup billing summary
                self::set_project_vars($project_id);

                foreach($bill_project as $subset_id => $bill_subset) {

                    // setup project details
                    self::setup_subset_vars($project_id, $subset_id);

                    foreach($bill_subset as $record_id => $record) {

                        self::$billing_summary[$project_id]['project_code'] = $record['project_code'];
                        self::$billing_summary[$project_id]['project_name'] = $record['project_name'];
                        self::$billing_summary[$project_id]['shipped_product'] = $record['shipped_product'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id] = array();

                        // setup subset details
                        self::setup_record_vars($project_id, $subset_id, $record_id);
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_name'] = $record['image_name'];

                        // keep track of the last new type so we can filter out multiple PU sequentials
                        $last_new = '';
                        $last_new_level = 0;
                        $last_new_event_key;

                        $highest_level_since_retouched = 0;
                        $highest_level_since_correction = 0;

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_billings'] = array();

                        foreach($record['image_billings'] as $image_event_k => $image_event) {

                            if(in_array($image_event['file_type'], self::$types_of_new)) {
                                $highest_level_since_retouched = 0;
                                $highest_level_since_correction = 0;
                            }

                            $current_level = ImageBillingHelper::get_level_max_comparison($image_event['highest_level_retouch'], $image_event['highest_level_correction']);
                            $current_level_retouch = $image_event['highest_level_retouch'];
                            $current_level_correction = $image_event['highest_level_correction'];

                            if($last_new == 'PU' && $image_event['file_type'] == 'PU' && self::$billOps[$subset_id]->rollup_pickups()) {
                                // if two PU's are made in a row, only keep the higher of the two
                                if($current_level > $last_new_level) {
                                    unset(self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_billings'][$last_new_event_key]);
                                    unset(self::$billings[$project_id][$subset_id][$record_id][$last_new_event_key]);
                                } else {
                                    unset(self::$billings[$project_id][$subset_id][$record_id][$image_event_k]);
                                    continue;
                                }
                            }

                            // we take the highest level for each upload
                            // if the previous level is higher, don't use this one
                            if($current_level_retouch > $highest_level_since_retouched)
                                $highest_level_since_retouched = $current_level_retouch;

                            if($current_level_correction > $highest_level_since_correction)
                                $highest_level_since_correction = $current_level_correction;

                            $image_event['high_level_since_new_retouched'] = $highest_level_since_retouched;
                            $image_event['high_level_since_new_correction'] = $highest_level_since_correction;
                            $image_event['count_each_effect'] = self::$billOps[$subset_id]->count_each_effect;
                            $image_event['count_each_retouch_correction'] = self::$billOps[$subset_id]->count_each_retouch_correction;
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['image_billings'][$image_event_k] = $image_event;

                            if(in_array($image_event['file_type'], self::$types_of_new)) {
                                $last_new = $image_event['file_type'];
                                $last_new_level = $current_level;
                                $last_new_event_key = $image_event_k;
                            }
                        }

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['project_images'] = $record['project_images'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['all_project_images'] = $record['all_project_images'];

                        if(!isset(self::$subset_id_map[$subset_id]))
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['name'] = 'Uncategorized';
                        else
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['name'] = self::$subset_id_map[$subset_id];

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['subset_id'] = $subset_id;
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['RECORD_ID'] = $record_id;
                    }
                }
            }
        }
    }

    public static function parse_billing_summary($view_type) {
        foreach(self::$billing_summary as $project_id => $project) {
            foreach($project['subsets'] as $subset_id => $subset) {
                foreach($subset['records'] as $record_id => $record) {
                    foreach($record['image_billings'] as $image_billing) {
                        if($view_type == 'low') {
                            if($image_billing['high_level_since_new'] == 1) {
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level1']++;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['level1']++;
                                self::$billing_summary[$project_id]['level1']++;
                            } else if($image_billing['high_level_since_new'] == 2) {
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level2']++;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['level2']++;
                                self::$billing_summary[$project_id]['level2']++;
                            } else if($image_billing['high_level_since_new'] == 3) {
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level3']++;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['level3']++;
                                self::$billing_summary[$project_id]['level3']++;
                            } else if($image_billing['high_level_since_new'] == 4) {
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level4']++;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['level4']++;
                                self::$billing_summary[$project_id]['level4']++;
                            }
                        } else if($view_type == 'normal') {
                            if($image_billing['count_each_retouch_correction']) {
                                for($levi=1;$levi<5;$levi++) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]["level{$levi}"] += $image_billing["num_rt_l{$levi}"];
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]["level{$levi}"] += $image_billing["num_rt_l{$levi}"];
                                    self::$billing_summary[$project_id]["level{$levi}"] += $image_billing["num_rt_l{$levi}"];

                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]["level{$levi}"] += $image_billing["num_cx_l{$levi}"];
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]["level{$levi}"] += $image_billing["num_cx_l{$levi}"];
                                    self::$billing_summary[$project_id]["level{$levi}"] += $image_billing["num_cx_l{$levi}"];

                                    if($image_billing['file_type'] == 'NEW') {
                                        self::$billing_summary[$project_id]["uploads_new_level{$levi}"] += $image_billing["num_rt_l{$levi}"] + $image_billing["num_cx_l{$levi}"];
                                    } else if($image_billing['file_type'] == 'REP') {
                                        self::$billing_summary[$project_id]["uploads_rep_level{$levi}"] += $image_billing["num_rt_l{$levi}"] + $image_billing["num_cx_l{$levi}"];
                                    } else if($image_billing['file_type'] == 'PU') {
                                        self::$billing_summary[$project_id]["pickups_level{$levi}"] += $image_billing["num_rt_l{$levi}"] + $image_billing["num_cx_l{$levi}"];
                                    }
                                }
                            } else {
                                $lvl_rt = null;
                                $lvl_cx = null;

                                if($image_billing['high_level_since_new_retouched'] == 1) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level1']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level1']++;
                                    self::$billing_summary[$project_id]['level1']++;
                                    $lvl_rt = '1';
                                } else if($image_billing['high_level_since_new_retouched'] == 2) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level2']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level2']++;
                                    self::$billing_summary[$project_id]['level2']++;
                                    $lvl_rt = '2';
                                } else if($image_billing['high_level_since_new_retouched'] == 3) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level3']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level3']++;
                                    self::$billing_summary[$project_id]['level3']++;
                                    $lvl_rt = '3';
                                } else if($image_billing['high_level_since_new_retouched'] == 4) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level4']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level4']++;
                                    self::$billing_summary[$project_id]['level4']++;
                                    $lvl_rt = '4';
                                }

                                if($image_billing['high_level_since_new_correction'] == 1) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level1']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level1']++;
                                    self::$billing_summary[$project_id]['level1']++;
                                    $lvl_cx = '1';
                                } else if($image_billing['high_level_since_new_correction'] == 2) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level2']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level2']++;
                                    self::$billing_summary[$project_id]['level2']++;
                                    $lvl_cx = '2';
                                } else if($image_billing['high_level_since_new_correction'] == 3) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level3']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level3']++;
                                    self::$billing_summary[$project_id]['level3']++;
                                    $lvl_cx = '3';
                                } else if($image_billing['high_level_since_new_correction'] == 4) {
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['level4']++;
                                    self::$billing_summary[$project_id]['subsets'][$subset_id]['level4']++;
                                    self::$billing_summary[$project_id]['level4']++;
                                    $lvl_cx = '4';
                                }

                                if($image_billing['file_type'] == 'NEW') {
                                    if($lvl_rt)
                                        self::$billing_summary[$project_id]["uploads_new_level{$lvl_rt}"]++;

                                    if($lvl_cx)
                                        self::$billing_summary[$project_id]["uploads_new_level{$lvl_cx}"]++;
                                } else if($image_billing['file_type'] == 'REP') {
                                    if($lvl_rt)
                                        self::$billing_summary[$project_id]["uploads_rep_level{$lvl_rt}"]++;

                                    if($lvl_cx)
                                        self::$billing_summary[$project_id]["uploads_rep_level{$lvl_cx}"]++;
                                } else if($image_billing['file_type'] == 'PU') {
                                    if($lvl_rt)
                                        self::$billing_summary[$project_id]["pickups_level{$lvl_rt}"]++;

                                    if($lvl_cx)
                                        self::$billing_summary[$project_id]["pickups_level{$lvl_cx}"]++;
                                }
                            }
                        }

                        if($image_billing['file_type'] == 'PU') {
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['pickups']++;
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['pickups']++;
                            self::$billing_summary[$project_id]['pickups']++;

                            if(!empty($image_billing['num_pip'])) { //  want to see how many PUs were PIPed. Not the number of times all PUs were PIPed.
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_pu_pip'] += 1;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['num_pu_pip'] += 1;
                                self::$billing_summary[$project_id]['num_pu_pip'] += 1;
                            }
                        }

                        if($image_billing['file_type'] == 'NEW' || $image_billing['file_type'] == 'REP') {
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['uploads']++;
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['uploads']++;
                            self::$billing_summary[$project_id]['uploads']++;

                            if($image_billing['file_type'] == 'NEW') {
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['uploads_new']++;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['uploads_new']++;
                                self::$billing_summary[$project_id]['uploads_new']++;
                            } else if($image_billing['file_type'] == 'REP') {
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['uploads_rep']++;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['uploads_rep']++;
                                self::$billing_summary[$project_id]['uploads_rep']++;
                            }
                        }

                        if($image_billing['file_type'] == 'NEW' || $image_billing['file_type'] == 'REP' || $image_billing['file_type'] == 'PU') {
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['files']++;
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['files']++;
                            self::$billing_summary[$project_id]['files']++;
                        }

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_pip'] += $image_billing['num_pip'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['num_pip'] += $image_billing['num_pip'];
                        self::$billing_summary[$project_id]['num_pip'] += $image_billing['num_pip'];

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_pct'] += $image_billing['num_pct'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['num_pct'] += $image_billing['num_pct'];
                        self::$billing_summary[$project_id]['num_pct'] += $image_billing['num_pct'];

                        if($image_billing['count_each_effect']) {
                            $total_effects = $image_billing['num_se_l1'] + $image_billing['num_se_l2'] + $image_billing['num_se_l3'] + $image_billing['num_se_l4'];
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['effects'] += $total_effects;
                            self::$billing_summary[$project_id]['subsets'][$subset_id]['effects'] += $total_effects;
                            self::$billing_summary[$project_id]['effects'] += $total_effects;
                        } else {
                            if(!empty($image_billing['highest_level_special_effect'])) {
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['effects']++;
                                self::$billing_summary[$project_id]['subsets'][$subset_id]['effects']++;
                                self::$billing_summary[$project_id]['effects']++;
                            }
                        }

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['num_rt_silo'] += $image_billing['num_rt_silo'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['num_rt_silo'] += $image_billing['num_rt_silo'];
                        self::$billing_summary[$project_id]['num_rt_silo'] += $image_billing['num_rt_silo'];

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level1'] += $image_billing['num_rt_l1'] + $image_billing['num_cx_l1'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level1'] += $image_billing['num_rt_l1'] + $image_billing['num_cx_l1'];
                        self::$billing_summary[$project_id]['total_level1'] += $image_billing['num_rt_l1'] + $image_billing['num_cx_l1'];

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level2'] += $image_billing['num_rt_l2'] + $image_billing['num_cx_l2'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level2'] += $image_billing['num_rt_l2'] + $image_billing['num_cx_l2'];
                        self::$billing_summary[$project_id]['total_level2'] += $image_billing['num_rt_l2'] + $image_billing['num_cx_l2'];

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level3'] += $image_billing['num_rt_l3'] + $image_billing['num_cx_l3'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level3'] += $image_billing['num_rt_l3'] + $image_billing['num_cx_l3'];
                        self::$billing_summary[$project_id]['total_level3'] += $image_billing['num_rt_l3'] + $image_billing['num_cx_l3'];

                        self::$billing_summary[$project_id]['subsets'][$subset_id]['records'][$record_id]['total_level4'] += $image_billing['num_rt_l4'] + $image_billing['num_cx_l4'];
                        self::$billing_summary[$project_id]['subsets'][$subset_id]['total_level4'] += $image_billing['num_rt_l4'] + $image_billing['num_cx_l4'];
                        self::$billing_summary[$project_id]['total_level4'] += $image_billing['num_rt_l4'] + $image_billing['num_cx_l4'];
                    }
                }
            }
        }

        foreach(self::$subs as $project_id => $subsets) {
            if(!isset(self::$billing_summary[$project_id])) {
                self::set_project_vars($project_id);
            }

            foreach($subsets['subsets'] as $subset_name => $subset) {
                if(!isset(self::$billing_summary[$project_id]['subsets'][$subset['subset_id']])) {
                    self::setup_subset_vars($project_id, $subset['subset_id']);
                }
            }
        }
    }

    public static function get_column_names() {
        $cMap = array();
        $res_column_names = mysql_query("SELECT
                                            DATA_TABLE_COL, NAME
                                         FROM
                                            cumulus_mirror_topps_production.cudbm_lay_assetrecords
                                         WHERE
                                            NAME IN ('AssetName', 'Component Name',
                                                      'NameNoExt', 'DetailsCollector',
                                                      'Subset Name', 'Topps Project Name',
                                                      'Version History')");

        while($row = mysql_fetch_assoc($res_column_names))
            $cMap[$row['NAME']] = $row['DATA_TABLE_COL'];

        return $cMap;
    }

    public static function get_max_for_level(&$billings, &$ib) {

        $level_max_ib = self::get_level_max_comparison($ib['highest_level_retouch'], $ib['highest_level_correction']);

        if(array_key_exists('level', $billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']])) {
            $new_max = self::get_level_max_comparison($level_max_ib, $billings[$ib['project_id']][$ib['subset_id']][$ib['RECORD_ID']]["level"]);
        } else {
            $new_max = $level_max_ib;
        }

        return $new_max;
    }

    public static function get_level_max_comparison($a, $b) {
        return ($a > $b) ? $a: $b;
    }

    public static function format_action($a) {
        $a_ = explode(":", $a);
        if($a_[0] == 'PU') {
            return 'Pickup';
        } else if($a_[0] == 'NEW') {
            return 'New Upload';
        } else if($a_[0] == 'REP') {
            return 'Replacement Upload';
        } else if($a_[0] == 'PIP') {
            return 'PIP';
        } else if($a_[0] == 'CX') {
            $a_[1] = substr($a_[1], 1);
            return "Correction Level {$a_[1]}";
        } else if($a_[0] == 'RT') {
            $a_[1] = substr($a_[1], 1);
            return "Retouch Level {$a_[1]}";
        } else {
            return $a_[0];
        }
    }

    public  static function get_annos($image_name) {
        $project = substr($image_name, 0, 6);
        $tcid = substr($image_name, 7, 4);
        $panel_code = substr($image_name, 11, 1);
        $panel_side = substr($image_name, 12, 1);
        //echo "$project - $tcid - $panel_code - $panel_side ";
        $res = mysql_query("SELECT pspa.annotation, u.username, ps.date_checked_in
                            FROM proof_set_pages psp
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                            INNER JOIN proof_set_page_annotations pspa
                                        ON psp.id = pspa.proof_set_page_id
                            INNER JOIN users u
                                        ON pspa.updated_by = u.id
                            WHERE
                                psp.project_code='{$project}'
                                AND psp.topps_card_id='{$tcid}'
                                AND psp.card_panel_code='{$panel_code}'
                                AND psp.card_panel_side='{$panel_side}'
                                AND is_blank=0");

        $annos = array();
        while($row = mysql_fetch_assoc($res)) {
            $row['date_checked_in'] = date("d-M-Y", strtotime($row['date_checked_in']));
            $annos[] = $row;
        }
        return $annos;
    }

    public static function get_action_comment($a_arr) {
        if($a_arr[0] == 'CX' || $a_arr[0] == 'RT' || $a_arr[0] == 'SE') {

            if(isset($a_arr[3]))
                $comm = $a_arr[3];
            else
                $comm = '';

            return "<br/> {$comm}";
        } else {
            return '';
        }
    }

    public static function parse_action($row, $date_format = 'd-M-Y') {
        $action_arr = explode("\t", $row['action']);
        if(count($action_arr) < 3) return false;
        $a__ = explode(":", $action_arr[3]);
        $action = self::format_action($action_arr[3]);

        if($action == 'Pickup' && isset($a__[3])) {
            $action_arr[2] = $a__[3];
        }

        if($action == 'PIP') {
            $action_arr[2] = $a__[2];
        }

        $action_comment = self::get_action_comment($a__);
        $pu_image_name = '';

        if(stripos($action_arr[2], 'from') !== false) {
            $get_pu_a = explode("from", $action_arr[2]);
            $pu_image_name = array_pop($get_pu_a);
            $pu_image_name = trim($pu_image_name);
        }

        if(stripos($action_arr[2], '@') !== false)
            $action_arr[2] = substr($action_arr[2], 0, stripos($action_arr[2], '@'));

        if(stripos($action_arr[2], 'by ') !== false)
            $action_arr[2] = str_replace('by ', '', $action_arr[2]);

        $date_timestamp = strtotime($action_arr[1]);

        return array('username' => $action_arr[2],
                     'date' => date($date_format, $date_timestamp),
                     'date_raw' => $action_arr[1],
                     'date_stamp' => $date_timestamp,
                     'action' => $action,
                     'version' => trim($action_arr[0]),
                     'action_comment' => trim($action_comment),
                     'pickup_image_name'=>$pu_image_name);
    }

    public static function get_all_image_details_by_image($image_name) {
        $res = mysql_query("SELECT iv.*
                            FROM cumulus_mirror_topps_production.image_version_history iv
                            WHERE
                                iv.image_name='{$image_name}'
                                AND iv.action NOT LIKE '%Original from Topps%'
                                AND iv.action NOT LIKE '%PIP%'");

        $details = array();
        while($row = mysql_fetch_assoc($res)) {
            $det = self::parse_action($row);
            if($det) $details[] = $det;
        }

        return $details;
    }

    public static function get_image_details($record_id, $image_name, $is_archive = false) {
        if($is_archive)
            $db_ = 'cumulus_mirror_topps_archive';
        else
            $db_ = 'cumulus_mirror_topps_production';

        $res = mysql_query("SELECT iv.*
                            FROM {$db_}.image_version_history iv
                            WHERE
                                iv.RECORD_ID={$record_id}
                                AND iv.action NOT LIKE '%Original from Topps%'");

        $details = array('summary' => array(), 'annotations' => array());
        while($row = mysql_fetch_assoc($res)) {
            $det = self::parse_action($row);
            if($det) $details['summary'][] = $det;
        }

        $details['annotations'] = self::get_annos($image_name);
        echo json_encode($details);
    }
}

if(isset($_POST)) {
    if(isset($_POST['get_image_detail'])) {
        if(isset($_POST['is_archive']) && $_POST['is_archive'] == 1)
            $is_archive = true;
        else
            $is_archive = false;
        ImageBillingHelper::get_image_details($_POST['RECORD_ID'], $_POST['image_name'], $is_archive);
    }
}
