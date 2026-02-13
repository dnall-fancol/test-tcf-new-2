<?php

require_once('class.RDMFileStatus.php');

class RDMFileStatuses extends TableBaseAbstract {
    protected $_name = 'rdm_file_status';
	protected $_rowClass = 'RDMFileStatus';

	public function fetchById($id) {
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByCPS($project_id, $topps_card_id, $card_panel_code, $card_panel_side,
                               $common_only = false, $project_selector = 'id') {
        $sel = $this->select()
                   ->where("project_{$project_selector} = ?", $project_id)
                   ->where('topps_card_id = ?', $topps_card_id)
                   ->where('card_panel_code = ?', $card_panel_code)
                   ->where('card_panel_side = ?', $card_panel_side);

        if($common_only)
            $sel->where('common = 1');

        return $this->fetchRow($sel);
    }

    public function fetchBySubsetId($subset_id, $common_only = false) {
        $sel = $this->select()->where('subset_id = ?', $subset_id);

        if($common_only)
            $sel->where('common = 1');

        return $this->fetchAll($sel);
    }

    public function fetchByBoard($project_id, $board, $common_only = false) {
        $sel = $this->select()
                    ->where('project_id = ?', $project_id)
                    ->where('board = ?', $board);

        if($common_only)
            $sel->where('common = 1');

        return $this->fetchAll($sel);
    }

	public function fetchByProofSetPage( $proofSetPage ) {
		$sel = $this->select()
		            ->where("project_code = ?", $proofSetPage->project_code)
		            ->where('topps_card_id = ?', $proofSetPage->topps_card_id)
		            ->where('card_panel_code = ?', $proofSetPage->card_panel_code)
		            ->where('card_panel_side = ?', $proofSetPage->card_panel_side)
		            ->where('common = ?', $proofSetPage->common);

		return $this->fetchRow($sel);
	}
}

