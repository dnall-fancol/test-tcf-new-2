<?php

class PaceJob extends Zend_Db_Table_Row_Abstract
{
    public function project()
    {
        $projectsT = new Projects();
        return $projectsT->fetchById($this->project_id);
    }

    public function isBackedByPace()
    {
        if (strlen($this->job_number) && $this->job_number[0] === 'x') {
            return false;
        }

        return true;
    }
}
