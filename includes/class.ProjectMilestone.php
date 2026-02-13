<?php
class ProjectMilestone extends Zend_Db_Table_Row_Abstract {
    protected $_milestone = null;
    /**
     * @return Milestone
     */
    public function getMilestone() {
        if($this->_milestone !== null ) return $this->_milestone;
        $milestonesT = new Milestones();
        $this->_milestone = $milestonesT->fetchById($this->milestone_id);
        return $this->_milestone;
    }

    protected $_proofGroupMilestones = null;

    /**
     * @return Proofgroupmilestone[]
     */
    public function getProofgroupMilestones() {
        if($this->_proofGroupMilestones !== null) return $this->_proofGroupMilestones;
        $pgmT = new Proofgroupmilestones();
        $this->_proofGroupMilestones = $pgmT->fetchByProjectMilestoneId($this->id);
        return $this->_proofGroupMilestones;
    }

    public function getProject() {
        $pT = new Projects();
        return $pT->fetchById($this->project_id);
    }
}
