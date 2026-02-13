<?php
require_once('class.DocumentType.php');

class DocumentTypes extends TableBaseAbstract
{
    protected $_name = 'document_types';
    protected $_rowClass = 'DocumentType';

    /**
     * @param int $id
     * @return DocumentType|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return DocumentType|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    /**
     * @return DocumentType[]
     */
    public function fetchAll()
    {
        return parent::fetchAll($this->select()->order('name'));
    }
}
