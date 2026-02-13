<?php

die("Please unlock images through Cumulus.");

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.CardImages.php');

$projectId = NULL;
$project = NULL;
$subsetId = NULL;
$subset = NULL;
$display['cardImages'] = array();

$projectsTable = new Projects();
$subsetsTable = new Subsets();
$projects = $projectsTable->fetchActive("code");

if (!empty($_REQUEST['projectId']))
{
	$projectId = $_REQUEST['projectId'];
}

if (!empty($_REQUEST['subsetId']))
{
	$subsetId = $_REQUEST['subsetId'];
}

if ($projectId)
{
	$project = $projectsTable->fetchById($projectId);
}

if ($subsetId)
{
	$subset = $subsetsTable->fetchById($subsetId);
	
	//when project is switched, the subset id will no longer match
	if ($subset->getComponent()->project_id != $projectId)
	{
		$subset = NULL;
	}
}

if (!empty($_POST['processHideFromCropster']))
{
	//update card images
	if (isset($_POST['unlockImages']))
	{
		$cardImages = new CardImages();
	
		foreach ($_POST['unlockImages'] as $cardImageId => $value)
		{
			$cardImages->getAdapter()->beginTransaction();
			
			try
			{	
				$cardImage = $cardImages->fetchById($cardImageId);
				
				if (!$cardImage)
				{
					throw new Exception("Card Image not found with ID: " . $cardImageId);
				}
				
				if (!empty($_POST['clearCrospterData'][$cardImageId]))
				{
					$cardImage->cropster_data = NULL;
				}
				
				if (!empty($_POST['clearCrospterNotes'][$cardImageId]))
				{
					$cardImage->cropster_notes = NULL;
				}

				$cardImage->locked_for_retouching = 0;
				$cardImage->hide_from_cropster = 0;
				
				$numRowsUpdated = $cardImage->save();
                $cardImage->copyCropsterDataToCardImageAsset();
			
				//unlock on panel
				$cardPanels = new CardPanels();
				$cardPanelSelect = $cardPanels->select()
											  ->where("id = ?", $cardImage["card_panel_id"]);
				$cardPanel = $cardPanels->fetchRow($cardPanelSelect);
				if (!$cardPanel)
				{
					throw new Exception("Card Panel not found with ID: " . $cardImage["card_panel_id"]);
				}
				if (strtoupper($cardImage["card_panel_side"]) == "F")
				{
					$cardPanel->cropster_lock_front = 0;
				}
				else if (strtoupper($cardImage["card_panel_side"]) == "B")
				{
					$cardPanel->cropster_lock_back = 0;
				}
				else
				{
					throw new Exception("Invalid card panel side (must be F or B): " . $cardImage["card_panel_side"]);
				}
				$cardPanel->save();
				
				$cardImages->getAdapter()->commit();
			}
			catch (Exception $e)
			{
				$cardImages->getAdapter()->rollback();
				throw $e;
			}
		
		}
	}
	
	//send us back to where we came from
	header('location: ?projectId=' . urlencode($projectId) . '&subsetId=' . urlencode($subsetId));
	exit;
}

if ($subset)
{
	$cardImageSelect = $dbCardFactory->select()
									 ->from('card_images', array('id', 'card_panel_side', 'image_position', 'hide_from_cropster'))
									 ->join('card_panels', 'card_panels.id = card_images.card_panel_id', array())
									 ->join('subset_panels', 'subset_panels.id = card_panels.subset_panel_id', array('panel_code'))
									 ->join('cards', 'cards.id = card_panels.card_id', array('topps_card_id'))
									 ->where('cards.subset_id = ?', $subsetId)
									 ->where('locked_for_retouching = 1')
									 ->order('subset_panels.panel_code')
									 ->order('cards.topps_card_id')
									 ->order('card_images.card_panel_side')
									 ->order('card_images.image_position');
									 

	$cardImageRows = $dbCardFactory->fetchAll($cardImageSelect);
	
	foreach ($cardImageRows as $cardImageRow)
	{
//		$display['cardImages'][$cardImageRow['panel_code']][$cardImageRow['topps_card_id']][$cardImageRow['card_panel_side']]['id'] = $cardImageRow['id'];
//		$display['cardImages'][$cardImageRow['panel_code']][$cardImageRow['topps_card_id']][$cardImageRow['card_panel_side']]['imagePosition'] = $cardImageRow['image_position'];
//		$display['cardImages'][$cardImageRow['panel_code']][$cardImageRow['topps_card_id']][$cardImageRow['card_panel_side']]['hideFromCropster'] = $cardImageRow['hide_from_cropster'];
		$display['cardImages'][$cardImageRow['topps_card_id']][$cardImageRow['panel_code']][$cardImageRow['card_panel_side']][$cardImageRow['image_position']]['id'] = $cardImageRow['id'];
		$display['cardImages'][$cardImageRow['topps_card_id']][$cardImageRow['panel_code']][$cardImageRow['card_panel_side']][$cardImageRow['image_position']]['hideFromCropster'] = $cardImageRow['hide_from_cropster'];
	}

	ksort($display['cardImages']);
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Card Image :: Hide From Cropster</title>
<script>
var ids = new Array();

<?php

$c = 0;

foreach ($display['cardImages'] as $toppsCardId => $cardPanelCodes)
{
	foreach ($cardPanelCodes as $cardPanelCode => $cardSides)
	{
		foreach ($cardSides as $cardSide => $imagePositions)
		{
			foreach ($imagePositions as $imagePosition => $cardImage)
			{
				echo 'ids[' . $c++ . '] = "' . $cardImage['id'] . '";' . "\n";
			}
		}
	}
}

?>

function selectAll(which)
{
	for (var i in ids)
	{
		if (!document.getElementById(which + '_' + ids[i]).disabled)
		{
			obj = document.getElementById(which + '_' + ids[i])
			obj.checked = true;
		}
		
		if (which == 'unlockImages')
		{
			enableDataAndNotes(obj);
		}
	}
}

function resetForm()
{
	for (var i in ids)
	{
		document.getElementById('clearCrospterData_' + ids[i]).checked = false;
		document.getElementById('clearCrospterNotes_' + ids[i]).checked = false;
	
		obj = document.getElementById('unlockImages_' + ids[i])
		obj.checked = false;
		enableDataAndNotes(obj);
	}
}

function enableDataAndNotes(obj)
{
	var boolDisabled = true;

	if (obj.checked)
	{
		boolDisabled = false;
	}
	
	document.getElementById('clearCrospterData_' + obj.value).disabled = boolDisabled;
	document.getElementById('clearCrospterNotes_' + obj.value).disabled = boolDisabled;
}
</script>
</head>

<body>
<form id="form1" name="form1" method="get" action="">
	<label for="projectId">Project:</label>
	<select name="projectId" onchange="this.form.submit();">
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
			echo htmlentities($projectSelect->code . ': ' . $projectSelect->name);
			echo '</option>';
		}
		?>
	</select>
	<br/>
	<label for="subsetId">Subset:</label>
<?php
if ($project)
{
?>
	<select name="subsetId" onchange="this.form.submit();">
		<option value=""></option>
<?php
	foreach ($project->getComponents("name") as $componentSelect)
	{
		foreach ($componentSelect->getSubsets("name") as $subsetSelect)
		{
			echo '<option ';
			if ($subsetId == $subsetSelect->id)
			{
				echo ' selected ';
			}
			echo ' value="' . htmlentities($subsetSelect->id) . '">';
			echo htmlentities($componentSelect->name . ': ' . $subsetSelect->name);
			echo '</option>';
		}
	}
?>
	</select>
<?php
}
else
{
?>
	<select name="noProject" disabled="disabled">
		<option value="">Select a Project</option>
	</select>
<?php
}
?>
</form>
<?php
if ($subset)
{
?>
<form id="form2" name="form2" method="post" action="">
	<input type="hidden" name="subsetId" value="<?php echo htmlentities($subsetId); ?>" />
	<h2><?php echo htmlentities($project->code . ' - ' . $subset->getComponent()->name . ' - ' . $subset->name); ?></h2>
	<hr/>
	<input type="submit" name="processHideFromCropster" value="Submit" />
	<input type="button" name="Reset" id="button" value="Reset"  onclick="resetForm();" />
<?php
	if (count($display['cardImages']))
	{
?>
	<hr/>
	<table>
		<tr>
			<td>&nbsp;</td>
			<td><a href="#" onclick="selectAll('unlockImages'); return false;">[ Unlock All ]</a></td>
			<td><a href="#" onclick="selectAll('clearCrospterData'); return false;">[ Clear All Cropster Data ]</a></td>
			<td><a href="#" onclick="selectAll('clearCrospterNotes'); return false;">[ Clear All Cropster Notes ]</a></td>
		</tr>
<?php
		foreach ($display['cardImages'] as $toppsCardId => $cardPanelCodes)
		{
			foreach ($cardPanelCodes as $cardPanelCode => $cardSides)
			{
				foreach ($cardSides as $cardSide => $imagePositions)
				{
					foreach ($imagePositions as $imagePosition => $cardImage)
					{
?>
					<tr>
						<td><?php echo htmlentities($toppsCardId . '_' . $cardPanelCode . '_' . $cardSide . '_' . $imagePosition); ?></td>
						<td><input type="checkbox" name="unlockImages[<?php echo htmlentities($cardImage['id']); ?>]" 
							id="unlockImages_<?php echo htmlentities($cardImage['id']); ?>" value="<?php echo htmlentities($cardImage['id']); ?>" onchange="enableDataAndNotes(this)" />
						<label for="unlockImages_<?php echo htmlentities($cardImage['id']); ?>">Unlock</label></td>
						<td><input type="checkbox" name="clearCrospterData[<?php echo htmlentities($cardImage['id']); ?>]" 
							id="clearCrospterData_<?php echo htmlentities($cardImage['id']); ?>" value="<?php echo htmlentities($cardImage['id']); ?>" disabled />
						<label for="clearCrospterData_<?php echo htmlentities($cardImage['id']); ?>">Clear Cropster Data</label></td>
						<td><input type="checkbox" name="clearCrospterNotes[<?php echo htmlentities($cardImage['id']); ?>]" 
							id="clearCrospterNotes_<?php echo htmlentities($cardImage['id']); ?>" value="<?php echo htmlentities($cardImage['id']); ?>" disabled />
						<label for="clearCrospterNotes_<?php echo htmlentities($cardImage['id']); ?>">Clear Cropster Notes</label></td>
					</tr>
<?php
					}
				}
			}
		}
?>
	</table>
<?php
	}
?>
</form>
<?php
}
?>
</body>
</html>