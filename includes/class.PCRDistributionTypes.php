<?php

require_once('class.PCRDistributionType.php');

class PCRDistributionTypes extends TableBaseAbstract
{
    protected $_name = 'pcr_distribution_types';
    protected $_rowClass = 'PCRDistributionType';

    /**
     * @param int $id
     * @return PCRDistributionType|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return PCRDistributionType|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }
}
