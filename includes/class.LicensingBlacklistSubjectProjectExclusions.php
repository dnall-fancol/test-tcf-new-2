<?php
require_once('class.LicensingBlacklistSubjectProjectExclusion.php');
require_once('class.Users.php');
require_once('class.Projects.php');

class LicensingBlacklistSubjectProjectExclusions extends TableBaseAbstract
{
    protected $_name = 'licensing_blacklist_subject_project_exclusions';
    protected $_rowClass = 'LicensingBlacklistSubjectProjectExclusion';

    /**
     * @param int $licensing_blacklist_subject_id
     * @param int $project_id
     * @return LicensingBlacklistSubjectProjectExclusion
     */
    public function fetchByLicensingBlacklistSubjectIdAndProjectId($licensing_blacklist_subject_id,
                                                                   $project_id)
    {
        return $this->fetchRow($this->select()
            ->where('licensing_blacklist_subject_id = ?', $licensing_blacklist_subject_id)
            ->where('project_id = ?', $project_id)
        );
    }

    /**
     * @param int $licensing_blacklist_subject_id
     * @return LicensingBlacklistSubjectProjectExclusion[]
     */
    public function fetchByLicensingBlacklistSubjectId($licensing_blacklist_subject_id)
    {
        return $this->fetchAll($this->select()
            ->where('licensing_blacklist_subject_id = ?', $licensing_blacklist_subject_id)
        );
    }
}
