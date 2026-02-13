<?php


require_once('class.ProjectVariable.php');

class ProjectVariables extends TableBaseAbstract
{
    protected $_name = 'project_variables';
	protected $_rowClass = 'ProjectVariable';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByProject($projectId)
	{
		return $this->fetchAll($this->select()->where('project_id = ?', $projectId));
	}

	public function fetchByName($projectId, $variableName)
	{
		return $this->fetchRow($this->select()->where('project_id = ?', $projectId)
											  ->where('variable_name = ?', $variableName));
	}

}

?>