<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSets.php');

$proofSetRows = array();
$searchProofSetName = '';
$errors = array();
$messages = array();

$proofSetTable = new ProofSets();

if (!empty($_POST['publishProofSet']))
{
	foreach ($_POST['publishProofSet'] as $proofSetId => $action)
	{
		try
		{
			$proofSet = $proofSetTable->fetchById($proofSetId);
			
			if ($proofSet)
			{
				if ($proofSet->date_checked_out != '0000-00-00 00:00:00')
				{
					throw new Exception('Proof Set has been checked out and cannot be modified: ' . $proofSet->file_name);
				}
			
				if ($proofSet->date_checked_in != '0000-00-00 00:00:00')
				{
					throw new Exception('Proof Set has been reviewed and cannot be modified: ' . $proofSet->file_name);
				}
			
				$proofSet->date_published = date('Y-m-d H:i:s');
				$proofSet->save();
				$messages[] = 'Proof Set Published: ' . $proofSet->file_name;
			}
			else
			{
				throw new Exception('No Proof Set found with ID: ' . $proofSetId);
			}
		}
		catch (Exception $e)
		{
			$errors[] = $e->getMessage();
		}			
	}
}

if (!empty($_POST['unpublishProofSet']))
{
	@session_start();
	if(isset($_SESSION['Login']['UserID']))
		$user_id = $_SESSION['Login']['UserID'];
	else
		$user_id = 0;
	
	foreach ($_POST['unpublishProofSet'] as $proofSetId => $action)
	{
		try
		{
			$proofSet = $proofSetTable->fetchById($proofSetId);
			
			if ($proofSet)
			{
				if ($proofSet->date_checked_out != '0000-00-00 00:00:00')
				{
					throw new Exception('Proof Set has been checked out and cannot be modified: ' . $proofSet->file_name);
				}
			
				if ($proofSet->date_checked_in != '0000-00-00 00:00:00')
				{
					throw new Exception('Proof Set has been reviewed and cannot be modified: ' . $proofSet->file_name);
				}
			
				$proofSet->date_published = '0000-00-00 00:00:00';
				$proofSet->unpublished_by = $user_id;
				$proofSet->save();
				$messages[] = 'Proof Set Unpublished: ' . $proofSet->file_name;
			}
			else
			{
				throw new Exception('No Proof Set found with ID: ' . $proofSetId);
			}
		}
		catch (Exception $e)
		{
			$errors[] = $e->getMessage();
		}			
	}
}

$proofSetSelect = $proofSetTable->select()
						->where("date_checked_out = '0000-00-00 00:00:00'")
						->where("date_checked_in = '0000-00-00 00:00:00'")
						->where("cumulus_record_id IS NULL");

if (!empty($_REQUEST['searchProofSetName']))
{
	$searchProofSetName = $_REQUEST['searchProofSetName'];
	$proofSetSelect->where("file_name LIKE ?", "%" . $searchProofSetName . "%");
}

$proofSetRows = $proofSetTable->fetchAll($proofSetSelect);


?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Set Proof set Published Status</title>
<style>
body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; }
.errorDisplay { color: red; }
.messageDisplay { color: green; }
#proofSetsTable { margin: 10px; }
#proofSetsTable caption { background-color:#CCCCCC;}
</style>
</head>

<body>
<h1>Set Proof set Published Status</h1>
<form id="form1" name="form1" method="post" action="">
	<label for="searchProofSetName">Search</label>
	<input type="text" name="searchProofSetName" id="searchProofSetName" value="<?php echo htmlentities($searchProofSetName); ?>" />
	<input type="submit" name="submitSearch" id="submitSearch" value="GO" /> 
	<hr>
<?php
if (count($errors))
{
	foreach ($errors as $error)
	{
		echo '<div class="errorDisplay">' . htmlentities($error) . '</div>';
	}
}
?>
<?php
if (count($messages))
{
	foreach ($messages as $message)
	{
		echo '<div class="messageDisplay">' . htmlentities($message) . '</div>';
	}
}
?>
<?php
if (count($proofSetRows))
{
?>
<table id="proofSetsTable">
	<caption>Proof Sets Not Checked Out</caption>
	<tr>
		<th>ID</th>
		<th>Published?</th>
		<th>Action</th>
		<th>Name</th>
	</tr>
<?php
	foreach ($proofSetRows as $proofSet)
	{
?>
	<tr>
		<td><?php echo htmlentities($proofSet->id); ?></td>
		<td align="center"><?php
			if ($proofSet->date_published == '0000-00-00 00:00:00')
			{
				echo 'NO';
			}
			else
			{
				echo 'YES';
			}
		?></td>
		<td><?php
			if ($proofSet->date_published == '0000-00-00 00:00:00')
			{
				echo '<input type="submit" name="publishProofSet[' . htmlentities($proofSet->id) . ']" value="Publish" />';
			}
			else
			{
				echo '<input type="submit" name="unpublishProofSet[' . htmlentities($proofSet->id) . ']" value="Unpublish" />';
			}
		?></td>
		<td><?php echo htmlentities($proofSet->file_name); ?></td>
	</tr>
<?php
	}
?>
</table>
<?php
}
?>
</form>
</body>
</html>
