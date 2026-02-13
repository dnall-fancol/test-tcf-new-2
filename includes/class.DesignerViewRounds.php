<?php
require_once('class.DesignerViewRound.php');

class DesignerViewRounds extends TableBaseAbstract {
    protected $_name = 'designer_view_rounds';
    protected $_rowClass = 'DesignerViewRound';

    /**
     * @param int $id
     * @return DesignerViewRound
     */
    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $projectId
     * @param int $round
     * @return DesignerViewRound
     */
    public function fetchLatestByProjectIdRound($projectId, $round) {
        return $this->fetchRow(
            $this
                ->select()
                ->where('project_id = ?', $projectId)
                ->where('subset_id IS NULL')
                ->where('round = ?', $round)
                ->order('created DESC')
                ->limit(1)
        );
    }

    /**
     * @param int $subsetId
     * @param int $round
     * @return DesignerViewRound
     */
    public function fetchLatestBySubsetIdRound($subsetId, $round) {
        return $this->fetchRow(
            $this
                ->select()
                ->where('subset_id = ?', $subsetId)
                ->where('project_id IS NULL')
                ->where('round = ?', $round)
                ->order('created DESC')
                ->limit(1)
        );
    }
}
