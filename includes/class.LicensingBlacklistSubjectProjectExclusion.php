<?php
/**
 * @property int $licensing_blacklist_subject_id
 * @property int $project_id
 * @property int $created_by
 * @property string $created_at
 */
class LicensingBlacklistSubjectProjectExclusion extends Zend_Db_Table_Row_Abstract
{
    private $_createdBy = null;

    public function getCreatedBy() {
        if($this->_createdBy === null) {
            $usersT = new Users();
            $this->_createdBy = $usersT->fetchById($this->created_by);
        }

        return $this->_createdBy;
    }

    private $_project = null;

    public function getProject() {
        if($this->_project === null) {
            $projectsT = new Projects();
            $this->_project = $projectsT->fetchById($this->project_id);
        }

        return $this->_project;
    }

    public function toArray() {
        $arr = parent::toArray();
        $arr['project'] = $this->getProject()->toArray();
        return $arr;
    }
}
