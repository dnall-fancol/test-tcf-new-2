<?php
require_once('class.Subsets.php');
require_once('class.SubsetPanels.php');
require_once('class.ProjectVariables.php');

class SubsetVariable extends Zend_Db_Table_Row_Abstract
{
    protected $_variableType = null;

	public function getTaggedSubsetVariable()
	{
		$tsvSelect = $this->getTable()->select()->where("id = ?", $this->tagged_subset_variable_id);

		return $this->getTable()->fetchRow($tsvSelect);
	}

	public function getSubset()
	{
		$subsets = new Subsets();

		return $subsets->fetchById($this->subset_id);
	}

    public function getSubsetPanel()
    {
        $subset_panels = new SubsetPanels();

        return $subset_panels->fetchById($this->subset_panel_id);
    }

	public function getProjectVariable()
	{
		$projectVariables = new ProjectVariables();

		return $projectVariables->fetchById($this->project_variable_id);
	}

	public function formatSourceFieldForUser()
	{
		$sourced_to_type = str_replace('_', ' ', $this->source_field);
        $sourced_to_type = ucwords($sourced_to_type);
        return $sourced_to_type;
	}

    public function getVariableType() {
        if($this->_variableType === null) {
            $vtT = new VariableTypes();
            $this->_variableType = $vtT->fetchById($this->variable_type);
        }

        return $this->_variableType;
    }
}
