<?php
require_once('class.ProjectDivision.php');

class ProjectDivisions extends TableBaseAbstract
{
    protected $_name = 'project_divisions';
    protected $_rowClass = 'ProjectDivision';

    /**
     * @param $id
     * @return ProjectDivision|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchAllForList()
    {
        return $this->fetchAll($this->select()->order('name'));
    }
}
