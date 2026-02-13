<?php

	require_once('class.CardPanelOption.php');
//	require_once('class.CardPanelOptionCallback');

class CardPanelOptions extends TableBaseAbstract{
	//	id
	//	label
	//	type
	//	resolution_method
    protected $_name = 'card_panel_options';
	protected $_rowClass = 'CardPanelOption';

	public function fetchAllRecords( ){
		return $this->fetchAll();
	}
	
	
	public function fetchById($id){
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
    
	public function fetchByLabel( $label ){
		return $this->fetchRow($this->select()->where('label = ?', $label));
	}
	//	public function fetchcallbackById($id){
	//		return $this->fetchRow($this->select()->where('id = ?', $id));
	//	}
	

	public function execCallBack( ){
		
	}
	
	public function fetchOptionsByCardPanelId($cardPanelId){
		if ( !is_numeric( $cardPanelId ) ){
			throw new Exception('Missing parameter: cardPanelId');
		}

//		$cardPanelOptions = new CardPanelOptions();
//		$cardPanelOption = $cardPanelOptions->fetchById(1);
	
	
	}

	
	
	
	
	
	
}

?>