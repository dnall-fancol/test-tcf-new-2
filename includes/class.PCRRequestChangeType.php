<?php

class PCRRequestChangeType extends Zend_Db_Table_Row_Abstract
{
    private $_pcr_request;
    private $_change_type;

    public function change_type()
    {
        if ($this->_change_type === null) {
            $changeTypesT = new PCRChangeTypes();
            $this->_change_type = $changeTypesT->fetchById($this->pcr_change_type_id);
        }

        return $this->_change_type;
    }

    public function pcrRequest()
    {
        if ($this->_pcr_request === null) {
            $reqT = new PCRRequests();
            $this->_pcr_request = $reqT->fetchById($this->pcr_request_id);
        }

        return $this->_pcr_request;
    }
}
