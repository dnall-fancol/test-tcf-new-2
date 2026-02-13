<?php

require_once('class.PCRRequestChangeType.php');
require_once('class.PCRRequests.php');

class PCRRequestChangeTypes extends TableBaseAbstract
{
    protected $_name = 'pcr_request_change_types';
    protected $_rowClass = 'PCRRequestChangeType';

    /**
     * @param int $id
     * @return PCRRequestChangeType|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $pcrRequestId
     * @return PCRRequestChangeType[]
     */
    public function fetchAllByPcrRequestId($pcrRequestId)
    {
        return $this->fetchAll(
            $this->select()
                ->where('pcr_request_id = ?', $pcrRequestId)
        );
    }

    /**
     * @param int $pcrRequestId
     * @param int $pcrChangeTypeId
     * @return PCRRequestChangeType|null
     */
    public function fetchByPcrRequestIdAndChangeTypeId($pcrRequestId,
                                                       $pcrChangeTypeId)
    {
        return $this->fetchRow(
            $this->select()
                ->where('pcr_request_id = ?', $pcrRequestId)
                ->where('pcr_change_type_id = ?', $pcrChangeTypeId)
        );
    }
}
