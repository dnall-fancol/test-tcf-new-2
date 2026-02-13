<?php

require_once('class.ProofSetAdditionalRequest.php');

class ProofSetAdditionalRequests extends TableBaseAbstract
{
    protected $_name = 'proof_set_additional_requests';
	protected $_rowClass = 'ProofSetAdditionalRequest';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByProofSetId($proofsetId, $addressed_status = null)
	{
        $sel = $this->select()->where('proof_set_id = ?', $proofsetId);

        if($addressed_status !== null)
            $sel->where('is_addressed = ?', $addressed_status);

		return $this->fetchAll($sel);
	}

    public function fetchByImpositionIdAndSide($imposition_id, $side, $addressed_status = null)
    {
        $select = $this->select()
            ->from("proof_sets", array())
                ->join("proof_set_pages", "proof_sets.id = proof_set_pages.proof_set_id", array())
                ->join("proof_set_additional_requests", "proof_sets.id = proof_set_additional_requests.proof_set_id")
                    ->where("proof_sets.imposition_id = ?", $imposition_id)
                    ->where("proof_sets.date_published != '0000-00-00 00:00:00'")
                    ->where("proof_set_pages.is_blank = 0")
                    ->where("proof_set_pages.card_panel_side = ?", $side)
                        ->group("proof_set_additional_requests.id");

        if($addressed_status !== null)
            $select->where('is_addressed = ?', $addressed_status);

        return $this->fetchAll($select);
    }
}
?>