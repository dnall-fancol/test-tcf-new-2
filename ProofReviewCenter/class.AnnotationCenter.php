<?php

require_once('class.AnnotationCenterAbs.php');
require_once('../includes/class.JobJackets.php');

class AnnotationCenterSubsetBoard extends AnnotationCenterAbs {

    public $subset_board_str;
    public $group_type;
    public $unique_group_type;
    public $panel_code;
    public $clean_support = false;
    public $tier = null;
    public $job_jacket = null;
    public $job_jacket_department_name = null;

    public function __construct($project_id, $subset_board_str, $panel_code, $panel_side, $load_job_jacket = false) {
        $this->project_id = $project_id;
        $this->subset_board_str = $subset_board_str;
        $this->panel_code = $panel_code[0];
        $this->side = $panel_side[0];

        if(!self::$proofSetsTable)
            self::$proofSetsTable = new ProofSets();

        if(!self::$projectsTable)
            self::$projectsTable = new Projects();

        $this->project = self::$projectsTable->fetchById($this->project_id);
        $this->project_code = $this->project['code'];
        $this->get_group_type_and_unique();

        // CAP ROUTING (Previously Clean Proofing)
        $this->clean_support = (bool)$this->project->clean_proofing;
        $this->tier = $this->project->tier;

        if ($this->clean_support && $this->project_code === '25HOOP' && $this->group_type === 'subset') {
            $componentNameRes = mysql_query("select co.name 
                            from subsets su 
                            inner join components co on su.component_id = co.id 
                            where su.id = {$this->unique_group_type}");

            $componentNameRow = mysql_fetch_assoc($componentNameRes);

            if ($componentNameRow
                && $componentNameRow['name'] !== 'BASE'
                && $componentNameRow['name'] !== 'INSERT') {
                $this->clean_support = false;
            }
        }

        if ($load_job_jacket && ($this->group_type === 'subset' || $this->group_type === 'board')) {
            $this->getJobJacket();
        }
    }

    public function get_all_card_panel_sides() {
        $this->card_panel_sides = CardPanelSide::get_all_card_panel_sides_group($this->group_type, $this->unique_group_type,
                                                                                $this->panel_code, $this->side, $this->project,
                                                                     false, true);
    }

    protected function get_group_type_and_unique() {
        $g_a = explode('_', $this->subset_board_str);
        $this->unique_group_type = $g_a[1];

        if(strtolower($g_a[0]) === 'board') {
            $this->group_type = 'board';
            $this->details_link = "../Dashboard/DashSubsetDetails.php?boardId={$this->unique_group_type}&projectId={$this->project_id}&showByBoard=1";
        } else if(strtolower($g_a[0]) === 'team') {
            $this->group_type = 'team';
            $this->details_link = "../ActiveList/team.php?projectCode={$this->project_code}";
        } else {
            $this->group_type = 'subset';
            $this->details_link = "../Dashboard/DashSubsetDetails.php?subsetId={$this->unique_group_type}";
        }
    }

    public function get_statistics() {
        $this->get_cps_stats();

        if ($this->group_type === 'team') {
            $this->current_proof = null;
        } else {
            $this->current_proof = self::$proofSetsTable->get_latest_proof_for_group($this->project['code'], $this->panel_code, $this->side, $this->group_type, $this->unique_group_type);
        }

        if(!empty($this->current_proof)) {
            $this->current_proof_round = $this->current_proof['version'];
        }

        if ($this->group_type === 'team') {
            $this->proof_sets = array();
        } else {
            $this->proof_sets = Proof::get_proofs_by_group($this->project['code'], $this->panel_code, $this->side, $this->group_type, $this->unique_group_type);
        }
    }

    public function display_ajax()
    {
        if ($this->job_jacket) {
            $this->job_jacket = $this->job_jacket->toArray();
        }

        parent::display_ajax();
    }

    protected function getJobJacket()
    {
        $paceJobT = new PaceJobs();
        $paceJobPartT = new PaceJobParts();
        $paceJob = $paceJobT->fetchByProjectId($this->project->id);
        $paceJobPart = null;

        if ($this->group_type === 'subset') {
            $paceJobPart = $paceJobPartT->fetchByPaceJobAndSubsetID($paceJob->id, $this->unique_group_type);
        } else if ($this->group_type === 'board') {
            $paceJobPart = $paceJobPartT->fetchByPaceJobAndBoardNo($paceJob->id, $this->unique_group_type);
        }

        if ($paceJobPart) {
            $jobJacketsT = new JobJackets();
            $this->job_jacket = $jobJacketsT->fetchByPaceJobIdAndCardPanelSide($paceJobPart->id, $this->side);

            if ($this->job_jacket) {
                $jjDep = $this->job_jacket->department(true);

                if ($jjDep) {
                    $this->job_jacket_department_name = $jjDep->name;
                }
            }
        }
    }
}

if(isset($_POST) && isset($_POST['get_card_panel_sides_and_annos']) && !empty($_POST['project_id']) && !empty($_POST['subset_board_str'])) {
	$anno_center = new AnnotationCenterSubsetBoard((int)$_POST['project_id'], $_POST['subset_board_str'], $_POST['panel_code'], $_POST['panel_side'], true);
	$anno_center->get_all_card_panel_sides();
	$anno_center->get_statistics();
	$anno_center->display_ajax();
}

?>