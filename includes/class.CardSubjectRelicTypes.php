<?php

require_once('class.CardSubjectRelicType.php');

class CardSubjectRelicTypes extends TableBaseAbstract
{
    protected $_name = 'card_subject_relic_types';
    protected $_rowClass = 'CardSubjectRelicType';

    /**
     * @param int $id
     * @return CardSubjectRelicType|null
     */
    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    /**
     * @param string $name
     * @return CardSubjectRelicType|null
     */
    public function fetchByName($name)
    {
        return $this->fetchRow($this->select()->where('name = ?', $name));
    }

    /**
     * @return CardSubjectRelicType[]
     */
    public function fetchAll()
    {
        return parent::fetchAll($this->select()->order('name'));
    }
}
