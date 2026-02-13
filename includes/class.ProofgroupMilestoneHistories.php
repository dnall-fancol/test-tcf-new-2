<?php

require_once('class.ProofgroupMilestoneHistory.php');
require_once('ProofgroupMilestoneHistoryQueue.php');

class ProofGroupMilestoneHistories extends TableBaseAbstract
{
    protected $_name = 'proofgroup_milestone_histories';
    protected $_rowClass = 'ProofGroupMilestoneHistory';

    /**
     * @param int $id
     * @return ProofGroupMilestoneHistory
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $subset_id
     * @param int|null $board
     * @param string $milestone_system_name
     * @param string $change_type
     * @return ProofGroupMilestoneHistory[]
     */
    public function search($subset_id, $board, $milestone_system_name, $change_type)
    {
        $q = $this->select()
            ->where('subset_id = ?', $subset_id)
            ->where('board = ?', $board)
            ->where('milestone_system_name = ?', $milestone_system_name)
            ->where('change_type = ?', $change_type)
            ->order('id DESC');

        return $this->fetchAll($q);
    }
}
