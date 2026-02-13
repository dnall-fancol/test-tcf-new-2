<?php
require_once('class.PCRChangeType.php');

class PCRChangeTypes extends TableBaseAbstract
{
    protected $_name = 'pcr_change_types';
    protected $_rowClass = 'PCRChangeType';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    public function fetchAll()
    {
        return parent::fetchAll($this->select()->order('name'));
    }

    /**
     * @param int $requestId
     * @return PCRChangeType[]
     */
    public function fetchThroughRequestChangeTypes($requestId)
    {
        return parent::fetchAll(
            $this->select()
                ->setIntegrityCheck(false)
                ->from('pcr_change_types')
                ->join('pcr_request_change_types', 'pcr_change_types.id = pcr_request_change_types.pcr_change_type_id', array())
                ->where('pcr_request_change_types.pcr_request_id = ?', $requestId)
                ->group('pcr_change_types.id')
                ->order('pcr_change_types.name')
        );
    }
}
