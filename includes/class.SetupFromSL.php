<?php

    require_once('class.ProjectMilestones.php');

    require_once('../ObjectManagementTools/Save.php');

    require_once('Zend/Mail.php');
    require_once('Zend/Mail/Transport/Smtp.php');

    class SetupFromSL {
        public $project = Array();
        protected $project_id;
        protected $file_name;
        protected $user_id_uploading;
        protected $sheet_index_names = Array();
        protected $sheet_column_labels = Array();
        protected $sheets = Array();

        protected function construct_shared($excel_file_name, $sheets_to_use = null) {
            $this->file_name = $excel_file_name;
            $this->project['code'] = substr($this->file_name, 0, 6);
            @session_start();
	        $this->user_id_uploading = $_SESSION['Login']['UserID'];

            $theExcelDoc = new GetExcelInfo("excel-files/" . $this->file_name);
            $objPHPExcel = $theExcelDoc->GenerateExcelObj($sheets_to_use);

            $this->createArrayFromSheets($objPHPExcel);

            //$projectMilstonesTable = new ProjectMilestones();
            //$projectMilstonesTable->insertDefaultMilesotes($this->project_id);
        }

        protected function createArrayFromSheets($objPHPExcel) {
            $i = 0;
            foreach($objPHPExcel->getAllSheets() as $objWorksheet2) {
                $sheet_title = $objWorksheet2->getTitle();
                if(!empty($sheet_title) && str_replace(' ', '', strtolower($sheet_title)) != 'sellsheet') {
                    $this->sheet_index_names[$i] = $sheet_title;
                    $this->sheets[$i] = $objWorksheet2->toArray();
                }
                $i++;
            }
        }

        protected function check_required_columns($sheet_index) {
            $required_columns = Array('Subset' => false, 'Panel ID' => false, 'Card ID' => false, 'Subject Num' => false);
            foreach($this->sheet_column_labels[$sheet_index] as $column_name => $column_index) {
                $required_columns[$column_name] = true;
            }
            $k_ = array_search(false, $required_columns);
            if($k_ !== false) {
                $this->err("Missing required columns - {$this->sheet_index_names[$sheet_index]} - {$k_}");
            }
        }

        protected function project_exists() {
            $res = mysql_query("SELECT id FROM projects WHERE code='{$this->project['code']}'");
            if(mysql_num_rows($res) > 0) {
                $row = mysql_fetch_assoc($res);
                $this->project_id = $row['id'];
                return true;
            } else {
                return false;
            }
        }

        protected function parse_subject_list_array() {
            foreach($this->sheets as $sheetKey => $sheetValue) {
                $this->project['components'][$sheetKey]['name'] = $this->sheet_index_names[$sheetKey];
                $checked_columns = false;
                foreach($sheetValue as $sheetRowKey => $sheetRowValue) {
                    foreach($sheetRowValue as $sheetColumnKey => $sheetColumnValue) {
                        if($sheetRowKey != 0) {
                            if(!$checked_columns) {
                                $this->check_required_columns($sheetKey);
                                $checked_columns = true;
                            }
                            if($sheetColumnKey == $this->sheet_column_labels[$sheetKey]['Card ID']) {
                                // CARD ID CHECK
                                if(strlen($sheetColumnValue) != 4 || !is_numeric($sheetColumnValue)) {
                                    // ignore the row if it is not a proper card id
                                    unset($this->sheets[$sheetKey][$sheetRowKey]);
                                    continue(2);
                                }
                            } else if($sheetColumnKey == $this->sheet_column_labels[$sheetKey]['Subset']) {
                                // SUBSET CHECK
                                if(empty($sheetColumnValue)) {
                                    // if no subset attached to card throw error
                                    $this->err("Row {$sheetRowKey} has no subset listed - {$this->project['components'][$sheetKey]['name']}");
                                } else {
                                    // add subset to component
                                    $this->project['components'][$sheetKey]['subsets'][$sheetColumnValue]['name'] = $sheetColumnValue;
                                }
                            } else if($sheetColumnKey == $this->sheet_column_labels[$sheetKey]['Panel ID']) {
                                // PANEL CHECK
                                // panels can be empty, but they default to 'A'
                                if(empty($sheetColumnValue)) {
                                    $this->sheets[$sheetKey][$sheetRowKey][$sheetColumnKey] = 'A';
                                    $sheetColumnValue = 'A';
                                }
                                $subset_name = $this->sheets[$sheetKey][$sheetRowKey][$this->sheet_column_labels[$sheetKey]['Subset']];
                                $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_panels'][$sheetColumnValue]['code'] = $sheetColumnValue;
                            } else if((isset($this->sheet_column_labels[$sheetKey]['Pickup Image Front']) && $sheetColumnKey == $this->sheet_column_labels[$sheetKey]['Pickup Image Front'])
                                        || (isset($this->sheet_column_labels[$sheetKey]['Pickup Image Back']) && $sheetColumnKey == $this->sheet_column_labels[$sheetKey]['Pickup Image Back'])) {

                                $side_i = ($sheetColumnKey == $this->sheet_column_labels[$sheetKey]['Pickup Image Front']) ? 'F' : 'B';
                                $panel_code = $this->sheets[$sheetKey][$sheetRowKey][$this->sheet_column_labels[$sheetKey]['Panel ID']];
                                $subject_num = $this->sheets[$sheetKey][$sheetRowKey][$this->sheet_column_labels[$sheetKey]['Subject Num']];

                                if(empty($panel_code))
                                    $panel_code = 'A';

                                if(empty($subject_num))
                                    $subject_num = '1';

                                $subset_name = $this->sheets[$sheetKey][$sheetRowKey][$this->sheet_column_labels[$sheetKey]['Subset']];

                                if(!isset($this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_panels'][$panel_code]["num_img_{$side_i}"]))
                                    $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_panels'][$panel_code]["num_img_{$side_i}"] = 0;

                                if(!isset($this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_subject_images'][$panel_code]['subjects'][$subject_num]["num_img_{$side_i}"]))
                                    $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_subject_images'][$panel_code]['subjects'][$subject_num]["num_img_{$side_i}"] = 0;

                                if(!empty($sheetColumnValue)) {
                                    $images_arr = explode("/", $sheetColumnValue);

                                    foreach($images_arr as $k_i=>$v_i) {
                                        if(empty($v_i))
                                            unset($images_arr[$k_i]);
                                    }

                                    $num_images = count($images_arr);

                                    if($num_images > $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_subject_images'][$panel_code]['subjects'][$subject_num]["num_img_{$side_i}"])
                                        $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_subject_images'][$panel_code]['subjects'][$subject_num]["num_img_{$side_i}"] = $num_images;

                                    if($num_images > $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_panels'][$panel_code]["num_img_{$side_i}"])
                                        $this->project['components'][$sheetKey]['subsets'][$subset_name]['subset_panels'][$panel_code]["num_img_{$side_i}"] = $num_images;
                                }
                            }
                        } else {
                            $this->sheet_column_labels[$sheetKey][$sheetColumnValue] = $sheetColumnKey;
                        }
                    }
                }
            }
            //echo "<pre>"; print_r($this->project); echo "</pre>"; exit();
        }

        protected function err($err) {
            echo "{$err}";
            exit();
        }
    }
