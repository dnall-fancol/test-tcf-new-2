<?php

require_once('class.ProofGroupMilestoneNote.php');

class ProofGroupMilestoneNotes extends TableBaseAbstract
{
    protected $_name = 'proofgroup_milestone_notes';
	protected $_rowClass = 'ProofGroupMilestoneNote';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchAllByProofgroupMilestoneId($proofgroup_milestone_id)
    {
        return $this->fetchAll($this->select()->where('proofgroup_milestone_id = ?', $proofgroup_milestone_id));
    }

    public function proofgroupMilestoneHasNote($proofgroup_milestone_id) {
        $res = mysql_query("SELECT id FROM proofgroup_milestone_notes WHERE proofgroup_milestone_id={$proofgroup_milestone_id}");
        return (mysql_num_rows($res)) ? true : false;
    }
}

?>