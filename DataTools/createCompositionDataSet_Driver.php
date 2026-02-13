<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

$projects = new Projects();

$activeProjects = $projects->fetchActive();

//selected ids
$projectId = NULL;
$subsetIds = array();
$panelCodes = array();
$toppsCardIds = array();

//objects in project context
$project = null;
$subsets = array();
$panels = array();
$cards = array();

if (!empty($_REQUEST['projectId']))
{
	$projectId = $_REQUEST['projectId'];
}

if (isset($_REQUEST['subsetIds']))
{
	$subsetIds = (array) $_REQUEST['subsetIds'];
}

if (isset($_REQUEST['panelCodes']))
{
	$panelCodes = (array) $_REQUEST['panelCodes'];
}

if (isset($_REQUEST['toppsCardIds']))
{
	$toppsCardIds = (array) $_REQUEST['toppsCardIds'];
}

if ($projectId)
{
	$project = $projects->fetchById($projectId);
	
	if (!$project)
	{
		throw new Exception('Project not found with ID: ' . $projectId);
	}
}

if ($project)
{
	$subsetSelect = $dbCardFactory->select()->distinct()
									 ->from('subsets', array('id', 'subset_name' => 'name'))
									 ->join('components', 'components.id = subsets.component_id', array('component_name' => 'name'))
									 ->where('components.project_id = ?', $projectId)
									 ->order('components.name')
									 ->order('subsets.name');
									 
	$subsets = $dbCardFactory->fetchAll($subsetSelect);
	
	if (!count($subsetIds))
	{
		foreach ($subsets as $subset)
		{
			$subsetIds[] = $subset['id'];
		}
	}
	
//echo '<pre>';print_r($subsets);

	$cardSelect = $dbCardFactory->select()->distinct()
								->from('cards', array('topps_card_id'))
								->where('cards.subset_id IN (?)', $subsetIds)
								->where('active')
								->order('cards.topps_card_id');

	$cards = $dbCardFactory->fetchAll($cardSelect);

	if (!count($toppsCardIds))
	{
		foreach ($cards as $card)
		{
			$toppsCardIds[] = $card['topps_card_id'];
		}
	}
	
//echo '<pre>';print_r($toppsCardIds);

	$panelSelect = $dbCardFactory->select()->distinct()
								->from('subset_panels', array('panel_code'))
								->join('cards', 'cards.subset_id = subset_panels.subset_id', array())
								->where('cards.topps_card_id IN (?)', $toppsCardIds)
								->where('cards.subset_id IN (?)', $subsetIds)
								->order('subset_panels.panel_code');

echo '<pre>';print_r($panelSelect->__toString());
	$panels = $dbCardFactory->fetchAll($panelSelect);

	if (!count($panelCodes))
	{
		foreach ($panels as $panel)
		{
			$panelCodes[] = $panel['panel_code'];
		}
	}
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Create Composition Data Set</title>
</head>

<body>
<form id="form1" name="form1" method="post" action="">
	<label for="projectId">Project</label>
	<select name="projectId" id="projectId" onchange="this.form.submit();">
		<option value=""></option>
			<?php
			foreach ($activeProjects as $project)
			{
				echo '<option ';
				if ($projectId == $project['id'])
				{
					echo ' selected="selected" ';
				}
				echo ' value="' . $project['id'] . '">';
				echo htmlentities($project['name']);
				echo '</option>';
			}
			?>
	</select>
	<input type="submit" name="button" id="button" value="Submit" />
		<table>
			<tr>
				<th scope="col">Subsets</th>
				<th scope="col">Topps Card IDs</th>
				<th scope="col">Panels</th>
			</tr>
			<tr>
				<td valign="top"><select name="subsetIds[]" size="<?php echo count($subsets); ?>" multiple="multiple" id="subsetIds" onchange="this.form.submit();">
					<?php
					foreach ($subsets as $subset)
					{
						echo '<option ';
						if (in_array($subset['id'], $subsetIds))
						{
							echo ' selected="selected" ';
						}
						echo ' value="' . $subset['id'] . '">';
						echo htmlentities($subset['component_name'] . ': ' . $subset['subset_name']);
						echo '</option>';
					}
					?>
				</select></td>
				<td valign="top"><select name="toppsCardIds[]" size="<?php echo count($cards); ?>" multiple="multiple" id="toppsCardIds" onchange="this.form.submit();">
					<?php
					foreach ($cards as $card)
					{
						echo '<option ';
						if (in_array($card['topps_card_id'], $toppsCardIds))
						{
							echo ' selected="selected" ';
						}
						echo ' value="' . $card['topps_card_id'] . '">';
						echo htmlentities($card['topps_card_id']);
						echo '</option>';
					}
					?>
				</select></td>
				<td valign="top"><select name="panelCodes[]" size="10" multiple="multiple" id="panelCodes" onchange="this.form.submit();">
					<?php
					foreach ($panels as $panel)
					{
						echo '<option ';
						if (in_array($panel['panel_code'], $panelCodes))
						{
							echo ' selected="selected" ';
						}
						echo ' value="' . $panel['panel_code'] . '">';
						echo htmlentities($panel['panel_code']);
						echo '</option>';
					}
					?>
				</select></td>
			</tr>
		</table>
</form>
</body>
</html>
