<?php

require_once('class.DataQueue.php');

class ProductionLocks {

    public static function get_project_lock_info($project_id, $spec_subset_id = null) {

        if($spec_subset_id) {
            $spec_subset_id = " AND su.id='{$spec_subset_id}' ";
        } else {
            $spec_subset_id = ' ';
        }

        $res = mysql_query("SELECT
                                cp.id AS panel_id,
                                ca.topps_card_id,
                                su.name AS subset_name,
                                su.id AS subset_id,
                                cp.production_lock_back,
                                cp.production_lock_front,
                                sp.panel_code
                              FROM projects pr
                              INNER JOIN components co ON co.project_id = pr.id
                              INNER JOIN subsets su ON su.component_id = co.id
                              INNER JOIN cards ca ON ca.subset_id = su.id
                              INNER JOIN card_panels cp ON ca.id = cp.card_id
                              INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                              WHERE
                                pr.id='{$project_id}'
                                {$spec_subset_id}
                              ORDER BY su.name");
        
        $subset_lock_arr = Array();
        while($sub = mysql_fetch_assoc($res)) {
            $subset_lock_arr[$sub['subset_id']]['info']['id'] = $sub['subset_id'];
            $subset_lock_arr[$sub['subset_id']]['info']['name'] = $sub['subset_name'];

            $subset_lock_arr[$sub['subset_id']]['info']['panels'][] = strtoupper($sub['panel_code']);

            if($sub['production_lock_front'] == '1') {
                $subset_lock_arr[$sub['subset_id']]['front_locked'][] = true;
            } else if($sub['production_lock_front'] == '0') {
                $subset_lock_arr[$sub['subset_id']]['front_locked'][] = false;
            }

            if($sub['production_lock_back'] == '1') {
                $subset_lock_arr[$sub['subset_id']]['back_locked'][] = true;
            } else if($sub['production_lock_back'] == '0') {
                $subset_lock_arr[$sub['subset_id']]['back_locked'][] = false;
            }
        }

        foreach($subset_lock_arr as $sub_id => $sub) {
            if(!in_array(false, $sub['back_locked'])) {
                $subset_lock_arr[$sub_id]['back_status'] = 'All Locked';
            } else if(!in_array(true, $sub['back_locked'])) {
                $subset_lock_arr[$sub_id]['back_status'] = 'None Locked';
            } else {
                $subset_lock_arr[$sub_id]['back_status'] = 'Some Locked';
            }

            if(!in_array(false, $sub['front_locked'])) {
                $subset_lock_arr[$sub_id]['front_status'] = 'All Locked';
            } else if(!in_array(true, $sub['front_locked'])) {
                $subset_lock_arr[$sub_id]['front_status'] = 'None Locked';
            } else {
                $subset_lock_arr[$sub_id]['front_status'] = 'Some Locked';
            }

            $subset_lock_arr[$sub_id]['back_status_disp'] = str_replace(' ', '_', $subset_lock_arr[$sub_id]['back_status']);
            $subset_lock_arr[$sub_id]['front_status_disp'] = str_replace(' ', '_', $subset_lock_arr[$sub_id]['front_status']);

            if($subset_lock_arr[$sub_id]['front_status'] == 'None Locked' && $subset_lock_arr[$sub_id]['back_status'] == 'None Locked') {
                $subset_lock_arr[$sub_id]['has_locks'] = false;
            } else {
                $subset_lock_arr[$sub_id]['has_locks'] = true;
            }

            $subset_lock_arr[$sub_id]['info']['panels'] = array_unique($subset_lock_arr[$sub_id]['info']['panels']);
            if(count($subset_lock_arr[$sub_id]['info']['panels']) > 1) {
                $subset_lock_arr[$sub_id]['info']['has_multiple_panels'] = true;
            } else {
                $subset_lock_arr[$sub_id]['info']['has_multiple_panels'] = false;
            }
        }

        return $subset_lock_arr;
    }

    public static function lock_or_unlock_all_in_subset($subset_id, $side, $lock_type_int, $specific_panel_code = null) {
        $side = strtoupper($side);
        $side_d = ($side == 'F' || $side == 'FR' || $side == 'FRONT') ? 'front': 'back';

        if($specific_panel_code) {
            $specific_panel_code = " AND sp.panel_code='{$specific_panel_code}' ";
        } else {
            $specific_panel_code = ' ';
        }

        mysql_query("UPDATE
                        card_panels cp
                     INNER JOIN cards ca ON cp.card_id = ca.id
                     INNER JOIN subsets su ON ca.subset_id = su.id
                     INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                     SET cp.production_lock_{$side_d}={$lock_type_int}
                     WHERE
                        su.id={$subset_id}
                        {$specific_panel_code}");

        if($lock_type_int == '0') {
            $res_get_cps = mysql_query("SELECT cp.id
                                        FROM card_panels cp
                                        INNER JOIN cards ca ON cp.card_id = ca.id
                                        INNER JOIN subsets su ON ca.subset_id = su.id
                                        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                        WHERE
                                            su.id='{$subset_id}'
                                            {$specific_panel_code}");
            while($cp = mysql_fetch_assoc($res_get_cps)) {
                DataQueue::process_by_cps($cp['id'], $side);
            }
        }

        if($specific_panel_code) {
            $res_proj = mysql_query("SELECT pr.id
                                     FROM subsets su
                                     INNER JOIN components co ON su.component_id = co.id
                                     INNER JOIN projects pr ON co.project_id = pr.id
                                     WHERE su.id={$subset_id}");
            $project = mysql_fetch_assoc($res_proj);
            $prod_lock_info = ProductionLocks::get_project_lock_info($project['id'], $subset_id);
            echo json_encode($prod_lock_info);
        }

        DashCronAPI::create_refresh_queue_entry_by_subset($subset_id, false, 150);
    }
    
    public static function cname_format($val) {
        $val = str_replace('_', ' ', $val);
        $val = ucwords($val);
        return $val;
    }

    public static function get_side_disp($side_char) {
        $side_char = strtoupper($side_char);
        return ($side_char == 'F' || $side_char == 'FR' || $side_char == 'FRONT') ? 'front': 'back';
    }

    public static function lock_card_panel($card_panel_id, $side) {
        $side = self::get_side_disp($side);
        mysql_query("UPDATE card_panels SET production_lock_{$side}='1' WHERE id='{$card_panel_id}'");
    }

    public static function unlock_card_panel($card_panel_id, $side) {
        $side = self::get_side_disp($side);
        mysql_query("UPDATE card_panels SET production_lock_{$side}='0' WHERE id='{$card_panel_id}'");

        self::process_unlocked_queue($card_panel_id, $side);
    }

    public static function process_unlocked_queue($card_panel_id, $side) {
        DataQueue::process_by_cps($card_panel_id, $side);
        DashCronAPI::add_card_panel_id_for_refresh($card_panel_id);
    }
}

if(isset($_REQUEST['locker'])) {
    if(isset($_REQUEST['lock_id'])) {
        ProductionLocks::lock_card_panel($_REQUEST['lock_id'], $_REQUEST['side']);
    } else if(isset($_REQUEST['unlock_id'])) {
        ProductionLocks::unlock_card_panel($_REQUEST['unlock_id'], $_REQUEST['side']);
    }
} else if(isset($_REQUEST['lock_all_in_subset'])) {
    if(isset($_REQUEST['specific_panel_code'])) {
        $spec_code = $_REQUEST['specific_panel_code'];
    } else {
        $spec_code = null;
    }

    ProductionLocks::lock_or_unlock_all_in_subset($_REQUEST['lock_all_in_subset'], $_REQUEST['side'], $_REQUEST['lock_type_int'], $spec_code);
}
