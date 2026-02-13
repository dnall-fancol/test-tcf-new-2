<?php
require_once('class.SubsetPanels.php');

class CardPanel extends Zend_Db_Table_Row_Abstract
{
	public function getSubsetPanel()
	{
		$subsetPanelsTable = new SubsetPanels();
		return $subsetPanelsTable->fetchById($this->subset_panel_id);
	}

    protected $_card = null;

    public function getCard() {
        if($this->_card !== null) return $this->_card;
        $cardsT = new Cards();
        $this->_card = $cardsT->fetchById($this->card_id);
        return $this->_card;
    }

    protected $_subjects = null;

    /**
     * @return CardSubject[]
     */
    public function getSubjects() {
        if($this->_subjects !== null) return $this->_subjects;

        $csT = new CardSubjects();
        $this->_subjects = $csT->fetchByCardPanelId($this->id);
        return $this->_subjects;
    }

    public function getImages() {
        $ciT = new CardImages();
        return $ciT->fetchByPanelId($this->id);
    }

    public function getVariables() {
        $ciT = new CardVariables();
        return $ciT->fetchByCardPanelId($this->id);
    }
}
