<?php

class PCRProjectDistributionOverride extends Zend_Db_Table_Row_Abstract
{
    /**
     * @return Project|null
     */
    public function project()
    {
        $projT = new Projects();
        return $projT->fetchById($this->project_id);
    }

    /**
     * @return PCRDistributionType|null
     */
    public function distributionType()
    {
        $distT = new PCRDistributionTypes();
        return $distT->fetchById($this->pcr_distribution_type_id);
    }
}
