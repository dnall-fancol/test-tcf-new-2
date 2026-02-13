<?php

class PickupHelper {

    public static function parse_pickup_column($pu) {
        $pu_card_str = strtoupper($pu);
        $pu_card_arr = explode('_', $pu_card_str);
        $pu_card_arr_count = count($pu_card_arr);

        $pu_info_arr = array(
            'project_code' => null,
            'topps_card_id' => null,
            'panel_code' => null
        );

        if($pu_card_arr_count == 1) {
            $len_tcid = strlen($pu_card_arr[0]);

            if($len_tcid > 4) {
                $pu_info_arr['topps_card_id'] = substr($pu_card_arr[0], 0, 4);
                $pu_info_arr['panel_code'] = substr($pu_card_arr[0], 4, 1);
            } else if($len_tcid == 4) {
                $pu_info_arr['topps_card_id'] = $pu_card_arr[0];
            }
        } else if($pu_card_arr_count == 2) {
            $len_proj = strlen($pu_card_arr[0]);

            if($len_proj == 6)
                $pu_info_arr['project_code'] = $pu_card_arr[0];

            $len_tcid = strlen($pu_card_arr[1]);

            if($len_tcid > 4) {
                $pu_info_arr['topps_card_id'] = substr($pu_card_arr[1], 0, 4);
                $pu_info_arr['panel_code'] = substr($pu_card_arr[1], 4, 1);
            } else if($len_tcid == 4) {
                $pu_info_arr['topps_card_id'] = $pu_card_arr[1];
            }
        }

        return $pu_info_arr;
    }

    public static function get_cp_id_from_card_group($project_code, $topps_card_id, $panel_code) {
        $get_cp_id = mysql_query("SELECT cp.id
                                  FROM cards ca
                                  INNER JOIN subsets su ON ca.subset_id = su.id
                                  INNER JOIN components co ON su.component_id = co.id
                                  INNER JOIN projects pr ON co.project_id = pr.id
                                  INNER JOIN subset_panels sp ON su.id = sp.subset_id
                                                              AND sp.panel_code='{$panel_code}'
                                  INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                                                            AND cp.card_id = ca.id
                                  WHERE
                                      pr.code='{$project_code}'
                                      AND ca.topps_card_id='{$topps_card_id}'
                                  ORDER BY ca.active DESC");

        return mysql_fetch_assoc($get_cp_id);
    }

    public static function check_subject_for_pu_col($subject_arr, $subject_column, $side_to_check, $default_project_code, $default_card_panel_code) {
        $subject_arr[$subject_column] = trim($subject_arr[$subject_column]);
        if(!empty($subject_arr[$subject_column])) {
            $pu_info_arr = PickupHelper::parse_pickup_column($subject_arr[$subject_column]);
            if($pu_info_arr['topps_card_id']) {
                $pr_code = ($pu_info_arr['project_code']) ? $pu_info_arr['project_code'] : $default_project_code;
                $panel_code = ($pu_info_arr['panel_code']) ? $pu_info_arr['panel_code'] : $default_card_panel_code;

                $panel_ = PickupHelper::get_cp_id_from_card_group($pr_code, $pu_info_arr['topps_card_id'], $panel_code);

                if($panel_) {
                    $cps = CardPanelSide::get_card_panel_side($panel_['id'], $side_to_check, true, true);
                    return $cps;
                }
            }
        }

        return null;
    }

    public static function check_pickup_group($subjects_arr, $default_project_code, $default_card_panel_code, $side_to_check = null) {
        $side_to_check = strtoupper($side_to_check);
        $side_to_check = ($side_to_check == 'F' || $side_to_check == 'FR' || $side_to_check == 'FRONT') ? 'F' : 'B';
        $side_disp = ($side_to_check == 'F') ? 'front' : 'back';

        $source_card_panel_sides = array();
        $source_card_panel_sides['card'] = array();
        $source_card_panel_sides['variable'] = array();

        foreach($subjects_arr as $subject_arr) {
            $cps = PickupHelper::check_subject_for_pu_col($subject_arr, "pickup_card_{$side_disp}", $side_to_check, $default_project_code, $default_card_panel_code);
            if($cps) $source_card_panel_sides['card'][] = $cps;

            $cps = PickupHelper::check_subject_for_pu_col($subject_arr, "pickup_variable_{$side_disp}", $side_to_check, $default_project_code, $default_card_panel_code);
            if($cps) $source_card_panel_sides['variable'][] = $cps;
        }

        return $source_card_panel_sides;
    }

    public static function check_pickup($default_project_code, $default_card_panel_code, $subjects_arr, $side_to_check = null, $type = 'card') {
        $side_to_check = strtoupper($side_to_check);
        $side_to_check = ($side_to_check == 'F' || $side_to_check == 'FR' || $side_to_check == 'FRONT') ? 'F' : 'B';
        $side_disp = ($side_to_check == 'F') ? 'front' : 'back';

        $subject_column = "pickup_{$type}_{$side_disp}";

        $source_card_panel_sides = array();

        foreach($subjects_arr as $subject_arr) {
            $cps = PickupHelper::check_subject_for_pu_col($subject_arr, $subject_column, $side_to_check, $default_project_code, $default_card_panel_code);
            if($cps) $source_card_panel_sides[] = $cps;
        }

        return $source_card_panel_sides;
    }

    public static function get_side_from_str($side_to_check, $return_type = 'single') {
        $side_to_check = strtoupper($side_to_check);
        $side_to_check = ($side_to_check == 'F' || $side_to_check == 'FR' || $side_to_check == 'FRONT') ? 'F' : 'B';
        $side_disp = ($side_to_check == 'F') ? 'front' : 'back';

        if($return_type == 'full')
            return $side_disp;
        else
            return $side_to_check;
    }

    public static function extract_tcid_side($puc) {
        $topps_card_id = null;
        $side = null;

        $len = strlen($puc);
        if($len >= 4) {
            $topps_card_id = substr($puc, 0, 4);

            if($len > 4) {
                $side = substr($puc, 3, 1);
            }
        }

        return array('topps_card_id'=>$topps_card_id, 'side'=>$side);
    }

    public static function get_pickup_card_status($puc, $to_return = 'status')
    {
        $split = explode('_', $puc);

        if (count($split) == 2 && strlen($split[0]) == 6) {
            $project_code = $split[0];
            $topps_card_id = substr($split[1], 0, 4);
            $side = substr($split[1], -1);
            $panelCode = substr($split[1], -2, 1);

            if ($side === 'F' || $side === 'B') {
                if ($project_code && $topps_card_id) {
                    $cpIdDetails = mysql_query("SELECT cp.id
                                           FROM card_panels cp
                                           INNER JOIN cards ca ON cp.card_id = ca.id
                                           INNER JOIN subsets su ON ca.subset_id = su.id
                                           INNER JOIN components co ON su.component_id = co.id
                                           INNER JOIN projects pr ON co.project_id = pr.id
                                           INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                           WHERE
                                               pr.code='{$project_code}'
                                               AND ca.topps_card_id='{$topps_card_id}'
                                               AND sp.panel_code='{$panelCode}'
                                           ORDER BY ca.active DESC
                                           LIMIT 1");

                    $row = mysql_fetch_assoc($cpIdDetails);

                    if ($row) {
                        $cps = CardPanelSide::get_card_panel_side($row['id'], $side, true, true);

                        if ($cps) {
                            if ($to_return === 'cps') {
                                return $cps;
                            } else {
                                return $cps->status;
                            }
                        }
                    }
                }
            }
        }

        return null;
    }
}
