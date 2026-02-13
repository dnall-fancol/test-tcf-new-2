<?php

require_once("../includes/config.inc.php");
require_once("../includes/class.Projects.php");
require_once("../includes/class.CumulusAssetRecords.php");

set_time_limit(600);

$projectId = NULL;
$project = NULL;
$projects = array();
$cardImageRows = array();

$projectsTable = new Projects();
$projects = $projectsTable->fetchActive();

if (!empty($_REQUEST['projectId']))
{
	$projectId = $_REQUEST['projectId'];
	$project = $projectsTable->fetchById($projectId);
}


if ($project)
{
	$cars_new = new CumulusAssetRecords('cumulus_mirror_topps_production');
	
	$cardImageSelect = $dbCardFactory->select()
									 ->from("card_images", array("card_panel_side", "image_position"))
									 ->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
									 ->join("subset_panels", "subset_panels.id = card_panels.subset_panel_id", array('panel_code'))
									 ->join("cards", "cards.id = card_panels.card_id", array("topps_card_id"))
									 ->join("subsets", "subsets.id = cards.subset_id", array())
									 ->join("components", "components.id = subsets.component_id", array())
									 ->join("projects", "projects.id = components.project_id", array("project_code" => "code"))
									 ->where("card_images.cropster_data IS NOT NULL AND card_images.cropster_data != ''")
									 ->where("projects.id = ?", $projectId);
	
	$cardImageRows = $dbCardFactory->fetchAll($cardImageSelect);
	
	foreach ($cardImageRows as $key => $cardImageRow)
	{
		//check new db
		$carSelect = $cars_new->select()
						  ->where($cars_new->getColumnName('NameNoExt') . " = ?",
								  $cardImageRow["project_code"] 
								  . "_" 
								  . $cardImageRow["topps_card_id"] 
								  . $cardImageRow["panel_code"] 
								  . $cardImageRow["card_panel_side"] 
								  . $cardImageRow["image_position"])
						  ->where("(" . $cars_new->getColumnName('DetailsCollector') . " LIKE '%Active%' AND " 
						  		  . $cars_new->getColumnName('DetailsCollector') . " LIKE '%PIP Done%') OR ("
								  . $cars_new->getColumnName('DetailsCollector') . " LIKE '%Active%' AND ("
						  		  . $cars_new->getColumnName('FileFormat') . " = 'Portable Document Format' OR "
								  . $cars_new->getColumnName('FileFormat') . " = 'PDF Image' ))")
						  ->limit(1,0);

		$carRow = $cars_new->fetchRow($carSelect);
		
		if ($carRow)
		{
			unset($cardImageRows[$key]);
		}
	}
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Get Card Images for PIP'd</title>
</head>

<body>
<form id="form1" name="form1" method="post" action="">
	<label for="projectId">Project</label>
	<select name="projectId" id="projectId">
		<option value=""></option>
		<?php
		foreach ($projects as $projectSelect)
		{
			echo '<option ';
			if ($projectId == $projectSelect->id)
			{
				echo ' selected="selected" ';
			}
			echo ' value="' . $projectSelect->id . '">';
			echo htmlentities($projectSelect->name);
			echo '</option>';
		}
		?>
	</select>
	<input type="submit" name="changeProject" value="Change Project" />
</form>
<?php
if ($project)
{
	echo "<h2>" . htmlentities($project->name) . "</h2>";
	echo "# Images to be PIP'd: " . count($cardImageRows);
}

if (count($cardImageRows))
{
	echo "<hr>";
	
	foreach ($cardImageRows as $key => $cardImageRow)
	{
		echo $cardImageRow["project_code"] 
		   . "_"
		   . $cardImageRow["topps_card_id"] 
		   . $cardImageRow["panel_code"] 
		   . $cardImageRow["card_panel_side"] 
		   . $cardImageRow["image_position"]
		   . " ";
	
	}
}
?>
</body>
</html>