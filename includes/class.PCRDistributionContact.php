<?php

require_once('class.PCRChangeTypes.php');

/**
 * @property int $id
 * @property int $pcr_change_type_id
 */
class PCRDistributionContact extends Zend_Db_Table_Row_Abstract
{
    private $_changeType;

    /**
     * @return null|PCRChangeType
     */
    public function changeType()
    {
        if (!$this->pcr_change_type_id) {
            return null;
        }

        if ($this->_changeType === null) {
            $CTT = new PCRChangeTypes();
            $this->_changeType = $CTT->fetchById($this->pcr_change_type_id);
        }

        return $this->_changeType;
    }
}
