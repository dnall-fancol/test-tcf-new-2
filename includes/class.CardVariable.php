<?php
require_once('class.Cards.php');
require_once('class.SubsetVariables.php');

class CardVariable extends Zend_Db_Table_Row_Abstract
{
	public $missing = false;
    public $value_set_from_repo = false;
    public $repo_set_from = null;
	public $subset_variable = null;

    /**
     * @return Card
     */
    public function getCard()
	{
		$cardPanel = $this->getCardPanel();
		return $cardPanel->getCard();
	}

    /**
     * @return CardPanel
     */
    public function getCardPanel()
    {
        $cardPanels = new CardPanels();
        return $cardPanels->fetchById($this->card_panel_id);
    }

    public function setValueFromRepo($repo) {
        $this->value_set_from_repo = true;
        $this->variable_value = $repo->variable_value;
        $this->repo_set_from = $repo;
    }

    /**
     * @return SubsetVariable
     */
    public function getSubsetVariable()
	{
		$subsetVariables = new SubsetVariables();
		$this->subset_variable = $subsetVariables->fetchById($this->subset_variable_id);
		return $this->subset_variable;
	}

	public function isMissing()
	{
		if($this->variable_value == '')
			$this->missing = true;
		else
			$this->missing =false;

		return $this->missing;
	}

	public function toArray()
	{
		$arr = parent::toArray();
		$arr['missing'] = $this->isMissing();
        $arr['value_set_from_repo'] = $this->value_set_from_repo;
		if($this->subset_variable)
			$arr['subset_variable'] = $this->subset_variable->toArray();
		return $arr;
	}
}
