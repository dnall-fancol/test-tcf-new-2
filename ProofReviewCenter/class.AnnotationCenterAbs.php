<?php

require_once('../includes/config.inc.php');
require_once('class.CardPanelSide.php');
require_once('../includes/class.ProofSets.php');
require_once('class.Proof.php');
require_once('../includes/class.Projects.php');

abstract class AnnotationCenterAbs {

    public $project_id;
    public $project;
    public $project_code;
    public $side;

    public $display_by = 'subset_board';

    public $current_proof = array();
    public $card_panel_sides = array();
    public $proof_sets = array();

    protected static $proofSetsTable = null;
    protected static $projectsTable = null;

    // Group stats
    public $current_proof_round = 0;
    public $num_panel_sides = 0;
    public $num_approved = 0;
    public $num_pending = 0;
    public $num_never_proofed = 0;
    public $num_rejected = 0;
    public $num_inactive = 0;
    // End group stats

    public $details_link = '';

    public abstract function __construct();
    public abstract function get_all_card_panel_sides();
    public abstract function get_statistics();

    public function display_ajax() {
        if($this instanceof AnnotationCenterScatter)
            $this->cleanup_before_ajax();

        echo json_encode($this);
    }

    public function get_cps_stats() {
        foreach($this->card_panel_sides as $cps) {
            if(!$cps->card_active) {
                $this->num_inactive++;
                continue; // stats do not include inactives
            }

            $this->num_panel_sides++;

            if($cps->status == 'NP')
                $this->num_never_proofed++;
            else if($cps->status == 'R')
                $this->num_rejected++;
            else if($cps->status == 'P')
                $this->num_pending++;
            else if($cps->status == 'A')
                $this->num_approved++;
        }
    }
}

?>