<?php

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property int $block_autos
 * @property int $block_relics
 * @property int $block_all
 * @property int $created_by
 * @property string $created_at
 */
class LicensingBlacklistSubject extends Zend_Db_Table_Row_Abstract
{
    public function getName()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    private $_createdBy;

    public function getCreatedBy()
    {
        if ($this->_createdBy === null) {
            $usersT = new Users();
            $this->_createdBy = $usersT->fetchById($this->created_by);
        }

        return $this->_createdBy;
    }

    private $_projectExclusions;

    public function getProjectExclusions()
    {
        if ($this->_projectExclusions === null) {
            $exclusionsT = new LicensingBlacklistSubjectProjectExclusions();
            $this->_projectExclusions = $exclusionsT->fetchByLicensingBlacklistSubjectId($this->id);
        }
        return $this->_projectExclusions;
    }

    /**
     * @param int $projectId
     * @return bool
     */
    public function isProjectExcluded($projectId)
    {
        foreach ($this->getProjectExclusions() as $exclusion) {
            if ($exclusion->project_id == $projectId) {
                return true;
            }
        }
        return false;
    }

    public function checkboxDisplayProp($prop)
    {
        if ($this->$prop) {
            $checked = "checked='checked'";
        } else {
            $checked = "";
        }

        return '<input ' . $checked . ' type="checkbox" id="updateSubjectBlockid_' . $prop . '_' . $this->id . '" class="updateSubjectBlock"/>';
    }

    public function addProjectExclusion($projectId, $userId)
    {
        $exclusionsT = new LicensingBlacklistSubjectProjectExclusions();
        $existingExclusion = $exclusionsT->fetchByLicensingBlacklistSubjectIdAndProjectId($this->id, $projectId);

        if (!$existingExclusion) {
            $exclusionsT->insert(array(
                'licensing_blacklist_subject_id' => $this->id,
                'project_id' => $projectId,
                'created_by' => $userId
            ));
            return $exclusionsT->fetchByLicensingBlacklistSubjectIdAndProjectId($this->id, $projectId);
        }

        return $existingExclusion;
    }

    /**
     * @param Component $component
     * @return bool
     */
    public function isBlacklistedFromComponent($component)
    {
        if ($this->isProjectExcluded($component->project_id)) {
            return false;
        }
        if ($this->block_all) {
            return true;
        } else {
            $componentNameUp = strtoupper($component->name);
            if ($this->block_autos && in_array($componentNameUp, self::$autoNames)) {
                return true;
            }
            if ($this->block_relics && in_array($componentNameUp, self::$relicNames)) {
                return true;
            }
        }
        return false;
    }

    private static $autoNames = array(
        'AUTO',
        'AUTOS',
        'AUTOGRAPHS',
        'AUTOGRAPH',
        'AUTOGRAPH CARDS',
        'AUTOGRAPHED CARDS',
        'AUTO RELIC',
        'AUTO RELICS',
        'AUTO RELIC CARDS',
        'AUTOGRAPHED RELIC CARDS'
    );

    private static $relicNames = array(
        'RELIC',
        'RELICS',
        'RELIC CARDS',
        'AUTO RELIC',
        'AUTO RELICS',
        'AUTO RELIC CARDS',
        'AUTOGRAPHED RELIC CARDS'
    );
}
