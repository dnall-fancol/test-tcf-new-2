<?php
require_once('class.ProjectEffect.php');
require_once('class.Projects.php');
require_once('class.Users.php');

class ProjectEffects extends TableBaseAbstract
{
    protected $_name = 'project_effects';
    protected $_rowClass = 'ProjectEffect';

    /**
     * @param $id
     * @return ProjectEffect
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param $project_id
     * @return ProjectEffect[]
     */
    public function fetchByProjectId($project_id)
    {
        return $this->fetchAll($this->select()->where('project_id = ?', $project_id));
    }
}
