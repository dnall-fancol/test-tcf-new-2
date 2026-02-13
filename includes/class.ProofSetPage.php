<?php

/**
 * Class ProofSetPage
 * @property int $id
 * @property int $proof_set_id
 * @property int $dt_updated
 * @property int $page_number
 * @property string $project_code
 * @property string $topps_card_id
 * @property int $card_panel_id
 * @property string $card_panel_code
 * @property int $alternate
 * @property int $common
 * @property string $card_panel_side
 * @property string $status
 * @property int $updated_by
 * @property int $status_updated_by
 * @property int $version
 * @property int $osle_rejection
 * @property int $is_blank
 * @property string $error_log
 * @property string $flow_log
 */
class ProofSetPage extends Zend_Db_Table_Row_Abstract {
    protected $_cardPanel = null;
    protected $_proofSet = null;
    protected $_annotations = null;
	protected $_rdmFileStatus = null;
	protected $_project = null;

    /**
     * @return CardPanel
     */
    public function getCardPanel() {
        if($this->_cardPanel !== null) return $this->_cardPanel;
        if($this->card_panel_id) {
            $cpT = new CardPanels();
            $this->_cardPanel = $cpT->fetchById($this->card_panel_id);
        }
        return $this->_cardPanel;
    }

    public function getAllProofSetPagesForCardPanelId() {
        $pagesT = new ProofSetPages();
        return $pagesT->fetchByCardPanelId($this->card_panel_id, $this->card_panel_side);
    }

    /**
     * @return ProofSet
     */
    public function getProofSet() {
        if($this->_proofSet === null) {
            $psT = new ProofSets();
            $this->_proofSet = $psT->fetchById($this->proof_set_id);
        }

        return $this->_proofSet;
    }

    public function getAnnotations() {
        if($this->_annotations === null) {
            $annoT = new ProofSetPageAnnotations();
            $this->_annotations = $annoT->fetchByProofSetPageId($this->id);
        }

        return $this->_annotations;
    }

	public function getProject() {
		if($this->_project === null) {
			$projectsT = new Projects();
			$this->_project = $projectsT->fetchByCode($this->project_code);
		}

		return $this->_project;
	}

	public function getRDMFileStatus(){
		if($this->_rdmFileStatus === null) {
			$rdmT = new RDMFileStatuses();
			$this->_rdmFileStatus = $rdmT->fetchByProofSetPage($this);
		}

		return $this->_rdmFileStatus;
	}

	/**
	 * @param Card $relatedCard
	 *
	 * @return mixed
	 * @throws Exception
	 */
	public function createRDMFileStatus($relatedCard) {
		if($rdmC = $this->getRDMFileStatus()) {
			throw new Exception('RDM already exists for PSP');
		}

		$rdmT = new RDMFileStatuses();
		$subsetPanelsT = new SubsetPanels();

		$project = $this->getProject();
		$proofSet = $this->getProofSet();
		$subset = $relatedCard->getSubset();
		$subsetPanel = $subsetPanelsT->fetchByCodeAndSubset($this->card_panel_code, $subset->id);

		if(!$subsetPanel) {
			throw new Exception('Matching subset panel could not be found.');
		}

		$proof_set_page_rejected = ($this->status === 'R') ? 1 : 0;
		$proof_set_checked_in = ($proofSet->date_checked_in === '0000-00-00 00:00:00') ? 0 : 1;

		return $rdmT->insert(array(
			'project_id' => $project->id,
			'project_code' => $project->code,
			'component_id' => $subset->component_id,
			'subset_id' => $subset->id,
			'subset_panel_id' => $subsetPanel->id,
			'topps_card_id' => $this->topps_card_id,
			'card_type' => $subsetPanel->card_type_required,
			'card_panel_code' => $this->card_panel_code,
			'common' => $this->common,
			'card_panel_side' => $this->card_panel_side,
			'proof_set_published' => 1,
			'proof_set_page_rejected' => $proof_set_page_rejected,
			'current_proof_set_id' => $this->proof_set_id,
			'current_proof_set_page_status' => $this->status,
			'proof_set_page_version' => $this->version,
			'proof_set_checked_in' => $proof_set_checked_in
		));
	}

	public function updateRDMFileStatus() {
		if(!$rdmC = $this->getRDMFileStatus()) {
			throw new Exception('RDM does not exist yet.');
		}

		if($this->version <= $rdmC->proof_set_page_version) {
			throw new Exception('Please wait for next PSP version to update RDM.');
		}

		$proofSet = $this->getProofSet();

		$proof_set_page_rejected = ($this->status === 'R') ? 1 : 0;
		$proof_set_checked_in = ($proofSet->date_checked_in === '0000-00-00 00:00:00') ? 0 : 1;

		$rdmC->proof_set_page_rejected = $proof_set_page_rejected;
		$rdmC->current_proof_set_id = $proofSet->id;
		$rdmC->current_proof_set_page_status = $this->status;
		$rdmC->proof_set_page_version = $this->version;
		$rdmC->proof_set_checked_in = $proof_set_checked_in;

		$rdmC->save();
	}
}

