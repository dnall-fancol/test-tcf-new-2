<?php
require_once('class.ProofSetPage.php');
require_once('class.ProofSetPageAnnotations.php');
require_once('class.CardPanels.php');
require_once('class.RDMFileStatuses.php');
require_once('class.Projects.php');

class ProofSetPages extends TableBaseAbstract
{
    protected $_name = 'proof_set_pages';
	protected $_rowClass = 'ProofSetPage';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByProofSetId($proofSetId)
	{
		return $this->fetchAll(
            $this->select()
                ->where('proof_set_id = ?', $proofSetId)
                ->order(array('page_number'))
        );
	}

    public function fetchByCardPanelId($id, $side)
    {
        return $this->fetchAll($this->select()->where('card_panel_id = ?', $id)->where('card_panel_side = ?', $side));
    }

    public function fetchBySetId($proofSetId, $toppsCardId)
	{
		return $this->fetchRow($this->select()->where('proof_set_id = ?', $proofSetId)
                                              ->where('topps_card_id = ?', $toppsCardId));
	}

	public function fetchAllCommonsByProject($projectCode){
		return $this->fetchAll(
			$this->select()
				->where('project_code = ?', $projectCode)
				->where('common = 1')
				->where('is_blank = 0')
				->order(array('topps_card_id', 'card_panel_code', 'card_panel_side', 'version'))
		);
	}
}
