<?php

set_time_limit(0);
ini_set("memory_limit", "2G");
ini_set("max_execution_time", "0");

include("includes/getExcelInfo.php");
include("includes/SLVerification.php");
include("includes/uploadDoc.php");
@session_start();

// Need these to access the private instance variables of the excel object
// Also needed when we unserialize the excel object
require_once("phpexcel/Classes_new/PHPExcel.php");
require_once("phpexcel/Classes_new/PHPExcel/IOFactory.php");
require_once("phpexcel/Classes_new/PHPExcel/Cell/AdvancedValueBinder.php");
//////////////////////////////////////////////////////////////////////////

class SyncChangesToList {

	protected $latest_sl;
	protected $new_synced_sl;
	protected $project_id;
	protected $project_code;
	protected $subjectListsTable;
	protected $unsynced_osle_changes;
	protected $latest_excel_object;
	protected $sheet_indexes_and_names;
    protected $file_extension = '';
	protected $column_mappings_from_user;
    protected $components_in_project = array();
    protected $components_in_workbook = array();
	protected $columns_in_sheet_with_cells = Array();
	protected $columns_card_subjects_to_default_excel = Array('panel_code' => 'Panel ID', 'subject_number' => 'Subject Num', 'plate_number' => 'Plate Change ID',
															  'card_number' => 'Card Number', 'team' => 'Team', 'position' => 'Position',
															  'topps_card_id' => 'Card ID', 'first_name' => 'First Name', 'last_name' => 'Last Name',
															  'card_title' => 'Card Title', 'form' => 'Form', 'orientation' => 'Orientation',
															  'board' => 'Board', 'inactive' => 'Inactive', 'legal' => 'Legal', 'rex_var_1' => 'RexVar1',
															  'rex_var_2' => 'RexVar2', 'rex_var_3' => 'RexVar3', 'rex_var_4' => 'RexVar4',
															  'rex_var_5' => 'RexVar5', 'rex_var_6' => 'RexVar6', 'rex_var_7' => 'RexVar7',
															  'rex_var_8' => 'RexVar8', 'rex_var_9' => 'RexVar9', 'rex_var_10' => 'RexVar10',
															  'pickup_image_front' => 'Pickup Image Front', 'pickup_image_back' => 'Pickup Image Back',
															  'pickup_variable_front' => 'Pickup Variable Front', 'pickup_variable_back' => 'Pickup Variable Back',
															  'pickup_card_front' => 'Pickup Card Front', 'pickup_card_back' => 'Pickup Card Back');

	public function __construct($project_id) {
		$this->project_id = $project_id;
		$projectRes = mysql_query("SELECT code FROM projects WHERE id={$project_id} LIMIT 1");
		$projectInfo = mysql_fetch_assoc($projectRes);
        $compRes = mysql_query("SELECT name FROM components WHERE project_id={$project_id}");
        while($comp_row = mysql_fetch_assoc($compRes)) {
            $this->components_in_project[] = $comp_row['name'];
        }
		$this->project_code = $projectInfo['code'];
		$this->subjectListsTable = new SubjectLists();
		$this->get_latest_sl();
		$this->get_unsynced_osle_changes();
		$this->latest_excel_object = unserialize(base64_decode($this->latest_sl['excel_php_object']));
        $this->file_extension = substr($this->latest_sl['file_name'], strrpos($this->latest_sl['file_name'], '.') + 1);
		$this->update_sl_object_with_unsynced_osle_changes();
        return;
		$this->insert_new_sl_row();
		$this->export_new_sl_object_to_excel_file();
		$this->redirect_user_to_download_file();
		//echo "<pre>"; print_r($this->latest_excel_object); echo "</pre>";
	}

	protected function insert_new_sl_row() {
		$new_list_version = $this->latest_sl['list_version'];
		$new_synced_excel_object_serialized = base64_encode(serialize($this->latest_excel_object));
		$import_log = (empty($this->latest_sl['import_log'])) ? "NULL" : "'{$this->latest_sl['import_log']}'";
        $new_list_version_excel_file = $new_list_version + 1; // excel file is updated, but db should still show old version
		$new_file_name = "{$this->project_code}_VERSION({$new_list_version_excel_file}).{$this->file_extension}";

		mysql_query("INSERT INTO
						subject_lists
					 SET
						project_id='{$this->project_id}',
						file_name='{$new_file_name}',
						inserted=NOW(),
						list_version='{$new_list_version}',
						notes='New Subject List created by OSLE.',
						import_log={$import_log},
						field_mapping='{$this->latest_sl['field_mapping']}',
						user_id='{$_SESSION['Login']['UserID']}',
						error_email_sent='0',
						started_verification='1',
						completed_verification='1',
						started_upload='1',
						completed_upload='1',
						excel_php_object='{$new_synced_excel_object_serialized}'");

		$this->new_synced_sl = $this->subjectListsTable->fetchById(mysql_insert_id());
	}

	protected function get_latest_sl() {
		$this->latest_sl = $this->subjectListsTable->fetchCurrentVersionByProjectId($this->project_id);
		$this->column_mappings_from_user = json_decode($this->latest_sl['field_mapping'], true);
        //echo "<pre>"; print_r($this->column_mappings_from_user); echo "</pre>"; exit();
	}

	protected function get_unsynced_osle_changes() {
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

		$lockedRows = Array(); $i = 0;
		while($row = mysql_fetch_assoc($res)) {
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

    protected function get_real_map_index_for_sheet($cur_comp_name, $cur_sheet_index) {
        $fake_sheets = 0;
        foreach($this->components_in_workbook as $comp_in_wb) {
            if($comp_in_wb == $cur_comp_name) { break; }
            if(!in_array($comp_in_wb, $this->components_in_project)) {
                $fake_sheets++;
            }
        }
        return $cur_sheet_index - $fake_sheets;
    }

	protected function update_sl_object_with_unsynced_osle_changes() {
		$this->sheet_indexes_and_names = Array();
		$current_sheet_index = 0;
		// get all the components in this sheet along with the sheet index to query by
		foreach($this->latest_excel_object->getAllSheets() as $sheet) {
			$this->latest_excel_object->setActiveSheetIndex($current_sheet_index);
	        $objWorksheet = $this->latest_excel_object->getActiveSheet();
            if($this->file_extension == 'xlsx') {
                $objWorksheet->unfreezePane();
            }
            //echo "<pre>"; print_r($current_component_sheet); echo "</pre>"; exit();
	        $sheetName = $objWorksheet->getTitle();
            $this->components_in_workbook[] = $sheetName;
			$this->sheet_indexes_and_names[$current_sheet_index] = $sheetName;
			// iterate through the first row and put the column names into an array
			foreach ($objWorksheet->getRowIterator() as $row) {
                $cellIterator = $row->getCellIterator();
            	$cellIterator->setIterateOnlyExistingCells(false);
		    	$column_cell_index = 0;
                foreach ($cellIterator as $cell) {
					// put the column names into an array where the index of the column is the key
                	$this->columns_in_sheet_with_cells[$current_sheet_index][$column_cell_index] = $cell->getValue();
					$column_cell_index++;
                }
                // only get the first row to make the columns array
                break;
        	}
			$current_sheet_index++;
		}
		$this->make_array_with_rex_columns_matched_to_excel_cells();
		// iterate through all the unsynced changes
		// find the matching row in the component sheet and update the sheet
		foreach($this->unsynced_osle_changes as $unsynced_component_name => $unsynced_component_val) {
			// get the correct component sheet based on this unsynced value
			$comp_sht_ind = array_search($unsynced_component_name, $this->sheet_indexes_and_names);
			$this->latest_excel_object->setActiveSheetIndex($comp_sht_ind);
			$current_component_sheet = $this->latest_excel_object->getActiveSheet();
            $real_sheet_index_for_map = $this->get_real_map_index_for_sheet($unsynced_component_name, $comp_sht_ind);
			// iterate through each row in the sheet and check if it matches the subject row that OSLE edited
			$current_row = 1;
			foreach ($current_component_sheet->getRowIterator() as $row) {
				if($current_row != 1) {  // don't look through the column heading row
                    // get the unique values we need to check against the OSLE changes - see if the row matches the changed row
                    $topps_card_column_val = trim($current_component_sheet->getCellByColumnAndRow($this->gColIndex($real_sheet_index_for_map, 'Card ID'), $current_row)->getValue());
                    if(!empty($topps_card_column_val)) {

                        $panel_column_val = trim($current_component_sheet->getCellByColumnAndRow($this->gColIndex($real_sheet_index_for_map, 'Panel ID'), $current_row)->getValue());
                        if(empty($panel_column_val)) { $panel_column_val = 'A'; }
                        //getCalculatedValue
                        $subject_column_val = trim($current_component_sheet->getCellByColumnAndRow($this->gColIndex($real_sheet_index_for_map, 'Subject Num'), $current_row)->getValue());
                        if(empty($subject_column_val)) { $subject_column_val = '1'; }

                        $gColInd = $this->gColIndex($real_sheet_index_for_map, 'Plate Change ID');
                        if($gColInd) { $plate_column_val = trim($current_component_sheet->getCellByColumnAndRow($gColInd, $current_row)->getValue()); }
                        else { $plate_column_val = '1'; }
                        if(empty($plate_column_val)) { $plate_column_val = '1'; }

                        // go through each change in the component and check if the row matches the change
                        foreach($unsynced_component_val as $changed_subject_row) {
                            echo "{$changed_subject_row['topps_card_id']}-{$changed_subject_row['panel_code']}-{$changed_subject_row['subject_number']}-{$changed_subject_row['plate_number']} --- {$topps_card_column_val}-{$panel_column_val}-{$subject_column_val}-{$plate_column_val} <br/>";
                            if(trim($changed_subject_row['topps_card_id']) == $topps_card_column_val
                                && trim($changed_subject_row['panel_code']) == $panel_column_val
                                && trim($changed_subject_row['subject_number']) == $subject_column_val
                                && trim($changed_subject_row['plate_number']) == $plate_column_val) {
                                    // if the row matches the change
                                    // get the column index of the column that was changed by OSLE
                                    $changed_column_key = $this->columns_card_subjects_to_default_excel[$changed_subject_row['column_name']];
                                    $cInd = $this->gColIndex($real_sheet_index_for_map, $changed_column_key);
                                    if($cInd !== false) {
                                        $current_component_sheet->getCellByColumnAndRow($cInd, $current_row)->setValue(trim($changed_subject_row['changed_to']));
                                        //PHPExcel_Calculation::getInstance()->clearCalculationCache();
                                    }
                            }
                        }
                    }
                }
                $current_row++;
        	}
		}
	}

	protected function gColIndex($current_sheet_index, $rex_column_val) {
		if(isset($this->column_mappings_from_user[$current_sheet_index][$rex_column_val]))
			return $this->column_mappings_from_user[$current_sheet_index][$rex_column_val];
		else
			return false;
	}

	protected function make_array_with_rex_columns_matched_to_excel_cells() {
		foreach($this->column_mappings_from_user as $current_sheet_index => $sheet) {
			if(!is_array($sheet)) { continue; }
			foreach($sheet as $rex_column_val => $user_column_val) {
				if(!empty($user_column_val)) {
					$column_cell_index = array_search($user_column_val, $this->columns_in_sheet_with_cells[$current_sheet_index]);
					$this->column_mappings_from_user[$current_sheet_index][$rex_column_val] = $column_cell_index;
				} else {
					unset($this->column_mappings_from_user[$current_sheet_index][$rex_column_val]);
				}
			}
		}
	}

	protected function export_new_sl_object_to_excel_file() {
		GetExcelInfo::SaveCompletePHPExcelObjectToExcelFile($this->new_synced_sl);
	}

	protected function redirect_user_to_download_file() {
		header("Location: excel-files/{$this->new_synced_sl['file_name']}");
	}
}

$new_sync = new SyncChangesToList($_REQUEST['projectId']);

?>