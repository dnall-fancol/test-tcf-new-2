<?php

require_once('class.RampageToppsJob.php');

class RampageToppsJobs extends TableBaseAbstract {
    protected $_name = 'rampage_topps_jobs';
	protected $_rowClass = 'RampageToppsJob';
	
	public function fetchById($id) {
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByProject($project) {
        $project_id = (is_scalar($project)) ? $project : $project->id;
        return $this->fetchAll($this->select()->where('project_id = ?', $project_id));
    }
}

?>