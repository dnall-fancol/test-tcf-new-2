<?php

require_once('CreateChecklist_output_excel.php');

class CreateChecklistOutputExcelLicensing extends CreateChecklistOutputExcel {

    public function __construct($new_file_name) {

        $objReader = new PHPExcel_Reader_Excel5();
        $objPHPExcel = $objReader->load("../info/Checklist.xls");
        $header_style = array('font' => array('bold' => true));

        $current_sheet = $objPHPExcel->setActiveSheetIndex(0);
        $project_id = self::$project['id'];
        $project_info_parsed = self::parse_project_info();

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

        $current_sheet->getCellByColumnAndRow(0, $this->current_row)->setValue('Year');
        $current_sheet->getCellByColumnAndRow(1, $this->current_row)->setValue('Existing Product or New Product');
        $current_sheet->getCellByColumnAndRow(2, $this->current_row)->setValue('Product Type');
        $current_sheet->getCellByColumnAndRow(3, $this->current_row)->setValue('Wax/Set');
        $current_sheet->getCellByColumnAndRow(4, $this->current_row)->setValue('Division');
        $current_sheet->getCellByColumnAndRow(5, $this->current_row)->setValue('Sub Division');
        $current_sheet->getCellByColumnAndRow(6, $this->current_row)->setValue('Brand');
        $current_sheet->getCellByColumnAndRow(7, $this->current_row)->setValue('Product');
        $current_sheet->getCellByColumnAndRow(8, $this->current_row)->setValue('Sub Product');
        $current_sheet->getCellByColumnAndRow(9, $this->current_row)->setValue('Release Name');
        $current_sheet->getCellByColumnAndRow(10, $this->current_row)->setValue('Major Category');
        $current_sheet->getCellByColumnAndRow(11, $this->current_row)->setValue('Minor Category');
        $current_sheet->getCellByColumnAndRow(12, $this->current_row)->setValue('Player Name');
        $current_sheet->getCellByColumnAndRow(13, $this->current_row)->setValue('Card #');
        $current_sheet->getCellByColumnAndRow(14, $this->current_row)->setValue('Team');
        $current_sheet->getCellByColumnAndRow(15, $this->current_row)->setValue('Hobby / HTA');
        $current_sheet->getCellByColumnAndRow(16, $this->current_row)->setValue('Player ID');

        for($ii=0; $ii<17; $ii++)
            $current_sheet->getStyleByColumnAndRow($ii, $this->current_row)->applyFromArray($header_style);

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

            $this->current_row++;
            foreach($subsets as $subset) {
                $res_subject = self::get_subjects_res($subset['id']);
                $subs = array();

                $excluded = array();
                while($subject = mysql_fetch_assoc($res_subject)) {
                    if(isset($excluded[$subject['card_id']])) {
                        continue;
                    } else if(!empty($subject['exclude_from_checklist']) || !empty($subject['alternate'])) {
                        $excluded[$subject['card_id']] = true;
                        foreach($subs as $subk=>$sub) {
                            if($sub['card_id'] == $subject['card_id'])
                                unset($subs[$subk]);
                        }
                        continue;
                    }
                    $subject['card_number'] = trim($subject['card_number']);
                    if(empty($subject['card_number']))
                        $subject['card_number'] = self::find_card_number($subject['card_id'], $subject['plate_number']);
                    $subs[] = $subject;
                }
                usort($subs, array('CreateChecklistOutput', 'sort_subjects_card_num'));
                $subjects_in_sub = array();
                foreach($subs as $subject) {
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

                    $current_sheet->getCellByColumnAndRow(0, $this->current_row)->setValue(
                        $project_info_parsed['year']
                    );
                    $current_sheet->getCellByColumnAndRow(1, $this->current_row)->setValue(
                        $project_info_parsed['existing_product_or_new_product']
                    );
                    $current_sheet->getCellByColumnAndRow(2, $this->current_row)->setValue('');
                    $current_sheet->getCellByColumnAndRow(3, $this->current_row)->setValue('');
                    $current_sheet->getCellByColumnAndRow(4, $this->current_row)->setValue('');
                    $current_sheet->getCellByColumnAndRow(5, $this->current_row)->setValue('');
                    $current_sheet->getCellByColumnAndRow(6, $this->current_row)->setValue(
                        $project_info_parsed['brand']
                    );
                    $current_sheet->getCellByColumnAndRow(7, $this->current_row)->setValue(
                        $project_info_parsed['product']
                    );
                    $current_sheet->getCellByColumnAndRow(8, $this->current_row)->setValue('');
                    $current_sheet->getCellByColumnAndRow(9, $this->current_row)->setValue(
                        $project_info_parsed['release_name']
                    );
                    $current_sheet->getCellByColumnAndRow(10, $this->current_row)->setValue($subject['component_name']);
                    $current_sheet->getCellByColumnAndRow(11, $this->current_row)->setValue($subject['subset_name']);
                    $current_sheet->getCellByColumnAndRow(12, $this->current_row)->setValue($subject['player_name']);

                    $current_sheet->getCellByColumnAndRow(13, $this->current_row)->setValue($subject['card_number']);
                    $current_sheet->getCellByColumnAndRow(14, $this->current_row)->setValue($subject['team']);
                    $current_sheet->getCellByColumnAndRow(15, $this->current_row)->setValue('');
                    $current_sheet->getCellByColumnAndRow(16, $this->current_row)->setValue('');
                    $subjects_in_sub[$unq_name_str] = $subject;
                    $this->current_row++;
                }
            }
        }

        for($ii=0; $ii<17; $ii++)
            $current_sheet->getColumnDimensionByColumn($ii)->setAutoSize(true);

        $objWriter = new PHPExcel_Writer_Excel5($objPHPExcel);
        $objWriter->save($new_file_name);
    }

    public static function parse_project_info() {
        $project_info_parsed = array();
        $name_split = explode(" ", self::$project['name']);

        $project_info_parsed['year'] = array_shift($name_split);

        if(stripos(self::$project['name'], 'Bowman') !== false)
            $project_info_parsed['brand'] = 'Bowman';
        else
            $project_info_parsed['brand'] = 'Topps';

        if($name_split[0] == 'Topps' || $name_split[0] == 'Bowman')
            array_shift($name_split);

        $project_info_parsed['product'] = implode(" ", $name_split);
        $project_info_parsed['release_name'] = self::$project['name'];

        $code_product = substr(self::$project['code'], 3, 4);
        $res_extisting = mysql_query("SELECT code
                                      FROM projects
                                      WHERE code LIKE '%{$code_product}'");

        if(mysql_num_rows($res_extisting) > 1)
            $project_info_parsed['existing_product_or_new_product'] = 'Existing Product';
        else
            $project_info_parsed['existing_product_or_new_product'] = 'New Product';

        return $project_info_parsed;
    }

    public static function get_subjects_res($subset_id) {

        return mysql_query("SELECT
                                TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) as player_name,
                                TRIM(cs.first_name) AS first_name,
                                TRIM(cs.last_name) AS last_name,
                                TRIM(cs.team) AS team,
                                TRIM(cs.card_number) AS card_number,
                                TRIM(cs.legal) AS legal,
                                TRIM(cs.card_title) AS card_title,
                                cp.card_id,
                                TRIM(cs.alternate) AS alternate,
                                TRIM(cs.exclude_from_checklist) AS exclude_from_checklist,
                                cs.plate_number,
                                pr.code AS project_code,
                                pr.name AS project_name,
                                su.name AS subset_name,
                                co.name AS component_name
                            FROM subsets su
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                ca.subset_id={$subset_id}
                                AND ca.active=1
                            ORDER BY cp.id, cs.subject_number");
    }
}

?>