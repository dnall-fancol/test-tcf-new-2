<?php

require_once("class.JobJacketHoldType.php");

class JobJacketHoldTypes extends TableBaseAbstract
{
    protected $_name = 'job_jacket_hold_types';
    protected $_rowClass = 'JobJacketHoldType';

    /**
     * @param int $id
     * @return JobJacketHoldType
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchAllByIds($ids)
    {
        return $this->fetchAll($this->select()->where('id IN (?)', $ids)->order('name'));
    }

    /**
     * @param string $name
     * @return JobJacketHoldType
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    public function fetchActive()
    {
        return $this->fetchAll($this->select()->where('active = 1')->order('name'));
    }
}
