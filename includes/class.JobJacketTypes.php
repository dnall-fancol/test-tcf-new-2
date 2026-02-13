<?php

require_once("class.JobJacketType.php");

class JobJacketTypes extends TableBaseAbstract
{
    protected $_name = 'job_jacket_types';
    protected $_rowClass = 'JobJacketType';

    /**
     * @param int $id
     * @return JobJacketType
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return JobJacketType
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
