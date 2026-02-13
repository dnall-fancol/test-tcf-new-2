<?php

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
$projects = $projectsTable->fetchActive();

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
	if (isset($_POST['cardImageIds']))
	{
		$cardImagesTable = new CardImages();
	
		foreach ($_POST['cardImageIds'] as $cardImageId => $value)
		{
			//normalize value
			($value) ? $value = 1 : $value = 0;
		
			$updateData = array('hide_from_cropster' => $value);
			$updateWhere = $dbCardFactory->quoteInto("id = ?", $cardImageId);
			$cardImagesTable->update($updateData, $updateWhere);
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
									 ->order('subset_panels.panel_code')
									 ->order('cards.topps_card_id')
									 ->order('card_images.card_panel_side')
									 ->order('card_images.image_position');
									 
	$cardImageRows = $dbCardFactory->fetchAll($cardImageSelect);
	
	foreach ($cardImageRows as $cardImageRow)
	{
		$display['cardImages'][$cardImageRow['panel_code']][$cardImageRow['card_panel_side']][$cardImageRow['image_position']][$cardImageRow['topps_card_id']]['id'] = $cardImageRow['id'];
		$display['cardImages'][$cardImageRow['panel_code']][$cardImageRow['card_panel_side']][$cardImageRow['image_position']][$cardImageRow['topps_card_id']]['hideFromCropster'] = $cardImageRow['hide_from_cropster'];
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

foreach ($display['cardImages'] as $cardPanelCode => $cardPanelSides)
{
	foreach ($cardPanelSides as $cardPanelSide => $imagePositions)
	{
		foreach ($imagePositions as $imagePosition => $toppsCardIds)
		{
			foreach ($toppsCardIds as $toppsCardId => $cardImage)
			{
				echo 'ids[' . $c++ . '] = "' . $cardImage['id'] . '";' . "\n";
			}
		}
	}
}

?>

function setAll(yesno, panel, side, imgpos)
{
	var	which = 'No';

	if (yesno)
	{
		which = 'Yes';
	}
	
	for (var i in ids)
	{
		// console.log('cardImageIds_' + which + '_' + panel + '_' + side + '_' + imgpos + '_' + ids[i]);
		if (null != document.getElementById('cardImageIds_' + which + '_' + panel + '_' + side + '_' + imgpos + '_' + ids[i]))
		{
			document.getElementById('cardImageIds_' + which + '_' + panel + '_' + side + '_' + imgpos + '_' + ids[i]).checked = true;
		}
	}
}
</script>
<style>
.col
{
	border: solid 1px black;
	float: right;
	margin: 10px;
	text-align: center;
	background-color: #F3F3F3;
}
</style>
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
	foreach ($project->getComponents() as $componentSelect)
	{
		foreach ($componentSelect->getSubsets() as $subsetSelect)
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
	<input type="reset" name="Reset" id="button" value="Reset" />
<?php
	if (count($display['cardImages']))
	{
?>
	<hr/>
<?php
	echo '<div style="float: left;">';
		foreach ($display['cardImages'] as $cardPanelCode => $cardPanelSides)
		{
			echo '<div class="col">Panel: ' . $cardPanelCode . '<br>';
			foreach ($cardPanelSides as $cardPanelSide => $imagePositions)
			{
				echo '<div class="col">Side: ' . $cardPanelSide . '<br>';
				foreach ($imagePositions as $imagePosition => $toppsCardIds)
				{
					echo '<div class="col">Image #: ' . $imagePosition . '<hr>';
					echo "<table>
		<tr>
			<td>&nbsp;</td>
			<td><a href='#' onclick=\"setAll(1, '{$cardPanelCode}', '{$cardPanelSide}', '{$imagePosition}'); return false;\">[ All Yes ]</a></td>
			<td><a href='#' onclick=\"setAll(0, '{$cardPanelCode}', '{$cardPanelSide}', '{$imagePosition}'); return false;\">[ All No ]</a></td>
		</tr>";
					foreach ($toppsCardIds as $toppsCardId => $cardImage)
					{
?>
	
		<tr>
			<td><?php echo htmlentities($toppsCardId . '_' . $cardPanelCode . '_' . $cardPanelSide . '_' . $imagePosition); ?></td>
			<td><input type="radio" name="cardImageIds[<?php echo htmlentities($cardImage['id']); ?>]" 
				<?php if ($cardImage['hideFromCropster']) echo ' checked="checked" '; ?>
				id="cardImageIds_Yes_<?php echo htmlentities($cardPanelCode); ?>_<?php echo htmlentities($cardPanelSide); ?>_<?php echo htmlentities($imagePosition); ?>_<?php echo htmlentities($cardImage['id']); ?>" value="1" />
			<label for="cardImageIds_Yes_<?php echo htmlentities($cardPanelCode); ?>_<?php echo htmlentities($cardPanelSide); ?>_<?php echo htmlentities($imagePosition); ?>_<?php echo htmlentities($cardImage['id']); ?>">Yes</label></td>
			<td><input type="radio" name="cardImageIds[<?php echo htmlentities($cardImage['id']); ?>]" 
				<?php if (!$cardImage['hideFromCropster']) echo ' checked="checked" '; ?>
				id="cardImageIds_No_<?php echo htmlentities($cardPanelCode); ?>_<?php echo htmlentities($cardPanelSide); ?>_<?php echo htmlentities($imagePosition); ?>_<?php echo htmlentities($cardImage['id']); ?>" value="0" />
			<label for="cardImageIds_No_<?php echo htmlentities($cardPanelCode); ?>_<?php echo htmlentities($cardPanelSide); ?>_<?php echo htmlentities($imagePosition); ?>_<?php echo htmlentities($cardImage['id']); ?>">No</label></td>
		</tr>
	
<?php
					}
					echo '</table></div>';
				}
				echo '</div>';
			}
			echo '</div>';
		}
		echo '</div>';
	}
?>
</form>
<?php
}
?>
</body>
</html>