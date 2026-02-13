<?php
require_once('class.Projects.php');
require_once('class.Components.php');
require_once('class.Subsets.php');
require_once('class.Cards.php');

class ProjectManagement extends TableBaseAbstract
{
	//protected $_name = '';
	//protected $_rowClass = '';
	
	public function projectManagementController($vals = array())
	{
		$status_level = "";
		if(isset($vals["project"]) && $vals["project"]!="")
		{
			$status_level = "project";
		}
		if(isset($vals["component"]) && $vals["component"]!="")
		{
			$status_level = "component";
		}
		if(isset($vals["subset"]) && $vals["subset"]!="")
		{
			$status_level = "subset";
		}
		if(isset($vals["card_id"]) && $vals["card_id"]!="")
		{
			$status_level = "card";
		}
		
		switch($status_level)
		{
			case "project":
				$projectClass = new Projects();
				$status = $projectClass->getProjectStatus($vals["project"]);
				$project_details = $projectClass->fetchById($vals["project"]);
				$response_string  = "<table align=\"center\" border=\"1\">";
				$response_string .= "<tr><td align=\"center\"><b>Project Name</b></td><td><b>Completion</b></td><td>&nbsp</td></tr>";
				$response_string .= "<tr><td>".$project_details->name."</td><td align=\"center\">".$status."%</td><td><a href=\"#\" onclick=\"getStatusDetails('projectStatus','".$vals["project"]."')\">Details</a></td></tr>";
				$response_string .= "</table>";
				return $response_string;
				break;
			case "component":
				$componentClass = new Components();
				$status = $componentClass->getComponentStatus($vals["component"]);
				$component_details = $componentClass->fetchById($vals["component"]);
				$response_string  = "<table align=\"center\" border=\"1\">";
				$response_string .= "<tr><td align=\"center\"><b>Component Name</b></td><td><b>Completion</b></td><td>&nbsp</td></tr>";
				$response_string .= "<tr><td>".$component_details->name."</td><td align=\"center\">".$status."%</td><td><a href=\"#\" onclick=\"getStatusDetails('componentStatus','".$vals["component"]."')\">Details</a></td></tr>";
				$response_string .= "</table>";
				return $response_string;
				break;
			case "subset":
				$subsetClass = new Subsets();
				$status = $subsetClass->getSubsetStatus($vals["subset"]);
				$subset_details = $subsetClass->fetchById($vals["subset"]);
				$response_string  = "<table align=\"center\" border=\"1\">";
				$response_string .= "<tr><td align=\"center\"><b>Subset Name</b></td><td><b>Completion</b></td><td>&nbsp</td></tr>";
				$response_string .= "<tr><td>".$subset_details->name."</td><td align=\"center\">".$status."%</td><td><a href=\"#\" onclick=\"getStatusDetails('subsetStatus','".$vals["subset"]."')\">Details</a></td></tr>";
				$response_string .= "</table>";
				return $response_string;
				break;
			case "card":
				$cardClass = new Cards();
				$status = $cardClass->getCardStatus($vals["card_id"]);
				$card_details = $cardClass->fetchById($vals["card_id"]);
				$response_string  = "<table align=\"center\" border=\"1\">";
				$response_string .= "<tr><td align=\"center\"><b>Card Id</b></td><td><b>Completion</b></td><td>&nbsp</td></tr>";
				$response_string .= "<tr><td>".$subset_details->topps_card_id."</td><td align=\"center\">".$status."%</td><td><a href=\"#\" onclick=\"getStatusDetails('cardStatus','".$vals["card_id"]."')\">Details</a></td></tr>";
				$response_string .= "</table>";
				return $response_string;
				break;
			default:
				return "how the hell you came here !!!!!<br> No good, try again";
				break;
		}
	}	
}
?>