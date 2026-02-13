<?php

require_once('class.SubsetPanelVariableType.php');

class SubsetPanelVariableTypes extends TableBaseAbstract
{
    protected $_name = 'subset_panel_variable_types';
	protected $_rowClass = 'SubsetPanelVariableType';

	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	
	public function fetchBySubsetPanelId($panel_id)
	{
		return $this->fetchAll($this->select()->where('subset_panel_id = ?', $panel_id));
	}
	
	public function fetchByVariableType($type_id)
	{
		return $this->fetchAll($this->select()->where('variable_type_id = ?', $type_id));
	}
	
	public function fetchBySubsetPanelAndType($panel_id, $type_id)
	{
		return $this->fetchRow($this->select()->where('subset_panel_id = ?', $panel_id)->where("variable_type_id = ?", $type_id));
	}
	
	public function insertIntoDatabase($vals = array())
	{
		$data_array = array();
		$currently_set_variables = array();
		$currently_checked_variables = array();
		$variables = $this->fetchBySubsetPanelId($vals["panelId"]);
		foreach($variables as $variable)
		{
			$currently_set_variables[$variable->id] = $variable->variable_type_id;
		}
		for($i=1; $i<=$vals["rows"]; $i++)
		{
			if(isset($vals["variable_".$i]) && $vals["variable_".$i]!="")
			{
				unset($data_array);
				array_push($currently_checked_variables, $vals["variable_".$i]);
				$is_exists = $this->fetchBySubsetPanelAndType($vals["panelId"], $vals["variable_".$i]);
				if(count($is_exists) == 0)
				{
					$data_array = array(
											"subset_panel_id" 	=> $vals["panelId"],
											"variable_type_id" 	=> $vals["variable_".$i],
											"updated_by" 		=> $vals["userId"]
										);	
					$insert_id = $this->insert($data_array);
					if($insert_id)
					{
						
					}
					else
					{
						return "<font color=\"#FF0000\"><strong>Error while inserting data. Please Close this window and try again</strong></font>";
					}	
				}
			}
		}
		foreach($currently_set_variables as $id => $variable_type_id)
		{
			if(!in_array($variable_type_id, $currently_checked_variables))
			{
				$this->delete($this->getAdapter()->quoteInto(" id = ? ", $id));
			}
		}
		return "<font color=\"#FF0000\"><strong>All required variables has been set</strong></font>";
	}
}

?>