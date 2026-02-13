<?php

class PCRDistributionType extends Zend_Db_Table_Row_Abstract
{
    /**
     * @return PCRProjectDistributionOverride[]
     */
    public function overrides()
    {
        $oT = new PCRProjectDistributionOverrides();
        return $oT->fetchAllByDistributionTypeId($this->id);
    }
}
