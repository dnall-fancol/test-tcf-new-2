<?php

require_once("phpexcel/Classes_new/PHPExcel.php");
require_once("phpexcel/Classes_new/PHPExcel/Reader/Excel5.php");
require_once("phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
require_once("phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("phpexcel/Classes_new/PHPExcel/Writer/Excel5.php");

class CreateChecklistOutputExcel extends CreateChecklistOutput {

    public function __construct($new_file_name) {

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/Checklist.xls");
        $componentStyle = array('font' => array('bold' => true));
        $subsetStyle = array('font' => array('bold' => true, 'underline' => PHPExcel_Style_Font::UNDERLINE_SINGLE));

        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        $project_id = self::$project['id'];

        $res_sl_sheet_order = mysql_query("SELECT subsets_used
                                           FROM subject_lists
                                           WHERE
                                               project_id={$project_id}
                                               AND sheets_to_use!=''
                                               AND (subsets_used!='' AND subsets_used IS NOT NULL)
                                           ORDER BY id DESC
                                           LIMIT 1");

        $sl = mysql_fetch_assoc($res_sl_sheet_order);

        if($sl) {
            $subsets_order_arr = explode(",", $sl['subsets_used']);
        }

        foreach(self::$components as $component) {
            $subsets_in_comp = self::$subsetsTable->fetchByComponent($component['id'], 'name');
            $subsets = array();

            if($sl) {
                foreach($subsets_order_arr as $subset_order_key => $subset_id) {
                    $subset_id = trim($subset_id);
                    foreach($subsets_in_comp as $sub_comp_key => $subset_in_comp) {
                        if($subset_id == $subset_in_comp['id']) {
                            $subsets[] = $subset_in_comp;
                            unset($subsets_in_comp[$sub_comp_key]);
                            unset($subsets_order_arr[$subset_order_key]);
                        }
                    }
                }
            } else {
                $subsets = $subsets_in_comp;
            }

            $current_sheet->getCellByColumnAndRow(0, $this->current_row)->setValue($component['name']);
            $current_sheet->getStyleByColumnAndRow(0, $this->current_row)->applyFromArray($componentStyle);
            $this->current_row += 2;
            foreach($subsets as $subset) {
                // put the subset name in the second column & set to bold-underline
                $current_sheet->getCellByColumnAndRow(0, $this->current_row)->setValue($subset['name']);
                $current_sheet->getStyleByColumnAndRow(0, $this->current_row)->applyFromArray($subsetStyle);
                $this->current_row++;
                $res_subject = self::get_subjects_res($subset['id']);
                $subjects = array();
                while($subject = mysql_fetch_assoc($res_subject)) {
                    $subject['card_number'] = trim($subject['card_number']);
                    if(empty($subject['card_number']))
                        $subject['card_number'] = self::find_card_number($subject['card_id'], $subject['plate_number']);
                    $subjects[] = $subject;
                }
                usort($subjects, array('CreateChecklistOutput', 'sort_subjects_card_num'));
                $subjects_in_sub = array();
                foreach($subjects as $subject) {
                    $unq_name_str = "{$subject['card_id']}-{$subject['player_name']}";
                    // if a player with this name was already shown on panel, skip
                    if(isset($subjects_in_sub[$unq_name_str])) {
                        if($subjects_in_sub[$unq_name_str]['plate_number'] == $subject['plate_number'] &&
                            $subjects_in_sub[$unq_name_str]['card_number'] == $subject['card_number']) {
                            continue;
                        } else if($subjects_in_sub[$unq_name_str]['plate_number'] != $subject['plate_number'] &&
                            $subjects_in_sub[$unq_name_str]['card_number'] == $subject['card_number']) {
                            continue;
                        }
                    }

                    $current_sheet->getCellByColumnAndRow(0, $this->current_row)->setValue($subject['card_number']);
                    $current_sheet->getCellByColumnAndRow(1, $this->current_row)->setValue($subject['player_name']);
                    $current_sheet->getCellByColumnAndRow(2, $this->current_row)->setValue($subject['team']);
                    if(stripos($subject['legal'], "rookie") !== false ||
                        stripos($subject['card_title'], "rookie") !== false) {
                        $current_sheet->getCellByColumnAndRow(3, $this->current_row)->setValue("Rookie");
                    }
                    $alt_disp = (!empty($subject['alternate'])) ? 'Alt' : '';
                    $current_sheet->getCellByColumnAndRow(4, $this->current_row)->setValue($alt_disp);
                    $subjects_in_sub[$unq_name_str] = $subject;
                    $this->current_row++;
                }
                $this->current_row++;
            }
            $this->current_row += 2;
        }

        $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
        $objWriter->save($new_file_name);
    }

    public static function setup_required_vars($project_id) {
        if(empty(self::$projectsTable)) {
            self::$projectsTable = new Projects();
            self::$componentsTable = new Components();
            self::$subsetsTable = new Subsets();

            self::$project = self::$projectsTable->fetchById($project_id);
            self::$components = array();

            $res_sl_sheet_order = mysql_query("SELECT sheets_to_use
                                               FROM subject_lists
                                               WHERE
                                                   project_id={$project_id}
                                                   AND sheets_to_use!=''
                                               ORDER BY id DESC
                                               LIMIT 1");

            $sl = mysql_fetch_assoc($res_sl_sheet_order);
            $sheets_order_arr = explode(",", $sl['sheets_to_use']);

            foreach($sheets_order_arr as $component_name) {
                $component_name = trim($component_name);

                $res_comp = mysql_query("SELECT *
                                         FROM components
                                         WHERE
                                            project_id={$project_id}
                                            AND name LIKE '{$component_name}'
                                         ORDER BY id DESC
                                         LIMIT 1");

                $comp_ = mysql_fetch_assoc($res_comp);

                if($comp_)
                    self::$components[] = $comp_;
            }
        }
    }
}

?>