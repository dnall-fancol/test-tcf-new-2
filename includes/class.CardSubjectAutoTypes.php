<?php

require_once('class.CardSubjectAutoType.php');

class CardSubjectAutoTypes extends TableBaseAbstract
{
    protected $_name = 'card_subject_auto_types';
    protected $_rowClass = 'CardSubjectAutoType';

    /**
     * @param int $id
     * @return CardSubjectAutoType|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return CardSubjectAutoType|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    /**
     * @return CardSubjectAutoType[]
     */
    public function fetchAll()
    {
        return parent::fetchAll($this->select()->order('name'));
    }
}
