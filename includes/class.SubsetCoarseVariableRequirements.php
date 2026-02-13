<?php
require_once('class.SubsetCoarseVariableRequirement.php');

class SubsetCoarseVariableRequirements extends TableBaseAbstract
{
    protected $_name = 'subset_coarse_variable_requirements';
    protected $_rowClass = 'SubsetCoarseVariableRequirement';

    /**
     * @param int $subsetId
     * @param int $variableTypeId
     * @return SubsetCoarseVariableRequirement
     */
    public function fetchBySubsetIdAndVariableTypeId($subsetId, $variableTypeId)
    {
        return $this->fetchRow($this->select()
            ->where('subset_id = ?', $subsetId)
            ->where('variable_type_id = ?', $variableTypeId));
    }

    /**
     * @param int $subsetId
     * @return SubsetCoarseVariableRequirement[]
     */
    public function fetchAllBySubsetId($subsetId)
    {
        return $this->fetchAll($this->select()
            ->where('subset_id = ?', $subsetId));
    }
}
