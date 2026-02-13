<?php

require_once("class.MilestoneType.php");

class MilestoneTypes extends TableBaseAbstract
{
    protected $_name = 'milestone_types';
	protected $_rowClass = 'MilestoneType';
	
	public function fetchAllMilestoneTypes()
	{
		return $this->fetchAll($this->select());
	}
	
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}
	
	public function fetchByName($name)
	{
		return $this->fetchRow($this->select()->where('name = ?', $name));
	}
	
	public function insertNewMilestoneType($vals = array())
	{
		if(empty($vals["name"]))
		{
			return "<center><font color=\"#FF0000\"><big><strong>Please enter name</strong></big></font></center>";
		}
		$data_array = array(
								"name" 			=> $vals["name"],
								"updated_by" 	=> $vals["userID"]
							);
		$new_id = $this->insert($data_array);
		if($new_id)
		{
			return "<center><font color=\"#FF0000\"><big><strong>Milestone Type has been created successfully</strong></big></font></center>";
		}
		else
		{
			return "<center><font color=\"#FF0000\"><big><strong>Error while inserting data, please try again</strong></big></font></center>";
		}
	}
	
	public function performOperation($vals = array())
	{
		//echo "Function Called";
		if(empty($vals["id"]))
		{
			return "<center><font color=\"#FF0000\"><big><strong>ID is not defined</strong></big></font></center>";
		}
		if(empty($vals["operation"]))
		{
			return "<center><font color=\"#FF0000\"><big><strong>Operation is not defined</strong></big></font></center>";
		}
		if(empty($vals["row_no"]))
		{
			return "<center><font color=\"#FF0000\"><big><strong>Row no is not defined</strong></big></font></center>";
		}
		if($vals["operation"] == "update")
		{
			$data_array = array(
									"name" 			=> $vals["type_".$vals["row_no"]],
									"updated_by" 	=> $vals["userID"]
								);
			$is_exists = $this->fetchById($vals["id"]);
			$is_exists->setFromArray($data_array);
			$return_result = $is_exists->save();
			if($return_result)
			{
				return "<center><font color=\"#FF0000\"><big><strong>Milestone type has been updated successfully</strong></big></font></center>";
			}
			else
			{
				return "<center><font color=\"#FF0000\"><big><strong>Error occurred while updating milestone types</strong></big></font></center>";
			}
		}
		if($vals["operation"] == "delete")
		{
			$this->delete($this->getAdapter()->quoteInto(" id = ? ", $vals["id"]));
			return "<center><font color=\"#FF0000\"><big><strong>Milestone type has been deleted successfully</strong></big></font></center>";
		}
	}
}
	
?>