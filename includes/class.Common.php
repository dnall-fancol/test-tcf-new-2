<?php

require_once('class.RDMFileStatuses.php');
require_once('../ProofReviewCenter/class.Proof.php');

class Common {
    public $rdm_file_status = null;

    public $project_id;
    public $topps_card_id;
    public $card_panel_code;
    public $card_panel_side;

    public $status = '';
    public $status_str = '';
    public $side_str = '';
    public $version = 0;

    public $proof_set_pages = array();
    public $proofs = array();
    public $proofs_history = array();

    protected static $RDMFileStatusesClass = null;

    public function __construct($project_id, $topps_card_id, $card_panel_code, $card_panel_side,
                                $rdm_file_status = null) {
        $this->project_id = $project_id;
        $this->topps_card_id = $topps_card_id;
        $this->card_panel_code = $card_panel_code;
        $this->card_panel_side = $card_panel_side;

        self::set_RDMFileStatusesClass();

        if($rdm_file_status) {
            $this->rdm_file_status = $rdm_file_status;
        } else {
            $this->rdm_file_status = self::$RDMFileStatusesClass->fetchByCPS($this->project_id, $this->topps_card_id,
                $this->card_panel_code, $this->card_panel_side, true);
        }

        if($this->rdm_file_status) {
            $this->status = $this->rdm_file_status['current_proof_set_page_status'];

            if($this->status == 'A')
                $this->status_str = 'Approved';
            else if($this->status == 'R')
                $this->status_str = 'Rejected';
            else if($this->status == 'P')
                $this->status_str = 'Pending';
            else
                $this->status_str = 'Never Proofed';

            $this->version = $this->rdm_file_status['proof_set_page_version'];
        }

        $this->side_str = ($this->card_panel_side == 'F') ? 'FR' : 'BK';
    }

    public function find_proof_set($proof_set_id) {
        $found_proof = null;

        foreach($this->proofs as $proof) {
            if($proof->id == $proof_set_id) {
                $found_proof = $proof;
                break;
            }
        }

        return $found_proof;
    }

    public function get_proof_set_pages() {
        $res = mysql_query("SELECT psp.*
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            WHERE
                                psp.project_code='{$this->rdm_file_status['project_code']}'
                                AND psp.topps_card_id='{$this->topps_card_id}'
                                AND psp.card_panel_code='{$this->card_panel_code}'
                                AND psp.card_panel_side='{$this->card_panel_side}'
                                AND psp.is_blank=0
                                AND ps.licensor_num=0
                            ORDER BY psp.id ASC");

        while($row = mysql_fetch_assoc($res)) {
            $this->proof_set_pages[] = $row;
        }
    }

    public function get_proof_sets() {
        $res = mysql_query("SELECT ps.*, psp.status AS psp_status, psp.version AS psp_version
                            FROM proof_sets ps
                            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                            WHERE
                                psp.project_code='{$this->rdm_file_status['project_code']}'
                                AND psp.topps_card_id='{$this->topps_card_id}'
                                AND psp.card_panel_code='{$this->card_panel_code}'
                                AND psp.card_panel_side='{$this->card_panel_side}'
                                AND psp.is_blank=0
                                AND ps.licensor_num=0
                            GROUP BY ps.id
                            ORDER BY ps.id ASC");

        while($row = mysql_fetch_assoc($res)) {
            $this->proofs[] = Proof::load($row['id']);
            $this->proofs_history[] = $row;
        }
    }

    public static function fetch_all_commons_by_subset($subset_id) {
        self::set_RDMFileStatusesClass();
        $rdm_req = self::$RDMFileStatusesClass->fetchBySubsetId($subset_id, true);
        return self::load_res_group($rdm_req);
    }

    public static function fetch_all_commons_by_board($project_id, $board) {
        self::set_RDMFileStatusesClass();
        $rdm_req = self::$RDMFileStatusesClass->fetchByBoard($project_id, $board, true);
        return self::load_res_group($rdm_req);
    }

    public static function load_res_group($rdm_req) {
        $commons = array();
        if($rdm_req) {
            foreach($rdm_req as $rdm) {
                $commons[] = new Common($rdm['project_id'], $rdm['topps_card_id'], $rdm['card_panel_code'],
                    $rdm['card_panel_side'], $rdm);
            }
        }
        return $commons;
    }

    protected static function set_RDMFileStatusesClass() {
        if(!self::$RDMFileStatusesClass)
            self::$RDMFileStatusesClass = new RDMFileStatuses();
    }
}

?>