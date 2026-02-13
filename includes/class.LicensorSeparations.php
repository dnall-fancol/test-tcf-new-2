<?php
require_once('class.LicensorSeparation.php');

class LicensorSeparations  extends TableBaseAbstract
{
    protected $_name = 'licensor_separations';
    protected $_rowClass = 'LicensorSeparation';
    protected $_primary = 'id';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
    
    public function fetchActive($orderBy = null)
    {
        $sel = $this->select()->where('active = 1');
        if ($orderBy) $sel->order($orderBy);
        return $this->fetchAll($sel);
    }
}