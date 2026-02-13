<?php

require_once('class.PCRProjectDistributionOverride.php');

class PCRProjectDistributionOverrides extends TableBaseAbstract
{
    protected $_name = 'pcr_project_distribution_overrides';
    protected $_rowClass = 'PCRProjectDistributionOverride';

    /**
     * @param int $id
     * @return PCRProjectDistributionOverride|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $projectId
     * @return PCRProjectDistributionOverride|null
     */
    public function fetchByProjectId($projectId)
    {
        return $this->fetchRow($this->select()->where('project_id = ?', $projectId));
    }

    /**
     * @param int $distTypeId
     * @return PCRProjectDistributionOverride[]
     */
    public function fetchAllByDistributionTypeId($distTypeId)
    {
        return $this->fetchAll($this->select()->where('pcr_distribution_type_id = ?', $distTypeId));
    }
}
