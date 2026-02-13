<?php

require_once("class.JobJacketHoldReason.php");

class JobJacketHoldReasons extends TableBaseAbstract
{
    protected $_name = 'job_jacket_hold_reasons';
    protected $_rowClass = 'JobJacketHoldReason';

    /**
     * @param int $id
     * @return JobJacketHoldReason
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param int $JobJacketId
     * @return JobJacketHoldReason[]
     */
    public function fetchByJobJacketId($JobJacketId)
    {
        return $this->fetchAll($this->select()->where('job_jacket_id = ?', $JobJacketId));
    }

    /**
     * @param int $jobJacketId
     * @param int $jobJacketHoldTypeId
     * @return JobJacketHoldReason
     */
    public function fetchByJobJacketIdAndHoldTypeId($jobJacketId, $jobJacketHoldTypeId)
    {
        return $this->fetchRow($this->select()->where('job_jacket_id = ?', $jobJacketId)->where('job_jacket_hold_type_id = ?', $jobJacketHoldTypeId));
    }
}
