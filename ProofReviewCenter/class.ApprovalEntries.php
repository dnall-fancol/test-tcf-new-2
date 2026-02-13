<?php

class ApprovalEntries extends LicensorEntries {
    protected $topps_coord;
    protected $prefix = "Approval Override Annotation:";
    public $assigned_to_user_str = '';

    public function __construct($project_code, $annotations, $proof_comments = '') {
        $res = mysql_query("SELECT * FROM projects WHERE code='{$project_code}' LIMIT 1");
        $this->project = mysql_fetch_assoc($res);
        $this->project_id = $this->project['id'];
        @session_start();
        $this->current_user_id = (isset($_SESSION['Login']['UserID'])) ? $_SESSION['Login']['UserID'] : 0;
        $this->annotations_temp = $annotations;
        $this->proof_comments = $proof_comments;
        $this->get_licensor_num();
        $this->get_topps_coord('associate_project_manager');
        if(!$this->topps_coord) $this->get_topps_coord();

        $this->make_proof_set();
        $this->make_pages_and_annotations();
        ProofReview::assignProof($this->new_proof_set_id, $this->proof_set['assigned_to'], $this->proof_set['file_name']);
        $res_user_ = mysql_query("SELECT first_name, last_name FROM users WHERE id={$this->proof_set['assigned_to']}");
        $row_user_ = mysql_fetch_assoc($res_user_);

        if($row_user_)
            $this->assigned_to_user_str = "{$row_user_['first_name']} {$row_user_['last_name']}";

        DashCronAPI::create_refresh_queue_entry_by_proof($this->new_proof_set_id, 50);
    }

    protected function get_topps_coord($coord_type = 'production_coordinator_topps') {
        $res = mysql_query("SELECT u.*
                            FROM projects p
                            INNER JOIN users u ON p.{$coord_type} = u.id
                            WHERE p.id='{$this->project_id}'");
        $this->topps_coord = mysql_fetch_assoc($res);
    }

    public function make_proof_set() {
        $this->proof_set['file_name'] = "{$this->project['code']}_ApprovalOverride_{$this->licensor_num}.pdf";
        $this->proof_set['licensor_num'] = $this->licensor_num;
        $this->proof_set['file_path'] = "";
        $this->proof_set['proof_set_type'] = "4";
        $this->proof_set['proof_set_log'] = "{$this->proof_comments}";

        if($this->topps_coord && is_numeric($this->topps_coord['id']))
            $this->proof_set['assigned_to'] = $this->topps_coord['id'];
        else
            $this->proof_set['assigned_to'] = 24;

        mysql_query("INSERT INTO proof_sets
                     SET
                        file_name='{$this->proof_set['file_name']}',
                        licensor_num='{$this->proof_set['licensor_num']}',
                        file_path='{$this->proof_set['file_path']}',
                        assigned_to='{$this->proof_set['assigned_to']}',
                        date_published=NOW(),
                        date_checked_out=NOW(),
                        proof_set_type='{$this->proof_set['proof_set_type']}',
                        proof_set_log='{$this->proof_set['proof_set_log']}',
                        created_by={$this->current_user_id}");
        $this->new_proof_set_id = mysql_insert_id();
    }
}

?>