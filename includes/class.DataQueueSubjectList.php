<?php

require_once('config.inc.php');
require_once('class.DataQueue.php');

if(defined('CLI') && CLI) {
    require_once(PATH_APPLICATION_BASE.'Excel_V2\\includes\\uploadDoc.php');
    require_once(PATH_APPLICATION_BASE.'Excel_V2\\includes\\getExcelInfo.php');
} else {
    require_once('../Excel_V2/includes/uploadDoc.php');
    require_once('../Excel_V2/includes/getExcelInfo.php');
}

class DataQueueSubjectList extends DataQueue {

    public function process_queue() {
        if($this->column_name == "orientation") {
            UploadExcel::setCardPanelsOrientation(Array('card_orientation' => $this->changed_to,
                                                        'card_panel_id' => $this->card_panel_id,
                                                        'cs_id_in_db' => $this->card_subject_id,
                                                        'subject_sides' => $this->subject_sides,
                                                        'proj_id' => $this->project_id));
        }
        else if($this->column_name == "board") {
            UploadExcel::setCardPanelsOrientation(Array('board' => $this->changed_to,
                                                        'card_panel_id' => $this->card_panel_id,
                                                        'cs_id_in_db' => $this->card_subject_id,
                                                        'subject_sides' => $this->subject_sides,
                                                        'proj_id' => $this->project_id));
        }
        else if($this->column_name == "inactive") {
            if(!empty($this->changed_to)) { $this->changed_to = 'x'; }
            else { $this->changed_to = ''; }
            UploadExcel::setCardsActiveColumn(Array('inactive' => $this->changed_to,
                                                    'topps_card_id' => $this->topps_card_id,
                                                    'subset_id' => $this->subset_id,
                                                    'cs_id_in_db' => $this->card_subject_id,
                                                    'subject_sides' => $this->subject_sides));
        }
        else if($this->column_name == "do_not_compose") {
            UploadExcel::setCardsComposeColumn(Array('do_not_compose' => $this->changed_to,
                                                    'topps_card_id' => $this->topps_card_id,
                                                    'subset_id' => $this->subset_id,
                                                    'cs_id_in_db' => $this->card_subject_id,
                                                    'subject_sides' => $this->subject_sides));
        }
        else if($this->column_name == "pickup_image_front" || $this->column_name == "pickup_image_back") {
            // for every updated PU image we insert two values to the queue.. one is the PU value as it
            // is on the SL list. the other is the json encoded string that holds all of the PU images for the CP
            $try_to_decode = json_decode($this->changed_to);
            if($try_to_decode) {
                $this->set_pu_image_on_card_images();
                return; // this method will handle the updating of card subjects and the data queue
            }
        }
        mysql_query("UPDATE card_subjects SET {$this->column_name}='{$this->changed_to}' WHERE id='{$this->card_subject_id}'");
        $this->set_queue_processed();
    }

    protected function set_pu_image_on_card_images() {
        // a single queue can have multiple images that need to be entered
        // this is due to how the image positions are calculated
        // they need to be kept together and cannot be inserted on their own
        $pickup_images_to_insert = json_decode($this->changed_to, true);
        foreach($pickup_images_to_insert as $queue_row) {
            mysql_query("UPDATE card_images SET pickup_image='{$queue_row['changed_to']}'
                         WHERE card_panel_id='{$queue_row['card_panel_id']}'
                                AND card_panel_side='{$queue_row['card_panel_side']}'
                                AND image_position='{$queue_row['image_position']}'");
        }
        $this->set_queue_processed();
	}
}

if(isset($_GET['test'])) {
    if(isset($_GET['add'])) {
        $queue_arr = Array('card_subject_id' => "{$_GET['add']}", 'card_panel_side' => 'F', 'data_entry_type_column_id' => '25',
                           'changed_to' => 'hello2', 'changed_from' => 'good bye', 'user_id' => '55');
        DataQueueSubjectList::add_to_queue($queue_arr);
    }

    if(isset($_GET['get'])) {
        #echo "<pre>";
        #print_r();
        #echo "</pre>";
        $queued_entries = DataQueueSubjectList::get_queued("{$_GET['get']}",'F');
        foreach($queued_entries as $queued_entry) {
            $queued_entry->process_queue();
        }
    }
}

?>