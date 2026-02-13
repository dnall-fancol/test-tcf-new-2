<?php

require_once('config.inc.php');
require_once('class.DataQueueSubjectList.php');

if(defined('CLI') && CLI) {
    require_once(PATH_APPLICATION_BASE.'Excel_V2\\includes\\uploadDoc.php');
    require_once(PATH_APPLICATION_BASE.'Excel_V2\\includes\\getExcelInfo.php');
    require_once(PATH_APPLICATION_BASE.'includes\\class.DashCronAPI.php');
} else {
    require_once('../Excel_V2/includes/uploadDoc.php');
    require_once('../Excel_V2/includes/getExcelInfo.php');
    require_once('../includes/class.DashCronAPI.php');
}

abstract class DataQueue {
    protected $id;
    protected $date_added;
    protected $card_subject_id;
    protected $card_panel_id;
    protected $card_panel_side;
    protected $processing_date;
    protected $column_name;
    protected $data_entry_type_name;
    protected $changed_to;
    protected $changed_from;
    protected $user_id;
    protected $topps_card_id;
    protected $subset_id;
    protected $subject_number;
    protected $subject_sides = Array();
    protected $project_id;

    public static $data_entry_type_column_id_name_cache = Array();

    public function __construct($dq_arr) {
        $this->id = $dq_arr['id'];
        $this->date_added = $dq_arr['date_added'];
        $this->card_subject_id = $dq_arr['card_subject_id'];
        $this->card_panel_id = $dq_arr['card_panel_id'];
        $this->card_panel_side = $dq_arr['card_panel_side'];
        $this->processing_date = $dq_arr['processing_date'];
        $this->column_name = $dq_arr['column_name'];
        $this->changed_to = $dq_arr['changed_to'];
        $this->changed_from = $dq_arr['changed_from'];
        $this->user_id = $dq_arr['user_id'];
        $this->data_entry_type_name = $dq_arr['data_entry_type_name'];
        $this->topps_card_id = $dq_arr['topps_card_id'];
        $this->subset_id = $dq_arr['subset_id'];
        $this->subject_number = $dq_arr['subject_number'];
        $this->project_id = $dq_arr['project_id'];

        $this->get_subjects_sides();
    }

    abstract public function process_queue();

    // get all the queued up entries for the cps provided
    // returns an array of DataQueue objects
    // depending on the column, it might be a DataQueueSL object or data repository
    public static function get_queued($card_panel_id, $card_panel_side) {
        $card_panel_side = strtoupper($card_panel_side);
        if($card_panel_side == 'FRONT' || $card_panel_side == 'FR') {
            $card_panel_side = 'F';
        } else if($card_panel_side == 'BACK' || $card_panel_side == 'BK') {
            $card_panel_side = 'B';
        }
        $res = mysql_query("SELECT
                                dq.*,
                                detc.column_name,
                                det.name AS data_entry_type_name,
                                cs.card_panel_id,
                                ca.topps_card_id,
                                ca.subset_id,
                                cs.subject_number,
                                co.project_id
                            FROM data_queue dq
                            INNER JOIN card_subjects cs ON dq.card_subject_id = cs.id
                            INNER JOIN data_entry_type_columns detc ON detc.id = dq.data_entry_type_column_id
                            INNER JOIN data_entry_types det ON detc.data_entry_type_id = det.id
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN subsets su ON su.id = ca.subset_id
                            INNER JOIN components co ON co.id = su.component_id
                            WHERE
                                cs.card_panel_id='{$card_panel_id}'
                                AND dq.card_panel_side='{$card_panel_side}'
                                AND dq.processing_date IS NULL
                            ORDER BY
                                dq.date_added ASC
                            ");
        $data_queue_arr = Array();
        while($row = mysql_fetch_assoc($res)) {
            if($row['data_entry_type_name'] === "Subject List") {
                $data_queue_arr[] = new DataQueueSubjectList($row);
            } else if($row['data_entry_type_name'] === "Data Repository") {

            }
        }
        return $data_queue_arr;
    }

    public static function process_by_proof($proof_set_id) {

        $res = mysql_query("SELECT
                                cp.id AS card_panel_id,
                                psp.card_panel_side,
                                su.id AS subset_id
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            INNER JOIN projects pr ON psp.project_code = pr.code
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                                                AND ca.topps_card_id = psp.topps_card_id
                            INNER JOIN card_panels cp ON cp.card_id = ca.id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                                        AND sp.panel_code = psp.card_panel_code
                            WHERE
                                ps.id='{$proof_set_id}'
                                AND psp.is_blank='0'");


        while($row = mysql_fetch_assoc($res)) {
            // go through each CPS in the proof and find all data in the queue
            // process and put it in the correct places
            self::process_by_cps($row['card_panel_id'], $row['card_panel_side']);
        }
    }

    public static function process_by_cps($card_panel_id, $side) {
        $side = strtoupper($side);
        if($side == 'FRONT' || $side == 'FR') {
            $side = 'F';
        } else if($side == 'BACK' || $side == 'BK') {
            $side = 'B';
        }
        $queued_entries = DataQueue::get_queued($card_panel_id, $side);
        foreach($queued_entries as $queued_entry) {
            $queued_entry->process_queue();
        }
        // remove the lock on the card panel after a cps has been processed
        if($side == 'F') {
            mysql_query("UPDATE card_panels SET production_lock_front='0' WHERE id='{$card_panel_id}'");
        } else if($side == 'B') {
            mysql_query("UPDATE card_panels SET production_lock_back='0' WHERE id='{$card_panel_id}'");
        }
    }

    protected function set_queue_processed() {
        mysql_query("UPDATE data_queue SET processing_date=NOW() WHERE id='{$this->id}'");
    }

    /*
     * Queue array example
     * $queue_arr = Array('card_subject_id' => '543', 'card_panel_side' => 'F', 'data_entry_type_column_id' => '4',
     *                    'changed_to' => 'hello', 'changed_from' => 'good bye', 'user_id' => '55');
     */
    public static function add_to_queue($queue_arr) {
        $new_changed_from = self::check_if_previous_match($queue_arr['card_subject_id'], $queue_arr['card_panel_side'], $queue_arr['data_entry_type_column_id']);
        if($new_changed_from !== false) {
            $queue_arr['changed_from'] = $new_changed_from;
        }
        mysql_query("INSERT INTO data_queue SET
                     date_added=NOW(),
                     card_subject_id='{$queue_arr['card_subject_id']}',
                     card_panel_side='{$queue_arr['card_panel_side']}',
                     data_entry_type_column_id='{$queue_arr['data_entry_type_column_id']}',
                     changed_to='{$queue_arr['changed_to']}',
                     changed_from='{$queue_arr['changed_from']}',
                     user_id='{$queue_arr['user_id']}'");

        return mysql_insert_id();
    }

    // we know what side a subject is on based on its variables
    protected function get_subjects_sides() {
        $res = mysql_query("SELECT
                                sv.on_front,
                                sv.on_back
                            FROM
                                card_subjects cs
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN subset_variables sv ON cp.subset_panel_id = sv.subset_panel_id
                            WHERE
                                sv.source_table='card_subjects'
                                AND cs.id='{$this->card_subject_id}'
                                AND sv.source_position='{$this->subject_number}'");
        $sides = Array();
        while($row = mysql_fetch_assoc($res)) {
            if($row['on_front']) {
                $sides[] = 'F';
            }

            if($row['on_back']) {
                $sides[] = 'B';
            }
        }
        $this->subject_sides = array_unique($sides);
	}

    public static function get_data_entry_type_column_id_by_name($column_name_str) {
        if(array_key_exists($column_name_str, self::$data_entry_type_column_id_name_cache)) {

        }
        $res = mysql_query("SELECT detc.id FROM data_entry_type_columns detc WHERE detc.column_name='{$column_name_str}'");
        $row = mysql_fetch_assoc($res);
        return $row['id'];
    }

    // before adding to queue we need to check if this column already has a value in the queue
    // if it does, our current changed_from needs to use that new queue value, not the value in the subjects table
    protected static function check_if_previous_match($card_subject_id, $card_panel_side, $data_entry_type_column_id) {
        $card_panel_side = strtoupper($card_panel_side);
        if($card_panel_side == 'FRONT' || $card_panel_side == 'FR') {
            $card_panel_side = 'F';
        } else if($card_panel_side == 'BACK' || $card_panel_side == 'BK') {
            $card_panel_side = 'B';
        }
        $res = mysql_query("SELECT
                                dq.changed_to
                             FROM
                                data_queue dq
                             WHERE
                                dq.card_subject_id='{$card_subject_id}'
                                AND dq.card_panel_side='{$card_panel_side}'
                                AND dq.data_entry_type_column_id='{$data_entry_type_column_id}'
                                AND dq.processing_date IS NULL
                             ORDER BY dq.date_added DESC");
        if(mysql_num_rows($res) > 0) {
            $row = mysql_fetch_assoc($res);
            return $row['changed_to'];
        } else {
            return false;
        }
    }
}

?>