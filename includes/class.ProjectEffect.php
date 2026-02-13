<?php
class ProjectEffect extends Zend_Db_Table_Row_Abstract
{
    private $project = null;
    private $user = null;

    public function getProject()
    {
        if($this->project === null)
        {
            $projectsT = new Projects();
            $this->project = $projectsT->fetchById($this->project_id);
        }
        return $this->project;
    }

    /**
     * @return User
     */
    public function getUser()
    {
        if($this->user === null)
        {
            $usersT = new Users();
            $this->user = $usersT->fetchById($this->user_id, true);
        }
        return $this->user;
    }

    public function toArray()
    {
        $arr = parent::toArray();
        $arr['username'] = $this->getUser()->getFirstInitialLastName();
        $arr['created_at_formatted'] = date('n/j/Y', strtotime($this->created_at));
        return $arr;
    }
}
