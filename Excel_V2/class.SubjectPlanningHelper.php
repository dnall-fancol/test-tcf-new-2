<?php

set_time_limit(0);
ini_set("memory_limit", "2G");
ini_set("max_execution_time", "0");

require_once('../includes/config.inc.php');
require_once('../Dashboard/class.EditSLRow.php');
require_once('../includes/class.DashCronAPI.php');

class SubjectPlanningHelper {

    public static function get_subjects($subset_id, $panel_code) {
        $res = mysql_query("SELECT cs.*
                            FROM subsets su
                            INNER JOIN subset_panels sp ON su.id = sp.subset_id
                                                        AND sp.panel_code='{$panel_code}'
                            INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                            INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
                            WHERE su.id={$subset_id}");

        $subjects = array();
        while($row = mysql_fetch_assoc($res)) {
            $subjects[] = $row;
        }
        echo json_encode($subjects);
    }

    public static function get_matching_subjects($subset_id,$target_subset_id) {
        $res = mysql_query("SELECT
                                source.first_name AS source_first_name,
                                source.last_name AS source_last_name,
                                source.id AS source_id,
                                source.panel_code AS source_panel_code,
                                source.card_id AS source_card_id,
                                source.topps_card_id AS source_topps_card_id,
                                source.plate_number AS source_plate,
                                source.subject_number AS source_subject_number,
                                target.first_name AS target_first_name,
                                target.last_name AS target_last_name,
                                target.id AS target_id,
                                target.panel_code AS target_panel_code,
                                target.card_id AS target_card_id,
                                target.topps_card_id AS target_topps_card_id,
                                target.plate_number AS target_plate,
                                target.subject_number AS target_subject_number
                            FROM
                                (SELECT cs.*, sp.panel_code, ca.id AS card_id, ca.topps_card_id
                                FROM subsets su
                                INNER JOIN subset_panels sp ON su.id = sp.subset_id
                                INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                                INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                WHERE su.id={$subset_id}) source
                            INNER JOIN
                                (SELECT cs.*, sp.panel_code, ca.id AS card_id, ca.topps_card_id
                                FROM subsets su
                                INNER JOIN subset_panels sp ON su.id = sp.subset_id
                                INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                                INNER JOIN card_subjects cs ON cs.card_panel_id = cp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                WHERE su.id={$target_subset_id}) target ON source.first_name = target.first_name
                                                                        AND source.last_name = target.last_name
                                                                        AND CONCAT(source.first_name, source.last_name) != ''");

        $subjects = array();
        while($row = mysql_fetch_assoc($res)) {
            $source = array('id'=>$row['source_id'], 'first_name'=>$row['source_first_name'],
                            'last_name'=>$row['source_last_name'], 'panel_code'=>$row['source_panel_code'],
                            'card_id'=>$row['source_card_id'], 'topps_card_id'=>$row['source_topps_card_id'],
                            'plate'=>$row['source_plate'], 'subject_number'=>$row['source_subject_number']);
            $target = array('id'=>$row['target_id'], 'first_name'=>$row['target_first_name'],
                            'last_name'=>$row['target_last_name'], 'panel_code'=>$row['target_panel_code'],
                            'card_id'=>$row['target_card_id'], 'topps_card_id'=>$row['target_topps_card_id'],
                            'plate'=>$row['target_plate'], 'subject_number'=>$row['target_subject_number']);

            $subjects[] = array('source'=>$source, 'target'=>$target);
        }
        echo json_encode($subjects);
    }

    public static function get_target_subsets($project_id) {
        $res = mysql_query("SELECT su.*
                            FROM subsets su
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE pr.id={$project_id}
                            ORDER BY su.name");
        $subsets = array();
        while($row = mysql_fetch_assoc($res)) {
            $subsets[] = $row;
        }
        echo json_encode($subsets);
    }

    public static function get_target_panels($subset_id) {
        $res = mysql_query("SELECT sp.* FROM subset_panels sp WHERE sp.subset_id={$subset_id}");
        $subset_panels = array();
        while($row = mysql_fetch_assoc($res)) {
            $subset_panels[] = $row;
        }
        echo json_encode($subset_panels);
    }

    public static function check_card_id_lengths($project_id, $card_id_start, $number_needed) {
        $tcid_to_be_created = "";

        for($i=$card_id_start; $i<=$card_id_start+$number_needed; $i++) {
            $tcid_to_be_created .= "'{$i}',";
        }

        $tcid_to_be_created = substr($tcid_to_be_created, 0, -1);
        $errors = array();
        $res = mysql_query("SELECT ca.id
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            WHERE
                                pr.id={$project_id}
                                AND ca.topps_card_id IN ({$tcid_to_be_created})");

        if(mysql_num_rows($res) > 0)
            $errors['error'] = true;

        echo json_encode($errors);
    }

    public static function get_pu($row_comp, &$selected_subject, $type, $side, $override = false) {
        $side_str = ($side == 'F') ? 'front' : 'back';
        $selected_subject["pickup_{$type}_{$side_str}"] = trim($selected_subject["pickup_{$type}_{$side_str}"]);

        if($type == 'image')
            $spec_str = "{$row_comp['from_panel_code']}{$side}1";
        else
            $spec_str = "";

        if(empty($selected_subject["pickup_{$type}_{$side_str}"]) || $override)
            $selected_subject["pickup_{$type}_{$side_str}"] = "{$row_comp['from_project_code']}_{$row_comp['from_topps_card_id']}{$spec_str}";
    }

    public static function get_dnc($row_comp, &$selected_subject, $override = false) {
        $selected_subject["do_not_compose"] = trim($selected_subject["do_not_compose"]);
        if(empty($selected_subject["do_not_compose"]) || $override)
            $selected_subject["do_not_compose"] = "{$row_comp['from_project_code']}_{$row_comp['from_topps_card_id']}";
    }

    public static function get_crop(&$selected_subject, $side) {
        $side_str = ($side == 'F') ? 'front' : 'back';
        if(!empty($selected_subject["pickup_image_{$side_str}"]) && stripos($selected_subject["pickup_image_{$side_str}"], "*") === false)
            $selected_subject["pickup_image_{$side_str}"] .= "*";
    }

    public static function get_updated_selected_subjects($old, $target_subset_panel, $card_id_start, $card_number_scheme, $card_number_scheme_extra, $options) {
        $new = array();
        $options = json_decode($options, true);
        $cur_card_id = $card_id_start;
        $plus_two = 0;
        (int)$zero_nine = $card_number_scheme_extra;

        foreach($old as $selected_subject) {
            $res_comp = mysql_query("SELECT
                                         co.name AS component_name,
                                         ca.topps_card_id AS from_topps_card_id,
                                         sp.panel_code AS from_panel_code,
                                         pr.code AS from_project_code
                                     FROM card_panels cp
                                     INNER JOIN cards ca ON cp.card_id = ca.id
                                     INNER JOIN subsets su ON ca.subset_id = su.id
                                     INNER JOIN components co ON su.component_id = co.id
                                     INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                     INNER JOIN projects pr ON co.project_id = pr.id
                                     WHERE
                                        cp.id={$selected_subject['card_panel_id']}");

            $row_comp = mysql_fetch_assoc($res_comp);

            foreach($selected_subject as $cs_column_nm => $cs_column_val) {
                if(!array_key_exists($cs_column_nm, SyncChangesToList::$columns_card_subjects_to_default_excel)) {
                    unset($selected_subject[$cs_column_nm]);
                    continue;
                }
            }

            $selected_subject['panel_code'] = $target_subset_panel['panel_code'];
            $selected_subject['subset'] = $target_subset_panel['subset_name'];
            $selected_subject['topps_card_id'] = $cur_card_id;

            if($options['pu_image_fr'])
                self::get_pu($row_comp, $selected_subject, 'image', 'F');

            if($options['pu_image_bk'])
                self::get_pu($row_comp, $selected_subject, 'image', 'B');

            if($options['pu_crop_fr'])
                self::get_crop($selected_subject, 'F');

            if($options['pu_crop_bk'])
                self::get_crop($selected_subject, 'B');

            if($options['pu_var_fr'])
                self::get_pu($row_comp, $selected_subject, 'variable', 'F');

            if($options['pu_var_bk'])
                self::get_pu($row_comp, $selected_subject, 'variable', 'B');

            if($options['pu_card_fr'])
                self::get_pu($row_comp, $selected_subject, 'card', 'F');

            if($options['pu_card_bk'])
                self::get_pu($row_comp, $selected_subject, 'card', 'B');

            if($options['do_not_compose'])
                self::get_dnc($row_comp, $selected_subject);

            if($card_number_scheme == 'zero_9_with_starting_num') {
                $c_num = $zero_nine;
            } else if($card_number_scheme == 'ss_code_with_initials') {
                $c_num = strtoupper("{$card_number_scheme_extra}-".substr($selected_subject['first_name'],0,1).substr($selected_subject['last_name'],0,1));
            } else if($card_number_scheme == 'prefix_plus_two') {
                $c_num = $card_number_scheme_extra.'-'.$plus_two;
            } else if($card_number_scheme == 'copy_card_num') {
                $c_num = $selected_subject['card_number'];
            } else {
                $c_num = '';
            }

            $selected_subject['card_number'] = $c_num;
            $new[$target_subset_panel['component_name']][] = $selected_subject;
            $cur_card_id++;
            $plus_two++;
            $zero_nine++;
        }

        return $new;
    }

    public static function begin_sl_update_process($selected_subjects_json, $target_subset_panel_id, $card_id_start, $card_number_scheme, $card_number_scheme_extra, $options) {
        require_once('class.SubjectPlanningSync.php');
        $selected_subjects = json_decode($selected_subjects_json, true);
        $subset_panel_r = mysql_query("SELECT
                                           sp.*,
                                           pr.id AS project_id,
                                           pr.code AS project_code,
                                           co.name AS component_name,
                                           su.name AS subset_name
                                       FROM subset_panels sp
                                       INNER JOIN subsets su ON sp.subset_id = su.id
                                       INNER JOIN components co ON su.component_id = co.id
                                       INNER JOIN projects pr ON co.project_id = pr.id
                                       WHERE sp.id={$target_subset_panel_id}");
        $subset_panel = mysql_fetch_assoc($subset_panel_r);
        $new_selected_subjects = self::get_updated_selected_subjects($selected_subjects, $subset_panel, $card_id_start, $card_number_scheme, $card_number_scheme_extra, $options);

        $sp_sync = new SubjectPlanningSync($subset_panel['project_id'], $new_selected_subjects, $subset_panel);
    }

    public static function get_pu_image_and_source($row_comp, &$selected_subject, $type, $side, $override = false) {
        $side_str = ($side == 'F') ? 'front' : 'back';
        $selected_subject["pickup_{$type}_{$side_str}"] = trim($selected_subject["pickup_{$type}_{$side_str}"]);
        $row_comp["pickup_{$type}_{$side_str}"] = trim($row_comp["pickup_{$type}_{$side_str}"]);

        $target_images_setup = OSLEFuncs::get_images_setup($selected_subject['id'], $side);
        $source_pu_images_arr = explode("/", $row_comp["pickup_{$type}_{$side_str}"]);
        $source_pu_images_arr_ = array();
        $num_target_images_setup = mysql_num_rows($target_images_setup);

        $num_images_added = 0;
        foreach($source_pu_images_arr as $source_pu) {
            $source_pu = trim($source_pu);
            if(!empty($source_pu) && $num_images_added < $num_target_images_setup) {
                $source_pu_images_arr_[] = $source_pu;
                $num_images_added++;
            }
        }

        $source_pickups_filters = implode("/", $source_pu_images_arr_);

        if(!empty($source_pickups_filters))
            $selected_subject["pickup_{$type}_{$side_str}"] = $source_pickups_filters;
        else if($num_target_images_setup)
            $selected_subject["pickup_{$type}_{$side_str}"] = "{$row_comp['from_project_code']}_{$row_comp['from_topps_card_id']}{$row_comp['from_panel_code']}{$side}1";
    }

    public static function get_crop_each(&$selected_subject, $side) {
        $side_str = ($side == 'F') ? 'front' : 'back';

        $images_arr = explode("/", $selected_subject["pickup_image_{$side_str}"]);

        foreach($images_arr as $key => $source_pu) {
            $source_pu = trim($source_pu);
            if(!empty($source_pu) && stripos($source_pu, "*") === false)
                $images_arr[$key] .= "*";
        }

        $selected_subject["pickup_image_{$side_str}"] = implode("/", $images_arr);
    }

    public static function begin_sl_update_process_osle($selected_subjects_json, $options) {
        $selected_subjects = json_decode($selected_subjects_json, true);
        $options = json_decode($options, true);
        $last = null;
        foreach($selected_subjects as $subject_link) {
            $source_subject = OSLEFuncs::get_sub_for_osle_edit($subject_link['source_id']);
            $target_subject = OSLEFuncs::get_sub_for_osle_edit($subject_link['target_id']);
            $last = $target_subject;

            $res_project = mysql_query("SELECT code FROM projects WHERE id={$source_subject['project_id']}");
            $row_project = mysql_fetch_assoc($res_project);

            $source_subject['from_project_code'] = $row_project['code'];
            $source_subject['from_topps_card_id'] = $source_subject['topps_card_id'];
            $source_subject['from_panel_code'] = $source_subject['Panel'];

            if($options['pu_image_fr']) {
                self::get_pu_image_and_source($source_subject, $target_subject, 'image', 'F', true);
            }

            if($options['pu_image_bk']) {
                self::get_pu_image_and_source($source_subject, $target_subject, 'image', 'B', true);
            }

            if($options['pu_crop_fr'])
                self::get_crop_each($target_subject, 'F');

            if($options['pu_crop_bk'])
                self::get_crop_each($target_subject, 'B');

            if($options['pu_var_fr'])
                self::get_pu($source_subject, $target_subject, 'variable', 'F', true);

            if($options['pu_var_bk'])
                self::get_pu($source_subject, $target_subject, 'variable', 'B', true);

            if($options['pu_card_fr'])
                self::get_pu($source_subject, $target_subject, 'card', 'F', true);

            if($options['pu_card_bk'])
                self::get_pu($source_subject, $target_subject, 'card', 'B', true);

            if($options['do_not_compose'])
                self::get_dnc($source_subject, $target_subject, true);

            $updater = new EditSLRow($target_subject);
        }

        if(!empty($last)) {
            DashCronAPI::create_refresh_queue_entry_by_subset($last['subset_id'], true, 166);
        }
    }
}

if(isset($_POST)) {
    if(isset($_POST['get_subjects'])) {
        SubjectPlanningHelper::get_subjects($_POST['subset_id'], $_POST['panel_code']);
    } else if(isset($_POST['get_matching_subjects'])) {
        SubjectPlanningHelper::get_matching_subjects($_POST['subset_id'], $_POST['target_subset_id']);
    } else if(isset($_POST['get_target_subsets'])) {
        SubjectPlanningHelper::get_target_subsets($_POST['project_id']);
    } else if(isset($_POST['get_target_panels'])) {
        SubjectPlanningHelper::get_target_panels($_POST['target_subset_id']);
    } else if(isset($_POST['check_card_id_lengths'])) {
        SubjectPlanningHelper::check_card_id_lengths($_POST['project_id'], $_POST['card_id_start'], $_POST['number_needed']);
    } else if(isset($_POST['begin_sl_update_process'])) {
        SubjectPlanningHelper::begin_sl_update_process($_POST['selected_subjects'], $_POST['target_subset_panel_id'],
                                                       $_POST['card_id_start'], $_POST['card_number_scheme'],
                                                       $_POST['card_number_scheme_extra'], $_POST['options']);
    } else if(isset($_POST['begin_sl_update_process_osle'])) {
        SubjectPlanningHelper::begin_sl_update_process_osle($_POST['selected_subjects'], $_POST['options']);
    }
}

?>
