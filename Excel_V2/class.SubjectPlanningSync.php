<?php

require_once('class.SyncChangesToList.php');

class SubjectPlanningSync extends SyncChangesToList {

    protected $selected_subjects;
    protected $target_subset_panel;
    
    public function __construct($project_id, $selected_subjects, $target_subset_panel) {
        $this->project_id = $project_id;
        $this->email_when_done = true;
        $this->selected_subjects = $selected_subjects;
        $this->target_subset_panel = $target_subset_panel;
		$projectRes = mysql_query("SELECT code FROM projects WHERE id={$project_id} LIMIT 1");
		$projectInfo = mysql_fetch_assoc($projectRes);
        $compRes = mysql_query("SELECT name FROM components WHERE project_id={$project_id}");
        while($comp_row = mysql_fetch_assoc($compRes)) {
            $this->components_in_project[] = $comp_row['name'];
        }
		$this->project_code = $projectInfo['code'];
		$this->subjectListsTable = new SubjectLists();
		$this->get_latest_sl();
        $this->file_extension = substr($this->latest_sl['file_name'], strrpos($this->latest_sl['file_name'], '.') + 1);
		$this->update_sl_object_with_selected_subjects();
        $this->new_synced_sl = $this->latest_sl;
		$this->export_new_sl_object_to_excel_file();
        $this->email_user_file();
    }

    protected function export_new_sl_object_to_excel_file() {
        $new_list_version_excel_file = $this->new_synced_sl['list_version']+1;
        $this->new_synced_sl['file_name'] = "{$this->project_code}_VERSION({$new_list_version_excel_file}plan)_.{$this->file_extension}";
		GetExcelInfo::SaveCompletePHPExcelObjectToExcelFile($this->new_synced_sl, $this->latest_excel_object);
	}

    protected function update_sl_object_with_selected_subjects() {
		if(count($this->selected_subjects) == 0) return;
        $subsetColumnArray = array('font' => array('bold' => true, 'underline' => PHPExcel_Style_Font::UNDERLINE_SINGLE));
		// get all the components in this sheet along with the sheet index to query by
		$this->map_first_row_of_sheets();
        $objWorksheet = $this->latest_excel_object->getSheetByName($this->target_subset_panel['component_name']);
        if(!$objWorksheet) { return; } // the heck happened to the sheet?
        $sheetName = $objWorksheet->getTitle();

        $comp_sht_ind = array_search($sheetName, $this->components_in_workbook);
        $real_sheet_index_for_map = $this->get_real_map_index_for_sheet($sheetName, $comp_sht_ind);

        $insert_at = $objWorksheet->getHighestRow() + 3;
        $objWorksheet->getCellByColumnAndRow(1, $insert_at)->setValue($this->target_subset_panel['subset_name']);
        $objWorksheet->getStyleByColumnAndRow(1, $insert_at)->applyFromArray($subsetColumnArray);
        $insert_at++;

        foreach($this->selected_subjects[$sheetName] as $unsynced_comp_k => $changed_subject_row) {
            foreach($changed_subject_row as $col_nm => $col_val) {
                $changed_column_key = self::$columns_card_subjects_to_default_excel[$col_nm];
                $cInd = $this->gColIndex($real_sheet_index_for_map, $changed_column_key);
                if($cInd !== false) {
                    $objWorksheet->getCellByColumnAndRow($cInd, $insert_at)->setValue(trim($col_val));
                }
            }
            $insert_at++;
        }
    }

    protected function email_user_file() {

        $message = "<html><head></head><body>";

        $message .= "Your new subject list has been updated and attached to this email.";

        $message .= "<br/><br/>\nThanks, <br/><br/>\n";
        $message .= "The Card Factory.";

        $message .= "</body></html>";
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);

        $mail = new Zend_Mail();
        if(TCF_APP_ENV == 'PROD') {
            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
            @session_start();
            $user_id_requesting = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
            if(!empty($user_id_requesting)) {
                $userRes1 = mysql_query("SELECT CONCAT(first_name, ' ', last_name) AS full_name, email FROM users WHERE id={$user_id_requesting}");
                $userRow1 = mysql_fetch_assoc($userRes1);
                $mail->addTo($userRow1['email'], $userRow1['full_name']);
            }
        }

        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        $mail->setFrom("noreply@rex3.com", "Updated Subject List");
        $mail->setSubject("New SL for {$this->target_subset_panel['project_code']} is ready");

        $mail->setBodyHtml($message);

        $new_file_name_excel = "excel-files/".$this->new_synced_sl['file_name'];

        $at = new Zend_Mime_Part(file_get_contents($new_file_name_excel));
        $at->type        = 'application/csv';
        $at->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
        $at->encoding    = Zend_Mime::ENCODING_BASE64;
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

        $results['email_sent'] = true;
	}
}

?>
