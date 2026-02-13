<?php

require_once('class.AnnotationCenterAbs.php');
require_once('class.CardPanelSide.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.ProofSetPages.php');

class AnnotationCenterScatter extends AnnotationCenterAbs {

    public $display_by = 'scatter';
    public $id;
    public $scatter;
    public $proof_set_pages;

    public function __construct($id, $side) {

        $this->id = $id;
        $this->side = $side;

        $scattersTable = new ProofSets();
        $proofSetPagesTable = new ProofSetPages();

        if(!self::$projectsTable)
            self::$projectsTable = new Projects();

        $this->scatter = $scattersTable->fetchByid($this->id)->toArray();
        $this->proof_set_pages = $proofSetPagesTable->fetchByProofSetId($this->id);
        $this->project_code = $this->proof_set_pages[0]['project_code'];
        $this->project = self::$projectsTable->fetchByCode($this->project_code);

        $this->scatter['project_id'] = $this->project['id'];
        $this->scatter['job_name'] = $this->scatter['file_name'];
        $this->project_id = $this->project['id'];

        $this->details_link = "../Dashboard/DashScatterDetails.php?scatter_id={$this->id}&side={$this->side}";
    }

    public function cleanup_before_ajax() {
        self::$projectsTable = null;
    }

    public function get_all_card_panel_sides() {
        foreach($this->proof_set_pages as $psp) {
            $this->card_panel_sides["{$psp->card_panel_id}-{$psp->card_panel_side}"] = CardPanelSide::get_card_panel_side($psp['card_panel_id'],
                $this->side);
        }
    }

    public function get_statistics() {

        $this->get_cps_stats();
        $currents = $this->scatter;

        if(!empty($currents)) {
            $this->current_proof = $currents;
            $this->current_proof_round = $this->current_proof['version'];
        } else {
            $this->current_proof = false;
        }

        $this->proof_sets = Proof::get_proofs_by_scatter($this->id, $this->side);
    }
}

if(isset($_REQUEST) && isset($_REQUEST['get_card_panel_sides_and_annos']) && !empty($_REQUEST['scatter_id'])) {
	$anno_center = new AnnotationCenterScatter($_REQUEST['scatter_id'], $_REQUEST['side']);
	$anno_center->get_all_card_panel_sides();
	$anno_center->get_statistics();
	$anno_center->display_ajax();
}

?>