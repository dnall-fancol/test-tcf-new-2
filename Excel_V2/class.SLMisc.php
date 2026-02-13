<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubjectLists.php');
require_once('../Dashboard/DashMiscInfo.php');
require_once('../Dashboard/helper.SLDownload.php');

class SLMisc {

    public static $subsetsTable;

    public static function parse_change_res($log) {

        $changes = json_decode( $log, true );

        if(isset($changes['PickupImageErrors'])) {
            foreach($changes['PickupImageErrors'] as $k => $v) {
                $subset = self::$subsetsTable->fetchById($v['subset_id']);
                $changes['PickupImageErrors'][$k]['subset_name'] = $subset['name'];
            }
        } else {
            $changes['PickupImageErrors'] = array();
        }

        if(isset($changes['SubjectLockedErrors'])) {
            foreach($changes['SubjectLockedErrors'] as $k => $v) {
                $subset = self::$subsetsTable->fetchById($v['subset']);
                $changes['SubjectLockedErrors'][$k]['subset_name'] = $subset['name'];
            }
        } else {
            $changes['SubjectLockedErrors'] = array();
        }

        if(isset($changes['CardInactiveSubjects'])) {
            foreach($changes['CardInactiveSubjects'] as $k => $v) {
                $subset = self::$subsetsTable->fetchById($v['subset']);
                $changes['CardInactiveSubjects'][$k]['subset_name'] = $subset['name'];
            }
        } else {
            $changes['CardInactiveSubjects'] = array();
        }

        if(isset($changes['PickupImages'])) {
            foreach($changes['PickupImages'] as $k => $v) {
                $subset = self::$subsetsTable->fetchById($v['subset']);
                $changes['PickupImages'][$k]['subset_name'] = $subset['name'];
            }
        } else {
            $changes['PickupImages'] = array();
        }

        $changes['PickupCards'] = array();

        if(isset($changes['non_image_pickups']) && isset($changes['non_image_pickups']['cards'])) {
            foreach(array('F','B') as $side) {
                if(isset($changes['non_image_pickups']['cards'][$side])) {
                    foreach($changes['non_image_pickups']['cards'][$side] as $v) {
                        $changes['PickupCards'][] = $v;
                    }
                }
            }
            usort($changes['PickupCards'], function($a, $b) {
                return strnatcmp($a['target'], $b['target']);
            });
        }

        if(isset($changes['CardSubjects'])) {
            foreach($changes['CardSubjects'] as $k => $v) {
                $subset = self::$subsetsTable->fetchById($v['subset']);
                $changes['CardSubjects'][$k]['subset_name'] = $subset['name'];
            }
        } else {
            $changes['CardSubjects'] = array();
        }

        if(!isset($changes['generic_errors'])) {
            $changes['generic_errors'] = array();
        }

        if(!isset($changes['rex_vars'])) {
            $changes['rex_vars'] = array();
        }

        return $changes;
    }

    public static function display_sl_download_link($project_id, $return_info_array = false) {
        return SLDownload::display_sl_download_link($project_id, $return_info_array);
    }

    public static function display_sl_download_link_with_name($project_id) {
        $arr = self::display_sl_download_link($project_id, true);
        $file_name = ($arr['subject_list']) ? $arr['subject_list']->file_name : '';
        return "<span>{$file_name} {$arr['to_show']}</span>";
    }

    public static function get_sl_changes_details_by_id($sl_id) {
        $res = mysql_query("SELECT * FROM subject_lists WHERE id={$sl_id}");
        $row = mysql_fetch_assoc($res);
        $log_arr = self::parse_change_res ( $row['import_log'] );
        $log_arr['hid_comps_on_verification'] = $row['hid_comps_on_verification'];
        echo json_encode( $log_arr );
    }

    public static function get_sl_changes_details_by_dates($project_id, $date1, $date2) {
        $date1 = str_replace('-', '/', $date1);
        $date2 = str_replace('-', '/', $date2);

        $res = mysql_query("SELECT *
                            FROM subject_lists
                            WHERE
                                project_id={$project_id}
                                AND completed_upload=1
                                AND inserted
                                    BETWEEN
                                        STR_TO_DATE('". date("m/d/Y", strtotime($date1)) ."', '%m/%d/%Y')
                                        AND STR_TO_DATE('". date("m/d/Y", strtotime($date2)) ."', '%m/%d/%Y')");

        self::merge_multiple_sl_documents($res);
    }

    public static function merge_multiple_sl_documents($res) {
        $all_changes = array();
        $final_changes_set = array(
            'PickupImageErrors' => array(),
            'SubjectLockedErrors' => array(),
            'CardInactiveSubjects' => array(),
            'PickupImages' => array(),
            'CardSubjects' => array(),
            'generic_errors' => array(),
            'PickupCards' => array(),
            'rex_vars' => array()
        );

        while($row = mysql_fetch_assoc($res)) {
            $all_changes[] = self::parse_change_res ( $row['import_log'] );
        }

        foreach($all_changes as $changes) {
            $final_changes_set['PickupImageErrors'] = array_merge($changes['PickupImageErrors'], $final_changes_set['PickupImageErrors']);
            $final_changes_set['SubjectLockedErrors'] = array_merge($changes['SubjectLockedErrors'], $final_changes_set['SubjectLockedErrors']);
            $final_changes_set['CardInactiveSubjects'] = array_merge($changes['CardInactiveSubjects'], $final_changes_set['CardInactiveSubjects']);
            $final_changes_set['PickupImages'] = array_merge($changes['PickupImages'], $final_changes_set['PickupImages']);
            $final_changes_set['PickupCards'] = array_merge($changes['PickupCards'], $final_changes_set['PickupCards']);
            $final_changes_set['CardSubjects'] = array_merge($changes['CardSubjects'], $final_changes_set['CardSubjects']);
            $final_changes_set['generic_errors'] = array_merge($changes['generic_errors'], $final_changes_set['generic_errors']);
            $final_changes_set['rex_vars'] = array_merge($changes['rex_vars'], $final_changes_set['rex_vars']);
        }

        $final_changes_set['hid_comps_on_verification'] = $row['hid_comps_on_verification'];

        echo json_encode ( $final_changes_set );
    }

    public static function get_sl_change_details_by_multiple_ids($ids_comma) {

        $res = mysql_query("SELECT *
                            FROM subject_lists
                            WHERE
                                id IN ({$ids_comma})");

        self::merge_multiple_sl_documents($res);
    }
}

if(isset($_POST)) {
    SLMisc::$subsetsTable = new Subsets();
    if(isset($_POST['get_sl_change_details_by_id'])) {
        SLMisc::get_sl_changes_details_by_id($_POST['get_sl_change_details_by_id']);
    } else if(isset($_POST['get_sl_change_details_by_date_range'])) {
        SLMisc::get_sl_changes_details_by_dates($_POST['get_sl_change_details_by_date_range'], $_POST['date_range_1'], $_POST['date_range_2']);
    } else if(isset($_POST['get_sl_change_details_by_multiple_ids'])) {
        SLMisc::get_sl_change_details_by_multiple_ids($_POST['get_sl_change_details_by_multiple_ids']);
    } else if(isset($_POST['display_sl_download_link'])) {
        echo SLMisc::display_sl_download_link($_POST['display_sl_download_link']);
    } else if(isset($_POST['display_sl_download_link_with_name'])) {
        echo SLMisc::display_sl_download_link_with_name($_POST['display_sl_download_link_with_name']);
    }
}

?>
