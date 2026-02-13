<?php

set_time_limit(3000);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "3000");

require_once('../login/loginChecker.php');
require_once("includes/getExcelInfo.php");
//require_once("includes/SLVerification.php");
require_once("includes/verification.php");
require_once("includes/uploadDoc.php");
require_once("includes/generateSLSaveFileName.php");
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');
@session_start();

class SyncChangesToList
{

    protected $latest_sl;
    protected $new_synced_sl;
    protected $project_id;

    protected $projectInfo;

    protected $project_code;
    protected $subjectListsTable;
    protected $unsynced_osle_changes;
    protected $latest_excel_object;
    protected $sheet_indexes_and_names;
    protected $file_extension = '';
    protected $column_mappings_from_user;
    protected $column_mappings_from_user_is_assoc = false;
    protected $usr = 0;
    protected $email_when_done = false;
    protected $components_in_project = array();
    protected $components_in_workbook = array();
    protected $columns_in_sheet_with_cells = array();

    public static $columns_card_subjects_to_default_excel = array(
        'panel_code' => 'Panel ID', 'subject_number' => 'Subject Num', 'plate_number' => 'Plate Change ID',
        'card_number' => 'Card Number', 'team' => 'Team', 'position' => 'Position',
        'topps_card_id' => 'Card ID', 'first_name' => 'First Name', 'last_name' => 'Last Name',
        'card_title' => 'Card Title', 'form' => 'Form', 'orientation' => 'Orientation',
        'board' => 'Board', 'inactive' => 'Inactive', 'legal' => 'Legal', 'rex_var_1' => 'RexVar1',
        'rex_var_2' => 'RexVar2', 'rex_var_3' => 'RexVar3', 'rex_var_4' => 'RexVar4',
        'rex_var_5' => 'RexVar5', 'rex_var_6' => 'RexVar6', 'rex_var_7' => 'RexVar7',
        'rex_var_8' => 'RexVar8', 'rex_var_9' => 'RexVar9', 'rex_var_10' => 'RexVar10',
        'rex_var_11' => 'RexVar11', 'rex_var_12' => 'RexVar12', 'rex_var_13' => 'RexVar13',
        'rex_var_14' => 'RexVar14', 'rex_var_15' => 'RexVar15', 'rex_var_16' => 'RexVar16',
        'rex_var_17' => 'RexVar17', 'rex_var_18' => 'RexVar18', 'rex_var_19' => 'RexVar19',
        'rex_var_20' => 'RexVar20', 'rex_var_21' => 'RexVar21', 'rex_var_22' => 'RexVar22',
        'rex_var_23' => 'RexVar23', 'rex_var_24' => 'RexVar24', 'rex_var_25' => 'RexVar25',
        'pickup_image_front' => 'Pickup Image Front', 'pickup_image_back' => 'Pickup Image Back',
        'pickup_variable_front' => 'Pickup Variable Front', 'pickup_variable_back' => 'Pickup Variable Back',
        'pickup_card_front' => 'Pickup Card Front', 'pickup_card_back' => 'Pickup Card Back',
        'alternate' => 'Alternate', 'exclude_from_checklist' => 'Exclude From Checklist',
        'do_not_compose' => 'Do Not Compose', 'total_card_quantity' => 'Total Card Quantity',
        'subset' => 'Subset', 'topps_card_id' => 'Card ID', 'sell_sheet_image' => 'Sell Sheet Image', 'box_image' => 'Box Image',
        'quantity_base' => 'Base',
        'quantity_parallel_1' => 'Parallel 1',
        'quantity_parallel_2' => 'Parallel 2',
        'quantity_parallel_3' => 'Parallel 3',
        'quantity_parallel_4' => 'Parallel 4',
        'quantity_parallel_5' => 'Parallel 5',
        'quantity_parallel_6' => 'Parallel 6',
        'quantity_parallel_7' => 'Parallel 7',
        'quantity_parallel_8' => 'Parallel 8',
        'quantity_parallel_9' => 'Parallel 9',
        'quantity_parallel_10' => 'Parallel 10',
        'quantity_parallel_11' => 'Parallel 11',
        'quantity_parallel_12' => 'Parallel 12',
        'quantity_parallel_13' => 'Parallel 13',
        'quantity_parallel_14' => 'Parallel 14',
        'quantity_parallel_15' => 'Parallel 15',
        'quantity_parallel_16' => 'Parallel 16',
        'quantity_parallel_17' => 'Parallel 17',
        'quantity_parallel_18' => 'Parallel 18',
        'quantity_parallel_19' => 'Parallel 19',
        'quantity_parallel_20' => 'Parallel 20',
        'quantity_parallel_21' => 'Parallel 21',
        'quantity_parallel_22' => 'Parallel 22',
        'quantity_parallel_23' => 'Parallel 23',
        'quantity_parallel_24' => 'Parallel 24',
        'quantity_parallel_25' => 'Parallel 25',
        'quantity_parallel_26' => 'Parallel 26',
        'quantity_parallel_27' => 'Parallel 27',
        'quantity_parallel_28' => 'Parallel 28',
        'quantity_parallel_29' => 'Parallel 29',
        'quantity_parallel_30' => 'Parallel 30',
        'quantity_parallel_31' => 'Parallel 31',
        'quantity_parallel_32' => 'Parallel 32',
        'quantity_parallel_33' => 'Parallel 33',
        'quantity_parallel_34' => 'Parallel 34',
        'quantity_parallel_35' => 'Parallel 35',
        'quantity_parallel_36' => 'Parallel 36',
        'quantity_parallel_37' => 'Parallel 37',
        'quantity_parallel_38' => 'Parallel 38',
        'quantity_parallel_39' => 'Parallel 39',
        'quantity_parallel_40' => 'Parallel 40',
        'quantity_parallel_41' => 'Parallel 41',
        'quantity_parallel_42' => 'Parallel 42',
        'quantity_parallel_43' => 'Parallel 43',
        'quantity_parallel_44' => 'Parallel 44',
        'quantity_parallel_45' => 'Parallel 45',
        'quantity_parallel_46' => 'Parallel 46',
        'quantity_parallel_47' => 'Parallel 47',
        'quantity_parallel_48' => 'Parallel 48',
        'quantity_parallel_49' => 'Parallel 49',
        'quantity_parallel_50' => 'Parallel 50',
        'quantity_parallel_51' => 'Parallel 51',
        'quantity_parallel_52' => 'Parallel 52',
        'quantity_parallel_53' => 'Parallel 53',
        'quantity_parallel_54' => 'Parallel 54',
        'quantity_parallel_55' => 'Parallel 55',
        'quantity_parallel_56' => 'Parallel 56',
        'quantity_parallel_57' => 'Parallel 57',
        'quantity_parallel_58' => 'Parallel 58',
        'quantity_parallel_59' => 'Parallel 59',
        'quantity_parallel_60' => 'Parallel 60',
        'quantity_1' => 'Quantity 1', 'quantity_2' => 'Quantity 2', 'quantity_3' => 'Quantity 3', 'quantity_4' => 'Quantity 4',
        'quantity_5' => 'Quantity 5', 'quantity_6' => 'Quantity 6', 'quantity_7' => 'Quantity 7', 'quantity_8' => 'Quantity 8',
        'quantity_9' => 'Quantity 9', 'quantity_10' => 'Quantity 10', 'quantity_11' => 'Quantity 11', 'quantity_12' => 'Quantity 12',
        'quantity_13' => 'Quantity 13', 'quantity_14' => 'Quantity 14', 'quantity_15' => 'Quantity 15',
        'quantity_16' => 'Quantity 16', 'quantity_17' => 'Quantity 17', 'quantity_18' => 'Quantity 18',
        'quantity_19' => 'Quantity 19', 'quantity_20' => 'Quantity 20',
        'alternate_quantity_1' => 'Alternate Quantity 1', 'alternate_quantity_2' => 'Alternate Quantity 2',
        'alternate_quantity_3' => 'Alternate Quantity 3', 'alternate_quantity_4' => 'Alternate Quantity 4',
        'alternate_quantity_5' => 'Alternate Quantity 5', 'alternate_quantity_6' => 'Alternate Quantity 6',
        'alternate_quantity_7' => 'Alternate Quantity 7', 'alternate_quantity_8' => 'Alternate Quantity 8',
        'alternate_quantity_9' => 'Alternate Quantity 9', 'alternate_quantity_10' => 'Alternate Quantity 10',
        'auto_total' => 'Auto Total', 'topps_subject_id' => 'Topps Subject ID', 'auto_type_id' => 'Auto Type',
        'relic_type_id' => 'Relic Type',
        'prospect' => 'Prospect',
        'multi_signer' => 'Multi-Signer',
        'sell_sheet' => 'Sell Sheet',
        'inscription' => 'Inscription',
        'inscription_detail' => 'Inscription Detail',
        'product_builder_json' => 'product_builder_json',
        'product_builder_has_autos' => 'product_builder_has_autos',
        'product_builder_has_relics' => 'product_builder_has_relics',
    );

    public function __construct($project_id, $email_when_done = false)
    {
        $this->project_id = $project_id;
        $this->email_when_done = $email_when_done;
        $projectRes = mysql_query("SELECT id, code, coa_code FROM projects WHERE id={$project_id} LIMIT 1");
        $this->projectInfo = mysql_fetch_assoc($projectRes);
        $compRes = mysql_query("SELECT name FROM components WHERE project_id={$project_id}");
        while ($comp_row = mysql_fetch_assoc($compRes)) {
            $this->components_in_project[] = $comp_row['name'];
        }
        $this->project_code = $this->projectInfo['code'];
        $this->subjectListsTable = new SubjectLists();
        $this->get_latest_sl();
        $this->get_unsynced_osle_changes();
        $this->file_extension = substr($this->latest_sl['file_name'], strrpos($this->latest_sl['file_name'], '.') + 1);
        $this->update_sl_object_with_unsynced_osle_changes();
        $this->insert_new_sl_row();
        $this->export_new_sl_object_to_excel_file();
        $this->redirect_user_to_download_file();
    }

    protected function insert_new_sl_row()
    {
        $new_list_version = $this->latest_sl['list_version'];

        $imp_log = mysql_real_escape_string($this->latest_sl['import_log']);
        $map_assoc = mysql_real_escape_string($this->latest_sl['sheet_column_map_assoc']);
        $sht_map = mysql_real_escape_string($this->latest_sl['sheet_map']);

        $import_log = (empty($this->latest_sl['import_log'])) ? "NULL" : "'{$imp_log}'";
        $sheet_map_assoc = (empty($this->latest_sl['sheet_column_map_assoc'])) ? "NULL" : "'{$map_assoc}'";
        $sheet_map_reg = (empty($this->latest_sl['sheet_map'])) ? "NULL" : "'{$sht_map}'";

        $new_list_version_excel_file = $new_list_version + 1; // excel file is updated, but db should still show old version

        $uploaded_file_name = "{$this->project_code}_VERSION({$new_list_version_excel_file})_.{$this->file_extension}";
        $new_file_name = generateSLSaveFileName($this->projectInfo, $this->file_extension);

        if (file_exists("excel-files/" . $new_file_name)) {
            $new_file_name = generateSLSaveFileName($this->projectInfo, $this->file_extension, true);
        }

        if (file_exists("excel-files/" . $new_file_name)) {
            $new_file_name = generateSLSaveFileName($this->projectInfo, $this->file_extension, $new_list_version_excel_file);
        }

        if (file_exists("excel-files/" . $new_file_name)) {
            throw new Exception("Unable to generate new file name for sync subject list.");
        }

        if (isset($_REQUEST['FORCE_user_id']) && !empty($_REQUEST['FORCE_user_id']))
            $this->usr = $_REQUEST['FORCE_user_id'];
        else if (isset($_SESSION['Login']['UserID']) && !empty($_SESSION['Login']['UserID']))
            $this->usr = $_SESSION['Login']['UserID'];
        else
            $this->usr = 0;

        mysql_query("INSERT INTO
						subject_lists
					 SET
						project_id='{$this->project_id}',
						file_name='{$new_file_name}',
						uploaded_file_name='{$uploaded_file_name}',
						inserted=NOW(),
						list_version='{$new_list_version}',
						notes='New Subject List created by OSLE.',
						import_log={$import_log},
						field_mapping='{$this->latest_sl['field_mapping']}',
                        sheet_column_map_assoc={$sheet_map_assoc},
                        sheet_map={$sheet_map_reg},
                        subsets_used='{$this->latest_sl['subsets_used']}',
						user_id='{$this->usr}',
						error_email_sent=0,
						started_verification=1,
						completed_verification=1,
						started_upload=1,
						completed_upload=1,
						osle_download=1");

        $new_sl_id = mysql_insert_id();

        if (mysql_error()) {
            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();
            $mail->addTo("kevinrio@gmail.com", "Kevin Rio");
            $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
            $mail->setSubject("Excel object error");
            $emailBody = mysql_error();
            $mail->setBodyHtml($emailBody);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }

        $this->new_synced_sl = $this->subjectListsTable->fetchById($new_sl_id);
    }

    protected function get_latest_sl()
    {
        $this->latest_sl = $this->subjectListsTable->fetchCurrentVersionByProjectId($this->project_id);

        if (!file_exists('../Excel_V2/excel-files/' . $this->latest_sl['file_name'])) {
            die('Excel file not found.');
        }

        $theExcelDoc = new GetExcelInfo('../Excel_V2/excel-files/' . $this->latest_sl['file_name']);
        $this->latest_excel_object = $theExcelDoc->GenerateExcelObj(null, false, $this->project_id);

        if (!empty($this->latest_sl['sheet_column_map_assoc'])) {
            $sl_mapping = $this->latest_sl['sheet_column_map_assoc'];
            $this->column_mappings_from_user_is_assoc = true;
        } else {
            $sl_mapping = $this->latest_sl['field_mapping'];
            $this->column_mappings_from_user_is_assoc = false;
        }

        $this->column_mappings_from_user = json_decode($sl_mapping, true);
    }

    protected function get_unsynced_osle_changes()
    {
        $res = mysql_query("SELECT
								osle_history.column_name,
								osle_history.changed_to,
								subset_panels.panel_code,
								cards.topps_card_id,
								card_subjects.subject_number,
								card_subjects.plate_number,
								components.name AS component_name
							FROM subject_lists
							INNER JOIN osle_history ON subject_lists.id = osle_history.sl_id
							INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
							INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
							INNER JOIN subset_panels ON subset_panels.id = card_panels.subset_panel_id
							INNER JOIN subsets ON subsets.id = subset_panels.subset_id
							INNER JOIN components ON components.id = subsets.component_id
							INNER JOIN cards ON cards.id = card_panels.card_id
							WHERE
								subject_lists.project_id='{$this->project_id}'
								AND osle_history.sync_date IS NULL
							ORDER BY
								osle_history.id ASC");

        $lockedRows = array();
        $i = 0;

        while ($row = mysql_fetch_assoc($res)) {
            $lockedRows[$row['component_name']][$i]['panel_code'] = $row['panel_code'];
            $lockedRows[$row['component_name']][$i]['topps_card_id'] = $row['topps_card_id'];
            $lockedRows[$row['component_name']][$i]['column_name'] = $row['column_name'];
            $lockedRows[$row['component_name']][$i]['changed_to'] = $row['changed_to'];
            $lockedRows[$row['component_name']][$i]['subject_number'] = $row['subject_number'];
            $lockedRows[$row['component_name']][$i]['plate_number'] = $row['plate_number'];
            $i++;
        }

        $this->unsynced_osle_changes = $lockedRows;
    }

    protected function get_real_map_index_for_sheet($cur_comp_name, $cur_sheet_index)
    {
        // the index will be the component name from now on so that sheets can be in any order
        // after the following line is only for older lists
        if ($this->column_mappings_from_user_is_assoc) return $cur_comp_name;

        $fake_sheets = 0;
        foreach ($this->components_in_workbook as $comp_in_wb) {
            if ($comp_in_wb == $cur_comp_name) {
                break;
            }
            if (!in_array($comp_in_wb, $this->components_in_project)) {
                $fake_sheets++;
            }
        }
        return $cur_sheet_index - $fake_sheets;
    }

    protected function map_first_row_of_sheets()
    {
        $current_sheet_index = 0;
        foreach ($this->latest_excel_object->getAllSheets() as $objWorksheet) {
            $empty_in_a_row = 0;
            $sheetName = $objWorksheet->getTitle();
            $this->components_in_workbook[] = $sheetName;

            if (in_array($sheetName, $this->components_in_project)) {
                // iterate through the first row and put the column names into an array
                foreach ($objWorksheet->getRowIterator() as $row) {
                    $cellIterator = $row->getCellIterator();
                    $cellIterator->setIterateOnlyExistingCells(false);
                    $column_cell_index = 0;
                    foreach ($cellIterator as $cell) {
                        // put the column names into an array where the index of the column is the key
                        $cell_val = $cell->getValue();

                        if ($this->column_mappings_from_user_is_assoc)
                            $index_to_use = $sheetName;
                        else
                            $index_to_use = $current_sheet_index;

                        $this->columns_in_sheet_with_cells[$index_to_use][$column_cell_index] = $cell_val;
                        $column_cell_index++;

                        if (trim($cell_val) == '')
                            $empty_in_a_row++;
                        else
                            $empty_in_a_row = 0;

                        if ($empty_in_a_row > 15) break; // if there are this many empty spaces inbetween columns, something is wrong. Stop reading the lines.
                    }
                    // only get the first row to make the columns array
                    break;
                }
            }

            if ($this->file_extension == 'xlsx') {
                $objWorksheet->unfreezePane();
            }

            $current_sheet_index++;
        }

        $this->make_array_with_rex_columns_matched_to_excel_cells();
    }

    protected function update_sl_object_with_unsynced_osle_changes()
    {
        //echo "<pre>"; print_r($this->unsynced_osle_changes); exit();
        if (count($this->unsynced_osle_changes) == 0) return;
        // get all the components in this sheet along with the sheet index to query by
        $this->map_first_row_of_sheets();

        foreach ($this->latest_excel_object->getAllSheets() as $objWorksheet) {
            $sheetName = $objWorksheet->getTitle();
            if (!array_key_exists($sheetName, $this->unsynced_osle_changes)) continue; // no changes exist for this sheet

            $comp_sht_ind = array_search($sheetName, $this->components_in_workbook);
            $real_sheet_index_for_map = $this->get_real_map_index_for_sheet($sheetName, $comp_sht_ind);

            // iterate through each row in the sheet and check if it matches the subject row that OSLE edited
            $current_row = 1;
            foreach ($objWorksheet->getRowIterator() as $row) {
                if (empty($this->unsynced_osle_changes[$sheetName])) {
                    if (isset($this->unsynced_osle_changes[$sheetName])) {
                        unset($this->unsynced_osle_changes[$sheetName]);
                    }

                    continue 2;
                }

                if ($current_row != 1) {  // don't look through the column heading row
                    // get the unique values we need to check against the OSLE changes - see if the row matches the changed row
                    $topps_card_column_val = trim($objWorksheet->getCellByColumnAndRow($this->gColIndex($real_sheet_index_for_map, 'Card ID'), $current_row)->getCalculatedValue());

                    if (!empty($topps_card_column_val)) {
                        $panel_column_val = trim($objWorksheet->getCellByColumnAndRow($this->gColIndex($real_sheet_index_for_map, 'Panel ID'), $current_row)->getCalculatedValue());

                        if (empty($panel_column_val)) {
                            $panel_column_val = 'A';
                        }

                        $subject_column_val = trim($objWorksheet->getCellByColumnAndRow($this->gColIndex($real_sheet_index_for_map, 'Subject Num'), $current_row)->getCalculatedValue());

                        if (empty($subject_column_val)) {
                            $subject_column_val = '1';
                        }

                        $gColInd = $this->gColIndex($real_sheet_index_for_map, 'Plate Change ID');

                        if ($gColInd) {
                            $plate_column_val = trim($objWorksheet->getCellByColumnAndRow($gColInd, $current_row)->getCalculatedValue());
                        } else {
                            $plate_column_val = '1';
                        }

                        if (empty($plate_column_val)) {
                            $plate_column_val = '1';
                        }

                        foreach ($this->unsynced_osle_changes[$sheetName] as $unsynced_comp_k => $changed_subject_row) {
                            if (trim($changed_subject_row['topps_card_id']) == $topps_card_column_val
                                && trim($changed_subject_row['panel_code']) == $panel_column_val
                                && trim($changed_subject_row['subject_number']) == $subject_column_val
                                && trim($changed_subject_row['plate_number']) == $plate_column_val) {
                                // if the row matches the change
                                // get the column index of the column that was changed by OSLE
                                $changed_column_key = self::$columns_card_subjects_to_default_excel[$changed_subject_row['column_name']];
                                $cInd = $this->gColIndex($real_sheet_index_for_map, $changed_column_key);
                                if ($cInd !== false) {
                                    $objWorksheet->getCellByColumnAndRow($cInd, $current_row)->setValue(trim($changed_subject_row['changed_to']));
                                    // change has been saved. no longer needed for future iterations
                                    unset($this->unsynced_osle_changes[$sheetName][$unsynced_comp_k]);
                                }
                            }
                        }
                    }
                }

                $current_row++;
            }

            unset($this->unsynced_osle_changes[$sheetName]);
        }
    }

    // current_sheet_index can be a 0-based array index or a sheet name assoc key
    protected function gColIndex($current_sheet_index, $rex_column_val)
    {
        if (isset($this->column_mappings_from_user[$current_sheet_index][$rex_column_val]))
            return $this->column_mappings_from_user[$current_sheet_index][$rex_column_val];
        else
            return false;
    }

    protected function make_array_with_rex_columns_matched_to_excel_cells()
    {
        foreach ($this->column_mappings_from_user as $current_sheet_index => $sheet) {
            if (!is_array($sheet)) {
                continue;
            }
            foreach ($sheet as $rex_column_val => $user_column_val) {
                if (!empty($user_column_val) && isset($this->columns_in_sheet_with_cells[$current_sheet_index])) {
                    $column_cell_index = array_search($user_column_val, $this->columns_in_sheet_with_cells[$current_sheet_index]);
                    $this->column_mappings_from_user[$current_sheet_index][$rex_column_val] = $column_cell_index;
                } else {
                    unset($this->column_mappings_from_user[$current_sheet_index][$rex_column_val]);
                }
            }
        }
    }

    protected function export_new_sl_object_to_excel_file()
    {
        GetExcelInfo::SaveCompletePHPExcelObjectToExcelFile($this->new_synced_sl, $this->latest_excel_object);
    }

    protected function redirect_user_to_download_file()
    {
        if (!mysql_error()) {
            mysql_query("UPDATE projects SET sl_is_current=1 WHERE id={$this->project_id}");
        }

        if ($this->email_when_done) {
            self::email_sl_info($this->usr, $this->project_id, $this->new_synced_sl['file_name']);
        } else {
            $arr_loc = array('file_name' => "{$this->new_synced_sl['file_name']}");
            self::display_json($arr_loc);
        }
    }

    public static function email_sl_info($user_id, $project_id, $file_name)
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $res_u = mysql_query("SELECT email, username FROM users WHERE id={$user_id}");
        $row_u = mysql_fetch_assoc($res_u);
        $mail->addTo("{$row_u['email']}", "{$row_u['username']}");
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
        $mail->setSubject("Subject List Ready");
        $emailBody = "Your new subject list has been attached.";
        $mail->setBodyHtml($emailBody);

        $new_file_name_excel = "excel-files/" . $file_name;

        $at = new Zend_Mime_Part(file_get_contents($new_file_name_excel));
        $at->type = 'application/csv';
        $at->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
        $at->encoding = Zend_Mime::ENCODING_BASE64;
        $e = explode("/", $new_file_name_excel);
        array_shift($e);
        $at->filename = implode("", $e);
        $mail->addAttachment($at);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            /*$notT = new Notifications();
            $notT->createFromZendMail($mail);*/
        }
    }

    public static function display_json($j)
    {
        echo json_encode($j);
    }

    public static function check_if_sl_current($project_id)
    {
        $res = mysql_query("SELECT pr.sl_is_current, sl.file_name
                            FROM projects pr
                            INNER JOIN subject_lists sl ON pr.id = sl.project_id
                            WHERE
                                pr.id={$project_id}
                                AND sl.completed_upload=1
                            ORDER BY sl.id DESC
                            LIMIT 1");
        $row = mysql_fetch_assoc($res);
        return ($row['sl_is_current']) ? $row['file_name'] : false;
    }
}

if (isset($_REQUEST['projectId'])) {
    $is_current = SyncChangesToList::check_if_sl_current($_REQUEST['projectId']);

    if ($is_current) {
        $arr_loc = array('file_name' => "{$is_current}");
        SyncChangesToList::display_json($arr_loc);
    } else if (isset($_REQUEST['FORCE_email_when_done'])) {
        $new_sync = new SyncChangesToList($_REQUEST['projectId'], true);
    } else {
        echo json_encode(array('requires_merge' => true));
    }
}
