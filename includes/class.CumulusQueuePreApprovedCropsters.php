<?php

require_once('class.CumulusQueuePreapprovedCropster.php');

class CumulusQueuePreapprovedCropsters extends Zend_Db_Table_Abstract
{
    protected $_name = 'pre_approved_cropster';
    protected $_rowClass = 'CumulusQueuePreapprovedCropster';

    public function __construct($config = array())
    {
        $config['db'] = 'dbCumulusQueue';
        parent::__construct($config);
    }

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
