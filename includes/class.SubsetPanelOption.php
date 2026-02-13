<?php

class SubsetPanelOption extends Zend_Db_Table_Row_Abstract{
    public function get_list() {
        $subsetPanelOptionsListClass = new SubsetPanelOptionsLists();
        return $subsetPanelOptionsListClass->fetchBysubsetPanelOptionsId($this->id);
    }

    public function get_card_panel_option() {
        $cardPanelOptionsClass = new CardPanelOptions();
        return $cardPanelOptionsClass->fetchById($this->card_panel_option_id);
    }
}

?>