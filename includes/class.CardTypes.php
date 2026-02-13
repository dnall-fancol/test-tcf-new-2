<?php
require_once('class.CardType.php');

class CardTypes extends TableBaseAbstract
{
    protected $_name = 'card_types';
    protected $_rowClass = 'CardType';

    public function fetchById($id)
    {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
