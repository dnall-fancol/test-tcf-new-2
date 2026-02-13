<?php

	require_once('class.CardPanelOptionList.php');

class CardPanelOptionLists extends TableBaseAbstract{
//	id
//	card_panel_options_id
//	label
//	value
    protected $_name = 'card_panel_option_list';
	protected $_rowClass = 'CardPanelOptionList';

	public function fetchById($id){
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

	public function fetchByCardPanelOptionId($cardPanelOptionId){
		return $this->fetchAll($this->select()->where('card_panel_options_id = ?', $cardPanelOptionId));
	}

    public function fetchByCardPanelOptionIdAndValue($cardPanelOptionId, $value){
        return $this->fetchRow($this->select()
            ->where('card_panel_options_id = ?', $cardPanelOptionId)
            ->where('value = ?', $value));
    }
}

?>