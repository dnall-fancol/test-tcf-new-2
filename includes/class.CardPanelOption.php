<?php

class CardPanelOption extends Zend_Db_Table_Row_Abstract{
    public function get_list() {
        $cardPanelOptionListsClass = new CardPanelOptionLists();
        return $cardPanelOptionListsClass->fetchByCardPanelOptionId($this->id);
    }
}

?>