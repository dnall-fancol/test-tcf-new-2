<?php

require_once("class.ProjectMilestoneType.php");

class ProjectMilestoneTypes extends TableBaseAbstract
{
    protected $_name = 'project_milestone_types';
	protected $_rowClass = 'ProjectMilestoneType';
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	
	public function fetchByProjectMilestoneId($project_milestone_id)
	{
		return $this->fetchAll($this->select()->where('project_milestone_id = ?', $project_milestone_id));
	}
	
	public function fetchByMilestoneTypeId($milestone_type_id)
	{
		return $this->fetchAll($this->select()->where('milestone_type_id = ?', $milestone_type_id));
	}
}
	
?>