<?php

/**
 * @property int $id
 * @property int $job_jacket_id
 * @property int $job_jacket_hold_type_id
 * @property string $created_at
 * @property int $created_by_user_id
 */
class JobJacketHoldReason extends Zend_Db_Table_Row_Abstract
{
    public function getJobJacket()
    {
        $jjT = new JobJackets();
        return $jjT->fetchById($this->job_jacket_id);
    }

    public function getJobJacketHoldType()
    {
        $jjhtT = new JobJacketHoldTypes();
        return $jjhtT->fetchById($this->job_jacket_hold_type_id);
    }
}
