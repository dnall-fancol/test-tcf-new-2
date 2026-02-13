<?php

require_once('class.AnnotationCenterAbs.php');
require_once('../includes/class.Impositions.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');

class AnnotationCenterImposition extends AnnotationCenterAbs
{

    public $display_by = 'imposition';
    public $imposition_id;
    public $imposition;
    public $imposition_annotations = array();

    public function __construct($imposition_id, $side)
    {

        $this->imposition_id = $imposition_id;
        $this->side = $side;

        $impositions = Imposition::get_by_id($imposition_id, false, $side);

        if (!count($impositions)) {
            throw new Exception("No imposition could be found for imposition id {$imposition_id}.");
        }

        $this->imposition = $impositions[0];
        $this->project_id = $this->imposition->project_id;

        if (!self::$projectsTable) {
            self::$projectsTable = new Projects();
        }

        $this->project = self::$projectsTable->fetchById($this->project_id);
        $this->project_code = $this->project['code'];

        $this->details_link = "../Dashboard/DashImpositionDetails.php?imposition_id={$this->imposition_id}&side={$this->side}";
    }

    public function get_all_card_panel_sides()
    {
        foreach ($this->imposition->slots[$this->side] as $impo_slot) {
            $unq_cps = "{$impo_slot->card_panel_id}-{$this->side}";
            $this->card_panel_sides[$unq_cps] = $impo_slot->cps;
        }
    }

    public function get_statistics()
    {

        $this->get_cps_stats();
        $currents = $this->imposition->get_current_round($this->side, true, true);

        if (!empty($currents)) {
            $this->current_proof = $currents[0];
            $this->current_proof_round = $this->current_proof['round_num'];
        } else {
            $this->current_proof = false;
        }

        $this->proof_sets = Proof::get_proofs_by_impo($this->imposition_id, $this->side);

        $additionalRequestsTable = new ProofSetAdditionalRequests();
        $requests = $additionalRequestsTable->fetchByImpositionIdAndSide($this->imposition_id, $this->side, 0);

        foreach ($requests as $request) {
            $this->imposition_annotations[] = $request->toArray();
        }
    }
}

if (isset($_POST) && isset($_POST['get_card_panel_sides_and_annos']) && !empty($_POST['imposition_id'])) {
    $anno_center = new AnnotationCenterImposition($_POST['imposition_id'], $_POST['side']);
    $anno_center->get_all_card_panel_sides();
    $anno_center->get_statistics();
    $anno_center->display_ajax();
}

?>