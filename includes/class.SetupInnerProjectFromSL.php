<?php

    require_once('class.SetupFromSL.php');

    class SetupInnerProjectFromSL extends SetupFromSL {
        public $project_current_state = array();
        protected $accepted_to_add = array();
        protected $for_display = false;

        public function __construct($excel_file_name, $for_display = false, $changes_to_keep = array()) {
            $fn = $excel_file_name;
            $pr_code = substr($fn, 0, 6);

            $pr_sl = mysql_query("SELECT sl.sheets_to_use
                                  FROM projects pr
                                  INNER JOIN subject_lists sl ON pr.id = sl.project_id
                                  WHERE
                                      pr.code='{$pr_code}'
                                      AND sl.sheets_to_use!=''");

            $sl = mysql_fetch_assoc($pr_sl);
            $sheets_to_use = null;

            if($sl) {
                $stu = explode(",", $sl['sheets_to_use']);

                foreach($stu as $k_=>$stu_) {
                    if(empty($stu_))
                        unset($stu[$k_]);
                }

                if(count($stu))
                    $sheets_to_use = $stu;
            }

            $this->construct_shared($excel_file_name, $sheets_to_use);
            $this->for_display = $for_display;
            $this->accepted_to_add = $changes_to_keep;

            if(!$for_display && empty($this->accepted_to_add))
                $this->err("Nothing selected to add.");

            $this->instance_setup();
        }

        public static function format_posted_data($request_str) {
            $changes_to_keep = array();

            if(isset($request_str['components'])) {
                foreach($request_str['components'] as $component) {
                    $changes_to_keep['components'][$component]['name'] = $component;
                }
            }

            if(isset($request_str['subsets'])) {
                foreach($request_str['subsets'] as $subset) {
                    $arr = explode('___', $subset);
                    $component = $arr[0];
                    $subset = $arr[1];
                    $changes_to_keep['components'][$component]['subsets'][$subset]['name'] = $subset;
                }
            }

            if(isset($request_str['subset_panel_codes'])) {
                foreach($request_str['subset_panel_codes'] as $subset_panel_code) {
                    $arr = explode('___', $subset_panel_code);
                    $component = $arr[0];
                    $subset = $arr[1];
                    $panel_code = $arr[2];
                    //echo "<pre>"; print_r($changes_to_keep['components'][$component]['subsets'][$subset]); echo "</pre>"; exit();
                    $changes_to_keep['components'][$component]['subsets'][$subset]['subset_panel_codes'][$panel_code] = $panel_code;
                }
            }

            return $changes_to_keep;
        }

        protected function instance_setup() {
            $this->parse_subject_list_array();
            if(!$this->project_exists())
                $this->err("Project does not exist.");

            $this->get_current_project_state();
            $this->mark_new_in_sl_arr();

            if(!$this->for_display) {
                $this->insert_new();
                echo "<a href=\"../ObjectManagementTools/specificProject.php?projectId={$this->project_id}\">View in project admin</a>";
            }
        }

        protected function insert_new() {
            if(!array_key_exists('components', $this->project)) { return; }
            foreach($this->project['components'] as $component) {
                //echo "<pre>"; print_r($component['name']); print_r($this->accepted_to_add['components']); echo "</pre>"; exit();
                if(!isset($this->accepted_to_add['components'])
                   || !array_key_exists($component['name'], $this->accepted_to_add['components'])) {
                    continue;
                }
                if($component['is_new']) {
                    mysql_query("INSERT INTO components SET
                                 project_id='{$this->project_id}',
                                 name='{$component['name']}'");
                    $component_id = mysql_insert_id();
                } else {
                    $component_id = $component['component_id'];
                }
                if(!array_key_exists('subsets', $component)) { continue; }
                foreach($component['subsets'] as $subset) {
                    if(!isset($this->accepted_to_add['components'][$component['name']]['subsets'])
                       || !array_key_exists($subset['name'], $this->accepted_to_add['components'][$component['name']]['subsets'])) {
                        continue;
                    }
                    if($subset['is_new']) {
                        mysql_query("INSERT INTO subsets SET
                                 component_id='{$component_id}',
                                 name='{$subset['name']}'");
                        $subset_id = mysql_insert_id();
                    } else {
                        $subset_id = $subset['subset_id'];
                    }

                    if(isset($subset['subset_panels']) && count($subset['subset_panels'])) {
                        foreach($subset['subset_panels'] as $panel_code => $subset_panel) {
                            if($subset_panel['is_new']) {
                                mysql_query("INSERT INTO subset_panels SET
                                     subset_id={$subset_id},
                                     panel_code='{$panel_code}'");
                            }
                        }
                    }


                    if(!isset($subset['subset_subject_images'])) continue;

                    foreach($subset['subset_subject_images'] as $panel_code=>$subset_panel) {
                        if(!isset($this->accepted_to_add['components'][$component['name']]['subsets'][$subset['name']]['subset_panel_codes'])
                           || !array_key_exists($panel_code, $this->accepted_to_add['components'][$component['name']]['subsets'][$subset['name']]['subset_panel_codes'])
                           || !$subset_panel['is_new']) {
                            continue;
                        }

                        $num_front_ = 0;
                        $num_back_ = 0;

                        foreach($subset_panel['subjects'] as $panel_subject) {
                            $num_front_ += $panel_subject['num_img_F'];
                            $num_back_ += $panel_subject['num_img_B'];
                        }

                        if($num_front_ == 0)
                            $num_front_ = 1;

                        $res_check_if_exists = mysql_query("SELECT id FROM subset_panels
                                                            WHERE
                                                                subset_id={$subset_id}
                                                                AND panel_code='{$panel_code}'");

                        if(mysql_num_rows($res_check_if_exists)) {
                            $row_check_exists = mysql_fetch_assoc($res_check_if_exists);
                            $subset_panel_id = $row_check_exists['id'];

                            mysql_query("UPDATE subset_panels SET
                                     num_images_front='{$num_front_}',
                                     num_images_back='{$num_back_}'
                                     WHERE id = {$subset_panel_id}");
                        } else {
                            mysql_query("INSERT INTO subset_panels SET
                                     subset_id='{$subset_id}',
                                     panel_code='{$panel_code}',
                                     num_images_front='{$num_front_}',
                                     num_images_back='{$num_back_}'");

                            $subset_panel_id = mysql_insert_id();
                        }

                        SaveEdit::editCardImagesAfterSubsetPanelEdit($subset_panel_id, false);
                    }
                }
            }
        }

        protected function get_current_project_state() {
            $res = mysql_query("SELECT
                                    pr.code AS project_code,
                                    co.name AS component_name,
                                    co.id AS component_id,
                                    su.name AS subset_name,
                                    su.id AS subset_id,
                                    sp.id AS subset_panel_id,
                                    sp.panel_code AS subset_panel_code
                                FROM
                                    projects pr
                                    LEFT JOIN components co ON pr.id = co.project_id
                                    LEFT JOIN subsets su ON co.id = su.component_id
                                    LEFT JOIN subset_panels sp ON su.id = sp.subset_id
                                WHERE
                                    pr.id={$this->project_id}");

            while($row = mysql_fetch_assoc($res)) {

                if(empty($row['component_id'])) { continue; }
                $this->project_current_state['components'][$row['component_name']]['name'] = $row['component_name'];
                $this->project_current_state['components'][$row['component_name']]['id'] = $row['component_id'];

                if(empty($row['subset_id'])) { continue; }
                $this->project_current_state['components'][$row['component_name']]['subsets'][$row['subset_name']]['name'] = $row['subset_name'];
                $this->project_current_state['components'][$row['component_name']]['subsets'][$row['subset_name']]['id'] = $row['subset_id'];

                if(empty($row['subset_panel_code'])) { continue; }
                $this->project_current_state['components'][$row['component_name']]['subsets'][$row['subset_name']]['subset_panels'][$row['subset_panel_code']] = $row['subset_panel_code'];
            }
            //echo "<pre>"; print_r($this->project_current_state); echo "</pre>"; exit();
        }

        protected function mark_new_in_sl_arr() {
            foreach($this->project['components'] as $sheetKey => $component) {
                $component_name = $component['name'];
                if(array_key_exists($component_name, $this->project_current_state['components'])) {
                    $this->project['components'][$sheetKey]['is_new'] = false;
                    $this->project['components'][$sheetKey]['component_id'] = $this->project_current_state['components'][$component_name]['id'];
                } else {
                    $this->project['components'][$sheetKey]['is_new'] = true;
                }
                if(!array_key_exists('subsets', $component)) { continue; }
                foreach($component['subsets'] as $subset_name => $subset) {
                    if($this->project['components'][$sheetKey]['is_new']) {
                        $this->project['components'][$sheetKey]['subsets'][$subset_name]['is_new'] = true;
                    } else {
                        if(array_key_exists($subset_name, $this->project_current_state['components'][$component_name]['subsets'])) {
                            $this->project['components'][$sheetKey]['subsets'][$subset_name]['is_new'] = false;
                        } else {
                            $this->project['components'][$sheetKey]['subsets'][$subset_name]['is_new'] = true;
                        }
                    }
                    if(!$this->project['components'][$sheetKey]['subsets'][$subset_name]['is_new']) {
                        $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_id'] = $this->project_current_state['components'][$component_name]['subsets'][$subset_name]['id'];
                    }
                    if(!array_key_exists('subset_panels', $subset)) { continue; }
                    foreach($subset['subset_panels'] as $subset_panel_code => $subset_panel) {
                        if($this->project['components'][$sheetKey]['subsets'][$subset_name]['is_new']) {
                            $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_panels'][$subset_panel_code]['is_new'] = true;
                        } else {
                            if(!array_key_exists('subset_panels', $this->project_current_state['components'][$component_name]['subsets'][$subset_name])) {
                                $this->project_current_state['components'][$component_name]['subsets'][$subset_name]['subset_panels'] = array();
                            }
                            $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_panels'][$subset_panel_code]['is_new'] = (array_key_exists($subset_panel_code, $this->project_current_state['components'][$component_name]['subsets'][$subset_name]['subset_panels'])) ? false: true;
                        }
                    }

                    if(!array_key_exists('subset_subject_images', $subset)) { continue; }
                    foreach($subset['subset_subject_images'] as $subset_panel_code => $subset_panel) {
                        if($this->project['components'][$sheetKey]['subsets'][$subset_name]['is_new']) {
                            $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_subject_images'][$subset_panel_code]['is_new'] = true;
                        } else {
                            if(!array_key_exists('subset_subject_images', $this->project_current_state['components'][$component_name]['subsets'][$subset_name])) {
                                $this->project_current_state['components'][$component_name]['subsets'][$subset_name]['subset_subject_images'] = array();
                            }
                            $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_subject_images'][$subset_panel_code]['is_new'] = (array_key_exists($subset_panel_code, $this->project_current_state['components'][$component_name]['subsets'][$subset_name]['subset_subject_images'])) ? false: true;
                        }
                    }
                }
            }
            //echo "<pre>"; print_r($this->project); echo "</pre>"; exit();
        }
    }

?>